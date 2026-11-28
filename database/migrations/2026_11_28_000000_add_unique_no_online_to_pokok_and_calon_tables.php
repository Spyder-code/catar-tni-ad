<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->deduplicateNoOnline('pokok');
        $this->deduplicateNoOnline('calon');

        Schema::table('pokok', function (Blueprint $table) {
            $table->unique('no_online');
        });

        Schema::table('calon', function (Blueprint $table) {
            $table->unique('no_online');
        });
    }

    public function down(): void
    {
        Schema::table('pokok', function (Blueprint $table) {
            $table->dropUnique(['no_online']);
        });

        Schema::table('calon', function (Blueprint $table) {
            $table->dropUnique(['no_online']);
        });
    }

    /**
     * Normalize blank strings to NULL and clear duplicate no_online values
     * (keeping the lowest id) before applying the UNIQUE index.
     */
    private function deduplicateNoOnline(string $table): void
    {
        DB::table($table)
            ->whereRaw("TRIM(COALESCE(no_online, '')) = ''")
            ->update(['no_online' => null]);

        $duplicates = DB::table($table)
            ->select('no_online', DB::raw('MIN(id) as keep_id'))
            ->whereNotNull('no_online')
            ->groupBy('no_online')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            DB::table($table)
                ->where('no_online', $duplicate->no_online)
                ->where('id', '!=', $duplicate->keep_id)
                ->update(['no_online' => null]);
        }
    }
};
