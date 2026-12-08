<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Model;
use Illuminate\Support\Facades\Schema;

class Pokok extends Model
{
    use HasFactory;

    public const EXCEL_COLUMNS = [
        'no_animo' => 'NO ANIMO', 'no_online' => 'NO VALIDASI',
        'nama' => 'NAMA', 'nik' => 'NIK', 'tem_lahir' => 'TEMPAT LAHIR',
        'tgl_lahir' => 'TANGGAL LAHIR', 'agama' => 'AGAMA', 'suku' => 'SUKU',
        'alamat_c' => 'ALAMAT', 'tb' => 'TINGGI BADAN', 'bb' => 'BERAT BADAN',
        'ortu1' => 'NAMA ORANG TUA', 'kerja' => 'PEKERJAAN ORANG TUA',
        'no_hp_ortu' => 'NO HP ORANG TUA', 'jenis_sekolah' => 'PENDIDIKAN TERAKHIR',
        'nama_sekolah' => 'NAMA SEKOLAH', 'jur' => 'JURUSAN',
        'th_lulus' => 'TAHUN LULUS', 'no_telp_wa' => 'NO TELP / WA',
        'email' => 'EMAIL', 'jenis_pendaftaran' => 'JENIS PENDAFTARAN',
        'jalur_pendaftaran' => 'JALUR PENDAFTARAN', 'kdpanda' => 'PANDA',
        'kodam' => 'KODAM', 'kodim' => 'KODIM', 'koramil' => 'KORAMIL',
        'babinsa' => 'BABINSA', 'status' => 'STATUS',
        'tanggal_validasi' => 'TANGGAL VALIDASI',
        'no_animo_baru' => 'NO ANIMO BARU',
    ];

    protected $table = 'pokok';

    public function scopeFiltered($query, array $filters)
    {
        $hasNewAnimoColumn = Schema::hasColumn('pokok', 'no_animo_baru');
        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $searchColumns = ['no_animo', 'no_online', 'nama', 'nik', 'email',
                'no_telp_wa', 'no_hp_ortu', 'tem_lahir', 'nama_sekolah',
                'kodim', 'kdpanda'];
            if ($hasNewAnimoColumn) {
                $searchColumns[] = 'no_animo_baru';
            }
            $query->where(function ($query) use ($search, $searchColumns) {
                foreach ($searchColumns as $column) {
                    $query->orWhere($column, 'like', '%' . $search . '%');
                }
            });
        }

