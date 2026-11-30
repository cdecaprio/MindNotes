<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NotesController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->toString();

        $query = auth()->user()->notes()->latest();

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhere('folder', 'like', "%{$search}%");
            });
        }

        return Inertia::render('Notes/Index', [
            'notes' => $query->get(),
            'search' => $search,
        ]);
    }

    public function create()
    {
        return Inertia::render('Notes/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'folder' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:50',
            'is_favorite' => 'nullable|boolean',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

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
        ]);
    }

    public function update(Request $request, Note $note)
    {
        $this->authorize('update', $note);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'folder' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:50',
            'is_favorite' => 'nullable|boolean',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $note->update($validated);

        return redirect()->route('notes.show', $note)->with('success', 'Nota actualizada correctamente');
    }

    public function destroy(Note $note)
    {
        $this->authorize('delete', $note);

        $note->delete();

        return redirect()->route('notes.index')->with('success', 'Nota eliminada correctamente');
    }
}
