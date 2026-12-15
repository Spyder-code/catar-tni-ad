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
        (require database_path('migrations/2026_12_03_000000_add_bisa_batal_validasi_to_users_table.php'))->up();
        (new \CreateCalonsTable)->up();
        (new \CreatePendidikansTable)->up();
        (require database_path('migrations/2026_12_15_000000_add_dikum_to_pendidikan_table.php'))->up();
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
        (require database_path('migrations/2026_12_08_000000_add_no_animo_baru_to_pokok_table.php'))->up();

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
        $payload['pendidikan']['dikum'] = 'SMA';

        $submitRes = $this->from(route('calon.verify.show', 20))->post(route('calon.verify.submit', 20), $payload);
        $submitRes->assertSessionHasNoErrors()->assertRedirect(route('calon.verify.show', 20));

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
            'no_animo_baru' => 'TA-050-BARU',
            'no_online' => '082.00050/TA',
            'nama' => 'RENDI ARIEL FIRDHAUS',
            'kodim' => 'KODIM 0815/MOJOKERTO',
            'jalur_pendaftaran' => 'CABA',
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
            'aspek_tl' => 'MATA',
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
        $this->assertStringContainsString('<th>KET HASIL ASPEK MIN</th>', $html);
        $this->assertStringContainsString('<th>HAL KHUSUS</th>', $html);
        $this->assertStringContainsString('<th>NO ANIMO BARU</th>', $html);
        $this->assertStringContainsString('<th>ASPEK_TL</th>', $html);
        // ASPEK_TL adalah kolom paling akhir
        $this->assertGreaterThan(
            strpos($html, '<th>NO ANIMO BARU</th>'),
            strpos($html, '<th>ASPEK_TL</th>')
        );

        // SUMBER PENDAFTARAN selalu hardcode REGULER walau jalur pendaftaran CABA
        $this->assertStringContainsString('<td>REGULER</td>', $html);
        $this->assertStringNotContainsString('CABA', $html);

        // KET HASIL ASPEK MIN dikosongkan, nilai aspek tidak lulus hanya muncul di kolom ASPEK_TL
        $this->assertSame(1, substr_count($html, 'MATA'));

        $this->assertStringContainsString('TGL. 05-10-2026', $html);
        // NO. DAFTAR_2 memakai kolom no_animo (bukan no_animo_baru).
        $this->assertStringContainsString('>TA-050</td>', $html);
        $this->assertStringContainsString('TA-050-BARU', $html);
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

    public function test_hasil_validasi_swaps_tanggal_lahir_and_tgl_validasi_columns(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $this->actingAs($admin);

        $this->createPokok([
            'id' => 81, 'no_animo' => 'BA/00081', 'no_online' => '082.00081/BA',
            'nama' => 'Calon Urutan Kolom', 'kodim' => 'KODIM 0815',
            'validated_by' => $admin->id, 'validated_at' => now(),
        ]);
        Calon::create([
            'id' => 81, 'no_online' => '082.00081/BA', 'nama' => 'Calon Urutan Kolom',
            'tgl_lahir' => '2005-02-03', 'validated_by' => $admin->id, 'validated_at' => now(),
        ]);

        $html = $this->get(route('calon.hasilValidasi'))->assertOk()->getContent();

        $posTglLahir = strpos($html, '<span>Tanggal lahir</span>');
        $posNoKk = strpos($html, '<th>No. KK</th>');
        $posNoKtp = strpos($html, '<th>No KTP (NIK)</th>');
        $posTempatLahir = strpos($html, '<span>Tempat lahir</span>');
        $posTglValidasi = strpos($html, '<span>Tgl Validasi</span>');

        // Tanggal lahir kini menggantikan posisi lama Tgl Validasi (setelah admin validator),
        // dan Tgl Validasi pindah setelah Tempat lahir.
        $this->assertLessThan($posNoKk, $posTglLahir);
        $this->assertLessThan($posNoKtp, $posNoKk);
        $this->assertLessThan($posTempatLahir, $posNoKtp);
        $this->assertLessThan($posTglValidasi, $posTempatLahir);
    }

    public function test_no_animo_input_shows_original_no_animo_even_when_no_animo_baru_exists(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'kodim' => 'KODIM 0815']);
        $this->actingAs($admin);

        $this->createPokok([
            'id' => 82, 'no_animo' => 'BA/00082/LAMA', 'no_animo_baru' => 'BA/00082/BARU',
            'nama' => 'Calon Animo', 'kodim' => 'KODIM 0815',
        ]);
        Calon::create([
            'id' => 82, 'nama' => 'Calon Animo', 'tgl_lahir' => '2005-01-01',
            'ktp' => '3516000000000082',
        ]);

        $res = $this->get(route('calon.verify.show', 82));
        $res->assertOk();
        $res->assertSee('value="BA/00082/LAMA"', false);
        $res->assertDontSee('value="BA/00082/BARU"', false);
    }

    public function test_export_dikum_diekstrak_dari_field_sma_pendidikan(): void
    {
        $this->assertSame('SMA', \App\Models\Pendidikan::extractDikum('SMAN 1 Mojokerto'));
        $this->assertSame('SMA', \App\Models\Pendidikan::extractDikum('SMA NEGERI 2 SURABAYA'));
        $this->assertSame('SMK', \App\Models\Pendidikan::extractDikum('SMKN 1 TUBAN'));
        $this->assertSame('SMK', \App\Models\Pendidikan::extractDikum('SMK MAARIF'));
        $this->assertSame('SMK', \App\Models\Pendidikan::extractDikum('STM PEMBANGUNAN'));
        $this->assertSame('PAKET', \App\Models\Pendidikan::extractDikum('PAKET C CAHAYA'));
        $this->assertSame('PAKET', \App\Models\Pendidikan::extractDikum('PKBM HARAPAN BANGSA (PAKET C)'));
        $this->assertSame('MAN', \App\Models\Pendidikan::extractDikum('MAN 1 LAMONGAN'));
        $this->assertSame('MA', \App\Models\Pendidikan::extractDikum('MA DARUL ULUM'));

        $admin = $this->makeUser(['role' => 'admin']);
        $this->createPokok([
            'id' => 71,
            'no_animo' => 'BA-071',
            'no_online' => '082.00071/BA',
            'nama' => 'Calon Paket C',
        ]);
        Calon::create([
            'id' => 71,
            'no_online' => '082.00071/BA',
            'nama' => 'Calon Paket C',
            'tgl_lahir' => '2005-01-01',
            'validated_by' => $admin->id,
            'validated_at' => '2026-10-05 08:00:00',
        ]);
        \App\Models\Pendidikan::create([
            'calon_id' => 71,
            'sma' => 'PAKET C PKBM HARAPAN',
        ]);

        $export = new \App\Exports\HasilValidasiExport([71]);
        $html = $export->view()->render();
        $this->assertStringContainsString('<td>PAKET</td>', $html);
        $this->assertStringContainsString('<td>PAKET C PKBM HARAPAN</td>', $html);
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

    public function test_admin_without_bisa_batal_validasi_cannot_cancel_even_before_deadline(): void
    {
        $adminRestricted = $this->makeUser([
            'role' => 'admin',
            'kodim' => 'KODIM 0814',
            'bisa_batal_validasi' => false,
        ]);
        $this->actingAs($adminRestricted);

        $this->createPokok([
            'id' => 61,
            'no_animo' => 'BA-061',
            'no_online' => '082.00061/BA',
            'nama' => 'Calon Uji Izin Batal',
            'kodim' => 'KODIM 0814',
            'validated_by' => $adminRestricted->id,
            'validated_at' => now(),
        ]);
        Calon::create([
            'id' => 61,
            'no_online' => '082.00061/BA',
            'nama' => 'Calon Uji Izin Batal',
            'validated_by' => $adminRestricted->id,
            'validated_at' => now(),
        ]);

        // Deadline is in the future, yet admin has bisa_batal_validasi = false
        DB::table('settings')->where('id', 1)->update([
            'batas_waktu_batal_validasi' => now()->addHours(2)->format('Y-m-d H:i:s'),
        ]);

        $response = $this->get(route('calon.hasilValidasi'));
        $response->assertOk();
        $response->assertSee('Calon Uji Izin Batal');
        $response->assertDontSee('Batalkan validasi');

        $cancelAttempt = $this->post(route('calon.verify.cancel', 61), ['persetujuan' => '1']);
        $cancelAttempt->assertSessionHas('danger');
        $this->assertSame('082.00061/BA', Calon::find(61)->no_online);

        // Even when admin permission is enabled, deadline expiration still blocks cancellation
        $adminRestricted->update(['bisa_batal_validasi' => true]);
        DB::table('settings')->where('id', 1)->update([
            'batas_waktu_batal_validasi' => now()->subMinute()->format('Y-m-d H:i:s'),
        ]);

        $this->get(route('calon.hasilValidasi'))->assertOk()->assertDontSee('Batalkan validasi');
        $this->post(route('calon.verify.cancel', 61), ['persetujuan' => '1'])->assertSessionHas('danger');
        $this->assertSame('082.00061/BA', Calon::find(61)->no_online);
    }

    public function test_admin_validator_column_and_filter_in_hasil_validasi(): void
    {
        $superadmin = $this->makeUser(['name' => 'Super Admin', 'role' => 'superadmin']);
        $adminA = $this->makeUser(['name' => 'Admin Alpha', 'username' => 'admin_alpha', 'role' => 'admin', 'kodim' => 'KODIM 0814']);
        $adminB = $this->makeUser(['name' => 'Admin Beta', 'username' => 'admin_beta', 'role' => 'admin', 'kodim' => 'KODIM 0815']);

        $this->createPokok([
            'id' => 101, 'no_animo' => 'BA-101', 'no_online' => '082.00101/BA',
            'nama' => 'Calon Alpha Valid', 'kodim' => 'KODIM 0814',
            'validated_by' => $adminA->id, 'validated_at' => now(), 'tanggal_validasi' => now()->format('d-m-Y'),
        ]);
        Calon::create([
            'id' => 101, 'no_online' => '082.00101/BA', 'nama' => 'Calon Alpha Valid',
            'validated_by' => $adminA->id, 'validated_at' => now(),
        ]);

        $this->createPokok([
            'id' => 102, 'no_animo' => 'TA-102', 'no_online' => '082.00102/TA',
            'nama' => 'Calon Beta Valid', 'kodim' => 'KODIM 0815',
            'validated_by' => $adminB->id, 'validated_at' => now(), 'tanggal_validasi' => now()->format('d-m-Y'),
        ]);
        Calon::create([
            'id' => 102, 'no_online' => '082.00102/TA', 'nama' => 'Calon Beta Valid',
            'validated_by' => $adminB->id, 'validated_at' => now(),
        ]);

        // 1. Superadmin sees the column and both calon
        $this->actingAs($superadmin);
        $res = $this->get(route('calon.hasilValidasi'));
        $res->assertOk();
        $res->assertSee('Username Admin Validasi');
        $res->assertSee('admin_alpha');
        $res->assertSee('admin_beta');
        $res->assertDontSee('Admin Alpha');
        $res->assertSee('id="validasi-admin"', false);

        // 2. Superadmin filters by admin_id = Admin A
        $resFilterA = $this->get(route('calon.hasilValidasi', ['admin_id' => $adminA->id]));
        $resFilterA->assertOk();
        $resFilterA->assertSee('Calon Alpha Valid');
        $resFilterA->assertDontSee('Calon Beta Valid');

        // 3. Superadmin filters by admin_id = Admin B
        $resFilterB = $this->get(route('calon.hasilValidasi', ['admin_id' => $adminB->id]));
        $resFilterB->assertOk();
        $resFilterB->assertDontSee('Calon Alpha Valid');
        $resFilterB->assertSee('Calon Beta Valid');

        // 4. Superadmin searches by admin name in q
        $resSearch = $this->get(route('calon.hasilValidasi', ['q' => 'Alpha']));
        $resSearch->assertOk();
        $resSearch->assertSee('Calon Alpha Valid');
        $resSearch->assertDontSee('Calon Beta Valid');

        // 5. Superadmin sorts by validated_by asc
        $resSortAsc = $this->get(route('calon.hasilValidasi', ['sort' => 'validated_by', 'direction' => 'asc']));
        $resSortAsc->assertOk();
        $this->assertSame('Calon Alpha Valid', $resSortAsc->viewData('data')->first()->nama);

        // 6. Superadmin sorts by validated_by desc
        $resSortDesc = $this->get(route('calon.hasilValidasi', ['sort' => 'validated_by', 'direction' => 'desc']));
        $resSortDesc->assertOk();
        $this->assertSame('Calon Beta Valid', $resSortDesc->viewData('data')->first()->nama);

        // 7. Regular admin sees their own name in column and readonly input
        $this->actingAs($adminA);
        $resAdminA = $this->get(route('calon.hasilValidasi'));
        $resAdminA->assertOk();
        $resAdminA->assertSee('Username Admin Validasi');
        $resAdminA->assertSee('admin_alpha');
        $resAdminA->assertDontSee('admin_beta');
    }

    public function test_sumber_badge_colors_for_tamtama_and_bintara(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);

        // Bintara (BA)
        Pokok::create([
            'id' => 31,
            'no_animo' => 'BA/00031',
            'no_online' => '082.00031/BA',
            'nama' => 'Calon Bintara Kuning',
            'jenis_pendaftaran' => 'CABA',
            'tanggal_validasi' => '01-01-2026',
        ]);
        Calon::create([
            'id' => 31,
            'nama' => 'Calon Bintara Kuning',
            'no_online' => '082.00031/BA',
            'validated_at' => now(),
        ]);

        // Tamtama (TA)
        Pokok::create([
            'id' => 32,
            'no_animo' => 'TA/00032',
            'no_online' => '082.00032/TA',
            'nama' => 'Calon Tamtama Merah',
            'jenis_pendaftaran' => 'CATA',
            'tanggal_validasi' => '01-01-2026',
        ]);
        Calon::create([
            'id' => 32,
            'nama' => 'Calon Tamtama Merah',
            'no_online' => '082.00032/TA',
            'validated_at' => now(),
        ]);

        $response = $this->get(route('calon.hasilValidasi'));
        $response->assertOk();

        // Tamtama badge is red (bg-danger)
        $response->assertSee('<span class="badge bg-danger text-white">TAMTAMA</span>', false);

        // Bintara badge is yellow (bg-warning)
        $response->assertSee('<span class="badge bg-warning text-dark">BINTARA</span>', false);
    }

    public function test_edit_from_hasil_validasi_hides_validasi_button_and_shows_update_and_print(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);

        $pokok = $this->createPokok([
            'id' => 40,
            'no_animo' => 'BA/00040',
            'no_online' => '082.00040/BA',
            'nama' => 'Calon Edit Validasi',
            'jenis_pendaftaran' => 'CABA',
            'tanggal_validasi' => '01-01-2026',
        ]);

        $calon = Calon::create([
            'id' => 40,
            'nama' => 'Calon Edit Validasi',
            'no_online' => '082.00040/BA',
            'tgl_lahir' => '2005-01-01',
            'tem_lahir' => 'Jombang',
            'ktp' => '1234567890123440',
            'validated_at' => now(),
            'validated_by' => $superadmin->id,
        ]);

        // 1. In Hasil Validasi table, edit link includes from=hasil-validasi
        $viewRes = $this->get(route('calon.hasilValidasi'));
        $viewRes->assertOk();
        $viewRes->assertSee(route('calon.verify.show', ['calon' => 40, 'from' => 'hasil-validasi']));

        // 2. Open edit form with from=hasil-validasi
        $editRes = $this->get(route('calon.verify.show', ['calon' => 40, 'from' => 'hasil-validasi']));
        $editRes->assertOk();
        $editRes->assertSee('Update');
        $editRes->assertSee('Cetak');
        $editRes->assertSee('TERVALIDASI');
        // Validasi submit button must NOT be present
        $editRes->assertDontSee('<i class="fas fa-check-circle me-1"></i> Validasi', false);

        // 3. Even without query param, because it already has validation number, Validasi button is hidden
        $editDirectRes = $this->get(route('calon.verify.show', 40));
        $editDirectRes->assertOk();
        $editDirectRes->assertSee('Update');
        $editDirectRes->assertSee('Cetak');
        $editDirectRes->assertDontSee('<i class="fas fa-check-circle me-1"></i> Validasi', false);
    }

    public function test_hasil_validasi_and_calon_filters_and_export_follow_no_validasi(): void
    {
        Excel::fake();
        $superadmin = $this->makeUser(['role' => 'superadmin']);
        $this->actingAs($superadmin);

        // CABA yang mendapat nomor validasi CATA (/TA)
        $this->createPokok([
            'id' => 201,
            'no_animo' => 'BA/00201',
            'no_online' => '082.00201/TA',
            'nama' => 'Caba Nomor TA',
            'jenis_pendaftaran' => 'CABA',
            'validated_by' => $superadmin->id,
            'validated_at' => now(),
        ]);
        Calon::create([
            'id' => 201,
            'nama' => 'Caba Nomor TA',
            'no_online' => '082.00201/TA',
            'validated_by' => $superadmin->id,
            'validated_at' => now(),
        ]);

        // CATA yang mendapat nomor validasi CABA (/BA)
        $this->createPokok([
            'id' => 202,
            'no_animo' => 'TA/00202',
            'no_online' => '082.00202/BA',
            'nama' => 'Cata Nomor BA',
            'jenis_pendaftaran' => 'CATA',
            'validated_by' => $superadmin->id,
            'validated_at' => now(),
        ]);
        Calon::create([
            'id' => 202,
            'nama' => 'Cata Nomor BA',
            'no_online' => '082.00202/BA',
            'validated_by' => $superadmin->id,
            'validated_at' => now(),
        ]);

        // Filter CATA pada Hasil Validasi & Calon mengikuti no_validasi (/TA)
        $this->get(route('calon.hasilValidasi', ['jenis' => 'CATA']))
            ->assertOk()
            ->assertSee('Caba Nomor TA')
            ->assertDontSee('Cata Nomor BA');

        $this->get(route('calon', ['jenis' => 'CATA']))
            ->assertOk()
            ->assertSee('Caba Nomor TA')
            ->assertDontSee('Cata Nomor BA');

        // Filter CABA pada Hasil Validasi & Calon mengikuti no_validasi (/BA)
        $this->get(route('calon.hasilValidasi', ['jenis' => 'CABA']))
            ->assertOk()
            ->assertSee('Cata Nomor BA')
            ->assertDontSee('Caba Nomor TA');

        $this->get(route('calon', ['jenis' => 'CABA']))
            ->assertOk()
            ->assertSee('Cata Nomor BA')
            ->assertDontSee('Caba Nomor TA');

        // Export filter CATA mengikuti no_validasi (/TA)
        $this->post(route('calon.hasilValidasi.exportFilter', ['jenis' => 'CATA']));
        Excel::matchByRegex();
        Excel::assertDownloaded('/^hasil_validasi_filter_.*\.xlsx$/', function (\App\Exports\HasilValidasiExport $export) {
            $data = $export->view()->getData()['data'];
            $this->assertCount(1, $data);
            $this->assertSame('Caba Nomor TA', $data->first()->nama);
            return true;
        });
    }

    public function test_hasil_validasi_supports_500_and_1000_per_page_options(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $this->actingAs($admin);

        $res500 = $this->get(route('calon.hasilValidasi', ['per_page' => 500]));
        $res500->assertOk();
        $res500->assertSee('500 baris');
        $res500->assertSee('1000 baris');
        $this->assertSame(500, $res500->viewData('perPage'));

        $res1000 = $this->get(route('calon.hasilValidasi', ['per_page' => 1000]));
        $res1000->assertOk();
        $this->assertSame(1000, $res1000->viewData('perPage'));
    }

    public function test_all_hasil_validasi_export_options_sort_by_no_validasi(): void
    {
        Excel::fake();
        Excel::matchByRegex();

        $admin = $this->makeUser(['role' => 'admin']);
        $this->actingAs($admin);

        $records = [
            ['id' => 101, 'no_animo' => 'BA-101', 'no_online' => '082.00010/BA', 'nama' => 'Calon Sepuluh'],
            ['id' => 102, 'no_animo' => 'BA-102', 'no_online' => '082.00002/BA', 'nama' => 'Calon Dua'],
            ['id' => 103, 'no_animo' => 'TA-103', 'no_online' => '082.00005/TA', 'nama' => 'Calon Lima'],
        ];

        foreach ($records as $record) {
            $this->createPokok([
                'id' => $record['id'],
                'no_animo' => $record['no_animo'],
                'no_online' => $record['no_online'],
                'nama' => $record['nama'],
                'validated_by' => $admin->id,
                'validated_at' => now(),
            ]);
            Calon::create([
                'id' => $record['id'],
                'no_online' => $record['no_online'],
                'nama' => $record['nama'],
                'validated_by' => $admin->id,
                'validated_at' => now(),
            ]);
        }

        $expectedOrder = ['082.00002/BA', '082.00005/TA', '082.00010/BA'];

        $this->post(route('calon.hasilValidasi.exportAll'));
        Excel::assertDownloaded('/^hasil_validasi_semua_.*\.xlsx$/', function (\App\Exports\HasilValidasiExport $export) use ($expectedOrder) {
            $actualOrder = $export->view()->getData()['data']->pluck('no_online')->all();
            $this->assertSame($expectedOrder, $actualOrder);
            return true;
        });

        $this->post(route('calon.hasilValidasi.exportFilter'));
        Excel::assertDownloaded('/^hasil_validasi_filter_.*\.xlsx$/', function (\App\Exports\HasilValidasiExport $export) use ($expectedOrder) {
            $actualOrder = $export->view()->getData()['data']->pluck('no_online')->all();
            $this->assertSame($expectedOrder, $actualOrder);
            return true;
        });

        $this->post(route('calon.hasilValidasi.export'), ['calon' => [101, 102, 103]]);
        Excel::assertDownloaded('/^hasil_validasi_\d{8}_\d{6}\.xlsx$/', function (\App\Exports\HasilValidasiExport $export) use ($expectedOrder) {
            $actualOrder = $export->view()->getData()['data']->pluck('no_online')->all();
            $this->assertSame($expectedOrder, $actualOrder);
            return true;
        });
    }

    public function test_dikum_select_option_saves_to_dikum_column_and_exports_in_dikum_column(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'kodim' => 'KODIM 0814']);
        $this->actingAs($admin);

        $this->createPokok([
            'id' => 201,
            'no_animo' => 'BA-201',
            'nama' => 'Calon Dikum',
            'kodim' => 'KODIM 0814',
            'jenis_pendaftaran' => 'CABA',
        ]);
        Calon::create(['id' => 201, 'nama' => 'Calon Dikum']);

        $formRes = $this->get(route('calon.verify.show', 201));
        $formRes->assertOk();
        $formRes->assertSee('name="pendidikan[dikum]"', false);
        $formRes->assertDontSee('name="pendidikan[sma]"', false);
        foreach (\App\Models\Pendidikan::DIKUM_OPTIONS as $option) {
            $formRes->assertSee('value="' . $option . '"', false);
        }

        $payload = ['pokok_id' => 201, 'calon' => [], 'pendidikan' => [], 'wali' => []];
        foreach ((new CalonRequest)->rules() as $field => $rule) {
            if (str_contains($rule, 'required')) {
                data_set($payload, $field, '-');
            }
        }
        $payload['calon']['nama'] = 'Calon Dikum';
        $payload['calon']['ktp'] = '1122334455667788';
        $payload['calon']['tgl_lahir'] = '2005-05-05';
        $payload['pendidikan']['dikum'] = 'PAKET C';

        $this->from(route('calon.verify.show', 201))
            ->post(route('calon.verify.submit', 201), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('calon.verify.show', 201));

        $pendidikan = \App\Models\Pendidikan::where('calon_id', 201)->first();
        $this->assertNotNull($pendidikan);
        $this->assertSame('PAKET C', $pendidikan->getRawOriginal('dikum'));

        $export = new \App\Exports\HasilValidasiExport([201]);
        $html = $export->view()->render();
        $this->assertStringContainsString('<td>PAKET C</td>', $html);
    }
}
