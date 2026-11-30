<?php

namespace App\Http\Controllers;

use App\Http\Concerns\PaginatesListings;
use App\Http\Requests\StoreFolderRequest;
use App\Http\Requests\UpdateFolderRequest;
use App\Models\Folder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FolderController extends Controller
{
    use PaginatesListings;

    public function index(Request $request)
    {
        $listing = $this->paginateListing(
            auth()->user()->folders()->withCount('notes')->orderBy('name'),
            $request,
        );

        return Inertia::render('Folders/Index', [
            'folders' => $listing['items'],
            'pagination' => $listing['pagination'],
            'perPage' => $listing['perPage'],
            'filters' => ['per_page' => $listing['perPage']],
        ]);
    }

    public function create()
    {
        return Inertia::render('Folders/Create');
    }

    public function store(StoreFolderRequest $request)
    {
        $request->user()->folders()->create($request->validated());

        return redirect()->route('folders.index')->with('success', 'Carpeta creada correctamente');
    }

    public function edit(Folder $folder)
    {
        $this->authorize('update', $folder);

        return Inertia::render('Folders/Edit', [
            'folder' => $folder,
        ]);
    }

    public function update(UpdateFolderRequest $request, Folder $folder)
    {
        $this->authorize('update', $folder);

        $folder->update($request->validated());

        return redirect()->route('folders.index')->with('success', 'Carpeta actualizada correctamente');
    }

    public function destroy(Folder $folder)
    {
        $this->authorize('delete', $folder);

        $folder->delete();

        return redirect()->route('folders.index')->with('success', 'Carpeta eliminada. Las notas se han quedado sin carpeta.');
    }
}
