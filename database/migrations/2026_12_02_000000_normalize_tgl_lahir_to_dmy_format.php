<?php

use App\Support\BirthDate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['calon', 'pokok'] as $table) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'tgl_lahir')) {
                continue;
            }

            DB::table($table)
                ->select(['id', 'tgl_lahir'])
                ->whereNotNull('tgl_lahir')
                ->orderBy('id')
                ->chunkById(500, function ($rows) use ($table) {
                    foreach ($rows as $row) {
                        $formatted = BirthDate::formatOrNull($row->tgl_lahir);
                        if ($formatted !== null && $formatted !== $row->tgl_lahir) {
                            DB::table($table)->where('id', $row->id)->update(['tgl_lahir' => $formatted]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        // Format normalization is non-destructive and does not need rollback.
    }
};
