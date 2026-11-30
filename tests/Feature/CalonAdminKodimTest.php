<?php

namespace Tests\Feature;

use App\Models\Calon;
use App\Models\Pokok;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class CalonAdminKodimTest extends TestCase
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
        DB::table('settings')->insert(['id' => 1]);

        // Create Pokok and matching Calon records
        $pokok1 = Pokok::create([
            'id' => 1,
            'no_animo' => 'ANIMO-0814',
            'no_online' => 'ONLINE-0814',
            'nama' => 'Calon Jombang',
            'kodim' => 'KODIM 0814/JOMBANG',
        ]);
        Calon::create([
            'id' => 1,
            'no_online' => 'ONLINE-0814',
            'nama' => 'Calon Jombang',
            'tgl_lahir' => '2005-01-01',
            'tem_lahir' => 'Jombang',
        ]);

        $pokok2 = Pokok::create([
            'id' => 2,
            'no_animo' => 'ANIMO-0813',
            'no_online' => 'ONLINE-0813',
            'nama' => 'Calon Bojonegoro',
            'kodim' => 'KODIM 0813/BOJONEGORO',
        ]);
        Calon::create([
            'id' => 2,
            'no_online' => 'ONLINE-0813',
            'nama' => 'Calon Bojonegoro',
            'tgl_lahir' => '2005-02-02',
            'tem_lahir' => 'Bojonegoro',
        ]);
    }

    public function test_admin_sees_all_calon_and_actions_reflect_validation_status(): void
    {
        Calon::find(1)->update(['no_online' => '082.00001/BA']);
        $admin = User::factory()->create([
            'role' => 'admin',
            'kodim' => 'KODIM 0814/JOMBANG',
        ]);
        $this->actingAs($admin);

        $response = $this->get(route('calon'));
        $response->assertOk();

        // Admin sees all calon without kodim restrictions
        $response->assertSee('Calon Jombang');
        $response->assertSee('Calon Bojonegoro');

        // Table has row number column on the far left and no ID column
        $response->assertSee('<th class="pokok-no">No</th>', false);
        $response->assertDontSee('<th class="pokok-id">', false);
        $response->assertDontSee('<span>ID</span>', false);

        // Column has "No animo" and animo values
        $response->assertSee('No animo');
        $response->assertSee('ANIMO-0814');
        $response->assertSee('ANIMO-0813');

        // Unvalidated calon has "Cek" button
        $response->assertSee('>Cek<', false);
        // Validated calon does not have any buttons
        $response->assertDontSee('Edit Data');
        $response->assertDontSee('Batalkan validasi');
        $response->assertDontSee('Surat Pendaftaran');

        // Table style uses pokok table shell and table classes
        $response->assertSee('pokok-table-shell', false);
        $response->assertSee('pokok-table', false);

        // Both Excel and CSV export buttons are present
        $response->assertSee('Export Excel Semua');
        $response->assertSee('Export CSV Semua');
        $response->assertSee('Export Excel by Filter');
        $response->assertSee('Export CSV by Filter');
        $response->assertSee('Export Terpilih (Excel)');
        $response->assertSee('Export Terpilih (CSV)');

        // Admin cannot see "Hapus Semua"
        $response->assertDontSee('Hapus Semua');
    }

    public function test_search_and_validation_filters_across_all_calon(): void
    {
        Pokok::find(1)->update(['no_animo' => 'BA-0814']);
        Pokok::find(2)->update(['no_animo' => 'TA-0813']);
        Calon::find(1)->update(['no_online' => '082.00001/BA']);
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM 0814/JOMBANG']);
        $this->actingAs($admin);

        $this->get(route('calon', ['q' => '00001', 'jenis' => 'CABA', 'validasi' => 'sudah']))
            ->assertOk()->assertSee('082.00001/BA')->assertSee('Calon Jombang')->assertDontSee('Calon Bojonegoro');
        $this->get(route('calon', ['validasi' => 'belum']))
            ->assertOk()->assertDontSee('Calon Jombang')->assertSee('Calon Bojonegoro');
        $response = $this->get(route('calon', ['q' => 'Calon Bojonegoro']))->assertOk();
        $this->assertSame(1, $response->viewData('data')->total());
    }

    public function test_superadmin_sees_all_calon_and_delete_all_button(): void
    {
        $superadmin = User::factory()->create([
            'role' => 'superadmin',
        ]);
        $this->actingAs($superadmin);

        $response = $this->get(route('calon'));
        $response->assertOk();

        $response->assertSee('Calon Jombang');
        $response->assertSee('Calon Bojonegoro');
        $response->assertSee('ANIMO-0814');
        $response->assertSee('ANIMO-0813');
        $response->assertSee('Hapus Semua');
    }

    public function test_admin_cannot_delete_calon_from_another_kodim(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'kodim' => 'KODIM 0814/JOMBANG',
        ]);
        $this->actingAs($admin);

        // Calon ID 2 belongs to Bojonegoro
        $this->delete(route('calon.destroy'), ['id' => 2])
            ->assertForbidden();

        $this->assertDatabaseHas('calon', ['id' => 2]);

        // Calon ID 1 belongs to Jombang (admin's kodim)
        $this->delete(route('calon.destroy'), ['id' => 1])
            ->assertRedirect();

        $this->assertDatabaseMissing('calon', ['id' => 1]);
    }

    public function test_admin_export_includes_all_calon(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'kodim' => 'KODIM 0814/JOMBANG',
        ]);
        $this->actingAs($admin);

        Excel::fake();

        $this->post(route('calon.data.exportAll'));

        Excel::assertDownloaded('calon.xlsx', function (\App\Exports\DataExport $export) {
            $view = $export->view();
            $data = $view->getData()['data'];
            $names = $data->pluck('nama')->all();
            return $names === ['Calon Jombang', 'Calon Bojonegoro'];
        });

        // Even when admin passes ID 1 and ID 2 to export selected:
        $this->post(route('calon.data.export'), ['calon' => [1, 2]]);

        Excel::assertDownloaded('calon.xlsx', function (\App\Exports\DataExport $export) {
            $view = $export->view();
            $data = $view->getData()['data'];
            $names = $data->pluck('nama')->all();
            return $names === ['Calon Jombang', 'Calon Bojonegoro'];
        });

        // CSV export all and selected use legacy CalonExport (semicolon delimiter + export.calon view)
        $this->post(route('calon.data.exportCsvAll'));

        Excel::assertDownloaded('calon.csv', function (\App\Exports\CalonExport $export) {
            $view = $export->view();
            $names = $view->getData()['data']->pluck('nama')->all();
            return $view->name() === 'export.calon'
                && $export->getCsvSettings() === ['delimiter' => ';']
                && $names === ['Calon Jombang', 'Calon Bojonegoro'];
        });

        $this->post(route('calon.data.exportCsv'), ['calon' => [1, 2]]);

        Excel::assertDownloaded('calon.csv', function (\App\Exports\CalonExport $export) {
            $view = $export->view();
            $names = $view->getData()['data']->pluck('nama')->all();
            return $view->name() === 'export.calon'
                && $export->getCsvSettings() === ['delimiter' => ';']
                && $names === ['Calon Jombang', 'Calon Bojonegoro'];
        });
    }

    public function test_admin_cannot_delete_all_calon(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'kodim' => 'KODIM 0814/JOMBANG',
        ]);
        $this->actingAs($admin);

        $this->post(route('calon.deleteAll'))->assertForbidden();
        $this->assertDatabaseHas('calon', ['id' => 1]);
        $this->assertDatabaseHas('calon', ['id' => 2]);
    }

    public function test_calon_can_be_sorted_and_entries_per_page_can_be_changed(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);

        // Sort by nama asc
        $responseAsc = $this->get(route('calon', ['sort' => 'nama', 'direction' => 'asc']));
        $responseAsc->assertOk();
        $this->assertSame('Calon Bojonegoro', $responseAsc->viewData('data')->first()->nama);

        // Sort by nama desc
        $responseDesc = $this->get(route('calon', ['sort' => 'nama', 'direction' => 'desc']));
        $responseDesc->assertOk();
        $this->assertSame('Calon Jombang', $responseDesc->viewData('data')->first()->nama);

        // Sort by no_animo asc
        $responseAnimo = $this->get(route('calon', ['sort' => 'no_animo', 'direction' => 'asc']));
        $responseAnimo->assertOk();
        $this->assertSame('ANIMO-0813', $responseAnimo->viewData('data')->first()->no_animo);

        // Test per_page selector
        $responsePerPage = $this->get(route('calon', ['per_page' => 10]));
        $responsePerPage->assertOk();
        $this->assertSame(10, $responsePerPage->viewData('data')->perPage());
        $responsePerPage->assertSee('calon-per-page', false);
    }

    public function test_pokok_can_be_sorted_and_entries_per_page_can_be_changed(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);

        // Sort by nama asc
        $responseAsc = $this->get(route('pokok', ['sort' => 'nama', 'direction' => 'asc']));
        $responseAsc->assertOk();
        $this->assertSame('Calon Bojonegoro', $responseAsc->viewData('data')->first()->nama);

        // Sort by nama desc
        $responseDesc = $this->get(route('pokok', ['sort' => 'nama', 'direction' => 'desc']));
        $responseDesc->assertOk();
        $this->assertSame('Calon Jombang', $responseDesc->viewData('data')->first()->nama);

        // Per page selector
        $responsePerPage = $this->get(route('pokok', ['per_page' => 25]));
        $responsePerPage->assertOk();
        $this->assertSame(25, $responsePerPage->viewData('data')->perPage());
        $responsePerPage->assertSee('filter-per-page', false);

        // Sort by created_at asc and desc
        DB::table('pokok')->where('id', 1)->update(['created_at' => '2026-01-01 10:00:00']);
        DB::table('pokok')->where('id', 2)->update(['created_at' => '2026-02-01 10:00:00']);

        $responseCreatedAsc = $this->get(route('pokok', ['sort' => 'created_at', 'direction' => 'asc']));
        $responseCreatedAsc->assertOk();
        $this->assertSame(1, $responseCreatedAsc->viewData('data')->first()->id);
        $responseCreatedAsc->assertSee('Tgl Dibuat');
        $responseCreatedAsc->assertSee('01-01-2026 10:00');

        $responseCreatedDesc = $this->get(route('pokok', ['sort' => 'created_at', 'direction' => 'desc']));
        $responseCreatedDesc->assertOk();
        $this->assertSame(2, $responseCreatedDesc->viewData('data')->first()->id);

        // Filter by created_at date
        $responseFilterDate = $this->get(route('pokok', ['created_at' => '2026-01-01']));
        $responseFilterDate->assertOk();
        $this->assertCount(1, $responseFilterDate->viewData('data'));
        $this->assertSame(1, $responseFilterDate->viewData('data')->first()->id);
    }

    public function test_input_tb_bb_tindik_tatto_pada_formulir_dan_sinkronisasi(): void
    {
        $pokok = Pokok::find(1);
        $pokok->update(['tb' => '170', 'bb' => '65']);

        $calon = Calon::find(1);
        $calon->update(['tb' => '170', 'bb' => '65', 'tindik' => 'Tidak Ada', 'tatto' => 'Tidak Ada']);

        // Check as logged-in calon
        $this->actingAs($pokok, 'calon');
        $response = $this->get(route('calon.form'));
        $response->assertOk();
        $response->assertSee('name="calon[tb]"', false);
        $response->assertSee('name="calon[bb]"', false);
        $response->assertSee('name="calon[tindik]"', false);
        $response->assertSee('name="calon[tatto]"', false);
        $response->assertSee('Tinggi Badan (cm)');
        $response->assertSee('Berat Badan (kg)');
        $response->assertSee('Tindik');
        $response->assertSee('Tato');
        $response->assertSee('<option value="Tidak Ada"', false);
        $response->assertSee('<option value="Ada"', false);

        // Update calon data with new tb, bb, tindik, tatto
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin, 'web');

        // Check as admin in verification view
        $verifyResponse = $this->get(route('calon.verify.show', $calon->id));
        $verifyResponse->assertOk();
        $verifyResponse->assertSee('name="calon[tb]"', false);
        $verifyResponse->assertSee('name="calon[bb]"', false);
        $verifyResponse->assertSee('name="calon[tindik]"', false);
        $verifyResponse->assertSee('name="calon[tatto]"', false);
    }
}
