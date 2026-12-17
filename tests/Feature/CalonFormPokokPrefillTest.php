<?php

namespace Tests\Feature;

use App\Models\Calon;
use App\Models\Pendidikan;
use App\Models\Pokok;
use App\Models\Wali;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalonFormPokokPrefillTest extends TestCase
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
        require_once database_path('migrations/2026_11_27_000000_add_tahun_lulus_sma_to_settings_table.php');

        (new \CreateUsersTable)->up();
        (new \CreatePokoksTable)->up();
        (new \CreateCalonsTable)->up();
        (require database_path('migrations/2026_11_15_000002_make_calon_validation_number_nullable.php'))->up();
        (new \CreatePendidikansTable)->up();
        (require database_path('migrations/2026_12_15_000000_add_dikum_to_pendidikan_table.php'))->up();
        (new \CreateWalisTable)->up();
        (new \WaliAddColumn)->up();
        (new \CreateT2020STable)->up();
        (new \CreateT2019STable)->up();
        (new \CreateSettingsTable)->up();
        (new \AddTahunLulusSmaToSettingsTable)->up();

        DB::table('settings')->insert([
            'id' => 1,
            'dik' => '2026-09-01',
            'tertua' => '2004-01-01',
            'termuda' => '2009-01-01',
            'lihat_umur' => 1,
            'tahun_lulus_min' => 2017,
            'tahun_lulus_max' => 2030,
        ]);
    }

    public function test_calon_form_prefills_fields_from_pokok_and_triggers_age_and_th_lulus_logic(): void
    {
        $pokok = Pokok::create([
            'no_animo' => 'BA/00101/MOJOKERTO',
            'nama' => 'BUDI SANTOSO',
            'nik' => '3516-0101-0505-0001',
            'tem_lahir' => 'MOJOKERTO',
            'tgl_lahir' => '2006-09-20',
            'agama' => 'ISLAM',
            'suku' => 'JAWA',
            'tb' => '170',
            'bb' => '62',
            'alamat_c' => 'JL. MAJAPAHIT NO. 10 MOJOKERTO',
            'no_telp_wa' => '+62 812-3456-7890',
            'email' => 'budi@example.com',
            'jenis_sekolah' => 'SMK',
            'nama_sekolah' => 'SMKN 1 MOJOKERTO',
            'jur' => 'TKJ',
            'th_lulus' => '2024',
            'ortu1' => 'SLAMET RIYADI',
            'kerja' => 'WIRASWASTA',
            'no_hp_ortu' => '+62 856-9876-5432',
            'alamat_o' => null,
            'wali1' => 'NAMA WALI DARI POKOK',
        ]);

        $this->be($pokok, 'calon');

        $html = $this->get(route('calon.form'))->assertOk()->getContent();

        // Data diri prefill
        $this->assertSame('3516010105050001', $this->inputValue($html, 'calon[ktp]'));
        $this->assertSame('20-09-2006', $this->inputValue($html, 'calon[tgl_lahir]'));
        $this->assertSame('JL. MAJAPAHIT NO. 10 MOJOKERTO', $this->inputValue($html, 'calon[alamat]'));
        $this->assertSame('081234567890', $this->inputValue($html, 'calon[telp]'));
        $this->assertSame('budi@example.com', $this->inputValue($html, 'calon[email]'));

        // Umur pre-computed from pokok.tgl_lahir (2006-09-20 s.d. DIK 2026-09-01 = 19 Tahun, 11 Bulan, 12 Hari)
        $this->assertSame('19 Tahun, 11 Bulan, 12 Hari', $this->inputValue($html, 'calon[umr]'));
        $this->assertSame('19', $this->inputValue($html, 'calon[u_thn]'));
        $this->assertSame('11', $this->inputValue($html, 'calon[u_bln]'));
        $this->assertSame('12', $this->inputValue($html, 'calon[u_hri]'));
        $this->assertSame('Umur memenuhi persyaratan', $this->inputValue($html, 'calon[ket_umr]'));

        // Flatpickr defaultDate & JS triggers present
        $this->assertStringContainsString('defaultDate: "20-09-2006"', $html);
        $this->assertStringContainsString('syncUmurFromBirthDate', $html);
        $this->assertStringContainsString('syncNilaiSections();', $html);

        // Pendidikan prefill
        $this->assertSame('SMK', $this->selectedOptionValue($html, 'pendidikan[dikum]'));
        $this->assertSame('TKJ', $this->inputValue($html, 'pendidikan[jur]'));
        $this->assertSame('2024', $this->selectedOptionValue($html, 'pendidikan[l_sma]'));

        // Orang tua prefill (Ayah & kontak/alamat ortu saja)
        $this->assertSame('SLAMET RIYADI', $this->inputValue($html, 'wali[ayah]'));
        $this->assertSame('WIRASWASTA', $this->inputValue($html, 'wali[a_kerja]'));
        $this->assertSame('085698765432', $this->inputValue($html, 'wali[o_telp]'));
        $this->assertSame('JL. MAJAPAHIT NO. 10 MOJOKERTO', $this->inputValue($html, 'wali[o_alamat]'));

        // Data wali TIDAK mengadopsi dari Data Pokok
        $this->assertSame('', $this->inputValue($html, 'wali[wali_ayah]'));
    }

    public function test_saved_calon_values_take_precedence_over_pokok_prefill(): void
    {
        $pokok = Pokok::create([
            'no_animo' => 'BA/00102/MOJOKERTO',
            'nama' => 'NAMA POKOK',
            'nik' => '3516000000000001',
            'tgl_lahir' => '10-05-2005',
            'alamat_c' => 'ALAMAT POKOK',
            'no_telp_wa' => '081111111111',
            'email' => 'pokok@example.com',
            'jenis_sekolah' => 'SMA',
            'th_lulus' => '2023',
            'ortu1' => 'AYAH POKOK',
            'kerja' => 'PETANI',
            'no_hp_ortu' => '082222222222',
        ]);

        Calon::create([
            'id' => $pokok->id,
            'nama' => 'NAMA CALON',
            'ktp' => '3516999999999999',
            'tgl_lahir' => '15-08-2006',
            'alamat' => 'ALAMAT CALON',
            'telp' => '089999999999',
            'email' => 'calon@example.com',
        ]);

        Pendidikan::create([
            'calon_id' => $pokok->id,
            'dikum' => 'MA',
            'jur' => 'IPS',
            'l_sma' => '2025',
        ]);

        Wali::create([
            'calon_id' => $pokok->id,
            'ayah' => 'AYAH CALON',
            'a_kerja' => 'PNS',
            'o_telp' => '087777777777',
            'o_alamat' => 'ALAMAT ORTU CALON',
        ]);

        $this->be($pokok, 'calon');

        $html = $this->get(route('calon.form'))->assertOk()->getContent();

        $this->assertSame('3516999999999999', $this->inputValue($html, 'calon[ktp]'));
        $this->assertSame('15-08-2006', $this->inputValue($html, 'calon[tgl_lahir]'));
        $this->assertSame('ALAMAT CALON', $this->inputValue($html, 'calon[alamat]'));
        $this->assertSame('089999999999', $this->inputValue($html, 'calon[telp]'));
        $this->assertSame('calon@example.com', $this->inputValue($html, 'calon[email]'));
        $this->assertSame('MA', $this->selectedOptionValue($html, 'pendidikan[dikum]'));
        $this->assertSame('2025', $this->selectedOptionValue($html, 'pendidikan[l_sma]'));
        $this->assertSame('AYAH CALON', $this->inputValue($html, 'wali[ayah]'));
        $this->assertSame('087777777777', $this->inputValue($html, 'wali[o_telp]'));
        $this->assertSame('ALAMAT ORTU CALON', $this->inputValue($html, 'wali[o_alamat]'));
    }

    public function test_match_dikum_option_maps_common_pokok_school_types(): void
    {
        $this->assertSame('SMA', Pendidikan::matchDikumOption('SMA'));
        $this->assertSame('SMK', Pendidikan::matchDikumOption('SMK NEGERI 1'));
        $this->assertSame('MA', Pendidikan::matchDikumOption('MAN 1 MOJOKERTO'));
        $this->assertSame('PAKET C', Pendidikan::matchDikumOption('PAKET C PKBM'));
        $this->assertSame('SMK', Pendidikan::matchDikumOption(null, 'SMKN 2 JOMBANG'));
        $this->assertSame('S1', Pendidikan::matchDikumOption('S1 Teknik'));
        $this->assertSame('', Pendidikan::matchDikumOption('-'));
    }

    private function inputValue(string $html, string $name): string
    {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $nodes = (new \DOMXPath($dom))->query('//input[@name="' . $name . '"]');
        $this->assertNotFalse($nodes);
        $this->assertGreaterThan(0, $nodes->length, "Input {$name} tidak ditemukan.");

        return (string) $nodes->item(0)->attributes->getNamedItem('value')?->nodeValue;
    }

    private function selectedOptionValue(string $html, string $selectName): string
    {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $nodes = (new \DOMXPath($dom))->query('//select[@name="' . $selectName . '"]/option[@selected]');
        $this->assertNotFalse($nodes);
        $this->assertGreaterThan(0, $nodes->length, "Option terpilih pada {$selectName} tidak ditemukan.");

        return (string) $nodes->item(0)->attributes->getNamedItem('value')?->nodeValue;
    }
}
