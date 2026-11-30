<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FolderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_create_folders(): void
    {
        $this->post('/folders', [
            'name' => 'Proyectos',
            'color' => 'blue',
        ])->assertRedirect('/login');
    }

    public function test_user_can_create_a_folder(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/folders', [
            'name' => 'Proyectos',
            'color' => 'purple',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('folders', [
            'name' => 'Proyectos',
            'color' => 'purple',
            'user_id' => $user->id,
        ]);
    }

    public function test_folder_name_is_required_and_unique_per_user(): void
    {
        $user = User::factory()->create();
        Folder::factory()->for($user)->create(['name' => 'Proyectos']);

        $this->actingAs($user)->post('/folders', [
            'color' => 'blue',
        ])->assertSessionHasErrors(['name']);

        $this->actingAs($user)->post('/folders', [
            'name' => 'Proyectos',
            'color' => 'blue',
        ])->assertSessionHasErrors(['name']);

        $other = User::factory()->create();

        $this->actingAs($other)->post('/folders', [
            'name' => 'Proyectos',
            'color' => 'blue',
        ])->assertSessionHasNoErrors();
    }

    public function test_index_shows_only_the_users_folders_with_note_counts(): void
    {
        $user = User::factory()->create();

        $projects = Folder::factory()->for($user)->create(['name' => 'Proyectos']);
        Folder::factory()->for($user)->create(['name' => 'Recetas']);
        Folder::factory()->create(['name' => 'Ajena']);

        Note::factory()->for($user)->for($projects)->count(2)->create();

        $this->actingAs($user)->get('/folders')->assertInertia(fn (Assert $page) => $page
            ->component('Folders/Index')
            ->has('folders', 2)
            ->where('folders.0.name', 'Proyectos')
            ->where('folders.0.notes_count', 2)
        );
    }

    public function test_user_cannot_edit_another_users_folder(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->create();

        $this->actingAs($user)->get("/folders/{$folder->id}/edit")->assertForbidden();
    }

    public function test_user_can_update_their_folder(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->for($user)->create(['name' => 'Proyectos']);

        $this->actingAs($user)->put("/folders/{$folder->id}", [
            'name' => 'Trabajo',
            'color' => 'green',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('folders', [
            'id' => $folder->id,
            'name' => 'Trabajo',
            'color' => 'green',
        ]);

        $this->actingAs($user)->put("/folders/{$folder->id}", [
            'name' => 'Trabajo',
            'color' => 'green',
        ])->assertSessionHasNoErrors();
    }

    public function test_user_cannot_update_or_delete_another_users_folder(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->create(['name' => 'Ajena']);

        $this->actingAs($user)->put("/folders/{$folder->id}", [
            'name' => 'Intento',
            'color' => 'blue',
        ])->assertForbidden();

        $this->actingAs($user)->delete("/folders/{$folder->id}")->assertForbidden();

        $this->assertDatabaseHas('folders', ['id' => $folder->id, 'name' => 'Ajena']);
    }

    public function test_deleting_a_folder_keeps_its_notes(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->for($user)->create();
        $note = Note::factory()->for($user)->for($folder)->create();

        $this->actingAs($user)->delete("/folders/{$folder->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('folders', ['id' => $folder->id]);
        $this->assertDatabaseHas('notes', ['id' => $note->id, 'folder_id' => null]);
    }

    public function test_deleting_a_user_deletes_their_folders(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->for($user)->create();

        $user->delete();

        $this->assertDatabaseMissing('folders', ['id' => $folder->id]);
    }

    public function test_note_can_be_created_with_a_folder_id(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->for($user)->create(['name' => 'Proyectos']);

        $this->actingAs($user)->post('/notes', [
            'title' => 'Nota en carpeta',
            'content' => 'Contenido',
            'folder_id' => $folder->id,
            'latitude' => 41.3874,
            'longitude' => 2.1686,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('notes', [
            'title' => 'Nota en carpeta',
            'folder_id' => $folder->id,
            'folder' => 'Proyectos',
        ]);
    }

    public function test_user_cannot_assign_a_folder_that_is_not_theirs(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->create();

        $this->actingAs($user)->post('/notes', [
            'title' => 'Nota',
            'content' => 'Contenido',
            'folder_id' => $folder->id,
            'latitude' => 41.3874,
            'longitude' => 2.1686,
        ])->assertSessionHasErrors(['folder_id']);
    }

    public function test_legacy_folder_string_is_converted_into_a_folder(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/notes', [
            'title' => 'Nota antigua',
            'content' => 'Contenido',
            'folder' => 'Lecturas',
            'latitude' => 41.3874,
            'longitude' => 2.1686,
        ])->assertSessionHasNoErrors();

        $folder = Folder::where('user_id', $user->id)->where('name', 'Lecturas')->firstOrFail();

        $this->assertDatabaseHas('notes', [
            'title' => 'Nota antigua',
            'folder_id' => $folder->id,
            'folder' => 'Lecturas',
        ]);
    }

    public function test_notes_can_be_filtered_by_folder(): void
    {
        $user = User::factory()->create();
        $projects = Folder::factory()->for($user)->create(['name' => 'Proyectos']);
        $recipes = Folder::factory()->for($user)->create(['name' => 'Recetas']);

        Note::factory()->for($user)->for($projects)->create(['title' => 'Nota de proyecto']);
        Note::factory()->for($user)->for($recipes)->create(['title' => 'Nota de receta']);

        $this->actingAs($user)->get("/notes?folder_id={$projects->id}")->assertInertia(fn (Assert $page) => $page
            ->component('Notes/Index')
            ->has('folders', 2)
            ->where('folderId', $projects->id)
            ->has('notes', 1)
            ->where('notes.0.title', 'Nota de proyecto')
        );
    }
}
