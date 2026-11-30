<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the fields the Note model already expects to databases migrated
     * before the original migration was updated.
     */
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            if (! Schema::hasColumn('notes', 'folder')) {
                $table->string('folder')->nullable()->after('content');
            }

            if (! Schema::hasColumn('notes', 'color')) {
                $table->string('color')->nullable()->after('folder');
            }

            if (! Schema::hasColumn('notes', 'is_favorite')) {
                $table->boolean('is_favorite')->default(false)->after('color');
            }
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropColumn(['folder', 'color', 'is_favorite']);
        });
    }
};
