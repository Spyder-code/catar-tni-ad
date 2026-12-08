<?php

namespace Tests\Feature;

use App\Models\Calon;
use App\Models\Pokok;
use App\Models\User;
use App\Services\RekapitulasiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RekapitulasiTest extends TestCase
{
    private int $userCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        require_once database_path('migrations/2014_10_12_000000_create_users_table.php');
        require_once database_path('migrations/2020_06_10_171053_create_pokoks_table.php');
        require_once database_path('migrations/2021_06_04_145948_create_calons_table.php');

        (new \CreateUsersTable)->up();
        (new \CreatePokoksTable)->up();
        (require database_path('migrations/2026_11_14_000001_add_admin_roles_to_users.php'))->up();
        (new \CreateCalonsTable)->up();
        (require database_path('migrations/2026_11_15_000002_make_calon_validation_number_nullable.php'))->up();
        (require database_path('migrations/2026_11_27_140000_add_validation_tracking_to_calon_and_pokok_tables.php'))->up();
    }

    private function makeUser(array $attributes = []): User
    {
        $this->userCounter++;

        return User::factory()->create(array_merge([
            'username' => 'rekap_user_' . $this->userCounter . '_' . uniqid(),
            'email' => 'rekap_user_' . $this->userCounter . '_' . uniqid() . '@example.com',
        ], $attributes));
    }

    public function test_guest_is_redirected_and_admin_and_superadmin_can_access_rekapitulasi(): void
    {
        $this->get(route('rekapitulasi'))->assertRedirect();

        $otherUser = $this->makeUser(['role' => 'petugas']);
        $this->actingAs($otherUser)->get(route('rekapitulasi'))->assertForbidden();

        $admin = $this->makeUser(['role' => 'admin', 'kodim' => 'KODIM 0814/JOMBANG']);
        $adminResponse = $this->actingAs($admin)->get(route('rekapitulasi'));
        $adminResponse->assertOk();
        $adminResponse->assertSee('REKAPITULASI ANIMO VALIDASI / DAFTAR ULANG');
        $adminResponse->assertSee(route('rekapitulasi'), false);

        $superadmin = $this->makeUser(['role' => 'superadmin']);
        $superResponse = $this->actingAs($superadmin)->get(route('rekapitulasi'));
        $superResponse->assertOk();
        $superResponse->assertSee('REKAPITULASI ANIMO VALIDASI / DAFTAR ULANG');
    }

    public function test_rekapitulasi_groups_validated_calon_by_kab_in_exact_order_and_computes_pokok_totals(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 10, 0, 0, 'Asia/Jakarta'));

        try {
            $admin = $this->makeUser(['role' => 'admin', 'kodim' => 'KODIM 0815/MOJOKERTO']);

            // Validated CABA & CATA across various kab formats
            $validatedCases = [
                ['id' => 1, 'animo' => 'BA-001', 'online' => '082.00001/BA', 'kab' => 'Kota Mojokerto'],
                ['id' => 2, 'animo' => 'BA-002', 'online' => '082.00002/BA', 'kab' => 'Kabupaten Mojokerto'],
                ['id' => 3, 'animo' => 'TA-003', 'online' => '082.00003/TA', 'kab' => 'Kab. Mojokerto'],
                ['id' => 4, 'animo' => 'BA-004', 'online' => '082.00004/BA', 'kab' => 'Kota Malang'],
                ['id' => 5, 'animo' => 'TA-005', 'online' => '082.00005/TA', 'kab' => 'Kabupaten Malang'],
                ['id' => 6, 'animo' => 'TA-006', 'online' => '082.00006/TA', 'kab' => 'Kota Batu'],
                ['id' => 7, 'animo' => 'BA-007', 'online' => '082.00007/BA', 'kab' => 'Kabupaten Kediri'],
                ['id' => 8, 'animo' => 'TA-008', 'online' => '082.00008/TA', 'kab' => 'Kota Kediri'],
                ['id' => 9, 'animo' => 'BA-009', 'online' => '082.00009/BA', 'kab' => 'Kab. Jombang'],
            ];

            foreach ($validatedCases as $row) {
                Pokok::create([
                    'id' => $row['id'],
                    'no_animo' => $row['animo'],
                    'no_online' => $row['online'],
                    'nama' => 'Calon ' . $row['id'],
                ]);
                Calon::create([
                    'id' => $row['id'],
                    'no_online' => $row['online'],
                    'nama' => 'Calon ' . $row['id'],
                    'kab' => $row['kab'],
                ]);
            }

            // Unvalidated calon: must NOT be counted in validated table, MUST be counted in Data Pokok summary
            Pokok::create([
                'id' => 10,
                'no_animo' => 'BA-010',
                'no_online' => null,
                'nama' => 'Belum Validasi BA',
            ]);
            Calon::create([
                'id' => 10,
                'no_online' => null,
                'nama' => 'Belum Validasi BA',
                'kab' => 'Kota Surabaya',
            ]);

            // Pokok without calon record: counted in Data Pokok summary (TA)
            Pokok::create([
                'id' => 11,
                'no_animo' => 'TA-011',
                'no_online' => null,
                'nama' => 'Pokok Saja TA',
            ]);

            $response = $this->actingAs($admin)->get(route('rekapitulasi'));
            $response->assertOk();
            $response->assertSee('Sabtu, 28 November 2026');

            $rows = $response->viewData('rows');
            $this->assertCount(32, $rows);
            $this->assertSame(RekapitulasiService::WILAYAH_LIST, array_column($rows, 'wilayah'));

            $byWilayah = collect($rows)->keyBy('wilayah');
            $this->assertSame(['wilayah' => 'Kodim 0815/Kota Mojokerto', 'caba' => 1, 'cata' => 0], $byWilayah['Kodim 0815/Kota Mojokerto']);
            $this->assertSame(['wilayah' => 'Kodim 0815/Kabupaten Mojokerto', 'caba' => 1, 'cata' => 1], $byWilayah['Kodim 0815/Kabupaten Mojokerto']);
            $this->assertSame(['wilayah' => 'Kodim 0833/Kota Malang', 'caba' => 1, 'cata' => 0], $byWilayah['Kodim 0833/Kota Malang']);
            $this->assertSame(['wilayah' => 'Kodim 0818/Malang-Batu', 'caba' => 0, 'cata' => 2], $byWilayah['Kodim 0818/Malang-Batu']);
            $this->assertSame(['wilayah' => 'Kodim 0809/Kediri', 'caba' => 1, 'cata' => 1], $byWilayah['Kodim 0809/Kediri']);
            $this->assertSame(['wilayah' => 'Kodim 0814/Jombang', 'caba' => 1, 'cata' => 0], $byWilayah['Kodim 0814/Jombang']);
            $this->assertSame(['wilayah' => 'Kodim 0830/Surabaya', 'caba' => 0, 'cata' => 0], $byWilayah['Kodim 0830/Surabaya']);

            $this->assertSame(['caba' => 5, 'cata' => 4, 'total' => 9], $response->viewData('validasiTotals'));
            $this->assertSame(['caba' => 6, 'cata' => 5, 'total' => 11], $response->viewData('pokokTotals'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_rekapitulasi_filter_tanggal_validasi_dan_export_excel(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);

        // Calon 1: Validated on 2026-11-20
        Pokok::create([
            'id' => 101,
            'no_animo' => 'BA-101',
            'no_online' => '082.00101/BA',
            'nama' => 'Calon 101',
            'tanggal_validasi' => '20-11-2026',
            'validated_at' => '2026-11-20 09:00:00',
        ]);
        Calon::create([
            'id' => 101,
            'no_online' => '082.00101/BA',
            'nama' => 'Calon 101',
            'kab' => 'Kabupaten Mojokerto',
            'validated_at' => '2026-11-20 09:00:00',
        ]);

        // Calon 2: Validated on 2026-11-25
        Pokok::create([
            'id' => 102,
            'no_animo' => 'TA-102',
            'no_online' => '082.00102/TA',
            'nama' => 'Calon 102',
            'tanggal_validasi' => '25-11-2026',
            'validated_at' => '2026-11-25 10:00:00',
        ]);
        Calon::create([
            'id' => 102,
            'no_online' => '082.00102/TA',
            'nama' => 'Calon 102',
            'kab' => 'Kabupaten Mojokerto',
            'validated_at' => '2026-11-25 10:00:00',
        ]);

        // Calon 3: Validated on 2026-11-28
        Pokok::create([
            'id' => 103,
            'no_animo' => 'BA-103',
            'no_online' => '082.00103/BA',
            'nama' => 'Calon 103',
            'tanggal_validasi' => '28-11-2026',
            'validated_at' => '2026-11-28 11:00:00',
        ]);
        Calon::create([
            'id' => 103,
            'no_online' => '082.00103/BA',
            'nama' => 'Calon 103',
            'kab' => 'Kab. Jombang',
            'validated_at' => '2026-11-28 11:00:00',
        ]);

        // 1. Without date filter: all 3 validated candidates counted
        $resAll = $this->actingAs($admin)->get(route('rekapitulasi'));
        $resAll->assertOk();
        $this->assertSame(3, $resAll->viewData('validasiTotals')['total']);
        $this->assertSame(2, $resAll->viewData('validasiTotals')['caba']);
        $this->assertSame(1, $resAll->viewData('validasiTotals')['cata']);

        // 2. Filter exact date: 2026-11-25
        $resDate = $this->actingAs($admin)->get(route('rekapitulasi', ['tanggal_validasi' => '2026-11-25']));
        $resDate->assertOk();
        $this->assertSame(1, $resDate->viewData('validasiTotals')['total']);
        $this->assertSame(0, $resDate->viewData('validasiTotals')['caba']);
        $this->assertSame(1, $resDate->viewData('validasiTotals')['cata']);
        $byWilayahDate = collect($resDate->viewData('rows'))->keyBy('wilayah');
        $this->assertSame(1, $byWilayahDate['Kodim 0815/Kabupaten Mojokerto']['cata']);
        $this->assertSame(0, $byWilayahDate['Kodim 0814/Jombang']['caba']);

        // 3. Filter date range: 2026-11-21 s/d 2026-11-28
        $resRange = $this->actingAs($admin)->get(route('rekapitulasi', [
            'tanggal_validasi' => '2026-11-21',
            'tanggal_akhir' => '2026-11-28',
        ]));
        $resRange->assertOk();
        $this->assertSame(2, $resRange->viewData('validasiTotals')['total']);
        $this->assertSame(1, $resRange->viewData('validasiTotals')['caba']);
        $this->assertSame(1, $resRange->viewData('validasiTotals')['cata']);

        // 4. Test Export Excel view directly
        $service = app(RekapitulasiService::class);
        $dataExport = $service->build(tanggalValidasi: '2026-11-25');
        $export = new \App\Exports\RekapitulasiExport($dataExport);
        $html = $export->view()->render();

        $this->assertStringContainsString('REKAPITULASI ANIMO VALIDASI / DAFTAR ULANG', $html);
        $this->assertStringContainsString('Kodim 0815/Kabupaten Mojokerto', $html);
        $this->assertStringContainsString('SELURUH DATA POKOK (TERVALIDASI &amp; BELUM TERVALIDASI)', $html);

        // 5. Test Export Excel HTTP endpoint
        $exportResponse = $this->actingAs($admin)->get(route('rekapitulasi.export', ['tanggal_validasi' => '2026-11-25']));
        $exportResponse->assertOk();
        $this->assertTrue(
            str_contains($exportResponse->headers->get('content-disposition', ''), 'rekapitulasi_validasi')
        );
    }

    public function test_rekapitulasi_follows_no_validasi_when_caba_converted_to_cata_and_cata_to_caba(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);

        // 1. Pendaftar CABA divalidasi menjadi nomor CATA (/TA) -> dihitung sebagai CATA
        Pokok::create([
            'id' => 201,
            'no_animo' => 'BA-201',
            'jenis_pendaftaran' => 'CABA PK PRIA',
            'no_online' => '082.00201/TA',
            'nama' => 'CABA Jadi CATA',
        ]);
        Calon::create([
            'id' => 201,
            'no_online' => '082.00201/TA',
            'nama' => 'CABA Jadi CATA',
            'kab' => 'Kab. Jombang',
        ]);

        // 2. Pendaftar CATA divalidasi menjadi nomor CABA (/BA) -> dihitung sebagai CABA
        Pokok::create([
            'id' => 202,
            'no_animo' => 'TA-202',
            'jenis_pendaftaran' => 'CATA PK PRIA',
            'no_online' => '082.00202/BA',
            'nama' => 'CATA Jadi CABA',
        ]);
        Calon::create([
            'id' => 202,
            'no_online' => '082.00202/BA',
            'nama' => 'CATA Jadi CABA',
            'kab' => 'Kota Surabaya',
        ]);

        // 3. Belum divalidasi: tetap mengikuti no_animo / jenis_pendaftaran di pokokTotals
        Pokok::create([
            'id' => 203,
            'no_animo' => 'BA-203',
            'jenis_pendaftaran' => 'CABA PK PRIA',
            'no_online' => null,
            'nama' => 'Belum Validasi CABA',
        ]);
        Pokok::create([
            'id' => 204,
            'no_animo' => 'TA-204',
            'jenis_pendaftaran' => 'CATA PK PRIA',
            'no_online' => null,
            'nama' => 'Belum Validasi CATA',
        ]);

        $response = $this->actingAs($admin)->get(route('rekapitulasi'));
        $response->assertOk();

        $byWilayah = collect($response->viewData('rows'))->keyBy('wilayah');
        $this->assertSame(['wilayah' => 'Kodim 0814/Jombang', 'caba' => 0, 'cata' => 1], $byWilayah['Kodim 0814/Jombang']);
        $this->assertSame(['wilayah' => 'Kodim 0830/Surabaya', 'caba' => 1, 'cata' => 0], $byWilayah['Kodim 0830/Surabaya']);

        $this->assertSame(['caba' => 1, 'cata' => 1, 'total' => 2], $response->viewData('validasiTotals'));
        $this->assertSame(['caba' => 2, 'cata' => 2, 'total' => 4], $response->viewData('pokokTotals'));
    }
}
