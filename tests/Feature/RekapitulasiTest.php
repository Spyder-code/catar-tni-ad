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
}
