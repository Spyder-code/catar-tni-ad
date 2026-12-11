<?php

namespace Tests\Feature;

use App\Exports\CalonExport;
use App\Exports\DataExport;
use App\Exports\PokokExport;
use App\Models\Calon;
use App\Models\Pokok;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class PokokAndCalonExportFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        require_once database_path('migrations/2014_10_12_000000_create_users_table.php');
        require_once database_path('migrations/2020_06_10_171053_create_pokoks_table.php');
        (new \CreateUsersTable)->up();
        (new \CreatePokoksTable)->up();
        (require database_path('migrations/2026_11_14_000001_add_admin_roles_to_users.php'))->up();
        (require database_path('migrations/2026_11_14_000002_add_nrp_to_users.php'))->up();
        require_once database_path('migrations/2021_06_04_145948_create_calons_table.php');
        require_once database_path('migrations/2021_06_04_150418_create_pendidikans_table.php');
        require_once database_path('migrations/2021_06_04_150646_create_walis_table.php');
        require_once database_path('migrations/2021_06_10_173837_create_t2020_s_table.php');
        require_once database_path('migrations/2021_06_15_125307_create_t2019_s_table.php');
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');
        (new \CreateCalonsTable)->up();
        (new \CreatePendidikansTable)->up();
        (new \CreateWalisTable)->up();
        (new \CreateT2020STable)->up();
        (new \CreateT2019STable)->up();
        (new \CreateSettingsTable)->up();
        (require database_path('migrations/2026_11_27_140000_add_validation_tracking_to_calon_and_pokok_tables.php'))->up();
        (require database_path('migrations/2026_11_27_160000_add_batas_waktu_batal_validasi_to_settings_table.php'))->up();
        (require database_path('migrations/2026_12_08_000000_add_no_animo_baru_to_pokok_table.php'))->up();

        DB::table('settings')->insert(['id' => 1]);

        Pokok::create([
            'id' => 1,
            'no_animo' => 'BA/00001',
            'no_animo_baru' => 'BA/90001',
            'no_online' => '082.00001/BA',
            'nama' => 'Calon Tervalidasi',
            'kodim' => 'KODIM 0814',
            'status' => 'Tervalidasi / Sedang Seleksi',
            'validated_at' => now(),
        ]);
        Calon::create([
            'id' => 1,
            'no_online' => '082.00001/BA',
            'nama' => 'Calon Tervalidasi',
            'tgl_lahir' => '2005-01-01',
            'tem_lahir' => 'Jombang',
            'validated_at' => now(),
        ]);

        Pokok::create([
            'id' => 2,
            'no_animo' => 'TA/00002',
            'no_online' => null,
            'nama' => 'Calon Belum Validasi',
            'kodim' => 'KODIM 0813',
            'status' => 'Belum Validasi',
            'validated_at' => null,
        ]);
        Calon::create([
            'id' => 2,
            'no_online' => 'BELUM-VALIDASI',
            'nama' => 'Calon Belum Validasi',
            'tgl_lahir' => '2005-02-02',
            'tem_lahir' => 'Bojonegoro',
        ]);
    }

    public function test_pokok_validasi_filter_sudah_and_belum(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin, 'web');

        // Filter status validasi = sudah
        $responseSudah = $this->get(route('pokok', ['validasi' => 'sudah']));
        $responseSudah->assertOk();
        $responseSudah->assertSee('Calon Tervalidasi');
        $responseSudah->assertDontSee('Calon Belum Validasi');

        // Filter status validasi = belum
        $responseBelum = $this->get(route('pokok', ['validasi' => 'belum']));
        $responseBelum->assertOk();
        $responseBelum->assertSee('Calon Belum Validasi');
        $responseBelum->assertDontSee('Calon Tervalidasi');
    }

    public function test_superadmin_can_export_all_and_filtered_data_pokok(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin, 'web');

        Excel::fake();

        // Export Semua
        $this->post(route('pokok.exportAll'));
        Excel::assertDownloaded('data-pokok-semua.xlsx', function (PokokExport $export) {
            $this->assertSame(2, $export->query()->count());
            return true;
        });

        // Export by Filter (validasi = sudah)
        $this->post(route('pokok.exportFilter', ['validasi' => 'sudah']));
        Excel::assertDownloaded('data-pokok.xlsx', function (PokokExport $export) {
            $this->assertSame(1, $export->query()->count());
            return true;
        });
    }

    public function test_user_can_export_all_and_filtered_data_calon(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'kodim' => 'KODIM 0814',
        ]);
        $this->actingAs($admin, 'web');

        Excel::fake();

        // Export Semua Calon
        $this->post(route('calon.data.exportAll'));
        Excel::assertDownloaded('calon.xlsx', function (DataExport $export) {
            $html = $export->view()->render();
            $this->assertStringContainsString('<td>no_animo_baru</td>', $html);
            $this->assertStringContainsString('<td>BA/90001</td>', $html);
            return true;
        });

        // Export by Filter (validasi = belum)
        $this->post(route('calon.data.exportFilter', ['validasi' => 'belum']));
        Excel::assertDownloaded('calon_filter.xlsx', function (DataExport $export) {
            $view = $export->view();
            $data = $view->getData()['data'];
            $this->assertCount(1, $data);
            $this->assertSame('Calon Belum Validasi', $data->first()->nama);
            return true;
        });

        // Export CSV Semua (mengikuti format CSV lama tanpa no_animo_baru)
        $this->post(route('calon.data.exportCsvAll'));
        Excel::assertDownloaded('calon.csv', function (CalonExport $export) {
            $view = $export->view();
            $this->assertSame('export.calon', $view->name());
            $this->assertSame(['delimiter' => ';'], $export->getCsvSettings());
            $this->assertCount(2, $view->getData()['data']);
            $html = $view->render();
            $this->assertStringNotContainsString('<td>no_animo_baru</td>', $html);
            // Kolom no_online sekarang berisi no_animo asli (bukan no_animo_baru).
            $this->assertStringContainsString('<td>no_animo</td>', $html);
            $this->assertStringContainsString('<td>BA/00001</td>', $html);
            $this->assertStringNotContainsString('<td>BA/90001</td>', $html);
            return true;
        });

        // Export CSV by Filter (validasi = belum)
        $this->post(route('calon.data.exportCsvFilter', ['validasi' => 'belum']));
        Excel::assertDownloaded('calon_filter.csv', function (CalonExport $export) {
            $view = $export->view();
            $data = $view->getData()['data'];
            $this->assertSame('export.calon', $view->name());
            $this->assertSame(['delimiter' => ';'], $export->getCsvSettings());
            $this->assertCount(1, $data);
            $this->assertSame('Calon Belum Validasi', $data->first()->nama);
            return true;
        });
    }

    public function test_export_filter_returns_danger_when_no_matching_records(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin, 'web');

        // Non-existent filter on pokok
        $responsePokok = $this->from(route('pokok'))->post(route('pokok.exportFilter', ['q' => 'NONEXISTENT']));
        $responsePokok->assertRedirect(route('pokok'));
        $responsePokok->assertSessionHas('danger', 'Tidak ada data pokok sesuai filter untuk diexport.');

        // Non-existent filter on calon
        $responseCalon = $this->from(route('calon'))->post(route('calon.data.exportFilter', ['q' => 'NONEXISTENT']));
        $responseCalon->assertRedirect(route('calon'));
        $responseCalon->assertSessionHas('danger', 'Tidak ada data calon sesuai filter untuk diexport.');

        // Non-existent filter on calon CSV
        $responseCalonCsv = $this->from(route('calon'))->post(route('calon.data.exportCsvFilter', ['q' => 'NONEXISTENT']));
        $responseCalonCsv->assertRedirect(route('calon'));
        $responseCalonCsv->assertSessionHas('danger', 'Tidak ada data calon sesuai filter untuk diexport.');
    }

    public function test_pokok_and_calon_jenis_filters_and_exports_follow_no_validasi(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin, 'web');

        // Pendaftar awal CABA yang mendapat nomor validasi CATA (/TA)
        Pokok::create([
            'id' => 10,
            'no_animo' => 'BA/00010',
            'no_online' => '082.00010/TA',
            'nama' => 'Pokok Caba Jadi Cata',
            'jenis_pendaftaran' => 'CABA PK PRIA',
            'kodim' => 'KODIM 0814',
            'status' => 'Tervalidasi / Sedang Seleksi',
            'validated_at' => now(),
        ]);
        Calon::create([
            'id' => 10,
            'no_online' => '082.00010/TA',
            'nama' => 'Pokok Caba Jadi Cata',
            'tgl_lahir' => '2005-03-03',
            'tem_lahir' => 'Jombang',
            'validated_at' => now(),
        ]);

        // Pendaftar awal CATA yang mendapat nomor validasi CABA (/BA)
        Pokok::create([
            'id' => 11,
            'no_animo' => 'TA/00011',
            'no_online' => '082.00011/BA',
            'nama' => 'Pokok Cata Jadi Caba',
            'jenis_pendaftaran' => 'CATA PK PRIA',
            'kodim' => 'KODIM 0814',
            'status' => 'Tervalidasi / Sedang Seleksi',
            'validated_at' => now(),
        ]);
        Calon::create([
            'id' => 11,
            'no_online' => '082.00011/BA',
            'nama' => 'Pokok Cata Jadi Caba',
            'tgl_lahir' => '2005-04-04',
            'tem_lahir' => 'Jombang',
            'validated_at' => now(),
        ]);

        // Filter Data Pokok mengikuti no_online (/TA -> CATA, /BA -> CABA), belum validasi tetap ikut no_animo
        $this->get(route('pokok', ['jenis' => 'CATA']))
            ->assertOk()
            ->assertSee('Pokok Caba Jadi Cata')
            ->assertSee('Calon Belum Validasi')
            ->assertDontSee('Pokok Cata Jadi Caba')
            ->assertDontSee('Calon Tervalidasi');

        $this->get(route('pokok', ['jenis' => 'CABA']))
            ->assertOk()
            ->assertSee('Pokok Cata Jadi Caba')
            ->assertSee('Calon Tervalidasi')
            ->assertDontSee('Pokok Caba Jadi Cata')
            ->assertDontSee('Calon Belum Validasi');

        // Filter Data Calon mengikuti no_online
        $this->get(route('calon', ['jenis' => 'CATA']))
            ->assertOk()
            ->assertSee('Pokok Caba Jadi Cata')
            ->assertSee('Calon Belum Validasi')
            ->assertDontSee('Pokok Cata Jadi Caba')
            ->assertDontSee('Calon Tervalidasi');

        $this->get(route('calon', ['jenis' => 'CABA']))
            ->assertOk()
            ->assertSee('Pokok Cata Jadi Caba')
            ->assertSee('Calon Tervalidasi')
            ->assertDontSee('Pokok Caba Jadi Cata')
            ->assertDontSee('Calon Belum Validasi');

        Excel::fake();

        $this->post(route('pokok.exportFilter', ['jenis' => 'CATA']));
        Excel::assertDownloaded('data-pokok.xlsx', function (PokokExport $export) {
            $names = $export->query()->pluck('nama')->all();
            $this->assertContains('Pokok Caba Jadi Cata', $names);
            $this->assertContains('Calon Belum Validasi', $names);
            $this->assertNotContains('Pokok Cata Jadi Caba', $names);
            return true;
        });

        $this->post(route('calon.data.exportFilter', ['jenis' => 'CABA']));
        Excel::assertDownloaded('calon_filter.xlsx', function (DataExport $export) {
            $names = $export->view()->getData()['data']->pluck('nama')->all();
            $this->assertContains('Pokok Cata Jadi Caba', $names);
            $this->assertContains('Calon Tervalidasi', $names);
            $this->assertNotContains('Pokok Caba Jadi Cata', $names);
            return true;
        });

        $this->post(route('calon.data.exportCsvFilter', ['jenis' => 'CATA']));
        Excel::assertDownloaded('calon_filter.csv', function (CalonExport $export) {
            $names = $export->view()->getData()['data']->pluck('nama')->all();
            $this->assertContains('Pokok Caba Jadi Cata', $names);
            $this->assertContains('Calon Belum Validasi', $names);
            $this->assertNotContains('Pokok Cata Jadi Caba', $names);
            return true;
        });
    }
}
