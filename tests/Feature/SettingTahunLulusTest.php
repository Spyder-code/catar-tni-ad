<?php

namespace Tests\Feature;

use App\Models\Calon;
use App\Models\Pendidikan;
use App\Models\Pokok;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingTahunLulusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed initial setting
        Setting::create([
            'id' => 1,
            'tahun_lulus_min' => 2017,
            'tahun_lulus_max' => 2030,
            'tahun_nilai_lama' => ['2017', '2018', '2019'],
        ]);
    }

    public function test_superadmin_can_update_tahun_lulus_settings_and_tahun_nilai_lama()
    {
        $admin = User::factory()->create([
            'role' => 'superadmin',
        ]);

        $setting = Setting::first();

        $response = $this->actingAs($admin)->put(route('landing-page.update', $setting), [
            'tahun_lulus_min' => 2018,
            'tahun_lulus_max' => 2026,
            'tahun_nilai_lama' => ['2018', '2019', '2020'],
        ]);

        $response->assertSessionHas('success');
        $setting->refresh();

        $this->assertEquals(2018, $setting->tahun_lulus_min);
        $this->assertEquals(2026, $setting->tahun_lulus_max);
        $this->assertEquals(['2018', '2019', '2020'], $setting->tahun_nilai_lama);
    }

    public function test_superadmin_can_update_batas_waktu_batal_validasi()
    {
        $admin = User::factory()->create([
            'role' => 'superadmin',
        ]);

        $setting = Setting::first();

        $deadline = '2026-12-31T23:59';
        $response = $this->actingAs($admin)->put(route('landing-page.update', $setting), [
            'batas_waktu_batal_validasi' => $deadline,
        ]);

        $response->assertSessionHas('success');
        $setting->refresh();

        $this->assertNotNull($setting->batas_waktu_batal_validasi);
        $this->assertEquals('2026-12-31 23:59:00', $setting->batas_waktu_batal_validasi->format('Y-m-d H:i:s'));
    }

    public function test_cannot_set_tahun_lulus_min_greater_than_max()
    {
        $admin = User::factory()->create([
            'role' => 'superadmin',
        ]);

        $setting = Setting::first();

        $response = $this->actingAs($admin)->put(route('landing-page.update', $setting), [
            'tahun_lulus_min' => 2025,
            'tahun_lulus_max' => 2020,
        ]);

        $response->assertSessionHas('error');
        $setting->refresh();

        $this->assertEquals(2017, $setting->tahun_lulus_min);
        $this->assertEquals(2030, $setting->tahun_lulus_max);
    }

    public function test_admin_setting_page_displays_tahun_lulus_and_checkboxes()
    {
        $admin = User::factory()->create([
            'role' => 'superadmin',
        ]);

        $setting = Setting::first();
        $setting->update([
            'tahun_lulus_min' => 2018,
            'tahun_lulus_max' => 2022,
            'tahun_nilai_lama' => ['2018', '2019'],
        ]);

        $response = $this->actingAs($admin)->get(route('landing-page.edit', $setting));

        $response->assertStatus(200);
        $response->assertSee('Tahun Lulus SMA Batas Bawah');
        $response->assertSee('Tahun Lulus SMA Batas Atas');
        $response->assertSee('Format Nilai SMA');
        $response->assertSee('value="2018"', false);
        $response->assertSee('value="2022"', false);
    }

    public function test_pendidikan_form_renders_options_based_on_setting_range()
    {
        $setting = Setting::first();
        $setting->update([
            'tahun_lulus_min' => 2021,
            'tahun_lulus_max' => 2025,
            'tahun_nilai_lama' => ['2021', '2022'],
        ]);

        $pokok = Pokok::create([
            'nama' => 'Test Calon',
            'no_animo' => 'BA/00001/MOJOKERTO',
            'no_online' => '082.00001/TA',
            'nik' => '3517122810050001',
            'tem_lahir' => 'Surabaya',
            'tgl_lahir' => '2004-01-01',
            'nama_sekolah' => 'SMAN 1 SURABAYA',
            'jur' => 'IPA',
            'password' => bcrypt('password'),
        ]);

        $calon = Calon::create([
            'id' => $pokok->id,
            'nama' => 'Test Calon',
            'no_kk' => '1234567890123456',
            'ktp' => '1234567890123456',
            'tem_lahir' => 'Surabaya',
            'tgl_lahir' => '2004-01-01',
            'suku' => 'Jawa',
            'agama' => 'Islam',
            'alamat' => 'Jl. Test',
            'rt' => '01',
            'rw' => '02',
            'no' => '1',
            'dsn' => 'Dusun A',
            'ds' => 'Desa B',
            'kec' => 'Kec C',
            'kab' => 'Kota Surabaya',
            'telp' => '08123456789',
            'daftar_ke' => '1',
            'aspek_tl' => 'Baik',
            'keahlian' => 'Komputer',
        ]);

        $response = $this->actingAs($pokok, 'calon')->get(route('calon.form'));
        $response->assertStatus(200);

        // Options 2021 to 2025 should be present
        for ($year = 2021; $year <= 2025; $year++) {
            $response->assertSee('<option value="' . $year . '"', false);
        }

        // 2020 and 2026 should NOT be in the options
        $response->assertDontSee('<option value="2020"', false);
        $response->assertDontSee('<option value="2026"', false);
    }

    public function test_form_nilai_excludes_fisika_biologi_kimia_for_both_formats()
    {
        $pokok = Pokok::create([
            'nama' => 'Test Calon Nilai',
            'no_animo' => 'BA/00002/MOJOKERTO',
            'no_online' => '082.00002/TA',
            'nik' => '3517122810050002',
            'tem_lahir' => 'Surabaya',
            'tgl_lahir' => '2004-01-01',
            'nama_sekolah' => 'SMAN 1 SURABAYA',
            'jur' => 'IPA',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($pokok, 'calon')->get(route('calon.form'));
        $response->assertStatus(200);

        // Core subjects must be present
        $response->assertSee('nilai2019[ind]');
        $response->assertSee('nilai2019[ing]');
        $response->assertSee('nilai2019[mtk]');
        $response->assertSee('nilai[bipeng1]');
        $response->assertSee('nilai[mtkpeng1]');
        $response->assertSee('nilai[bigpeng1]');

        // Excluded subjects must NOT be present
        $response->assertDontSee('Fisika/Ekonomi');
        $response->assertDontSee('Biologi/Geografi');
        $response->assertDontSee('Kimia/Sosiologi');
        $response->assertDontSee('nilai2019[fis]');
        $response->assertDontSee('nilai2019[kim]');
        $response->assertDontSee('nilai2019[bio]');
        $response->assertDontSee('nilai2019[sos]');
        $response->assertDontSee('nilai2019[geo]');
        $response->assertDontSee('nilai2019[eko]');
        $response->assertDontSee('nilai[fispeng1]');
        $response->assertDontSee('nilai[biopeng1]');
        $response->assertDontSee('nilai[kimpeng1]');
    }
}
