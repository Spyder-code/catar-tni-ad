<?php

namespace Tests\Feature;

use App\Models\BelumEkgSubmission;
use App\Models\MelengkapiAdministrasiSubmission;
use App\Models\Pokok;
use App\Models\SudahEkgBelumPanpusSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class StandaloneMonitoringPortalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        require_once database_path('migrations/2014_10_12_000000_create_users_table.php');
        require_once database_path('migrations/2020_06_10_171053_create_pokoks_table.php');
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');
        require_once database_path('migrations/2022_05_13_130253_create_landing_pages_table.php');

        (new \CreateUsersTable)->up();
        (require database_path('migrations/2026_11_14_000001_add_admin_roles_to_users.php'))->up();
        (new \CreatePokoksTable)->up();
        (new \CreateSettingsTable)->up();
        (new \CreateLandingPagesTable)->up();
        (require database_path('migrations/2026_12_15_000001_create_calon_monitoring_tables.php'))->up();
        (require database_path('migrations/2026_12_15_000002_add_status_konfirmasi_to_monitoring_tables.php'))->up();

        DB::table('settings')->insert(['id' => 1]);
    }

    public function test_landing_page_does_not_link_to_standalone_urls(): void
    {
        $res = $this->get(route('login'));
        $res->assertOk();
        $res->assertDontSee('/belum-ekg', false);
        $res->assertDontSee('/melengkapi-administrasi', false);
        $res->assertDontSee('/sudah-ekg-belum-panpus', false);
    }

    public function test_belum_ekg_login_validation_submission_and_question_card(): void
    {
        $pokok = Pokok::create([
            'no_animo' => 'BA-001',
            'no_online' => '082.00001/BA',
            'nama' => 'Budi Santoso',
            'tem_lahir' => 'Surabaya',
            'tgl_lahir' => '17-08-2005',
        ]);

        // Wrong birth date rejected
        $this->post(route('portal.belum-ekg.login'), [
            'no_pendaftaran' => '082.00001/BA',
            'tgl_lahir' => '18-08-2005',
        ])->assertRedirect(route('portal.belum-ekg'))
            ->assertSessionHas('danger');

        // Correct no_online & tgl_lahir dd-mm-yyyy succeeds
        $this->post(route('portal.belum-ekg.login'), [
            'no_pendaftaran' => '082.00001/BA',
            'tgl_lahir' => '17-08-2005',
        ])->assertRedirect(route('portal.belum-ekg'));

        $page = $this->get(route('portal.belum-ekg'));
        $page->assertOk();
        $page->assertSee('Budi Santoso');
        $page->assertSee('082.00001/BA');
        $page->assertSee('Surabaya, 17-08-2005');
        $page->assertSee('Apakah Sudah EKG?');
        $page->assertSee('Apakah Sudah Masuk Pusat?');
        $page->assertSee(route('portal.sudah-ekg-belum-panpus'), false);

        // Required fields enforced
        $this->post(route('portal.belum-ekg.store'), [])
            ->assertSessionHasErrors(['tanggal_ekg_awal', 'tanggal_ekg_akhir', 'keterangan']);

        // Valid submission saved with status konfirmasi
        $this->post(route('portal.belum-ekg.store'), [
            'sudah_ekg' => 'Belum',
            'sudah_masuk_pusat' => 'Belum',
            'tanggal_ekg_awal' => '10-12-2026',
            'tanggal_ekg_akhir' => '12-12-2026',
            'keterangan' => 'Demam tinggi saat jadwal pertama',
        ])->assertRedirect(route('portal.belum-ekg'))
            ->assertSessionHas('success');

        $submission = BelumEkgSubmission::first();
        $this->assertNotNull($submission);
        $this->assertSame($pokok->id, $submission->pokok_id);
        $this->assertSame('Belum', $submission->sudah_ekg);
        $this->assertSame('Belum', $submission->sudah_masuk_pusat);
        $this->assertSame('2026-12-10', $submission->tanggal_ekg_awal->format('Y-m-d'));
        $this->assertSame('2026-12-12', $submission->tanggal_ekg_akhir->format('Y-m-d'));
        $this->assertSame('Demam tinggi saat jadwal pertama', $submission->keterangan);
    }

    public function test_melengkapi_administrasi_requires_pdf_and_saves_file(): void
    {
        Storage::fake('local');

        Pokok::create([
            'no_animo' => 'BA-002',
            'no_online' => '082.00002/BA',
            'nama' => 'Siti Aminah',
            'tem_lahir' => 'Malang',
            'tgl_lahir' => '2006-05-10',
        ]);

        $this->post(route('portal.melengkapi-administrasi.login'), [
            'no_pendaftaran' => '082.00002/BA',
            'tgl_lahir' => '10-05-2006',
        ])->assertRedirect(route('portal.melengkapi-administrasi'));

        $page = $this->get(route('portal.melengkapi-administrasi'));
        $page->assertOk();
        $page->assertSee('Siti Aminah');
        $page->assertSee('082.00002/BA');
        $page->assertSee('Malang, 10-05-2006');
        $page->assertSee('Apakah Sudah EKG?');
        $page->assertSee('Apakah Sudah Masuk Pusat?');

        // Non-PDF rejected
        $this->post(route('portal.melengkapi-administrasi.store'), [
            'tanggal_masuk_pusat' => '14-12-2026',
            'keterangan' => 'Kurang ijazah legalisir',
            'file_kekurangan' => UploadedFile::fake()->create('berkas.jpg', 500, 'image/jpeg'),
        ])->assertSessionHasErrors('file_kekurangan');

        // Valid PDF <= 10MB succeeds
        $this->post(route('portal.melengkapi-administrasi.store'), [
            'tanggal_masuk_pusat' => '14-12-2026',
            'keterangan' => 'Kurang ijazah legalisir',
            'file_kekurangan' => UploadedFile::fake()->create('kekurangan.pdf', 1024, 'application/pdf'),
        ])->assertRedirect(route('portal.melengkapi-administrasi'))
            ->assertSessionHas('success');

        $submission = MelengkapiAdministrasiSubmission::first();
        $this->assertNotNull($submission);
        $this->assertSame('kekurangan.pdf', $submission->file_kekurangan_original_name);
        Storage::disk('local')->assertExists($submission->file_kekurangan);
    }

    public function test_sudah_ekg_belum_panpus_allows_optional_panpus_fields(): void
    {
        Pokok::create([
            'no_animo' => 'TA-003',
            'no_online' => '082.00003/TA',
            'nama' => 'Andi Wijaya',
            'tem_lahir' => 'Kediri',
            'tgl_lahir' => '01-03-2005',
        ]);

        $this->post(route('portal.sudah-ekg-belum-panpus.login'), [
            'no_pendaftaran' => '082.00003/TA',
            'tgl_lahir' => '01-03-2005',
        ])->assertRedirect(route('portal.sudah-ekg-belum-panpus'));

        $page = $this->get(route('portal.sudah-ekg-belum-panpus'));
        $page->assertOk();
        $page->assertSee('Andi Wijaya');
        $page->assertSee('Apakah Sudah EKG?');
        $page->assertSee('Apakah Sudah Masuk Pusat?');
        $page->assertSee(route('portal.belum-ekg'), false);

        // Submit without optional tanggal_masuk_panpus and keterangan_panpus
        $this->post(route('portal.sudah-ekg-belum-panpus.store'), [
            'tanggal_ekg_awal' => '05-12-2026',
            'tanggal_ekg_pelaksanaan' => '07-12-2026',
            'keterangan_ekg' => 'Izin keluarga',
        ])->assertRedirect(route('portal.sudah-ekg-belum-panpus'))
            ->assertSessionHas('success');

        $submission = SudahEkgBelumPanpusSubmission::first();
        $this->assertNotNull($submission);
        $this->assertNull($submission->tanggal_masuk_panpus);
        $this->assertNull($submission->keterangan_panpus);
    }

    public function test_monitoring_menus_and_routes_are_only_accessible_by_superadmin(): void
    {
        Storage::fake('local');

        $pokok = Pokok::create([
            'no_animo' => 'BA-010',
            'no_online' => '082.00010/BA',
            'nama' => 'Calon Monitor',
            'tem_lahir' => 'Jombang',
            'tgl_lahir' => '12-12-2005',
        ]);

        BelumEkgSubmission::create([
            'pokok_id' => $pokok->id,
            'no_online' => '082.00010/BA',
            'nama' => 'Calon Monitor',
            'tem_lahir' => 'Jombang',
            'tgl_lahir' => '12-12-2005',
            'tanggal_ekg_awal' => '2026-12-10',
            'tanggal_ekg_akhir' => '2026-12-12',
            'keterangan' => 'Sakit',
        ]);

        $pdfPath = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')->store('melengkapi-administrasi');
        $adm = MelengkapiAdministrasiSubmission::create([
            'pokok_id' => $pokok->id,
            'no_online' => '082.00010/BA',
            'nama' => 'Calon Monitor',
            'tem_lahir' => 'Jombang',
            'tgl_lahir' => '12-12-2005',
            'tanggal_masuk_pusat' => '2026-12-14',
            'keterangan' => 'Kurang SKCK',
            'file_kekurangan' => $pdfPath,
            'file_kekurangan_original_name' => 'doc.pdf',
        ]);

        SudahEkgBelumPanpusSubmission::create([
            'pokok_id' => $pokok->id,
            'no_online' => '082.00010/BA',
            'nama' => 'Calon Monitor',
            'tem_lahir' => 'Jombang',
            'tgl_lahir' => '12-12-2005',
            'tanggal_ekg_awal' => '2026-12-05',
            'tanggal_ekg_pelaksanaan' => '2026-12-07',
            'keterangan_ekg' => 'Bentrok ujian',
            'tanggal_masuk_panpus' => '2026-12-20',
            'keterangan_panpus' => 'Sakit',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        // Regular admin cannot access monitoring routes or see sidebar menus
        $this->actingAs($admin);
        $this->get(route('monitoring.belum-ekg'))->assertForbidden();
        $this->get(route('monitoring.melengkapi-administrasi'))->assertForbidden();
        $this->get(route('monitoring.melengkapi-administrasi.file', $adm->id))->assertForbidden();
        $this->get(route('monitoring.sudah-ekg-belum-panpus'))->assertForbidden();
        $this->get(route('pokok'))
            ->assertOk()
            ->assertDontSee(route('monitoring.belum-ekg'), false);

        // Superadmin can access all 3 monitoring menus, detail data, and PDF download
        $this->actingAs($superadmin);
        $this->get(route('monitoring.belum-ekg'))
            ->assertOk()
            ->assertSee('Calon Monitor')
            ->assertSee('082.00010/BA')
            ->assertSee(route('monitoring.belum-ekg'), false)
            ->assertSee(route('monitoring.melengkapi-administrasi'), false)
            ->assertSee(route('monitoring.sudah-ekg-belum-panpus'), false);

        $this->get(route('monitoring.melengkapi-administrasi'))
            ->assertOk()
            ->assertSee('Calon Monitor')
            ->assertSee('Kurang SKCK');

        $this->get(route('monitoring.melengkapi-administrasi.file', $adm->id))
            ->assertOk();

        $this->get(route('monitoring.sudah-ekg-belum-panpus'))
            ->assertOk()
            ->assertSee('Calon Monitor')
            ->assertSee('20-12-2026');
    }

    public function test_monitoring_excel_exports_require_superadmin_and_match_exact_columns(): void
    {
        Storage::fake('local');
        Excel::fake();
        Excel::matchByRegex();

        $pokok = Pokok::create([
            'no_animo' => 'BA-020',
            'no_online' => '082.00020/BA',
            'nama' => 'Calon Export',
            'tem_lahir' => 'Surabaya',
            'tgl_lahir' => '05-05-2005',
        ]);

        $pdfPath = UploadedFile::fake()->create('berkas.pdf', 100, 'application/pdf')->store('melengkapi-administrasi');
        BelumEkgSubmission::create([
            'pokok_id' => $pokok->id,
            'no_online' => '082.00020/BA',
            'nama' => 'Calon Export',
            'tem_lahir' => 'Surabaya',
            'tgl_lahir' => '05-05-2005',
            'sudah_ekg' => 'Belum',
            'sudah_masuk_pusat' => 'Belum',
            'tanggal_ekg_awal' => '2026-12-01',
            'tanggal_ekg_akhir' => '2026-12-03',
            'keterangan' => 'Belum sempat hadir',
        ]);
        $adm = MelengkapiAdministrasiSubmission::create([
            'pokok_id' => $pokok->id,
            'no_online' => '082.00020/BA',
            'nama' => 'Calon Export',
            'tem_lahir' => 'Surabaya',
            'tgl_lahir' => '05-05-2005',
            'sudah_ekg' => 'Sudah',
            'sudah_masuk_pusat' => 'Sudah',
            'tanggal_masuk_pusat' => '2026-12-14',
            'keterangan' => 'Kurang SKCK & Ijazah',
            'file_kekurangan' => $pdfPath,
            'file_kekurangan_original_name' => 'berkas.pdf',
        ]);

        SudahEkgBelumPanpusSubmission::create([
            'pokok_id' => $pokok->id,
            'no_online' => '082.00020/BA',
            'nama' => 'Calon Export',
            'tem_lahir' => 'Surabaya',
            'tgl_lahir' => '05-05-2005',
            'sudah_ekg' => 'Sudah',
            'sudah_masuk_pusat' => 'Belum',
            'tanggal_ekg_awal' => '2026-12-05',
            'tanggal_ekg_pelaksanaan' => '2026-12-08',
            'keterangan_ekg' => 'Bentrok ujian sekolah',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($admin);
        $this->get(route('monitoring.belum-ekg.export'))->assertForbidden();
        $this->get(route('monitoring.melengkapi-administrasi.export'))->assertForbidden();
        $this->get(route('monitoring.sudah-ekg-belum-panpus.export'))->assertForbidden();

        $this->actingAs($superadmin);

        $this->get(route('monitoring.belum-ekg.export'));
        Excel::assertDownloaded('/^belum_ekg_.*\.xlsx$/', function (\App\Exports\BelumEkgExport $export) {
            $html = $export->view()->render();
            $this->assertStringContainsString('<th>NO</th>', $html);
            $this->assertStringContainsString('<th>NO DAFTAR</th>', $html);
            $this->assertStringContainsString('<th>NAMA</th>', $html);
            $this->assertStringContainsString('<th>TEMPAT TANGGAL LAHIR</th>', $html);
            $this->assertStringContainsString('<th>SUDAH EKG</th>', $html);
            $this->assertStringContainsString('<th>SUDAH MASUK PUSAT</th>', $html);
            $this->assertStringContainsString('<th>TGL EKG AWAL</th>', $html);
            $this->assertStringContainsString('<th>TGL EKG AKHIR</th>', $html);
            $this->assertStringContainsString('<th>KETERANGAN</th>', $html);
            $this->assertStringContainsString('<th>TGL SUBMIT</th>', $html);
            $this->assertStringContainsString('082.00020/BA', $html);
            $this->assertStringContainsString('Surabaya, 05-05-2005', $html);
            $this->assertStringContainsString('01-12-2026', $html);
            $this->assertStringContainsString('03-12-2026', $html);
            $this->assertStringContainsString('Belum sempat hadir', $html);
            return true;
        });

        $this->get(route('monitoring.melengkapi-administrasi.export'));
        Excel::assertDownloaded('/^melengkapi_administrasi_.*\.xlsx$/', function (\App\Exports\MelengkapiAdministrasiExport $export) use ($adm) {
            $html = $export->view()->render();
            $this->assertStringContainsString('<th>NO</th>', $html);
            $this->assertStringContainsString('<th>NO DAFTAR</th>', $html);
            $this->assertStringContainsString('<th>NAMA</th>', $html);
            $this->assertStringContainsString('<th>TEMPAT TANGGAL LAHIR</th>', $html);
            $this->assertStringContainsString('<th>SUDAH EKG</th>', $html);
            $this->assertStringContainsString('<th>SUDAH MASUK PUSAT</th>', $html);
            $this->assertStringContainsString('<th>TGL MASUK PUSAT</th>', $html);
            $this->assertStringContainsString('<th>LINK PDF</th>', $html);
            $this->assertStringContainsString('<th>KETERANGAN</th>', $html);
            $this->assertStringContainsString('<th>TGL SUBMIT</th>', $html);
            $this->assertStringContainsString('082.00020/BA', $html);
            $this->assertStringContainsString('Surabaya, 05-05-2005', $html);
            $this->assertStringContainsString('14-12-2026', $html);
            $this->assertStringContainsString(route('monitoring.melengkapi-administrasi.file', $adm->id), $html);
            $this->assertStringContainsString('Kurang SKCK &amp; Ijazah', $html);
            return true;
        });

        $this->get(route('monitoring.sudah-ekg-belum-panpus.export'));
        Excel::assertDownloaded('/^sudah_ekg_belum_panpus_.*\.xlsx$/', function (\App\Exports\SudahEkgBelumPanpusExport $export) {
            $html = $export->view()->render();
            $this->assertStringContainsString('<th>NO</th>', $html);
            $this->assertStringContainsString('<th>NO DAFTAR</th>', $html);
            $this->assertStringContainsString('<th>NAMA</th>', $html);
            $this->assertStringContainsString('<th>TEMPAT TANGGAL LAHIR</th>', $html);
            $this->assertStringContainsString('<th>SUDAH EKG</th>', $html);
            $this->assertStringContainsString('<th>SUDAH MASUK PUSAT</th>', $html);
            $this->assertStringContainsString('<th>TGL EKG AWAL</th>', $html);
            $this->assertStringContainsString('<th>TGL EKG PELAKSANAAN</th>', $html);
            $this->assertStringContainsString('<th>KETERANGAN</th>', $html);
            $this->assertStringContainsString('<th>TGL SUBMIT</th>', $html);
            $this->assertStringContainsString('082.00020/BA', $html);
            $this->assertStringContainsString('Surabaya, 05-05-2005', $html);
            $this->assertStringContainsString('05-12-2026', $html);
            $this->assertStringContainsString('08-12-2026', $html);
            $this->assertStringContainsString('Bentrok ujian sekolah', $html);
            return true;
        });
    }
}