        if (in_array($filters['jenis'] ?? null, ['CABA', 'CATA'], true)) {
            $wantTA = $filters['jenis'] === 'CATA';
            $hasCalonTable = Schema::hasTable('calon');
            $calonExistsBranches = $hasCalonTable
                ? "
                    WHEN EXISTS (
                        SELECT 1 FROM calon c WHERE c.id = pokok.id AND UPPER(COALESCE(c.no_online, '')) LIKE '%/TA'
                    ) THEN 1
                    WHEN EXISTS (
                        SELECT 1 FROM calon c WHERE c.id = pokok.id AND UPPER(COALESCE(c.no_online, '')) LIKE '%/BA'
                    ) THEN 0
                "
                : '';
            $animoExpr = $hasNewAnimoColumn
                ? "COALESCE(NULLIF(pokok.no_animo_baru, ''), pokok.no_animo)"
                : 'pokok.no_animo';

            $query->whereRaw("
                CASE
                    {$calonExistsBranches}
                    WHEN UPPER(COALESCE(pokok.no_online, '')) LIKE '%/TA' THEN 1
                    WHEN UPPER(COALESCE(pokok.no_online, '')) LIKE '%/BA' THEN 0
                    WHEN UPPER(COALESCE({$animoExpr}, '')) LIKE 'TA%' THEN 1
                    WHEN UPPER(COALESCE({$animoExpr}, '')) LIKE 'BA%' THEN 0
                    WHEN UPPER(COALESCE(pokok.jenis_pendaftaran, '')) LIKE '%CATA%' OR UPPER(COALESCE(pokok.jenis_pendaftaran, '')) LIKE '%TAMTAMA%' THEN 1
                    WHEN UPPER(COALESCE(pokok.jenis_pendaftaran, '')) LIKE '%CABA%' OR UPPER(COALESCE(pokok.jenis_pendaftaran, '')) LIKE '%BINTARA%' THEN 0
                    ELSE NULL
                END = ?
            ", [$wantTA ? 1 : 0]);
        }

        if (($filters['validasi'] ?? null) === 'sudah') {
            $query->where(function ($q) {
                $q->where('no_online', 'like', '082.%/BA')
                    ->orWhere('no_online', 'like', '082.%/TA')
                    ->orWhereNotNull('validated_at')
                    ->orWhere('status', 'like', '%tervalidasi%');
            });
        } elseif (($filters['validasi'] ?? null) === 'belum') {
            $query->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('no_online')
                        ->orWhere(function ($notLike) {
                            $notLike->where('no_online', 'not like', '082.%/BA')
                                ->where('no_online', 'not like', '082.%/TA');
                        });
                })
                ->whereNull('validated_at')
                ->where(function ($sub) {
                    $sub->whereNull('status')
                        ->orWhere('status', 'not like', '%tervalidasi%');
                });
            });
        }

        foreach (['jalur_pendaftaran', 'kdpanda', 'kodim'] as $column) {
            if (!empty($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }

        if (!empty($filters['created_at'])) {
            $query->whereDate('created_at', $filters['created_at']);
        }

        return $query;
    }

    public function calon()
    {
        return $this->hasOne(Calon::class, 'id', 'id');
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /**
     * Determine whether this candidate is already validated with a validation number.
     */
    public function isValidatedWithNumber(): bool
    {
        $calon = null;
        if ($this->relationLoaded('calon')) {
            $calon = $this->calon;
        } elseif (Schema::hasTable('calon')) {
            $calon = $this->calon()->first();
        }

        foreach ([$this->no_online, $calon?->no_online] as $noOnline) {
            $trimmed = trim((string) $noOnline);
            if ($trimmed !== '' && preg_match('~^082\.\d+/(?:BA|TA)$~i', $trimmed)) {
                return true;
            }
        }

        $hasValidationMeta = $this->validated_at !== null
            || $this->validated_by !== null
            || !empty(trim((string) $this->tanggal_validasi))
            || ($calon && ($calon->validated_at !== null || $calon->validated_by !== null));

        if ($hasValidationMeta) {
            foreach ([$this->no_online, $calon?->no_online] as $noOnline) {
                $trimmed = trim((string) $noOnline);
                if ($trimmed !== '' && !in_array(strtoupper($trimmed), ['-', 'BELUM-VALIDASI', 'BELUM VALIDASI'], true)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected $fillable = [
        'no_animo',
        'no_animo_baru',
        'no_online',
        'nama',
        'nik',
        'tem_lahir',
        'tgl_lahir',
        'kdpanda',
        'tb',
        'bb',
        'suku',
        'agama',
        'ortu1',
        'wali1',
        'alamat_c',
        'alamat_o',
        'jenis_sekolah',
        'nama_sekolah',
        'jur',
        'th_lulus',
        'kerja',
        'no_hp_ortu',
        'no_telp_wa',
        'email',
        'jenis_pendaftaran',
        'jalur_pendaftaran',
        'kodam',
        'kodim',
        'koramil',
        'babinsa',
        'status',
        'tanggal_validasi',
        'validated_by',
        'validated_at',
    ];

    /**
     * Ambil nomor animo aktif (utamakan no_animo_baru bila sudah terisi, tanpa menghapus no_animo lama).
     */
    public function effectiveNoAnimo(): ?string
    {
        $newAnimo = trim((string) ($this->no_animo_baru ?? ''));

        return $newAnimo !== '' ? $newAnimo : $this->no_animo;
    }

    /**
     * Tentukan sumber asli pendaftaran calon ('BA' untuk CABA/Bintara atau 'TA' untuk CATA/Tamtama).
     */
    public function resolveSourceType(): string
    {
        $jenis = strtoupper(trim((string) ($this->jenis_pendaftaran ?? '')));
        if (str_contains($jenis, 'CATA') || str_contains($jenis, 'TAMTAMA')) {
            return 'TA';
        }
        if (str_contains($jenis, 'CABA') || str_contains($jenis, 'BINTARA')) {
            return 'BA';
        }

        $noAnimo = strtoupper(trim((string) ($this->effectiveNoAnimo() ?? '')));
        if (str_starts_with($noAnimo, 'TA')) {
            return 'TA';
        }
        if (str_starts_with($noAnimo, 'BA')) {
            return 'BA';
        }

        $noOnline = strtoupper(trim((string) ($this->no_online ?? '')));
        if (str_ends_with($noOnline, '/TA')) {
            return 'TA';
        }

        return 'BA';
    }
}
