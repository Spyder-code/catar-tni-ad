<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Support\Age;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AgeTest extends TestCase
{
    #[DataProvider('ageCases')]
    public function test_between_uses_31_day_borrow_convention(string $birth, string $reference, int $years, int $months, int $days): void
    {
        $this->assertSame(
            ['years' => $years, 'months' => $months, 'days' => $days],
            Age::between($birth, $reference)
        );
    }

    public static function ageCases(): array
    {
        return [
            'kasus user 29-05-2003 s.d. 06-03-2026' => ['2003-05-29', '2026-03-06', 22, 9, 8],
            'format d-m-Y' => ['29-05-2003', '06-03-2026', 22, 9, 8],
            'format d/m/Y' => ['29/05/2003', '06/03/2026', 22, 9, 8],
            'akhir bulan ke bulan 28 hari' => ['2005-01-31', '2026-03-30', 21, 1, 30],
            'akhir bulan ke awal bulan' => ['2005-01-31', '2026-03-01', 21, 1, 1],
            '31 desember' => ['2004-12-31', '2026-09-01', 21, 8, 1],
            '31 agustus' => ['2005-08-31', '2026-09-01', 21, 0, 1],
            '31 maret ke 30 april' => ['2005-03-31', '2026-04-30', 21, 0, 30],
            '31 maret ke 1 mei' => ['2005-03-31', '2026-05-01', 21, 1, 1],
            '30 juni ke 1 agustus' => ['2005-06-30', '2026-08-01', 21, 1, 2],
            '29 februari ke 28 februari' => ['2004-02-29', '2026-02-28', 21, 11, 30],
            '29 februari ke 1 september' => ['2004-02-29', '2026-09-01', 22, 6, 3],
            '30 januari ke 28 februari' => ['2005-01-30', '2026-02-28', 21, 0, 29],
        ];
    }

    public function test_invalid_or_reversed_dates_return_null(): void
    {
        $this->assertNull(Age::between(null, '2026-03-06'));
        $this->assertNull(Age::between('bukan tanggal', '2026-03-06'));
        $this->assertSame(['years' => 0, 'months' => 0, 'days' => 0], Age::between('2026-03-06', '2026-03-06'));
        $this->assertNull(Age::between('2026-03-06', '2003-05-29'));
    }

    public function test_label_uses_consistent_indonesian_format(): void
    {
        $this->assertSame('19 Tahun, 0 Bulan, 4 Hari', Age::label(['years' => 19, 'months' => 0, 'days' => 4]));
    }

    public function test_requirement_uses_tertua_and_termuda_bounds(): void
    {
        $setting = Setting::make([
            'tertua' => '2004-01-01',
            'termuda' => '2009-01-01',
        ]);

        $this->assertFalse(Age::meetsRequirement('2003-12-31', $setting));
        $this->assertTrue(Age::meetsRequirement('2004-01-01', $setting));
        $this->assertTrue(Age::meetsRequirement('2009-01-01', $setting));
        $this->assertFalse(Age::meetsRequirement('2009-01-02', $setting));
        $this->assertSame('Umur tidak memenuhi persyaratan', Age::requirementLabel('2003-12-31', $setting));
        $this->assertSame('Umur memenuhi persyaratan', Age::requirementLabel('2005-01-01', $setting));
        $this->assertNull(Age::requirementLabel('2005-01-01', null));
    }
}
