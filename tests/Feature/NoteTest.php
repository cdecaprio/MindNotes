<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_create_notes(): void
    {
        $this->post('/notes', [
            'title' => 'Nota de prueba',
            'content' => 'Contenido',
            'latitude' => 41.3874,
            'longitude' => 2.1686,
        ])->assertRedirect('/login');
    }

    public function test_user_can_create_a_note(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/notes', [
            'title' => 'Mi primera nota',
            'content' => 'Contenido de prueba',
            'folder' => 'Proyectos',
            'color' => 'blue',
            'latitude' => 41.3874,
            'longitude' => 2.1686,
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('notes', [
            'title' => 'Mi primera nota',
            'folder' => 'Proyectos',
            'user_id' => $user->id,
        ]);
    }

    public function test_title_and_content_are_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/notes', [
            'latitude' => 41.3874,
            'longitude' => 2.1686,
        ])->assertSessionHasErrors(['title', 'content']);
    }

    public function test_coordinates_must_be_in_valid_range(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/notes', [
            'title' => 'Nota',
            'content' => 'Contenido',
            'latitude' => 100,
            'longitude' => 200,
        ])->assertSessionHasErrors(['latitude', 'longitude']);
    }

    public function test_dashboard_only_shows_the_authenticated_users_notes(): void
    {
        $user = User::factory()->create();

        Note::factory()->for($user)->create(['title' => 'Nota propia']);
        Note::factory()->create(['title' => 'Nota ajena']);

        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('notes', 1)
            ->where('notesCount', 1)
            ->where('notes.0.title', 'Nota propia')
        );
    }

    public function test_index_screen_is_displayed_with_only_the_users_notes(): void
    {
        $user = User::factory()->create();

        Note::factory()->for($user)->create(['title' => 'Nota propia']);
        Note::factory()->create(['title' => 'Nota ajena']);

        $this->actingAs($user)->get('/notes')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Index')
            ->has('notes', 1)
            ->where('notes.0.title', 'Nota propia')
        );
    }

    public function test_index_can_search_notes(): void
    {
        $user = User::factory()->create();

        Note::factory()->for($user)->create(['title' => 'Comprar pan']);
        Note::factory()->for($user)->create(['title' => 'Ideas para el proyecto']);

        $this->actingAs($user)->get('/notes?search=pan')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Index')
            ->where('search', 'pan')
            ->has('notes', 1)
            ->where('notes.0.title', 'Comprar pan')
        );
    }

    public function test_show_screen_is_displayed(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create();

        $this->actingAs($user)->get("/notes/{$note->id}")->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Show')
            ->where('note.id', $note->id)
        );
    }

    public function test_user_cannot_view_another_users_note(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->create();

        $this->actingAs($user)->get("/notes/{$note->id}")->assertForbidden();
    }

    public function test_edit_screen_is_displayed(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create();

        $this->actingAs($user)->get("/notes/{$note->id}/edit")->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Edit')
            ->where('note.id', $note->id)
        );
    }

    public function test_user_can_update_their_note(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create();

        $response = $this->actingAs($user)->put("/notes/{$note->id}", [
            'title' => 'Nota actualizada',
            'content' => 'Nuevo contenido',
            'folder' => 'Trabajo',
            'is_favorite' => true,
            'latitude' => 40.4168,
            'longitude' => -3.7038,
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('notes', [
            'id' => $note->id,
            'title' => 'Nota actualizada',
            'folder' => 'Trabajo',
            'is_favorite' => true,
        ]);
    }

    public function test_user_cannot_update_another_users_note(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->create(['title' => 'Ajena']);

        $this->actingAs($user)->put("/notes/{$note->id}", [
            'title' => 'Intento de cambio',
            'content' => 'Contenido',
        ])->assertForbidden();

        $this->assertDatabaseHas('notes', ['id' => $note->id, 'title' => 'Ajena']);
    }

    public function test_update_requires_a_title(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create();

        $this->actingAs($user)->put("/notes/{$note->id}", [
            'content' => 'Contenido',
        ])->assertSessionHasErrors(['title']);
    }

    public function test_user_can_delete_their_note(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create();

        $this->actingAs($user)->delete("/notes/{$note->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
    }

    public function test_user_cannot_delete_another_users_note(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->create();

        $this->actingAs($user)->delete("/notes/{$note->id}")->assertForbidden();

        $this->assertDatabaseHas('notes', ['id' => $note->id]);
    }

    public function test_note_policy_only_allows_the_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $note = Note::factory()->for($owner)->create();

        $this->assertTrue($owner->can('view', $note));
        $this->assertTrue($owner->can('update', $note));
        $this->assertTrue($owner->can('delete', $note));

        $this->assertFalse($other->can('view', $note));
        $this->assertFalse($other->can('update', $note));
        $this->assertFalse($other->can('delete', $note));
    }
}
