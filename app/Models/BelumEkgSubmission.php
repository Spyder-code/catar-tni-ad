<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BelumEkgSubmission extends Model
{
    protected $table = 'belum_ekg_submissions';

    protected $fillable = [
        'pokok_id',
        'no_online',
        'nama',
        'tem_lahir',
        'tgl_lahir',
        'sudah_ekg',
        'sudah_masuk_pusat',
        'tanggal_ekg_awal',
        'tanggal_ekg_akhir',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_ekg_awal' => 'date',
        'tanggal_ekg_akhir' => 'date',
    ];

    public function pokok()
    {
        return $this->belongsTo(Pokok::class, 'pokok_id');
    }
}
