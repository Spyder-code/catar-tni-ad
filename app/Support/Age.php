<?php

namespace App\Support;

use App\Models\Setting;

class Age
{
    /**
     * Hitung selisih tahun/bulan/hari antara tanggal lahir dan tanggal acuan (DIK).
     *
     * Konvensi yang dipakai aplikasi (sama dengan formula umur lama): bila
     * tanggal acuan lebih kecil dari tanggal lahir, hari meminjam 31 hari.
     *
     * @return array{years:int,months:int,days:int}|null
     */
    public static function between(mixed $birthDate, mixed $referenceDate): ?array
    {
        $birth = BirthDate::parse($birthDate);
        $reference = BirthDate::parse($referenceDate);

        if (!$birth || !$reference || $reference->lt($birth)) {
            return null;
        }

        $years = $reference->year - $birth->year;
        $months = $reference->month - $birth->month;
        $days = $reference->day - $birth->day;

        if ($months < 0) {
            $years--;
            $months += 12;
        }

        if ($days < 0) {
            $months--;
            $days += 31;

            if ($months < 0) {
                $months = 11;
                $years--;
            }
        }

        return [
            'years' => $years,
            'months' => $months,
            'days' => $days,
        ];
    }

    public static function label(array $age): string
    {
        return sprintf('%d Tahun, %d Bulan, %d Hari', $age['years'], $age['months'], $age['days']);
    }

    /**
     * Apakah tanggal lahir berada di antara batas TERTUA dan TERMUDA pada setting.
     */
    public static function meetsRequirement(mixed $birthDate, ?Setting $setting): ?bool
    {
        $birth = BirthDate::parse($birthDate);
        if (!$birth || !$setting) {
            return null;
        }

        $tertua = BirthDate::parse($setting->tertua);
        $termuda = BirthDate::parse($setting->termuda);
        if (!$tertua && !$termuda) {
            return null;
        }

        if ($tertua && $birth->lt($tertua)) {
            return false;
        }

        if ($termuda && $birth->gt($termuda)) {
            return false;
        }

        return true;
    }

    public static function requirementLabel(mixed $birthDate, ?Setting $setting): ?string
    {
        $meets = self::meetsRequirement($birthDate, $setting);
        if ($meets === null) {
            return null;
        }

        return $meets ? 'Umur memenuhi persyaratan' : 'Umur tidak memenuhi persyaratan';
    }
}
