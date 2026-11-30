<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_toggle_a_favorite_note(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create(['is_favorite' => false]);

        $this->actingAs($user)->post("/notes/{$note->id}/favorite")->assertSessionHasNoErrors();

        $this->assertDatabaseHas('notes', ['id' => $note->id, 'is_favorite' => true]);

        $this->actingAs($user)->post("/notes/{$note->id}/favorite")->assertSessionHasNoErrors();

        $this->assertDatabaseHas('notes', ['id' => $note->id, 'is_favorite' => false]);
    }

    public function test_user_cannot_toggle_another_users_favorite(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->create(['is_favorite' => false]);

        $this->actingAs($user)->post("/notes/{$note->id}/favorite")->assertForbidden();

        $this->assertDatabaseHas('notes', ['id' => $note->id, 'is_favorite' => false]);
    }

    public function test_favorite_filter_only_returns_favorite_notes(): void
    {
        $user = User::factory()->create();

        Note::factory()->for($user)->create(['title' => 'Favorita', 'is_favorite' => true]);
        Note::factory()->for($user)->create(['title' => 'Normal', 'is_favorite' => false]);

        $this->actingAs($user)->get('/notes?favorite=1')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Index')
            ->where('favorite', true)
            ->has('notes', 1)
            ->where('notes.0.title', 'Favorita')
        );
    }

    public function test_favorite_flag_can_be_set_when_creating_a_note(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/notes', [
            'title' => 'Nota favorita',
            'content' => 'Contenido',
            'is_favorite' => true,
            'latitude' => 41.3874,
            'longitude' => 2.1686,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('notes', ['title' => 'Nota favorita', 'is_favorite' => true]);
    }

    public function test_favorite_action_does_not_affect_trashed_notes(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create(['is_favorite' => false]);
        $note->delete();

        $this->actingAs($user)->post("/notes/{$note->id}/favorite")->assertNotFound();

        $this->assertSoftDeleted('notes', ['id' => $note->id, 'is_favorite' => false]);
    }
}
