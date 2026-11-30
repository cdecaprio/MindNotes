<?php

namespace App\Providers;

use App\Models\Folder;
use App\Models\Note;
use App\Models\Tag;
use App\Policies\FolderPolicy;
use App\Policies\NotePolicy;
use App\Policies\TagPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Gate::policy(Note::class, NotePolicy::class);
        Gate::policy(Folder::class, FolderPolicy::class);
        Gate::policy(Tag::class, TagPolicy::class);
    }
}
