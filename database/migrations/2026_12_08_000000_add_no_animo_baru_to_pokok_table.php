<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pokok', 'no_animo_baru')) {
            Schema::table('pokok', function (Blueprint $table) {
                $table->string('no_animo_baru')->nullable()->after('tanggal_validasi');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pokok', 'no_animo_baru')) {
            Schema::table('pokok', function (Blueprint $table) {
                $table->dropColumn('no_animo_baru');
            });
        }
    }
};
