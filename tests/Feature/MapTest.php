<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\Note;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MapTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_see_the_map(): void
    {
        $this->get('/notes/map')->assertRedirect('/login');
    }

    public function test_map_screen_only_shows_the_users_notes(): void
    {
        $user = User::factory()->create();

        Note::factory()->for($user)->count(2)->create();
        Note::factory()->create();

        $this->actingAs($user)->get('/notes/map')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Map')
            ->has('notes', 2)
            ->has('folders')
            ->has('tags')
        );
    }

    public function test_trashed_notes_are_not_shown_on_the_map(): void
    {
        $user = User::factory()->create();
        Note::factory()->for($user)->count(2)->create();
        Note::factory()->for($user)->create()->delete();

        $this->actingAs($user)->get('/notes/map')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Map')
            ->has('notes', 2)
        );
    }

    public function test_map_can_be_filtered_by_folder(): void
    {
        $user = User::factory()->create();
        $projects = Folder::factory()->for($user)->create(['name' => 'Proyectos']);
        $recipes = Folder::factory()->for($user)->create(['name' => 'Recetas']);

        Note::factory()->for($user)->for($projects)->create(['title' => 'Nota de proyecto']);
        Note::factory()->for($user)->for($recipes)->create(['title' => 'Nota de receta']);

        $this->actingAs($user)->get("/notes/map?folder_id={$projects->id}")->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Map')
            ->where('folderId', $projects->id)
            ->has('notes', 1)
            ->where('notes.0.title', 'Nota de proyecto')
        );
    }

    public function test_map_can_be_filtered_by_tag(): void
    {
        $user = User::factory()->create();
        $urgent = Tag::factory()->for($user)->create(['name' => 'Urgente']);
        $reading = Tag::factory()->for($user)->create(['name' => 'Lectura']);

        Note::factory()->for($user)->hasAttached($urgent)->create(['title' => 'Nota urgente']);
        Note::factory()->for($user)->hasAttached($reading)->create(['title' => 'Nota de lectura']);

        $this->actingAs($user)->get("/notes/map?tag_id={$urgent->id}")->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Map')
            ->where('tagId', $urgent->id)
            ->has('notes', 1)
            ->where('notes.0.title', 'Nota urgente')
        );
    }

    public function test_map_can_be_filtered_by_favorite(): void
    {
        $user = User::factory()->create();

        Note::factory()->for($user)->create(['title' => 'Favorita', 'is_favorite' => true]);
        Note::factory()->for($user)->create(['title' => 'Normal', 'is_favorite' => false]);

        $this->actingAs($user)->get('/notes/map?favorite=1')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Map')
            ->where('favorite', true)
            ->has('notes', 1)
            ->where('notes.0.title', 'Favorita')
        );
    }
}
