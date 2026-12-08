<?php

namespace Tests\Feature;

use App\Models\Pokok;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalonLoginTest extends TestCase
{
    public function test_login_uses_no_animo_then_matches_it_with_date_of_birth(): void
    {
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        require_once database_path('migrations/2020_06_10_171053_create_pokoks_table.php');
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');
        (new \CreatePokoksTable)->up();
        (new \CreateSettingsTable)->up();

        Pokok::create([
            'no_animo' => 'BA/00001/MOJOKERTO',
            'nama' => 'Calon Uji',
            'tgl_lahir' => '13-08-2007',
        ]);

        $lookup = $this->post(route('login.takeUser'), ['no_animo' => 'BA/00001/MOJOKERTO']);
        $lookup->assertOk();
        $lookup->assertSee('BA/00001/MOJOKERTO');
        $lookup->assertSee('name="no_animo"', false);

        $this->post(route('login.takeUser'), ['no_online' => '082.00006/BA'])
            ->assertSessionHasErrors('no_animo');

        $this->post(route('login.calon'), [
            'no_animo' => 'BA/00001/MOJOKERTO',
            'tgl_lahir' => '2007-08-14',
        ])->assertRedirect(route('login'));
        $this->assertFalse(Auth::guard('calon')->check());

        $this->post(route('login.calon'), [
            'no_animo' => 'BA/00001/MOJOKERTO',
            'tgl_lahir' => '2007-08-13',
        ])->assertRedirect(route('calon.form'));
        $this->assertTrue(Auth::guard('calon')->check());
        $this->assertSame('BA/00001/MOJOKERTO', Auth::guard('calon')->user()->no_animo);
    }

    public function test_login_accepts_no_animo_baru_when_available(): void
    {
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        require_once database_path('migrations/2020_06_10_171053_create_pokoks_table.php');
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');
        (new \CreatePokoksTable)->up();
        (new \CreateSettingsTable)->up();
        (require database_path('migrations/2026_12_08_000000_add_no_animo_baru_to_pokok_table.php'))->up();

        Pokok::create([
            'no_animo' => 'BA/00001/MOJOKERTO',
            'no_animo_baru' => 'TA/00099/MOJOKERTO',
            'nama' => 'Calon Ganti Animo',
            'tgl_lahir' => '13-08-2007',
        ]);

        $lookup = $this->post(route('login.takeUser'), ['no_animo' => 'TA/00099/MOJOKERTO']);
        $lookup->assertOk();
        $lookup->assertSee('TA/00099/MOJOKERTO');

        $this->post(route('login.calon'), [
            'no_animo' => 'TA/00099/MOJOKERTO',
            'tgl_lahir' => '2007-08-13',
        ])->assertRedirect(route('calon.form'));
        $this->assertTrue(Auth::guard('calon')->check());
    }

    public function test_calon_belum_logout_tidak_bisa_membuka_halaman_login_dan_dialihkan_ke_calon_form(): void
    {
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        require_once database_path('migrations/2020_06_10_171053_create_pokoks_table.php');
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');
        (new \CreatePokoksTable)->up();
        (new \CreateSettingsTable)->up();

        $pokok = Pokok::create([
            'no_animo' => 'BA/00001/MOJOKERTO',
            'nama' => 'Calon Uji',
            'tgl_lahir' => '13-08-2007',
        ]);

        $this->be($pokok, 'calon');

        // Calon cannot open /login
        $this->get(route('login'))->assertRedirect(route('calon.form'));

        // Calon cannot open /admin
        $this->get(route('login.admin'))->assertRedirect(route('calon.form'));

        // Calon cannot post to login.takeUser
        $this->post(route('login.takeUser'), ['no_animo' => 'BA/00001/MOJOKERTO'])
            ->assertRedirect(route('calon.form'));

        // Calon cannot post to login.calon
        $this->post(route('login.calon'), [
            'no_animo' => 'BA/00001/MOJOKERTO',
            'tgl_lahir' => '2007-08-13',
        ])->assertRedirect(route('calon.form'));
    }

    public function test_calon_login_membuat_auth_check_return_true_dan_auth_user_mengembalikan_pokok(): void
    {
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        require_once database_path('migrations/2020_06_10_171053_create_pokoks_table.php');
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');
        require_once database_path('migrations/2021_06_05_022920_create_visitors_table.php');
        (new \CreatePokoksTable)->up();
        (new \CreateSettingsTable)->up();
        (new \CreateVisitorsTable)->up();

        \App\Models\Setting::create([
            'heading_1' => 'Info',
            'heading_2' => 'Seleksi',
            'content' => 'Pengumuman seleksi',
        ]);

        $pokok = Pokok::create([
            'no_animo' => 'BA/00001/MOJOKERTO',
            'nama' => 'Calon Uji',
            'tgl_lahir' => '13-08-2007',
        ]);

        $this->post(route('login.calon'), [
            'no_animo' => 'BA/00001/MOJOKERTO',
            'tgl_lahir' => '2007-08-13',
        ])->assertRedirect(route('calon.form'));

        // Auth::check() must return true when candidate is logged in
        $this->assertTrue(Auth::check());
        $this->assertTrue(auth()->check());
        $this->assertInstanceOf(Pokok::class, Auth::user());
        $this->assertSame('BA/00001/MOJOKERTO', Auth::user()->no_animo);

        // Visiting public /home should recognise calon
        $homeResponse = $this->get('/home');
        $homeResponse->assertOk();
        $homeResponse->assertSee('Buka Dashboard Calon');
        $homeResponse->assertDontSee('Masuk Portal Calon');
    }

    public function test_login_admin_ketika_calon_belum_logout_membersihkan_session_calon_dan_menampilkan_dashboard_admin(): void
    {
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        require_once database_path('migrations/2014_10_12_000000_create_users_table.php');
        require_once database_path('migrations/2020_06_10_171053_create_pokoks_table.php');
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');
        require_once database_path('migrations/2021_06_05_022920_create_visitors_table.php');
        (new \CreateUsersTable)->up();
        (require database_path('migrations/2026_11_14_000001_add_admin_roles_to_users.php'))->up();
        (require database_path('migrations/2026_11_14_000002_add_nrp_to_users.php'))->up();
        (require database_path('migrations/2026_11_15_000001_create_admin_activity_logs_table.php'))->up();
        (new \CreatePokoksTable)->up();
        (new \CreateSettingsTable)->up();
        (new \CreateVisitorsTable)->up();

        \App\Models\Setting::create([
            'heading_1' => 'Info',
            'heading_2' => 'Seleksi',
            'content' => 'Pengumuman seleksi',
        ]);

        $admin = \App\Models\User::factory()->create([
            'role' => 'superadmin',
            'username' => 'admin_pusat',
            'password' => bcrypt('secret123'),
        ]);

        $pokok = Pokok::create([
            'no_animo' => 'BA/00001/MOJOKERTO',
            'nama' => 'Calon Uji',
            'tgl_lahir' => '13-08-2007',
        ]);

        // 1. Calon login
        $this->post(route('login.calon'), [
            'no_animo' => 'BA/00001/MOJOKERTO',
            'tgl_lahir' => '2007-08-13',
        ])->assertRedirect(route('calon.form'));
        $this->assertTrue(Auth::guard('calon')->check());

        // 2. User logs in with admin account
        $loginAdminResponse = $this->post(route('login'), [
            'username' => 'admin_pusat',
            'password' => 'secret123',
        ]);
        $loginAdminResponse->assertRedirect(route('home'));

        // Calon must be logged out, admin must be logged in
        $this->assertFalse(Auth::guard('calon')->check());
        $this->assertTrue(Auth::guard('web')->check());
        $this->assertSame($admin->id, Auth::guard('web')->id());

        // 3. Admin visits /main -> displays Admin Dashboard, NOT Calon menu
        $dashboardResponse = $this->get(route('home'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('<span class="hide-menu">Dashboard</span>', false);
        $dashboardResponse->assertSee('<span class="hide-menu">Data pokok</span>', false);
        $dashboardResponse->assertDontSee('<span class="hide-menu">Administrasi</span>', false);

        // 4. Admin logs out -> redirected to login.admin, both guards logged out
        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('login.admin'));
        $this->assertFalse(Auth::guard('web')->check());
        $this->assertFalse(Auth::guard('calon')->check());
    }

    public function test_calon_formulir_tidak_membajak_form_logout_dan_calon_bisa_logout(): void
    {
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        require_once database_path('migrations/2020_06_10_171053_create_pokoks_table.php');
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');
        require_once database_path('migrations/2021_06_04_145948_create_calons_table.php');
        require_once database_path('migrations/2021_06_04_150418_create_pendidikans_table.php');
        require_once database_path('migrations/2021_06_04_150646_create_walis_table.php');
        require_once database_path('migrations/2021_06_10_173837_create_t2020_s_table.php');
        require_once database_path('migrations/2021_06_15_125307_create_t2019_s_table.php');
        (new \CreatePokoksTable)->up();
        (new \CreateSettingsTable)->up();
        require_once database_path('migrations/2026_11_27_000000_add_tahun_lulus_sma_to_settings_table.php');
        (new \AddTahunLulusSmaToSettingsTable)->up();
        (new \CreateCalonsTable)->up();
        (new \CreatePendidikansTable)->up();
        (new \CreateWalisTable)->up();
        (new \CreateT2020STable)->up();
        (new \CreateT2019STable)->up();

        \App\Models\Setting::create([
            'heading_1' => 'Info',
            'heading_2' => 'Seleksi',
            'content' => 'Pengumuman seleksi',
            'dik' => '2026-09-01',
            'termuda' => '2008-09-01',
            'tertua' => '2004-09-01',
        ]);

        $pokok = Pokok::create([
            'no_animo' => 'BA/00001/MOJOKERTO',
            'nama' => 'Calon Uji',
            'tgl_lahir' => '13-08-2007',
        ]);

        $this->post(route('login.calon'), [
            'no_animo' => 'BA/00001/MOJOKERTO',
            'tgl_lahir' => '2007-08-13',
        ])->assertRedirect(route('calon.form'));

        $formResponse = $this->get(route('calon.form'));
        $formResponse->assertOk();
        $formResponse->assertSee('id="calon-logout-form"', false);
        $formResponse->assertSee('id="calon-formulir-form"', false);
        $formResponse->assertSee("document.getElementById('calon-formulir-form')", false);
        $formResponse->assertDontSee("document.querySelector('form[action*=\"/calon/\"]')", false);

        $logoutResponse = $this->post(route('logout.calon'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertFalse(Auth::guard('calon')->check());
    }

    public function test_calon_sudah_tervalidasi_dengan_no_validasi_tidak_bisa_login(): void
    {
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        require_once database_path('migrations/2014_10_12_000000_create_users_table.php');
        require_once database_path('migrations/2020_06_10_171053_create_pokoks_table.php');
        require_once database_path('migrations/2021_06_04_145948_create_calons_table.php');
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');
        (new \CreateUsersTable)->up();
        (new \CreatePokoksTable)->up();
        (new \CreateCalonsTable)->up();
        (new \CreateSettingsTable)->up();
        (require database_path('migrations/2026_11_15_000002_make_calon_validation_number_nullable.php'))->up();
        (require database_path('migrations/2026_11_27_140000_add_validation_tracking_to_calon_and_pokok_tables.php'))->up();

        $expectedMessage = 'Anda sudah tervalidasi, jika ada perbaikan data silahkan hubungi Admin terdekat';

        // 1. Calon tervalidasi via verifikasi admin (Pokok + Calon sama-sama memiliki no_online & validated_at)
        $pokokValidated = Pokok::create([
            'id' => 1,
            'no_animo' => 'BA/00001/MOJOKERTO',
            'no_online' => '082.00001/BA',
            'nama' => 'Calon Sudah Validasi',
            'tgl_lahir' => '13-08-2007',
            'tanggal_validasi' => '02-12-2026',
            'validated_at' => now(),
        ]);
        \App\Models\Calon::create([
            'id' => 1,
            'no_online' => '082.00001/BA',
            'nama' => 'Calon Sudah Validasi',
            'tgl_lahir' => '13-08-2007',
            'validated_at' => now(),
        ]);

        $this->post(route('login.takeUser'), ['no_animo' => 'BA/00001/MOJOKERTO'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('danger', $expectedMessage);

        $this->post(route('login.calon'), [
            'no_animo' => 'BA/00001/MOJOKERTO',
            'tgl_lahir' => '13-08-2007',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('danger', $expectedMessage);
        $this->assertFalse(Auth::guard('calon')->check());

        // Tanggal lahir salah tetap ditolak sebagai ketidakcocokan data
        $this->post(route('login.calon'), [
            'no_animo' => 'BA/00001/MOJOKERTO',
            'tgl_lahir' => '14-08-2007',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('danger', 'No Animo dan tanggal lahir tidak cocok dengan data kami. Silakan menghubungi admin!');

        // 2. Calon hasil import Excel yang sudah memiliki no_online (no validasi) tanpa record Calon
        Pokok::create([
            'id' => 2,
            'no_animo' => 'TA/00002/MOJOKERTO',
            'no_online' => '082.00002/TA',
            'nama' => 'Calon Import Valid',
            'tgl_lahir' => '10-05-2006',
            'status' => 'Tervalidasi / Sedang Seleksi',
            'tanggal_validasi' => '01-12-2026',
        ]);

        $this->post(route('login.takeUser'), ['no_animo' => 'TA/00002/MOJOKERTO'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('danger', $expectedMessage);

        $this->post(route('login.calon'), [
            'no_animo' => 'TA/00002/MOJOKERTO',
            'tgl_lahir' => '10-05-2006',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('danger', $expectedMessage);
        $this->assertFalse(Auth::guard('calon')->check());

        // 3. Jika validasi dibatalkan (no_online dikosongkan), calon bisa login kembali
        $pokokValidated->update([
            'no_online' => null,
            'tanggal_validasi' => null,
            'validated_at' => null,
        ]);
        \App\Models\Calon::find(1)->update([
            'no_online' => null,
            'validated_at' => null,
        ]);

        $this->post(route('login.takeUser'), ['no_animo' => 'BA/00001/MOJOKERTO'])
            ->assertOk();
        $this->post(route('login.calon'), [
            'no_animo' => 'BA/00001/MOJOKERTO',
            'tgl_lahir' => '13-08-2007',
        ])->assertRedirect(route('calon.form'));
        $this->assertTrue(Auth::guard('calon')->check());
    }
}
