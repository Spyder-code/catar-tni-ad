<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SudahEkgBelumPanpusSubmission extends Model
{
    protected $table = 'sudah_ekg_belum_panpus_submissions';

    protected $fillable = [
        'pokok_id',
        'no_online',
        'nama',
        'tem_lahir',
        'tgl_lahir',
        'sudah_ekg',
        'sudah_masuk_pusat',
        'tanggal_ekg_awal',
        'tanggal_ekg_pelaksanaan',
        'keterangan_ekg',
        'tanggal_masuk_panpus',
        'keterangan_panpus',
    ];

    protected $casts = [
        'tanggal_ekg_awal' => 'date',
        'tanggal_ekg_pelaksanaan' => 'date',
        'tanggal_masuk_panpus' => 'date',
    ];

    public function pokok()
    {
        return $this->belongsTo(Pokok::class, 'pokok_id');
    }
}
