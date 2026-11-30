<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTagRequest;
use App\Http\Requests\UpdateTagRequest;
use App\Models\Tag;
use Inertia\Inertia;

class TagController extends Controller
{
    public function index()
    {
        return Inertia::render('Tags/Index', [
            'tags' => auth()->user()->tags()
                ->withCount('notes')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Tags/Create');
    }

    public function store(StoreTagRequest $request)
    {
        $request->user()->tags()->create($request->validated());

        return redirect()->route('tags.index')->with('success', 'Etiqueta creada correctamente');
    }

    public function edit(Tag $tag)
    {
        $this->authorize('update', $tag);

        return Inertia::render('Tags/Edit', [
            'tag' => $tag,
        ]);
    }

    public function update(UpdateTagRequest $request, Tag $tag)
    {
        $this->authorize('update', $tag);

        $tag->update($request->validated());

        return redirect()->route('tags.index')->with('success', 'Etiqueta actualizada correctamente');
    }

    public function destroy(Tag $tag)
    {
        $this->authorize('delete', $tag);

        $tag->delete();

        return redirect()->route('tags.index')->with('success', 'Etiqueta eliminada. Las notas se han quedado sin esa etiqueta.');
    }
}
