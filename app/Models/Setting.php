<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    public const STATUS_BUKA_SEMUA = 'buka_semua';
    public const STATUS_TUTUP_SEMUA = 'tutup_semua';
    public const STATUS_CABA_TUTUP_TOTAL = 'caba_tutup_total';
    public const STATUS_CABA_TUTUP_TERKECUALI = 'caba_tutup_terkecuali';
    public const STATUS_CATA_TUTUP_TOTAL = 'cata_tutup_total';
    public const STATUS_CATA_TUTUP_TERKECUALI = 'cata_tutup_terkecuali';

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
        'status_pendaftaran',
    ];

    protected $casts = [
        'tahun_lulus_min' => 'integer',
        'tahun_lulus_max' => 'integer',
        'tahun_nilai_lama' => 'array',
        'batas_waktu_batal_validasi' => 'datetime',
    ];

    public static function statusPendaftaranOptions(): array
    {
        return [
            self::STATUS_BUKA_SEMUA => [
                'label' => 'Buka semua pendaftaran',
                'description' => 'Semua sumber (CABA & CATA) dapat divalidasi dengan format nomor sesuai sumber masing-masing.',
            ],
            self::STATUS_TUTUP_SEMUA => [
                'label' => 'Tutup pendaftaran',
                'description' => 'Semuanya tidak bisa validasi calon, tetapi admin masih dapat mengedit data calon.',
            ],
            self::STATUS_CABA_TUTUP_TOTAL => [
                'label' => 'Pendaftaran CABA ditutup total',
                'description' => 'Hanya sumber CABA tidak bisa validasi calon (tetap dapat diedit). Sumber CATA tetap bisa divalidasi.',
            ],
            self::STATUS_CABA_TUTUP_TERKECUALI => [
                'label' => 'Pendaftaran CABA ditutup terkecuali',
                'description' => 'Semua bisa validasi namun nomor validasi, sumber, dan perhitungan rekapitulasi ikut format CATA (/TA) walaupun pendaftar CABA.',
            ],
            self::STATUS_CATA_TUTUP_TOTAL => [
                'label' => 'Pendaftaran CATA ditutup total',
                'description' => 'Hanya sumber CATA tidak bisa validasi calon (tetap dapat diedit). Sumber CABA tetap bisa divalidasi.',
            ],
            self::STATUS_CATA_TUTUP_TERKECUALI => [
                'label' => 'Pendaftaran CATA ditutup terkecuali',
                'description' => 'Semua bisa validasi namun nomor validasi, sumber, dan perhitungan rekapitulasi ikut format CABA (/BA) walaupun pendaftar CATA.',
            ],
        ];
    }

    public function getStatusPendaftaranMode(): string
    {
        return $this->status_pendaftaran ?: self::STATUS_BUKA_SEMUA;
    }

    public function canValidateSource(string $sourceType): bool
    {
        $source = strtoupper($sourceType);
        return match ($this->getStatusPendaftaranMode()) {
            self::STATUS_TUTUP_SEMUA => false,
            self::STATUS_CABA_TUTUP_TOTAL => $source !== 'BA',
            self::STATUS_CATA_TUTUP_TOTAL => $source !== 'TA',
            default => true,
        };
    }

    public function resolveTargetValidationType(string $sourceType): string
    {
        $source = strtoupper($sourceType) === 'TA' ? 'TA' : 'BA';
        return match ($this->getStatusPendaftaranMode()) {
            self::STATUS_CABA_TUTUP_TERKECUALI => 'TA',
            self::STATUS_CATA_TUTUP_TERKECUALI => 'BA',
            default => $source,
        };
    }

    public function validationBlockedMessage(string $sourceType): string
    {
        return match ($this->getStatusPendaftaranMode()) {
            self::STATUS_TUTUP_SEMUA => 'Pendaftaran ditutup. Semua calon tidak dapat divalidasi, Anda masih dapat mengedit data calon.',
            self::STATUS_CABA_TUTUP_TOTAL => 'Pendaftaran CABA ditutup total. Calon sumber CABA tidak dapat divalidasi.',
            self::STATUS_CATA_TUTUP_TOTAL => 'Pendaftaran CATA ditutup total. Calon sumber CATA tidak dapat divalidasi.',
            default => 'Validasi calon saat ini tidak diizinkan oleh pengaturan pendaftaran.',
        };
    }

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
