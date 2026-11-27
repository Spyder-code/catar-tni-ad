<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'pendaftaran',
        'heading_1',
        'heading_2',
        'content',
        'dik',
        'tertua',
        'termuda',
        'lp_heading',
        'lp_title_santri',
        'lp_title_reguler',
        'lihat_umur',
        'label_ponpes',
        'label_alamat_ponpes',
        'label_kabupaten_ponpes',
        'tahun_lulus_min',
        'tahun_lulus_max',
        'tahun_nilai_lama',
        'batas_waktu_batal_validasi',
    ];

    protected $casts = [
        'tahun_lulus_min' => 'integer',
        'tahun_lulus_max' => 'integer',
        'tahun_nilai_lama' => 'array',
        'batas_waktu_batal_validasi' => 'datetime',
    ];

    public function isBatalValidasiExpired(): bool
    {
        return $this->batas_waktu_batal_validasi && now()->greaterThan($this->batas_waktu_batal_validasi);
    }

    /**
     * Get tahun_nilai_lama as string array with sensible default.
     *
     * @return array
     */
    public function getTahunNilaiLamaListAttribute()
    {
        if (is_array($this->tahun_nilai_lama)) {
            return array_map('strval', $this->tahun_nilai_lama);
        }
        return ['2017', '2018', '2019'];
    }
}
