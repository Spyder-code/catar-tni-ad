<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('belum_ekg_submissions')) {
            Schema::create('belum_ekg_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pokok_id')->constrained('pokok')->cascadeOnDelete();
                $table->string('no_online')->index();
                $table->string('nama');
                $table->string('tem_lahir')->nullable();
                $table->string('tgl_lahir')->nullable();
                $table->date('tanggal_ekg_awal');
                $table->date('tanggal_ekg_akhir');
                $table->text('keterangan');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('melengkapi_administrasi_submissions')) {
            Schema::create('melengkapi_administrasi_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pokok_id')->constrained('pokok')->cascadeOnDelete();
                $table->string('no_online')->index();
                $table->string('nama');
                $table->string('tem_lahir')->nullable();
                $table->string('tgl_lahir')->nullable();
                $table->date('tanggal_masuk_pusat');
                $table->text('keterangan');
                $table->string('file_kekurangan');
                $table->string('file_kekurangan_original_name')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sudah_ekg_belum_panpus_submissions')) {
            Schema::create('sudah_ekg_belum_panpus_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pokok_id')->constrained('pokok')->cascadeOnDelete();
                $table->string('no_online')->index();
                $table->string('nama');
                $table->string('tem_lahir')->nullable();
                $table->string('tgl_lahir')->nullable();
                $table->date('tanggal_ekg_awal');
                $table->date('tanggal_ekg_pelaksanaan');
                $table->text('keterangan_ekg');
                $table->date('tanggal_masuk_panpus')->nullable();
                $table->text('keterangan_panpus')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sudah_ekg_belum_panpus_submissions');
        Schema::dropIfExists('melengkapi_administrasi_submissions');
        Schema::dropIfExists('belum_ekg_submissions');
    }
};
