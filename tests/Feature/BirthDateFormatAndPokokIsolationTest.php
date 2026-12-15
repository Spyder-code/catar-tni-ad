<?php

namespace Tests\Feature;

use App\Exports\PokokExport;
use App\Http\Requests\CalonRequest;
use App\Imports\PokokImport;
use App\Models\Calon;
use App\Models\Pendidikan;
use App\Models\Pokok;
use App\Models\T2020;
use App\Models\User;
use App\Models\Wali;
use App\Support\BirthDate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class BirthDateFormatAndPokokIsolationTest extends TestCase
{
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
        require_once database_path('migrations/2026_07_20_120133_wali_add_column.php');

        (new \CreateUsersTable)->up();
        (new \CreatePokoksTable)->up();
        (require database_path('migrations/2026_11_14_000001_add_admin_roles_to_users.php'))->up();
        (require database_path('migrations/2026_11_14_000002_add_nrp_to_users.php'))->up();
        (require database_path('migrations/2026_11_28_000001_add_pangkat_to_users.php'))->up();
        require_once database_path('migrations/2026_11_27_000000_add_tahun_lulus_sma_to_settings_table.php');
        (new \CreateCalonsTable)->up();
        (new \CreatePendidikansTable)->up();
        (require database_path('migrations/2026_12_15_000000_add_dikum_to_pendidikan_table.php'))->up();
        (new \CreateWalisTable)->up();
        (new \WaliAddColumn)->up();
        (new \CreateT2020STable)->up();
        (new \CreateT2019STable)->up();
        (new \CreateSettingsTable)->up();
        (require database_path('migrations/2026_11_15_000000_create_validation_counters.php'))->up();
        (require database_path('migrations/2026_11_15_000002_make_calon_validation_number_nullable.php'))->up();
        (new \AddTahunLulusSmaToSettingsTable)->up();
        (require database_path('migrations/2026_11_27_140000_add_validation_tracking_to_calon_and_pokok_tables.php'))->up();
        (require database_path('migrations/2026_11_27_160000_add_batas_waktu_batal_validasi_to_settings_table.php'))->up();

        DB::table('settings')->insert([
            'id' => 1,
            'dik' => '2026-09-01',
            'tertua' => '2004-01-01',
            'termuda' => '2009-01-01',
        ]);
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

    public function test_birth_date_helper_normalizes_various_formats_to_dmy(): void
    {
        $this->assertSame('17-08-2005', BirthDate::formatOrNull('17-08-2005'));
        $this->assertSame('17-08-2005', BirthDate::formatOrNull('2005-08-17'));
        $this->assertSame('05-08-2005', BirthDate::formatOrNull('05/08/2005'));
        $this->assertSame('05-08-2005', BirthDate::formatOrNull('5-8-2005'));
        $this->assertSame('-', BirthDate::formatDisplay(null));
        $this->assertSame('-', BirthDate::formatDisplay(''));
        $this->assertNull(BirthDate::parse('invalid-date'));
        $this->assertSame('2005-08-17', BirthDate::formatYmd('17-08-2005'));
    }

    public function test_calon_login_accepts_dmy_format_and_take_user_uses_dmy_datepicker(): void
    {
        Pokok::create([
            'no_animo' => 'BA/00001/MOJOKERTO',
            'nama' => 'Calon Uji',
            'tgl_lahir' => '13-08-2007',
        ]);

        $lookup = $this->post(route('login.takeUser'), ['no_animo' => 'BA/00001/MOJOKERTO']);
        $lookup->assertOk();
        $lookup->assertSee("dateFormat: 'd-m-Y'", false);

        $this->post(route('login.calon'), [
            'no_animo' => 'BA/00001/MOJOKERTO',
            'tgl_lahir' => '13-08-2007',
        ])->assertRedirect(route('calon.form'));

        $this->assertTrue(Auth::guard('calon')->check());
    }

    public function test_calon_store_saves_tgl_lahir_in_dmy_and_does_not_update_pokok(): void
    {
        $pokok = $this->createPokok([
            'id' => 1,
            'no_animo' => 'BA/00001/MOJOKERTO',
            'no_online' => null,
            'nama' => 'NAMA POKOK ASLI',
            'nik' => '3516000000000001',
            'tem_lahir' => 'MOJOKERTO',
            'tgl_lahir' => '17-08-2005',
            'agama' => 'ISLAM',
            'suku' => 'JAWA',
            'tb' => '168',
            'bb' => '60',
            'kodim' => 'KODIM 0815/MOJOKERTO',
        ]);

        $this->be($pokok, 'calon');

        $formRes = $this->get(route('calon.form'));
        $formRes->assertOk();
        $formRes->assertSee('No Validasi');
        $formRes->assertSee('No Animo');
        $formRes->assertSee('value="BA/00001/MOJOKERTO"', false);
        $formRes->assertSee('placeholder="-" disabled', false);
        $formRes->assertSee('(DD/MM/YYYY)', false);
        $formRes->assertSee('value="01/09/2026"', false);
        $formRes->assertSee('name="calon[dik]" value="2026-09-01"', false);

        $payload = $this->validPayload($pokok->id);
        $payload['calon']['nama'] = 'NAMA DIUBAH CALON';
        $payload['calon']['ktp'] = '3516999999999999';
        $payload['calon']['tem_lahir'] = 'JOMBANG';
        $payload['calon']['tgl_lahir'] = '20-09-2006';
        $payload['calon']['agama'] = 'KRISTEN';
        $payload['calon']['suku'] = 'MADURA';
        $payload['calon']['tb'] = '175';
        $payload['calon']['bb'] = '72';
        // Nilai umur dari client harus diabaikan dan dihitung ulang di server.
        $payload['calon']['umr'] = '99 Tahun, 99 Bulan, 99 Hari';
        $payload['calon']['u_thn'] = '99';
        $payload['calon']['u_bln'] = '99';
        $payload['calon']['u_hri'] = '99';

        $this->post(route('calon.form.store'), $payload)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $calon = Calon::findOrFail(1);
        $this->assertSame('20-09-2006', $calon->tgl_lahir);
        $this->assertSame('20', $calon->l_hri);
        $this->assertSame('09', $calon->l_bln);
        $this->assertSame('2006', $calon->l_thn);
        $this->assertSame('175', $calon->tb);
        $this->assertSame('72', $calon->bb);

        // 2006-09-20 s.d. DIK 2026-09-01 = 19 tahun 11 bulan 12 hari.
        $this->assertSame('19', $calon->u_thn);
        $this->assertSame('11', $calon->u_bln);
        $this->assertSame('12', $calon->u_hri);
        $this->assertSame('19 Tahun, 11 Bulan, 12 Hari', $calon->umr);
        $this->assertSame('Umur memenuhi persyaratan', $calon->ket_umr);
        $this->assertSame('2026-09-01', $calon->dik);

        // Pokok must remain untouched
        $pokok->refresh();
        $this->assertSame('NAMA POKOK ASLI', $pokok->nama);
        $this->assertSame('3516000000000001', $pokok->nik);
        $this->assertSame('MOJOKERTO', $pokok->tem_lahir);
        $this->assertSame('17-08-2005', $pokok->tgl_lahir);
        $this->assertSame('ISLAM', $pokok->agama);
        $this->assertSame('JAWA', $pokok->suku);
        $this->assertSame('168', $pokok->tb);
        $this->assertSame('60', $pokok->bb);
    }

    public function test_admin_update_and_submit_calon_does_not_update_pokok_personal_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM 0815/MOJOKERTO']);
        $this->actingAs($admin, 'web');

        $pokok = $this->createPokok([
            'id' => 2,
            'no_animo' => 'BA/00002/MOJOKERTO',
            'no_online' => null,
            'nama' => 'NAMA POKOK TETAP',
            'nik' => '3516111111111111',
            'tem_lahir' => 'MOJOKERTO',
            'tgl_lahir' => '10-05-2005',
            'agama' => 'ISLAM',
            'suku' => 'JAWA',
            'tb' => '170',
            'bb' => '65',
            'kodim' => 'KODIM 0815/MOJOKERTO',
            'jenis_pendaftaran' => 'CABA',
        ]);

        Calon::create([
            'id' => 2,
            'no_online' => null,
            'nama' => 'NAMA CALON AWAL',
            'ktp' => '3516222222222222',
            'tem_lahir' => 'MOJOKERTO',
            'tgl_lahir' => '2005-05-10',
            'agama' => 'ISLAM',
            'suku' => 'JAWA',
            'tb' => '170',
            'bb' => '65',
        ]);

        // Verification form shows d-m-Y birth date even if DB had Y-m-d, plus disabled No Validasi & No Animo
        $showRes = $this->get(route('calon.verify.show', 2));
        $showRes->assertOk();
        $showRes->assertSee('No Validasi');
        $showRes->assertSee('No Animo');
        $showRes->assertSee('value="BA/00002/MOJOKERTO"', false);
        $showRes->assertSee('placeholder="-" disabled', false);
        $showRes->assertSee('value="10-05-2005"', false);
        $showRes->assertSee('(DD-MM-YYYY)', false);

        $payload = $this->validPayload(2);
        $payload['calon']['nama'] = 'NAMA CALON BARU';
        $payload['calon']['ktp'] = '3516333333333333';
        $payload['calon']['tem_lahir'] = 'SURABAYA';
        $payload['calon']['tgl_lahir'] = '15-06-2006';
        $payload['calon']['agama'] = 'HINDU';
        $payload['calon']['suku'] = 'SUNDA';
        $payload['calon']['tb'] = '180';
        $payload['calon']['bb'] = '75';

        // 1. Admin update
        $this->put(route('calon.verify.update', 2), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('calon.verify.show', 2));

        $calon = Calon::findOrFail(2);
        $this->assertSame('NAMA CALON BARU', $calon->nama);
        $this->assertSame('3516333333333333', $calon->ktp);
        $this->assertSame('SURABAYA', $calon->tem_lahir);
        $this->assertSame('15-06-2006', $calon->tgl_lahir);
        $this->assertSame('HINDU', $calon->agama);
        $this->assertSame('SUNDA', $calon->suku);
        $this->assertSame('180', $calon->tb);
        $this->assertSame('75', $calon->bb);

        // Verification form displays updated Calon fields rather than stale Pokok fields
        $afterUpdateShow = $this->get(route('calon.verify.show', 2));
        $afterUpdateShow->assertOk();
        $afterUpdateShow->assertSee('value="NAMA CALON BARU"', false);
        $afterUpdateShow->assertSee('value="SURABAYA"', false);
        $afterUpdateShow->assertSee('value="15-06-2006"', false);
        $afterUpdateShow->assertSee('value="HINDU"', false);
        $afterUpdateShow->assertSee('value="SUNDA"', false);

        // Pokok personal fields must NOT change
        $pokok->refresh();
        $this->assertSame('NAMA POKOK TETAP', $pokok->nama);
        $this->assertSame('3516111111111111', $pokok->nik);
        $this->assertSame('MOJOKERTO', $pokok->tem_lahir);
        $this->assertSame('10-05-2005', $pokok->tgl_lahir);
        $this->assertSame('ISLAM', $pokok->agama);
        $this->assertSame('JAWA', $pokok->suku);
        $this->assertSame('170', $pokok->tb);
        $this->assertSame('65', $pokok->bb);

        // 2. Admin submit (validasi) with edited personal fields also must NOT overwrite Pokok personal fields
        $payload['calon']['nama'] = 'NAMA CALON VALIDASI';
        $payload['calon']['tgl_lahir'] = '25-12-2006';
        $this->from(route('calon.verify.show', 2))
            ->post(route('calon.verify.submit', 2), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('calon.verify.show', 2));

        $calon->refresh();
        $pokok->refresh();
        $this->assertSame('NAMA CALON VALIDASI', $calon->nama);
        $this->assertSame('25-12-2006', $calon->tgl_lahir);
        $this->assertSame('082.00001/BA', $calon->no_online);
        $this->assertSame('082.00001/BA', $pokok->no_online);
        $this->assertSame('NAMA POKOK TETAP', $pokok->nama);
        $this->assertSame('10-05-2005', $pokok->tgl_lahir);

        $afterSubmitShow = $this->get(route('calon.verify.show', 2));
        $afterSubmitShow->assertOk();
        $afterSubmitShow->assertSee('value="082.00001/BA"', false);
        $afterSubmitShow->assertSee('value="BA/00002/MOJOKERTO"', false);
    }

    public function test_all_views_pdfs_and_exports_render_birth_dates_as_dmy(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin, 'web');

        $pokok = $this->createPokok([
            'id' => 10,
            'no_animo' => 'BA/00010/MOJOKERTO',
            'no_online' => '082.00010/BA',
            'nama' => 'Calon Format Tanggal',
            'tgl_lahir' => '2005-03-09',
            'tem_lahir' => 'Jombang',
            'kodim' => 'KODIM 0814/JOMBANG',
            'validated_by' => $superadmin->id,
            'validated_at' => now(),
            'tanggal_validasi' => '01-12-2026',
        ]);

        $calon = Calon::create([
            'id' => 10,
            'no_online' => '082.00010/BA',
            'nama' => 'Calon Format Tanggal',
            'tgl_lahir' => '2005-03-09',
            'tem_lahir' => 'Jombang',
            'validated_by' => $superadmin->id,
            'validated_at' => now(),
        ]);

        Pendidikan::create([
            'calon_id' => 10,
            'sma' => 'SMAN 1 Jombang',
            'jur' => 'IPA',
            'l_sma' => 2023,
        ]);
        Wali::create(['calon_id' => 10, 'ayah' => 'Budi']);
        T2020::create(['calon_id' => 10, 'rata_akhir' => '85']);

        // Admin tables: calon, hasilValidasi, pokok
        $this->get(route('calon'))->assertOk()->assertSee('09-03-2005')->assertDontSee('09 March 2005');
        $this->get(route('calon.hasilValidasi'))->assertOk()->assertSee('09-03-2005')->assertDontSee('09 March 2005');
        $this->get(route('pokok'))->assertOk()->assertSee('09-03-2005')->assertDontSee('2005-03-09');
        $this->get(route('pokok.edit', $pokok))->assertOk()->assertSee('value="09-03-2005"', false);

        // Print / PDF views
        $this->get(route('calon.print', 10))->assertOk()->assertSee('Jombang, 09-03-2005');
        $riwayatHtml = view('calon.riwayathidup', [
            'calon' => $calon,
            'pendidikan' => $calon->pendidikan,
            'wali' => $calon->wali,
            'nilai' => $calon->t2020,
            'setting' => \App\Models\Setting::find(1),
            'data' => ['Wali', 'Tiri', 'Perwalian', 'Numpang alamat'],
        ])->render();
        $this->assertStringContainsString('Jombang, 09-03-2005', $riwayatHtml);

        $nilaiHtml = view('calon.nilaipdf', [
            'calon' => $calon,
            'pendidikan' => $calon->pendidikan,
            'nilai' => $calon->t2020,
            'setting' => \App\Models\Setting::find(1),
        ])->render();
        $this->assertStringContainsString('Jombang, 09-03-2005', $nilaiHtml);

        // Exports: export.calon, export.hasilValidasi, PokokExport
        $exportCalonHtml = view('export.calon', ['data' => collect([$calon->load(['pendidikan', 'wali', 't2020', 't2019', 'pokok'])])])->render();
        $this->assertStringContainsString('<td>09-03-2005</td>', $exportCalonHtml);
        $this->assertStringNotContainsString('<td>2005-03-09</td>', $exportCalonHtml);

        $exportValidasiHtml = view('export.hasilValidasi', [
            'data' => collect([$calon]),
            'setting' => \App\Models\Setting::find(1),
        ])->render();
        $this->assertStringContainsString('09-03-2005', $exportValidasiHtml);

        $file = tempnam(sys_get_temp_dir(), 'pokok-dmy-');
        try {
            file_put_contents($file, Excel::raw(new PokokExport([]), \Maatwebsite\Excel\Excel::XLSX));
            $sheet = IOFactory::load($file)->getActiveSheet();
            // Column G is TANGGAL LAHIR (NO=A, NO ANIMO=B, NO VALIDASI=C, NAMA=D, NIK=E, TEMPAT LAHIR=F, TANGGAL LAHIR=G)
            $this->assertSame('09-03-2005', $sheet->getCell('G2')->getValue());
        } finally {
            unlink($file);
        }

        // PokokImport normalizes Y-m-d and d/m/Y to d-m-Y
        $import = new PokokImport;
        $importedYmd = $import->model([1, 'BA/00088/MOJOKERTO', null, 'TEST YMD', null, 'MOJOKERTO', '2006-11-25']);
        $this->assertSame('25-11-2006', $importedYmd->tgl_lahir);

        $importedSlash = $import->model([2, 'BA/00089/MOJOKERTO', null, 'TEST SLASH', null, 'MOJOKERTO', '04/07/2006']);
        $this->assertSame('04-07-2006', $importedSlash->tgl_lahir);

        // Migration normalizes existing rows in DB
        $migration = require database_path('migrations/2026_12_02_000000_normalize_tgl_lahir_to_dmy_format.php');
        $migration->up();
        $this->assertSame('09-03-2005', Pokok::find(10)->tgl_lahir);
        $this->assertSame('09-03-2005', Calon::find(10)->tgl_lahir);
    }

    public function test_calon_data_diri_allows_editing_every_field_except_locked_identity_fields(): void
    {
        $pokok = $this->createPokok([
            'id' => 90,
            'no_animo' => 'BA/00090/MOJOKERTO',
            'nama' => 'CALON UJI EDIT',
            'tem_lahir' => 'MOJOKERTO',
            'suku' => 'JAWA',
            'agama' => 'ISLAM',
            'tgl_lahir' => '10-05-2005',
            'kodim' => 'KODIM 0815/MOJOKERTO',
        ]);

        $this->be($pokok, 'calon');
        $html = $this->get(route('calon.form'))->assertOk()->getContent();

        // Tetap terkunci untuk calon (identitas dari Data Pokok / hasil hitung server).
        foreach (['calon[nama]', 'calon[umr]', 'calon[u_hri]', 'calon[u_bln]', 'calon[u_thn]', 'calon[ket_umr]'] as $field) {
            $this->assertStringContainsString('readonly', $this->inputTag($html, $field), "{$field} harus tetap readonly");
        }

        // Sisanya editable (tidak readonly) untuk calon.
        foreach (['calon[tem_lahir]', 'calon[suku]', 'calon[agama]', 'calon[no_kk]', 'calon[ktp]', 'calon[tgl_lahir]', 'calon[tb]', 'calon[bb]', 'calon[alamat]', 'calon[telp]', 'calon[email]', 'calon[hobi]', 'calon[motifasi]'] as $field) {
            $this->assertStringNotContainsString('readonly', $this->inputTag($html, $field), "{$field} harus editable");
        }
    }

    private function inputTag(string $html, string $name): string
    {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $nodes = (new \DOMXPath($dom))->query('//input[@name="' . $name . '"]');
        if ($nodes === false || $nodes->length === 0) {
            $this->fail("Input {$name} tidak ditemukan pada form.");
        }

        return $dom->saveHTML($nodes->item(0));
    }

    private function validPayload(int $pokokId): array
    {
        $payload = [
            'pokok_id' => $pokokId,
            'calon' => [],
            'pendidikan' => [],
            'wali' => [],
            'nilai' => [],
            'nilai2019' => [],
        ];

        foreach ((new CalonRequest)->rules() as $field => $rule) {
            if (str_contains($rule, 'required')) {
                data_set($payload, $field, '-');
            }
        }

        $payload['calon']['ktp'] = str_pad((string) $pokokId, 16, '0', STR_PAD_LEFT);
        $payload['calon']['tgl_lahir'] = '01-01-2005';
        $payload['pendidikan']['l_sma'] = '2024';
        $payload['pendidikan']['dikum'] = 'SMA';

        return $payload;
    }
}
