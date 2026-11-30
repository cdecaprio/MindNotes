<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class NotesController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $search = $request->string('search')->trim()->toString();
        $folderId = $request->integer('folder_id') ?: null;

        $query = $user->notes()->latest();

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhere('folder', 'like', "%{$search}%");
            });
        }

        if ($folderId) {
            $query->where('folder_id', $folderId);
        }

        return Inertia::render('Notes/Index', [
            'notes' => $query->get(),
            'search' => $search,
            'folderId' => $folderId,
            'folders' => $user->folders()->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Notes/Create', [
            'folders' => auth()->user()->folders()->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->validationRules($request));

        $folder = $this->resolveFolder($request, $request->user());

        $validated['folder_id'] = $folder?->id;
        $validated['folder'] = $folder?->name;

        $request->user()->notes()->create($validated);

        return redirect()->route('notes.index')->with('success', 'Nota creada correctamente');
    }

    public function show(Note $note)
    {
        $this->authorize('view', $note);

        return Inertia::render('Notes/Show', [
            'note' => $note,
        ]);
    }

    public function edit(Note $note)
    {
        $this->authorize('update', $note);

        return Inertia::render('Notes/Edit', [
            'note' => $note,
            'folders' => auth()->user()->folders()->orderBy('name')->get(['id', 'name', 'color']),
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

        $note->update($validated);

        return redirect()->route('notes.show', $note)->with('success', 'Nota actualizada correctamente');
    }

    public function destroy(Note $note)
    {
        $this->authorize('delete', $note);

        $note->delete();

        return redirect()->route('notes.index')->with('success', 'Nota eliminada correctamente');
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
