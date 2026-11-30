<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\Note;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notes_are_paginated_ten_per_page(): void
    {
        $user = User::factory()->create();
        Note::factory()->for($user)->count(12)->create();
        Note::factory()->create();

        $this->actingAs($user)->get('/notes')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Index')
            ->has('notes', 10)
            ->where('pagination.total', 12)
            ->where('pagination.currentPage', 1)
            ->where('pagination.lastPage', 2)
            ->where('pagination.from', 1)
            ->where('pagination.to', 10)
            ->where('perPage', 10)
        );

        $this->actingAs($user)->get('/notes?page=2')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Index')
            ->has('notes', 2)
            ->where('pagination.currentPage', 2)
            ->where('pagination.from', 11)
            ->where('pagination.to', 12)
        );
    }

    public function test_note_filters_are_preserved_between_pages(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->for($user)->create(['name' => 'Proyectos']);

        Note::factory()->for($user)->for($folder)->count(12)->create();
        Note::factory()->for($user)->create(['title' => 'Nota sin carpeta']);

        $this->actingAs($user)->get("/notes?folder_id={$folder->id}&page=2")->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Index')
            ->has('notes', 2)
            ->where('folderId', $folder->id)
            ->where('filters.folder_id', $folder->id)
            ->where('filters.per_page', 10)
            ->where('pagination.total', 12)
        );
    }

    public function test_per_page_can_be_changed_and_invalid_values_are_ignored(): void
    {
        $user = User::factory()->create();
        Note::factory()->for($user)->count(12)->create();

        $this->actingAs($user)->get('/notes?per_page=5')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Index')
            ->has('notes', 5)
            ->where('perPage', 5)
            ->where('pagination.lastPage', 3)
            ->where('filters.per_page', 5)
        );

        $this->actingAs($user)->get('/notes?per_page=999')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Index')
            ->has('notes', 10)
            ->where('perPage', 10)
        );
    }

    public function test_trash_is_paginated(): void
    {
        $user = User::factory()->create();
        Note::factory()->for($user)->count(11)->create()->each->delete();

        $this->actingAs($user)->get('/notes/trash')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Trash')
            ->has('notes', 10)
            ->where('pagination.total', 11)
            ->where('pagination.lastPage', 2)
        );

        $this->actingAs($user)->get('/notes/trash?page=2')->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Trash')
            ->has('notes', 1)
            ->where('pagination.currentPage', 2)
        );
    }

    public function test_folders_are_paginated(): void
    {
        $user = User::factory()->create();
        Folder::factory()->for($user)->count(12)->create();

        $this->actingAs($user)->get('/folders')->assertInertia(fn (Assert $page) => $page
            ->component('Folders/Index')
            ->has('folders', 10)
            ->where('pagination.total', 12)
            ->where('pagination.lastPage', 2)
        );

        $this->actingAs($user)->get('/folders?page=2')->assertInertia(fn (Assert $page) => $page
            ->component('Folders/Index')
            ->has('folders', 2)
            ->where('pagination.currentPage', 2)
        );
    }

    public function test_tags_are_paginated(): void
    {
        $user = User::factory()->create();
        Tag::factory()->for($user)->count(12)->create();

        $this->actingAs($user)->get('/tags')->assertInertia(fn (Assert $page) => $page
            ->component('Tags/Index')
            ->has('tags', 10)
            ->where('pagination.total', 12)
            ->where('pagination.lastPage', 2)
        );

        $this->actingAs($user)->get('/tags?page=2')->assertInertia(fn (Assert $page) => $page
            ->component('Tags/Index')
            ->has('tags', 2)
            ->where('pagination.currentPage', 2)
        );
    }
}
