<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TrashTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_note_moves_it_to_the_trash(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create();

        $this->actingAs($user)->delete("/notes/{$note->id}")
            ->assertRedirect(route('notes.index'))
            ->assertSessionHas('success', 'Nota movida a la papelera');

        $this->assertSoftDeleted('notes', ['id' => $note->id]);
    }

    public function test_trashed_notes_are_hidden_from_index_and_dashboard(): void
    {
        $user = User::factory()->create();
        Note::factory()->for($user)->create(['title' => 'Eliminada'])->delete();
        Note::factory()->for($user)->create(['title' => 'Activa']);

        $this->actingAs($user)->get('/notes')->assertInertia(fn (Assert $page) => $page
            ->has('notes', 1)
            ->where('notes.0.title', 'Activa')
        );

        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('notesCount', 1)
        );
    }

    public function test_trash_screen_only_shows_the_users_trashed_notes(): void
    {
        $user = User::factory()->create();

        Note::factory()->for($user)->create(['title' => 'Propia eliminada'])->delete();
        Note::factory()->for($user)->create(['title' => 'Activa']);
        Note::factory()->create(['title' => 'Ajena eliminada'])->delete();

        $this->actingAs($user)->get('/notes/trash')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Trash')
            ->has('notes', 1)
            ->where('notes.0.title', 'Propia eliminada')
        );
    }

    public function test_user_can_restore_their_note(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create();
        $note->delete();

        $this->actingAs($user)->post("/notes/{$note->id}/restore")->assertSessionHasNoErrors();

        $this->assertDatabaseHas('notes', ['id' => $note->id, 'deleted_at' => null]);
    }

    public function test_user_cannot_restore_another_users_note(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->create();
        $note->delete();

        $this->actingAs($user)->post("/notes/{$note->id}/restore")->assertForbidden();

        $this->assertSoftDeleted('notes', ['id' => $note->id]);
    }

    public function test_user_can_force_delete_their_note(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create();
        $note->delete();

        $this->actingAs($user)->delete("/notes/{$note->id}/force")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
    }

    public function test_user_cannot_force_delete_another_users_note(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->create();
        $note->delete();

        $this->actingAs($user)->delete("/notes/{$note->id}/force")->assertForbidden();

        $this->assertSoftDeleted('notes', ['id' => $note->id]);
    }
}
