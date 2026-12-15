<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Calon extends Model
{
    use HasFactory;

    protected $table = 'calon';

    protected $fillable = [
        'id',
        'no_online',
        'ktp',
        'no_kk',
        'nama',
        'agama',
        'tem_lahir',
        'tgl_lahir',
        'u_hri',
        'u_bln',
        'u_thn',
        'l_hri',
        'l_bln',
        'l_thn',
        'umr',
        'ket_umr',
        'dik',
        'suku',
        'alamat',
        'rt',
        'rw',
        'no',
        'dsn',
        'ds',
        'kec',
        'kab',
        'telp',
        'daftar_ke',
        'aspek_tl',
        'keahlian',
        'prestasi_provinsi',
        'prestasi_nasional',
        'tb',
        'bb',
        'tindik',
        'tatto',
        'motifasi',
        'hobi',
        'email',
        'pernah_kerja',
        'tempat_kerja',
        'lama_kerja',
        'bpjs',
        'inst',
        'face',
        'tiktok',
        'twiter',
        'validated_by',
        'validated_at',
    ];

    public function pendidikan()
    {
        return $this->hasOne(Pendidikan::class,'calon_id');
    }

    public function wali()
    {
        return $this->hasOne(Wali::class,'calon_id');
    }

    public function t2020()
    {
        return $this->hasOne(T2020::class,'calon_id');
    }

    public function t2019()
    {
        return $this->hasOne(T2019::class,'calon_id');
    }

    public function getDikumAttribute(): string
    {
        $rawDikum = trim((string) ($this->pendidikan?->getRawOriginal('dikum') ?? ''));
        if ($rawDikum !== '') {
            return strtoupper($rawDikum);
        }

        return Pendidikan::extractDikum(
            $this->pendidikan?->sma ?? $this->pendidikan?->nama_sma,
            $this->pokok?->jenis_sekolah
        );
    }

    public function pokok()
    {
        return $this->belongsTo(Pokok::class, 'id', 'id');
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function getNoAnimoAttribute(): ?string
    {
        if ($this->relationLoaded('pokok') && $this->pokok) {
            return $this->pokok->effectiveNoAnimo();
        }
        if ($this->pokok) {
            return $this->pokok->effectiveNoAnimo();
        }
        if (!empty($this->no_online)) {
            $animo = Pokok::where('no_online', $this->no_online)->first()?->effectiveNoAnimo();
            if ($animo) {
                return $animo;
            }
        }
        if (!empty($this->ktp)) {
            $animo = Pokok::where('nik', $this->ktp)->first()?->effectiveNoAnimo();
            if ($animo) {
                return $animo;
            }
        }
        return null;
    }
}
