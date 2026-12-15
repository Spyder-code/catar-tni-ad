<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'belum_ekg_submissions',
            'melengkapi_administrasi_submissions',
            'sudah_ekg_belum_panpus_submissions',
        ] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'sudah_ekg')) {
                    $table->string('sudah_ekg', 20)->nullable()->after('tgl_lahir');
                }
                if (!Schema::hasColumn($tableName, 'sudah_masuk_pusat')) {
                    $table->string('sudah_masuk_pusat', 20)->nullable()->after('sudah_ekg');
                }
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'belum_ekg_submissions',
            'melengkapi_administrasi_submissions',
            'sudah_ekg_belum_panpus_submissions',
        ] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $cols = array_filter(['sudah_ekg', 'sudah_masuk_pusat'], fn ($col) => Schema::hasColumn($tableName, $col));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
