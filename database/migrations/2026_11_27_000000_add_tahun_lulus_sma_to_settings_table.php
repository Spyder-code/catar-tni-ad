<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddTahunLulusSmaToSettingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->integer('tahun_lulus_min')->nullable()->default(2017)->after('termuda');
            $table->integer('tahun_lulus_max')->nullable()->default(2030)->after('tahun_lulus_min');
            $table->json('tahun_nilai_lama')->nullable()->after('tahun_lulus_max');
        });

        // Seed initial default values for existing settings row if exists
        DB::table('settings')->update([
            'tahun_lulus_min' => 2017,
            'tahun_lulus_max' => 2030,
            'tahun_nilai_lama' => json_encode(['2017', '2018', '2019']),
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['tahun_lulus_min', 'tahun_lulus_max', 'tahun_nilai_lama']);
        });
    }
}
