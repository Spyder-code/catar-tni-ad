<?php

namespace App\Services;

use App\Models\Calon;
use App\Models\Pokok;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class RekapitulasiService
{
    /**
     * Urutan baku wilayah Kodim pada tabel rekapitulasi.
     */
    public const WILAYAH_LIST = [
        'Kodim 0801/Pacitan',
        'Kodim 0802/Ponorogo',
        'Kodim 0803/Madiun',
        'Kodim 0804/Magetan',
        'Kodim 0805/Ngawi',
        'Kodim 0806/Trenggalek',
        'Kodim 0807/Tulungagung',
        'Kodim 0808/Blitar',
        'Kodim 0809/Kediri',
        'Kodim 0810/Nganjuk',
        'Kodim 0811/Tuban',
        'Kodim 0812/Lamongan',
        'Kodim 0813/Bojonegoro',
        'Kodim 0814/Jombang',
        'Kodim 0815/Kota Mojokerto',
        'Kodim 0815/Kabupaten Mojokerto',
        'Kodim 0816/Sidoarjo',
        'Kodim 0817/Gresik',
        'Kodim 0818/Malang-Batu',
        'Kodim 0819/Pasuruan',
        'Kodim 0820/Probolinggo',
        'Kodim 0821/Lumajang',
        'Kodim 0822/Bondowoso',
        'Kodim 0823/Situbondo',
        'Kodim 0824/Jember',
        'Kodim 0825/Banyuwangi',
        'Kodim 0826/Pamekasan',
        'Kodim 0827/Sumenep',
        'Kodim 0828/Sampang',
        'Kodim 0829/Bangkalan',
        'Kodim 0830/Surabaya',
        'Kodim 0833/Kota Malang',
    ];

    /**
     * Pemetaan nama daerah (setelah normalisasi) ke wilayah Kodim.
     */
    private const DAERAH_MAP = [
        'PACITAN' => 'Kodim 0801/Pacitan',
        'PONOROGO' => 'Kodim 0802/Ponorogo',
        'MADIUN' => 'Kodim 0803/Madiun',
        'MAGETAN' => 'Kodim 0804/Magetan',
        'NGAWI' => 'Kodim 0805/Ngawi',
        'TRENGGALEK' => 'Kodim 0806/Trenggalek',
        'TULUNGAGUNG' => 'Kodim 0807/Tulungagung',
        'BLITAR' => 'Kodim 0808/Blitar',
        'KEDIRI' => 'Kodim 0809/Kediri',
        'NGANJUK' => 'Kodim 0810/Nganjuk',
        'TUBAN' => 'Kodim 0811/Tuban',
        'LAMONGAN' => 'Kodim 0812/Lamongan',
        'BOJONEGORO' => 'Kodim 0813/Bojonegoro',
        'JOMBANG' => 'Kodim 0814/Jombang',
        'SIDOARJO' => 'Kodim 0816/Sidoarjo',
        'GRESIK' => 'Kodim 0817/Gresik',
        'BATU' => 'Kodim 0818/Malang-Batu',
        'PASURUAN' => 'Kodim 0819/Pasuruan',
        'PROBOLINGGO' => 'Kodim 0820/Probolinggo',
        'LUMAJANG' => 'Kodim 0821/Lumajang',
        'BONDOWOSO' => 'Kodim 0822/Bondowoso',
        'SITUBONDO' => 'Kodim 0823/Situbondo',
        'JEMBER' => 'Kodim 0824/Jember',
        'BANYUWANGI' => 'Kodim 0825/Banyuwangi',
        'PAMEKASAN' => 'Kodim 0826/Pamekasan',
        'SUMENEP' => 'Kodim 0827/Sumenep',
        'SAMPANG' => 'Kodim 0828/Sampang',
        'BANGKALAN' => 'Kodim 0829/Bangkalan',
        'SURABAYA' => 'Kodim 0830/Surabaya',
    ];

    /**
     * Kumpulkan seluruh data rekapitulasi validasi per wilayah dan total data pokok.
     *
     * @return array{
     *     tanggalLabel: string,
     *     tanggalValidasi: ?string,
     *     tanggalAkhir: ?string,
     *     rows: array<int, array{wilayah: string, caba: int, cata: int}>,
     *     validasiTotals: array{caba: int, cata: int, total: int},
     *     pokokTotals: array{caba: int, cata: int, total: int}
     * }
     */
    public function build(?Carbon $now = null, ?string $tanggalValidasi = null, ?string $tanggalAkhir = null): array
    {
        $counts = [];
        foreach (self::WILAYAH_LIST as $wilayah) {
            $counts[$wilayah] = ['caba' => 0, 'cata' => 0];
        }
        $otherCounts = ['caba' => 0, 'cata' => 0];

        $query = Calon::query()
            ->selectRaw("calon.kab, SUM(CASE WHEN UPPER(COALESCE(calon.no_online, '')) LIKE '%/BA' THEN 1 ELSE 0 END) as caba, SUM(CASE WHEN UPPER(COALESCE(calon.no_online, '')) LIKE '%/TA' THEN 1 ELSE 0 END) as cata")
            ->where(function ($q) {
                $q->where('calon.no_online', 'like', '082.%/BA')
                    ->orWhere('calon.no_online', 'like', '082.%/TA');
            });

        if (!empty($tanggalValidasi) && !empty($tanggalAkhir)) {
            $start = Carbon::parse($tanggalValidasi)->startOfDay();
            $end = Carbon::parse($tanggalAkhir)->endOfDay();
            $query->where(function ($sub) use ($start, $end) {
                $sub->whereBetween('calon.validated_at', [$start, $end])
                    ->orWhere(function ($nested) use ($start, $end) {
                        $nested->whereHas('pokok', function ($p) use ($start, $end) {
                            $p->whereBetween('pokok.validated_at', [$start, $end]);
                        });
                    });
            });
        } elseif (!empty($tanggalValidasi)) {
            $formatted = date('d-m-Y', strtotime($tanggalValidasi));
            $query->where(function ($sub) use ($tanggalValidasi, $formatted) {
                $sub->whereDate('calon.validated_at', $tanggalValidasi)
                    ->orWhere(function ($nested) use ($tanggalValidasi, $formatted) {
                        $nested->whereHas('pokok', function ($p) use ($formatted, $tanggalValidasi) {
                            $p->where('tanggal_validasi', $formatted)
                                ->orWhere('tanggal_validasi', $tanggalValidasi)
                                ->orWhereDate('validated_at', $tanggalValidasi);
                        });
                    });
            });
        }

        $validatedGroups = $query->groupBy('calon.kab')->get();

        foreach ($validatedGroups as $group) {
            $caba = (int) $group->caba;
            $cata = (int) $group->cata;
            $wilayah = $this->resolveWilayah($group->kab);

            if ($wilayah !== null && isset($counts[$wilayah])) {
                $counts[$wilayah]['caba'] += $caba;
                $counts[$wilayah]['cata'] += $cata;
            } else {
                $otherCounts['caba'] += $caba;
                $otherCounts['cata'] += $cata;
            }
        }

        $rows = [];
        foreach (self::WILAYAH_LIST as $wilayah) {
            $rows[] = [
                'wilayah' => $wilayah,
                'caba' => $counts[$wilayah]['caba'],
                'cata' => $counts[$wilayah]['cata'],
            ];
        }

        if ($otherCounts['caba'] > 0 || $otherCounts['cata'] > 0) {
            $rows[] = [
                'wilayah' => 'Lainnya / Luar Wilayah',
                'caba' => $otherCounts['caba'],
                'cata' => $otherCounts['cata'],
            ];
        }

        $totalValidasiCaba = array_sum(array_column($rows, 'caba'));
        $totalValidasiCata = array_sum(array_column($rows, 'cata'));

        $animoExpr = Schema::hasColumn('pokok', 'no_animo_baru')
            ? "COALESCE(NULLIF(pokok.no_animo_baru, ''), pokok.no_animo)"
            : 'pokok.no_animo';

        $pokokSummary = Pokok::query()
            ->leftJoin('calon as rekap_calon', 'rekap_calon.id', '=', 'pokok.id')
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE
                    WHEN UPPER(COALESCE(rekap_calon.no_online, '')) LIKE '%/BA' THEN 1
                    WHEN UPPER(COALESCE(rekap_calon.no_online, '')) LIKE '%/TA' THEN 0
                    WHEN UPPER(COALESCE(pokok.no_online, '')) LIKE '%/BA' THEN 1
                    WHEN UPPER(COALESCE(pokok.no_online, '')) LIKE '%/TA' THEN 0
                    WHEN UPPER(COALESCE({$animoExpr}, '')) LIKE 'BA%' THEN 1
                    WHEN UPPER(COALESCE({$animoExpr}, '')) LIKE 'TA%' THEN 0
                    WHEN UPPER(COALESCE(pokok.jenis_pendaftaran, '')) LIKE '%CABA%' OR UPPER(COALESCE(pokok.jenis_pendaftaran, '')) LIKE '%BINTARA%' THEN 1
                    ELSE 0
                END) as caba,
                SUM(CASE
                    WHEN UPPER(COALESCE(rekap_calon.no_online, '')) LIKE '%/TA' THEN 1
                    WHEN UPPER(COALESCE(rekap_calon.no_online, '')) LIKE '%/BA' THEN 0
                    WHEN UPPER(COALESCE(pokok.no_online, '')) LIKE '%/TA' THEN 1
                    WHEN UPPER(COALESCE(pokok.no_online, '')) LIKE '%/BA' THEN 0
                    WHEN UPPER(COALESCE({$animoExpr}, '')) LIKE 'TA%' THEN 1
                    WHEN UPPER(COALESCE({$animoExpr}, '')) LIKE 'BA%' THEN 0
                    WHEN UPPER(COALESCE(pokok.jenis_pendaftaran, '')) LIKE '%CATA%' OR UPPER(COALESCE(pokok.jenis_pendaftaran, '')) LIKE '%TAMTAMA%' THEN 1
                    ELSE 0
                END) as cata
            ")
            ->first();

        $pokokCaba = (int) ($pokokSummary->caba ?? 0);
        $pokokCata = (int) ($pokokSummary->cata ?? 0);
        $pokokTotal = (int) ($pokokSummary->total ?? 0);

        if (!empty($tanggalValidasi) && !empty($tanggalAkhir) && $tanggalValidasi !== $tanggalAkhir) {
            $startDate = Carbon::parse($tanggalValidasi, 'Asia/Jakarta');
            $endDate = Carbon::parse($tanggalAkhir, 'Asia/Jakarta');
            $tanggalLabel = 'Periode ' . $this->formatIndonesianDate($startDate) . ' s/d ' . $this->formatIndonesianDate($endDate);
        } elseif (!empty($tanggalValidasi)) {
            $filterDate = Carbon::parse($tanggalValidasi, 'Asia/Jakarta');
            $tanggalLabel = $this->formatIndonesianDate($filterDate);
        } else {
            $tanggalLabel = $this->formatIndonesianDate($now);
        }

        return [
            'tanggalLabel' => $tanggalLabel,
            'tanggalValidasi' => $tanggalValidasi,
            'tanggalAkhir' => $tanggalAkhir,
            'rows' => $rows,
            'validasiTotals' => [
                'caba' => $totalValidasiCaba,
                'cata' => $totalValidasiCata,
                'total' => $totalValidasiCaba + $totalValidasiCata,
            ],
            'pokokTotals' => [
                'caba' => $pokokCaba,
                'cata' => $pokokCata,
                'total' => $pokokTotal,
            ],
        ];
    }

    /**
     * Petakan nilai kab/kota calon ke nama wilayah Kodim yang sesuai.
     */
    public function resolveWilayah(?string $kab): ?string
    {
        $normalized = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) $kab)));
        if ($normalized === '' || $normalized === 'LAINYA' || $normalized === 'LAINNYA') {
            return null;
        }

        // Pisahkan Kota vs Kabupaten yang memiliki Kodim berbeda.
        if ($normalized === 'KOTA MOJOKERTO') {
            return 'Kodim 0815/Kota Mojokerto';
        }
        if (in_array($normalized, ['KABUPATEN MOJOKERTO', 'KAB. MOJOKERTO', 'KAB MOJOKERTO', 'MOJOKERTO'], true)) {
            return 'Kodim 0815/Kabupaten Mojokerto';
        }
        if ($normalized === 'KOTA MALANG') {
            return 'Kodim 0833/Kota Malang';
        }
        if (in_array($normalized, ['KABUPATEN MALANG', 'KAB. MALANG', 'KAB MALANG', 'MALANG', 'KOTA BATU', 'KABUPATEN BATU', 'KAB. BATU', 'KAB BATU', 'BATU'], true)) {
            return 'Kodim 0818/Malang-Batu';
        }

        $stripped = preg_replace('/^(?:KABUPATEN|KAB\.?|KOTA)\s+/u', '', $normalized);
        $stripped = trim((string) $stripped);

        return self::DAERAH_MAP[$stripped] ?? null;
    }

    /**
     * Format tanggal ke bahasa Indonesia, contoh: "Sabtu, 28 November 2026".
     */
    public function formatIndonesianDate(?Carbon $date = null): string
    {
        $date = ($date ?? Carbon::now('Asia/Jakarta'))->copy()->setTimezone('Asia/Jakarta');

        $days = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return sprintf(
            '%s, %d %s %s',
            $days[$date->dayOfWeek],
            (int) $date->format('j'),
            $months[(int) $date->format('n')],
            $date->format('Y')
        );
    }
}
