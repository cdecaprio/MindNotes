<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Relaciona las notas con carpetas reales y conserva las carpetas
     * creadas antes de esta migration (que vivian como texto en notes.folder).
     */
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            if (! Schema::hasColumn('notes', 'folder_id')) {
                $table->foreignId('folder_id')
                    ->nullable()
                    ->after('folder')
                    ->constrained('folders')
                    ->nullOnDelete();
            }
        });

        $legacyFolders = DB::table('notes')
            ->select('user_id', 'folder')
            ->whereNotNull('folder')
            ->whereNull('folder_id')
            ->distinct()
            ->get();

        foreach ($legacyFolders as $legacy) {
            $folderId = DB::table('folders')
                ->where('user_id', $legacy->user_id)
                ->where('name', $legacy->folder)
                ->value('id');

            if (! $folderId) {
                $folderId = DB::table('folders')->insertGetId([
                    'user_id' => $legacy->user_id,
                    'name' => $legacy->folder,
                    'color' => 'blue',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('notes')
                ->where('user_id', $legacy->user_id)
                ->where('folder', $legacy->folder)
                ->whereNull('folder_id')
                ->update(['folder_id' => $folderId]);
        }
    }

    public function down(): void
    {
        Schema::withoutForeignKeyConstraints(function () {
            Schema::table('notes', function (Blueprint $table) {
                if (Schema::hasColumn('notes', 'folder_id')) {
                    $table->dropColumn('folder_id');
                }
            });
        });
    }
};
