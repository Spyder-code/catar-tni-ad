<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pendidikan extends Model
{
    use HasFactory;

    public const DIKUM_OPTIONS = [
        'SMP',
        'SMA',
        'SMK',
        'MA',
        'PAKET B',
        'PAKET C',
        'D1',
        'D2',
        'D3',
        'D4',
        'S1',
    ];

    protected $table = 'pendidikan';

    protected $fillable = [
        'calon_id',
        'sd',
        'l_sd',
        'kab_sd',
        'smp',
        'l_smp',
        'kab_smp',
        'sma',
        'dikum',
        'almt_sma',
        'nama_sma',
        'l_sma',
        'kab_sma',
        'jur',
        'jumlah_nuan',
        'rata',
        'ponpes',
        'alamat_ponpes',
        'kabupaten_ponpes',
        'nisnsd',
        'nisnsmp',
        'nisnsma',
    ];

    /**
     * Mengekstrak jenis pendidikan umum (DIKUM) dari field sma pada tabel pendidikan.
     * Mengambil 3 huruf depan atau jenis sekolah (SMA, SMK, PAKET, MAN, MA, dll).
     */
    public static function extractDikum(?string $sma, ?string $fallback = null): string
    {
        $sma = trim((string) $sma);
        if ($sma === '') {
            $fallback = trim((string) $fallback);
            return $fallback !== '' ? strtoupper($fallback) : 'SMA';
        }

        $upper = strtoupper($sma);

        if (str_starts_with($upper, 'SMK') || str_starts_with($upper, 'STM') || str_contains($upper, 'SMK')) {
            return 'SMK';
        }

        if (str_starts_with($upper, 'SMA') || str_contains($upper, 'SMA')) {
            return 'SMA';
        }

        if (str_starts_with($upper, 'PAKET') || str_contains($upper, 'PAKET') || str_contains($upper, 'PKBM')) {
            return 'PAKET';
        }

        if (str_starts_with($upper, 'MAN') || str_contains($upper, 'MAN')) {
            return 'MAN';
        }

        if (str_starts_with($upper, 'MA ') || str_starts_with($upper, 'MAS ') || str_contains($upper, 'MADRASAH ALIYAH')) {
            return 'MA';
        }

        $firstWord = preg_split('~[\s\d/.\-_]+~', $upper, 2)[0] ?? '';
        if (strlen($firstWord) >= 3) {
            return substr($firstWord, 0, 5);
        }

        return substr($upper, 0, 3) ?: ($fallback ? strtoupper(trim($fallback)) : 'SMA');
    }

    public function getDikumAttribute(?string $value = null): string
    {
        $raw = trim((string) ($value ?? ($this->attributes['dikum'] ?? '')));
        if ($raw !== '') {
            return strtoupper($raw);
        }

        return self::extractDikum($this->sma ?? $this->nama_sma);
    }
}
