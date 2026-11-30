<?php

namespace App\Http\Controllers;

use App\Http\Concerns\PaginatesListings;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class NotesController extends Controller
{
    use PaginatesListings;

    public function index(Request $request)
    {
        $user = $request->user();
        $filters = $this->filtersFromRequest($request);

        $query = $user->notes()->with('tags')->latest();
        $this->applyFilters($query, $filters);

        $listing = $this->paginateListing($query, $request);

        return Inertia::render('Notes/Index', [
            'notes' => $listing['items'],
            'pagination' => $listing['pagination'],
            'perPage' => $listing['perPage'],
            'filters' => $this->filtersForLinks($filters, $listing['perPage']),
            'search' => $filters['search'],
            'folderId' => $filters['folder_id'],
            'tagId' => $filters['tag_id'],
            'favorite' => $filters['favorite'],
            'folders' => $user->folders()->orderBy('name')->get(['id', 'name', 'color']),
            'tags' => $user->tags()->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function map(Request $request)
    {
        $user = $request->user();
        $filters = $this->filtersFromRequest($request);

        $query = $user->notes()->with('tags')->latest();
        $this->applyFilters($query, $filters);

        return Inertia::render('Notes/Map', [
            'notes' => $query->get(),
            'folderId' => $filters['folder_id'],
            'tagId' => $filters['tag_id'],
            'favorite' => $filters['favorite'],
            'folders' => $user->folders()->orderBy('name')->get(['id', 'name', 'color']),
            'tags' => $user->tags()->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Notes/Create', [
            'folders' => auth()->user()->folders()->orderBy('name')->get(['id', 'name', 'color']),
            'tags' => auth()->user()->tags()->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->validationRules($request));

        $tags = $validated['tags'] ?? [];
        unset($validated['tags']);

        $folder = $this->resolveFolder($request, $request->user());

        $validated['folder_id'] = $folder?->id;
        $validated['folder'] = $folder?->name;

        $note = $request->user()->notes()->create($validated);
        $note->tags()->sync($tags);

        return redirect()->route('notes.index')->with('success', 'Nota creada correctamente');
    }

    public function show(Note $note)
    {
        $this->authorize('view', $note);

        $note->load('tags');

        return Inertia::render('Notes/Show', [
            'note' => $note,
        ]);
    }

    public function edit(Note $note)
    {
        $this->authorize('update', $note);

        $note->load('tags');

        return Inertia::render('Notes/Edit', [
            'note' => $note,
            'folders' => auth()->user()->folders()->orderBy('name')->get(['id', 'name', 'color']),
            'tags' => auth()->user()->tags()->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function update(Request $request, Note $note)
    {
        $this->authorize('update', $note);

        $validated = $request->validate($this->validationRules($request));

        if ($request->exists('folder_id') || $request->exists('folder')) {
            $folder = $this->resolveFolder($request, $request->user());

            $validated['folder_id'] = $folder?->id;
            $validated['folder'] = $folder?->name;
        }

        if ($request->exists('tags')) {
            $note->tags()->sync($validated['tags'] ?? []);
        }

        unset($validated['tags']);

        $note->update($validated);

        return redirect()->route('notes.show', $note)->with('success', 'Nota actualizada correctamente');
    }

    public function destroy(Note $note)
    {
        $this->authorize('delete', $note);

        $note->delete();

        return redirect()->route('notes.index')->with('success', 'Nota movida a la papelera');
    }

    public function toggleFavorite(string $note)
    {
        $note = Note::findOrFail($note);

        $this->authorize('update', $note);

        $note->update(['is_favorite' => ! $note->is_favorite]);

        return redirect()->back()->with(
            'success',
            $note->is_favorite ? 'Nota marcada como favorita' : 'Nota eliminada de favoritos'
        );
    }

    public function trash(Request $request)
    {
        $listing = $this->paginateListing(
            auth()->user()->notes()->onlyTrashed()->with('tags')->latest(),
            $request,
        );

        return Inertia::render('Notes/Trash', [
            'notes' => $listing['items'],
            'pagination' => $listing['pagination'],
            'perPage' => $listing['perPage'],
            'filters' => ['per_page' => $listing['perPage']],
        ]);
    }

    public function restore(string $note)
    {
        $note = Note::withTrashed()->findOrFail($note);

        $this->authorize('restore', $note);

        $note->restore();

        return redirect()->route('notes.trash')->with('success', 'Nota restaurada correctamente');
    }

    public function forceDelete(string $note)
    {
        $note = Note::withTrashed()->findOrFail($note);

        $this->authorize('forceDelete', $note);

        $note->forceDelete();

        return redirect()->route('notes.trash')->with('success', 'Nota eliminada definitivamente');
    }

    /**
     * @return array{search: string, folder_id: int|null, tag_id: int|null, favorite: bool}
     */
    private function filtersFromRequest(Request $request): array
    {
        return [
            'search' => $request->string('search')->trim()->toString(),
            'folder_id' => $request->integer('folder_id') ?: null,
            'tag_id' => $request->integer('tag_id') ?: null,
            'favorite' => $request->boolean('favorite'),
        ];
    }

    /**
     * @param  array{search: string, folder_id: int|null, tag_id: int|null, favorite: bool}  $filters
     * @return array<string, mixed>
     */
    private function filtersForLinks(array $filters, int $perPage): array
    {
        return [
            'search' => $filters['search'] !== '' ? $filters['search'] : null,
            'folder_id' => $filters['folder_id'],
            'tag_id' => $filters['tag_id'],
            'favorite' => $filters['favorite'] ? 1 : null,
            'per_page' => $perPage,
        ];
    }

    /**
     * @param  Builder|HasMany<Note>  $query
     * @param  array{search: string, folder_id: int|null, tag_id: int|null, favorite: bool}  $filters
     */
    private function applyFilters(Builder|HasMany $query, array $filters): void
    {
        if ($filters['search'] !== '') {
            $search = $filters['search'];

            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhere('folder', 'like', "%{$search}%");
            });
        }

        if ($filters['folder_id']) {
            $query->where('folder_id', $filters['folder_id']);
        }

        if ($filters['tag_id']) {
            $query->whereHas('tags', fn ($query) => $query->where('tags.id', $filters['tag_id']));
        }

        if ($filters['favorite']) {
            $query->where('is_favorite', true);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validationRules(Request $request): array
    {
        return [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'folder' => 'nullable|string|max:255',
            'folder_id' => [
                'nullable',
                Rule::exists('folders', 'id')->where('user_id', $request->user()->id),
            ],
            'tags' => 'nullable|array',
            'tags.*' => [
                Rule::exists('tags', 'id')->where('user_id', $request->user()->id),
            ],
            'color' => 'nullable|string|max:50',
            'is_favorite' => 'nullable|boolean',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ];
    }

    /**
     * Resuelve la carpeta indicada por el usuario. Si llega el campo antiguo
     * `folder` como texto, la crea para no perder las notas ya migradas.
     */
    private function resolveFolder(Request $request, User $user): ?Folder
    {
        if ($request->filled('folder_id')) {
            return Folder::where('id', $request->input('folder_id'))
                ->where('user_id', $user->id)
                ->firstOrFail();
        }

        if ($request->filled('folder')) {
            $name = $request->string('folder')->trim()->toString();

            if ($name === '') {
                return null;
            }

            return $user->folders()->firstOrCreate(['name' => $name], ['color' => 'blue']);
        }

        return null;
    }
}
