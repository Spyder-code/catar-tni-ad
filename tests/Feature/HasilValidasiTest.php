<?php

namespace Tests\Feature;

use App\Http\Requests\CalonRequest;
use App\Models\Calon;
use App\Models\Pokok;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class HasilValidasiTest extends TestCase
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
        require_once database_path('migrations/2021_06_04_150418_create_pendidikans_table.php');
        require_once database_path('migrations/2021_06_04_150646_create_walis_table.php');
        require_once database_path('migrations/2021_06_10_173837_create_t2020_s_table.php');
        require_once database_path('migrations/2021_06_15_125307_create_t2019_s_table.php');
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');

        (new \CreateUsersTable)->up();
        (new \CreatePokoksTable)->up();
        (require database_path('migrations/2026_11_14_000001_add_admin_roles_to_users.php'))->up();
        (new \CreateCalonsTable)->up();
        (new \CreatePendidikansTable)->up();
        require_once database_path('migrations/update/2022_07_01_045919_update_wali_table.php');
        (new \CreateWalisTable)->up();
        (new \UpdateWaliTable)->up();
        (new \CreateT2020STable)->up();
        (new \CreateT2019STable)->up();
        (new \CreateSettingsTable)->up();
        (require database_path('migrations/2026_11_15_000000_create_validation_counters.php'))->up();
        (require database_path('migrations/2026_11_15_000002_make_calon_validation_number_nullable.php'))->up();
        (require database_path('migrations/2026_11_27_140000_add_validation_tracking_to_calon_and_pokok_tables.php'))->up();
        (require database_path('migrations/2026_11_27_160000_add_batas_waktu_batal_validasi_to_settings_table.php'))->up();

        DB::table('settings')->insert(['id' => 1]);
    }

    private function makeUser(array $attributes = []): User
    {
        $this->userCounter++;
        return User::factory()->create(array_merge([
            'username' => 'user_' . $this->userCounter . '_' . uniqid(),
            'email' => 'user_' . $this->userCounter . '_' . uniqid() . '@example.com',
        ], $attributes));
    }

    private function createPokok(array $attributes): Pokok
    {
        $id = $attributes['id'] ?? null;
        unset($attributes['id']);
        $pokok = new Pokok($attributes);
        if ($id !== null) {
            $pokok->id = $id;
        }
        $pokok->save();
        return $pokok;
    }

    public function test_admin_only_sees_calon_they_validated_while_superadmin_sees_all(): void
    {
        $admin1 = $this->makeUser(['name' => 'Admin Satu', 'role' => 'admin', 'kodim' => 'KODIM 0814']);
        $admin2 = $this->makeUser(['name' => 'Admin Dua', 'role' => 'admin', 'kodim' => 'KODIM 0813']);
        $superadmin = $this->makeUser(['name' => 'Super User', 'role' => 'superadmin']);

        // Calon 1: Validated by Admin 1 (Bintara)
        $this->createPokok([
            'id' => 1, 'no_animo' => 'BA-001', 'no_online' => '082.00001/BA',
            'nama' => 'Calon Bintara Admin 1', 'kodim' => 'KODIM 0814',
            'validated_by' => $admin1->id, 'validated_at' => now(), 'tanggal_validasi' => now()->format('d-m-Y'),
        ]);
        Calon::create([
            'id' => 1, 'no_online' => '082.00001/BA', 'nama' => 'Calon Bintara Admin 1',
            'validated_by' => $admin1->id, 'validated_at' => now(),
        ]);

        // Calon 2: Validated by Admin 1 (Tamtama in different Kodim)
        $this->createPokok([
            'id' => 2, 'no_animo' => 'TA-002', 'no_online' => '082.00002/TA',
            'nama' => 'Calon Tamtama Admin 1', 'kodim' => 'KODIM 0813',
            'validated_by' => $admin1->id, 'validated_at' => now(), 'tanggal_validasi' => now()->format('d-m-Y'),
        ]);
        Calon::create([
            'id' => 2, 'no_online' => '082.00002/TA', 'nama' => 'Calon Tamtama Admin 1',
            'validated_by' => $admin1->id, 'validated_at' => now(),
        ]);

        // Calon 3: Validated by Admin 2 (Bintara)
        $this->createPokok([
            'id' => 3, 'no_animo' => 'BA-003', 'no_online' => '082.00003/BA',
            'nama' => 'Calon Bintara Admin 2', 'kodim' => 'KODIM 0814',
            'validated_by' => $admin2->id, 'validated_at' => now(), 'tanggal_validasi' => now()->format('d-m-Y'),
        ]);
        Calon::create([
            'id' => 3, 'no_online' => '082.00003/BA', 'nama' => 'Calon Bintara Admin 2',
            'validated_by' => $admin2->id, 'validated_at' => now(),
        ]);

        // Calon 4: Unvalidated
        $this->createPokok(['id' => 4, 'no_animo' => 'BA-004', 'nama' => 'Calon Belum Validasi', 'kodim' => 'KODIM 0814']);
        Calon::create(['id' => 4, 'nama' => 'Calon Belum Validasi']);

        // Check Admin 1 view: Sees Calon 1 and 2, but NOT 3 or 4
        $this->actingAs($admin1);
        $resAdmin1 = $this->get(route('calon.hasilValidasi'));
        $resAdmin1->assertOk();
        $resAdmin1->assertSee('<th class="pokok-no">No</th>', false);
        $resAdmin1->assertDontSee('<th class="pokok-id">', false);
        $resAdmin1->assertDontSee('<span>ID</span>', false);
        $resAdmin1->assertSee('Calon Bintara Admin 1');
        $resAdmin1->assertSee('Calon Tamtama Admin 1');
        $resAdmin1->assertDontSee('Calon Bintara Admin 2');
        $resAdmin1->assertDontSee('Calon Belum Validasi');

        // Check Admin 2 view: Sees Calon 3, but NOT 1, 2, or 4
        $this->actingAs($admin2);
        $resAdmin2 = $this->get(route('calon.hasilValidasi'));
        $resAdmin2->assertOk();
        $resAdmin2->assertSee('Calon Bintara Admin 2');
        $resAdmin2->assertDontSee('Calon Bintara Admin 1');
        $resAdmin2->assertDontSee('Calon Tamtama Admin 1');
        $resAdmin2->assertDontSee('Calon Belum Validasi');

        // Check Superadmin view: Sees all validated Calon (1, 2, 3), but NOT unvalidated 4
        $this->actingAs($superadmin);
        $resSuper = $this->get(route('calon.hasilValidasi'));
        $resSuper->assertOk();
        $resSuper->assertSee('Calon Bintara Admin 1');
        $resSuper->assertSee('Calon Tamtama Admin 1');
        $resSuper->assertSee('Calon Bintara Admin 2');
        $resSuper->assertDontSee('Calon Belum Validasi');
    }

    public function test_statistics_and_date_filter(): void
    {
        $admin = $this->makeUser(['name' => 'Admin Validasi', 'role' => 'admin', 'kodim' => 'KODIM 0814']);
        $yesterday = now()->subDay()->format('Y-m-d');
        $today = now()->format('Y-m-d');

        // Yesterday: 1 Bintara
        $this->createPokok([
            'id' => 10, 'no_animo' => 'BA-010', 'no_online' => '082.00010/BA',
            'nama' => 'Calon Kemarin', 'kodim' => 'KODIM 0814',
            'validated_by' => $admin->id, 'validated_at' => now()->subDay(),
            'tanggal_validasi' => date('d-m-Y', strtotime($yesterday)),
        ]);
        Calon::create([
            'id' => 10, 'no_online' => '082.00010/BA', 'nama' => 'Calon Kemarin',
            'validated_by' => $admin->id, 'validated_at' => now()->subDay(),
        ]);

        // Today: 1 Bintara + 2 Tamtama
        $this->createPokok([
            'id' => 11, 'no_animo' => 'BA-011', 'no_online' => '082.00011/BA',
            'nama' => 'Calon Hari Ini BA', 'kodim' => 'KODIM 0814',
            'validated_by' => $admin->id, 'validated_at' => now(),
            'tanggal_validasi' => date('d-m-Y', strtotime($today)),
        ]);
        Calon::create([
            'id' => 11, 'no_online' => '082.00011/BA', 'nama' => 'Calon Hari Ini BA',
            'validated_by' => $admin->id, 'validated_at' => now(),
        ]);

        $this->createPokok([
            'id' => 12, 'no_animo' => 'TA-012', 'no_online' => '082.00012/TA',
            'nama' => 'Calon Hari Ini TA 1', 'kodim' => 'KODIM 0814',
            'validated_by' => $admin->id, 'validated_at' => now(),
            'tanggal_validasi' => date('d-m-Y', strtotime($today)),
        ]);
        Calon::create([
            'id' => 12, 'no_online' => '082.00012/TA', 'nama' => 'Calon Hari Ini TA 1',
            'validated_by' => $admin->id, 'validated_at' => now(),
        ]);

        $this->createPokok([
            'id' => 13, 'no_animo' => 'TA-013', 'no_online' => '082.00013/TA',
            'nama' => 'Calon Hari Ini TA 2', 'kodim' => 'KODIM 0814',
            'validated_by' => $admin->id, 'validated_at' => now(),
            'tanggal_validasi' => date('d-m-Y', strtotime($today)),
        ]);
        Calon::create([
            'id' => 13, 'no_online' => '082.00013/TA', 'nama' => 'Calon Hari Ini TA 2',
            'validated_by' => $admin->id, 'validated_at' => now(),
        ]);

        $this->actingAs($admin);

        // Overall statistics (without date filter): Total 4, Bintara 2, Tamtama 2
        $resAll = $this->get(route('calon.hasilValidasi'));
        $resAll->assertOk();
        $statsAll = $resAll->viewData('statistics');
        $this->assertSame(4, $statsAll['total']);
        $this->assertSame(2, $statsAll['bintara']);
        $this->assertSame(2, $statsAll['tamtama']);

        // Filtered by yesterday: Total 1, Bintara 1, Tamtama 0
        $resYesterday = $this->get(route('calon.hasilValidasi', ['tanggal_validasi' => $yesterday]));
        $resYesterday->assertOk();
        $statsYesterday = $resYesterday->viewData('statistics');
        $this->assertSame(1, $statsYesterday['total']);
        $this->assertSame(1, $statsYesterday['bintara']);
        $this->assertSame(0, $statsYesterday['tamtama']);
        $resYesterday->assertSee('Calon Kemarin');
        $resYesterday->assertDontSee('Calon Hari Ini BA');

        // Filtered by today: Total 3, Bintara 1, Tamtama 2
        $resToday = $this->get(route('calon.hasilValidasi', ['tanggal_validasi' => $today]));
        $resToday->assertOk();
        $statsToday = $resToday->viewData('statistics');
        $this->assertSame(3, $statsToday['total']);
        $this->assertSame(1, $statsToday['bintara']);
        $this->assertSame(2, $statsToday['tamtama']);
        $resToday->assertDontSee('Calon Kemarin');
        $resToday->assertSee('Calon Hari Ini BA');
        $resToday->assertSee('Calon Hari Ini TA 1');
        $resToday->assertSee('Calon Hari Ini TA 2');
    }

    public function test_validation_workflow_records_validator_and_allows_cancellation(): void
    {
        $admin = $this->makeUser(['name' => 'Petugas Validasi', 'role' => 'admin', 'kodim' => 'KODIM 0814']);
        $this->actingAs($admin);

        $this->createPokok([
            'id' => 20, 'no_animo' => 'BA-020', 'nama' => 'Siswa Baru',
            'kodim' => 'KODIM 0814', 'jenis_pendaftaran' => 'CABA',
        ]);
        Calon::create(['id' => 20, 'nama' => 'Siswa Baru']);

        $payload = ['pokok_id' => 20, 'calon' => [], 'pendidikan' => [], 'wali' => []];
        foreach ((new CalonRequest)->rules() as $field => $rule) {
            if (str_contains($rule, 'required')) {
                data_set($payload, $field, '-');
            }
        }
        $payload['calon']['nama'] = 'Siswa Baru';
        $payload['calon']['ktp'] = '1122334455667788';
        $payload['calon']['tgl_lahir'] = '2005-05-05';

        $submitRes = $this->post(route('calon.verify.submit', 20), $payload);
        $submitRes->assertSessionHasNoErrors()->assertRedirect(route('pokok'));

        $calon = Calon::find(20);
        $pokok = Pokok::find(20);
        $this->assertNotNull($calon->no_online);
        $this->assertSame($admin->id, $calon->validated_by);
        $this->assertNotNull($calon->validated_at);
        $this->assertSame($admin->id, $pokok->validated_by);
        $this->assertNotNull($pokok->validated_at);

        // It should appear on Hasil Validasi for this admin
        $viewRes = $this->get(route('calon.hasilValidasi'));
        $viewRes->assertOk();
        $viewRes->assertSee('Siswa Baru');
        $viewRes->assertSee('Petugas Validasi');

        // Cancel validation
        $cancelRes = $this->post(route('calon.verify.cancel', 20), ['persetujuan' => '1']);
        $cancelRes->assertSessionHas('success');

        $calon->refresh();
        $pokok->refresh();
        $this->assertNull($calon->no_online);
        $this->assertNull($calon->validated_by);
        $this->assertNull($calon->validated_at);
        $this->assertNull($pokok->no_online);
        $this->assertNull($pokok->validated_by);
        $this->assertNull($pokok->validated_at);
    }

    public function test_export_hasil_validasi_respects_user_scope(): void
    {
        Excel::fake();

        $admin1 = $this->makeUser(['role' => 'admin', 'kodim' => 'KODIM 0814']);
        $admin2 = $this->makeUser(['role' => 'admin', 'kodim' => 'KODIM 0813']);

        $this->createPokok([
            'id' => 31, 'no_animo' => 'BA-031', 'no_online' => '082.00031/BA',
            'nama' => 'Calon Admin 1', 'kodim' => 'KODIM 0814',
            'validated_by' => $admin1->id, 'validated_at' => now(),
        ]);
        Calon::create([
            'id' => 31, 'no_online' => '082.00031/BA', 'nama' => 'Calon Admin 1',
            'validated_by' => $admin1->id, 'validated_at' => now(),
        ]);

        $this->createPokok([
            'id' => 32, 'no_animo' => 'BA-032', 'no_online' => '082.00032/BA',
            'nama' => 'Calon Admin 2', 'kodim' => 'KODIM 0813',
            'validated_by' => $admin2->id, 'validated_at' => now(),
        ]);
        Calon::create([
            'id' => 32, 'no_online' => '082.00032/BA', 'nama' => 'Calon Admin 2',
            'validated_by' => $admin2->id, 'validated_at' => now(),
        ]);

        // Admin 1 attempts to export selected Calon 32 (validated by Admin 2)
        $this->actingAs($admin1);
        $response = $this->post(route('calon.hasilValidasi.export'), ['calon' => [32]]);
        $response->assertSessionHas('danger');

        // Admin 1 exports their own Calon 31
        $responseSuccess = $this->post(route('calon.hasilValidasi.export'), ['calon' => [31]]);
        Excel::matchByRegex();
        Excel::assertDownloaded('/^hasil_validasi_.*\.xlsx$/');

        // Admin 1 exports all validated (Export Semua)
        $this->post(route('calon.hasilValidasi.exportAll'));
        Excel::assertDownloaded('/^hasil_validasi_semua_.*\.xlsx$/');

        // Admin 1 exports by filter
        $this->post(route('calon.hasilValidasi.exportFilter', ['q' => 'Calon Admin 1']));
        Excel::assertDownloaded('/^hasil_validasi_filter_.*\.xlsx$/');
    }

    public function test_export_view_contains_expected_70_headers_and_data(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $this->createPokok([
            'id' => 50,
            'no_animo' => 'TA-050',
            'no_online' => '082.00050/TA',
            'nama' => 'RENDI ARIEL FIRDHAUS',
            'kodim' => 'KODIM 0815/MOJOKERTO',
            'jalur_pendaftaran' => 'REGULER',
        ]);
        Calon::create([
            'id' => 50,
            'no_online' => '082.00050/TA',
            'nama' => 'RENDI ARIEL FIRDHAUS',
            'tem_lahir' => 'MOJOKERTO',
            'tgl_lahir' => '2005-10-28',
            'tb' => '166',
            'bb' => '70',
            'agama' => 'ISLAM',
            'suku' => 'JAWA',
            'u_thn' => '21',
            'u_bln' => '4',
            'u_hri' => '9',
            'ktp' => '3516162810050003',
            'no_kk' => '3516162311020707',
            'bpjs' => '0025173058857',
            'validated_by' => $admin->id,
            'validated_at' => '2026-10-05 08:00:00',
        ]);

        $export = new \App\Exports\HasilValidasiExport([50]);
        $html = $export->view()->render();

        $this->assertStringContainsString('<th>NO</th>', $html);
        $this->assertStringContainsString('<th>TANGGAL VALIDASI</th>', $html);
        $this->assertStringContainsString('<th>NO.DAFTAR_1</th>', $html);
        $this->assertStringContainsString('<th>NO. DAFTAR_2</th>', $html);
        $this->assertStringContainsString('<th>KOREM</th>', $html);
        $this->assertStringContainsString('<th>SUMBER PENDAFTARAN</th>', $html);
        $this->assertStringContainsString('<th>J/K</th>', $html);
        $this->assertStringContainsString('<th>NAMA LENGKAP</th>', $html);
        $this->assertStringContainsString('<th>TEMPAT_LHR</th>', $html);
        $this->assertStringContainsString('<th>TGL_LHR</th>', $html);
        $this->assertStringContainsString('<th>HASIL ASPEK MIN VALIDASI</th>', $html);
        $this->assertStringContainsString('<th>HAL KHUSUS</th>', $html);

        $this->assertStringContainsString('TGL. 05-10-2026', $html);
        $this->assertStringContainsString('082.00050/TA', $html);
        $this->assertStringContainsString('082.00050', $html);
        $this->assertStringContainsString('KOREM 082/CPYJ', $html);
        $this->assertStringContainsString('REGULER', $html);
        $this->assertStringContainsString('PRIA', $html);
        $this->assertStringContainsString('RENDI ARIEL FIRDHAUS', $html);
        $this->assertStringContainsString('MOJOKERTO', $html);
        $this->assertStringContainsString('28-10-2005', $html);
        $this->assertStringContainsString('MS', $html);
        $this->assertStringContainsString('21 TAHUN 4 BULAN 9 HARI', $html);
        $this->assertStringContainsString('KODIM 0815/MOJOKERTO', $html);
    }

    public function test_cancel_validation_button_hidden_and_blocked_when_deadline_passed(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'kodim' => 'KODIM 0814']);
        $this->actingAs($admin);

        $this->createPokok([
            'id' => 60,
            'no_animo' => 'BA-060',
            'no_online' => '082.00060/BA',
            'nama' => 'Calon Uji Deadline',
            'kodim' => 'KODIM 0814',
            'validated_by' => $admin->id,
            'validated_at' => now(),
        ]);
        Calon::create([
            'id' => 60,
            'no_online' => '082.00060/BA',
            'nama' => 'Calon Uji Deadline',
            'validated_by' => $admin->id,
            'validated_at' => now(),
        ]);

        // When deadline has PASSED
        DB::table('settings')->where('id', 1)->update([
            'batas_waktu_batal_validasi' => now()->subMinutes(10)->format('Y-m-d H:i:s'),
        ]);

        $response = $this->get(route('calon.hasilValidasi'));
        $response->assertOk();
        $response->assertSee('Calon Uji Deadline');
        $response->assertDontSee('Batalkan validasi');

        // Post cancel should be rejected
        $cancelPost = $this->post(route('calon.verify.cancel', 60), ['persetujuan' => '1']);
        $cancelPost->assertSessionHas('danger');
        $this->assertNotNull(Calon::find(60)->no_online);

        // When deadline is in the FUTURE
        DB::table('settings')->where('id', 1)->update([
            'batas_waktu_batal_validasi' => now()->addMinutes(30)->format('Y-m-d H:i:s'),
        ]);

        $responseFuture = $this->get(route('calon.hasilValidasi'));
        $responseFuture->assertOk();
        $responseFuture->assertSee('Batalkan validasi');

        // Post cancel should succeed
        $cancelSuccess = $this->post(route('calon.verify.cancel', 60), ['persetujuan' => '1']);
        $cancelSuccess->assertSessionHas('success');
        $this->assertNull(Calon::find(60)->no_online);
    }
}
