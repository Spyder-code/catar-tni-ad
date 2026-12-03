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
    ];

    protected $table = 'pokok';

    public function scopeFiltered($query, array $filters)
    {
        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                foreach (['no_animo', 'no_online', 'nama', 'nik', 'email',
                    'no_telp_wa', 'no_hp_ortu', 'tem_lahir', 'nama_sekolah',
                    'kodim', 'kdpanda'] as $column) {
                    $query->orWhere($column, 'like', '%' . $search . '%');
                }
            });
        }

        if (in_array($filters['jenis'] ?? null, ['CABA', 'CATA'], true)) {
            $prefix = $filters['jenis'] === 'CABA' ? 'BA' : 'TA';
            $query->where('no_animo', 'like', $prefix . '%');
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

        $noAnimo = strtoupper(trim((string) ($this->no_animo ?? '')));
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
