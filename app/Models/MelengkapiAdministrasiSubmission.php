<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MelengkapiAdministrasiSubmission extends Model
{
    protected $table = 'melengkapi_administrasi_submissions';

    protected $fillable = [
        'pokok_id',
        'no_online',
        'nama',
        'tem_lahir',
        'tgl_lahir',
        'sudah_ekg',
        'sudah_masuk_pusat',
        'tanggal_masuk_pusat',
        'keterangan',
        'file_kekurangan',
        'file_kekurangan_original_name',
    ];

    protected $casts = [
        'tanggal_masuk_pusat' => 'date',
    ];

    public function pokok()
    {
        return $this->belongsTo(Pokok::class, 'pokok_id');
    }
}
