<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_create_tags(): void
    {
        $this->post('/tags', [
            'name' => 'Urgente',
            'color' => 'blue',
        ])->assertRedirect('/login');
    }

    public function test_user_can_create_a_tag(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tags', [
            'name' => 'Urgente',
            'color' => 'orange',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tags', [
            'name' => 'Urgente',
            'color' => 'orange',
            'user_id' => $user->id,
        ]);
    }

    public function test_tag_name_is_required_and_unique_per_user(): void
    {
        $user = User::factory()->create();
        Tag::factory()->for($user)->create(['name' => 'Urgente']);

        $this->actingAs($user)->post('/tags', [
            'color' => 'blue',
        ])->assertSessionHasErrors(['name']);

        $this->actingAs($user)->post('/tags', [
            'name' => 'Urgente',
            'color' => 'blue',
        ])->assertSessionHasErrors(['name']);

        $other = User::factory()->create();

        $this->actingAs($other)->post('/tags', [
            'name' => 'Urgente',
            'color' => 'blue',
        ])->assertSessionHasNoErrors();
    }

    public function test_index_shows_only_the_users_tags_with_note_counts(): void
    {
        $user = User::factory()->create();

        $urgent = Tag::factory()->for($user)->create(['name' => 'Urgente']);
        Tag::factory()->for($user)->create(['name' => 'Lecturas']);
        Tag::factory()->create(['name' => 'Ajena']);

        Note::factory()->for($user)->hasAttached($urgent)->count(2)->create();

        $this->actingAs($user)->get('/tags')->assertInertia(fn (Assert $page) => $page
            ->component('Tags/Index')
            ->has('tags', 2)
            ->where('tags.0.name', 'Lecturas')
            ->where('tags.0.notes_count', 0)
            ->where('tags.1.name', 'Urgente')
            ->where('tags.1.notes_count', 2)
        );
    }

    public function test_user_cannot_edit_another_users_tag(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->create();

        $this->actingAs($user)->get("/tags/{$tag->id}/edit")->assertForbidden();
    }

    public function test_user_can_update_their_tag(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->for($user)->create(['name' => 'Urgente']);

        $this->actingAs($user)->put("/tags/{$tag->id}", [
            'name' => 'Importante',
            'color' => 'green',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => 'Importante',
            'color' => 'green',
        ]);

        $this->actingAs($user)->put("/tags/{$tag->id}", [
            'name' => 'Importante',
            'color' => 'green',
        ])->assertSessionHasNoErrors();
    }

    public function test_user_cannot_update_or_delete_another_users_tag(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->create(['name' => 'Ajena']);

        $this->actingAs($user)->put("/tags/{$tag->id}", [
            'name' => 'Intento',
            'color' => 'blue',
        ])->assertForbidden();

        $this->actingAs($user)->delete("/tags/{$tag->id}")->assertForbidden();

        $this->assertDatabaseHas('tags', ['id' => $tag->id, 'name' => 'Ajena']);
    }

    public function test_deleting_a_tag_keeps_its_notes(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->for($user)->create();
        $note = Note::factory()->for($user)->hasAttached($tag)->create();

        $this->actingAs($user)->delete("/tags/{$tag->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
        $this->assertDatabaseHas('notes', ['id' => $note->id]);
        $this->assertDatabaseMissing('note_tag', ['tag_id' => $tag->id]);
    }

    public function test_deleting_a_user_deletes_their_tags(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->for($user)->create();

        $user->delete();

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
    }

    public function test_note_can_be_created_with_tags(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->for($user)->create(['name' => 'Proyecto']);

        $this->actingAs($user)->post('/notes', [
            'title' => 'Nota etiquetada',
            'content' => 'Contenido',
            'tags' => [$tag->id],
            'latitude' => 41.3874,
            'longitude' => 2.1686,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('note_tag', ['tag_id' => $tag->id]);
    }

    public function test_user_cannot_assign_a_tag_that_is_not_theirs(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->create();

        $this->actingAs($user)->post('/notes', [
            'title' => 'Nota',
            'content' => 'Contenido',
            'tags' => [$tag->id],
            'latitude' => 41.3874,
            'longitude' => 2.1686,
        ])->assertSessionHasErrors(['tags.0']);
    }

    public function test_notes_can_be_filtered_by_tag(): void
    {
        $user = User::factory()->create();
        $urgent = Tag::factory()->for($user)->create(['name' => 'Urgente']);
        $reading = Tag::factory()->for($user)->create(['name' => 'Lecturas']);

        Note::factory()->for($user)->hasAttached($urgent)->create(['title' => 'Nota urgente']);
        Note::factory()->for($user)->hasAttached($reading)->create(['title' => 'Nota de lectura']);

        $this->actingAs($user)->get("/notes?tag_id={$urgent->id}")->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Index')
            ->has('tags', 2)
            ->where('tagId', $urgent->id)
            ->has('notes', 1)
            ->where('notes.0.title', 'Nota urgente')
        );
    }
}
