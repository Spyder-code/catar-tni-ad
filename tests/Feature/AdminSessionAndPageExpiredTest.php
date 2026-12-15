<?php

namespace Tests\Feature;

use App\Http\Middleware\EnforceAdminSessionLifetime;
use App\Models\Pokok;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminSessionAndPageExpiredTest extends TestCase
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
        require_once database_path('migrations/2021_06_05_022920_create_visitors_table.php');
        require_once database_path('migrations/2021_06_04_145948_create_calons_table.php');
        require_once database_path('migrations/2021_06_04_150418_create_pendidikans_table.php');
        require_once database_path('migrations/2021_06_04_150646_create_walis_table.php');
        require_once database_path('migrations/2021_06_10_173837_create_t2020_s_table.php');
        require_once database_path('migrations/2021_06_15_125307_create_t2019_s_table.php');

        (new \CreateUsersTable)->up();
        (require database_path('migrations/2026_11_14_000001_add_admin_roles_to_users.php'))->up();
        (require database_path('migrations/2026_11_14_000002_add_nrp_to_users.php'))->up();
        (require database_path('migrations/2026_11_15_000001_create_admin_activity_logs_table.php'))->up();
        (new \CreatePokoksTable)->up();
        (new \CreateSettingsTable)->up();
        require_once database_path('migrations/2026_11_27_000000_add_tahun_lulus_sma_to_settings_table.php');
        (new \AddTahunLulusSmaToSettingsTable)->up();
        (new \CreateVisitorsTable)->up();
        (new \CreateCalonsTable)->up();
        (new \CreatePendidikansTable)->up();
        (new \CreateWalisTable)->up();
        (new \CreateT2020STable)->up();
        (new \CreateT2019STable)->up();

        Setting::create([
            'heading_1' => 'Info',
            'heading_2' => 'Seleksi',
            'content' => 'Pengumuman seleksi',
            'dik' => '2026-09-01',
            'termuda' => '2008-09-01',
            'tertua' => '2004-09-01',
        ]);
    }

    public function test_admin_session_expires_after_one_hour_and_requires_relogin(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'username' => 'admin_kodim',
            'kodim' => 'KODIM 0814/JOMBANG',
            'password' => bcrypt('secret123'),
        ]);

        $this->post(route('login'), [
            'username' => 'admin_kodim',
            'password' => 'secret123',
        ])->assertRedirect(route('home'));

        $this->assertTrue(Auth::guard('web')->check());
        $this->assertNotNull(session(EnforceAdminSessionLifetime::SESSION_KEY));

        // 59 minutes later: still authenticated and activity resets the 1-hour idle timer
        $this->travel(59)->minutes();
        $okResponse = $this->get(route('pokok'));
        $okResponse->assertOk();
        $okResponse->assertSee('id="admin-auto-logout-form"', false);
        $this->assertTrue(Auth::guard('web')->check());

        // 2 more minutes (61 minutes total from login, but only 2 minutes since last activity): still authenticated
        $this->travel(2)->minutes();
        $stillActiveResponse = $this->get(route('pokok'));
        $stillActiveResponse->assertOk();
        $this->assertTrue(Auth::guard('web')->check());

        // 60 minutes without activity: auto logged out & redirected to admin login
        $this->travel(60)->minutes();
        $expiredResponse = $this->get(route('pokok'));
        $expiredResponse->assertRedirect(route('login.admin'));
        $expiredResponse->assertSessionHas('danger');
        $this->assertFalse(Auth::guard('web')->check());

        // Admin login page is accessible and admin can log in again
        $this->get(route('login.admin'))->assertOk();
        $this->post(route('login'), [
            'username' => 'admin_kodim',
            'password' => 'secret123',
        ])->assertRedirect(route('home'));
        $this->assertTrue(Auth::guard('web')->check());
    }

    public function test_superadmin_session_also_expires_after_one_hour(): void
    {
        $superadmin = User::factory()->create([
            'role' => 'superadmin',
            'username' => 'super_pusat',
            'password' => bcrypt('secret123'),
        ]);

        $this->post(route('login'), [
            'username' => 'super_pusat',
            'password' => 'secret123',
        ])->assertRedirect(route('home'));

        $this->travel(59)->minutes();
        $this->get(route('home'))->assertOk();
        $this->assertTrue(Auth::guard('web')->check());

        // 2 more minutes (61 minutes from login, 2 minutes idle): still authenticated
        $this->travel(2)->minutes();
        $this->get(route('home'))->assertOk();
        $this->assertTrue(Auth::guard('web')->check());

        $this->travel(60)->minutes();
        $this->get(route('home'))
            ->assertRedirect(route('login.admin'))
            ->assertSessionHas('danger');
        $this->assertFalse(Auth::guard('web')->check());
    }

    public function test_calon_session_expires_after_one_hour_and_requires_relogin(): void
    {
        $pokok = Pokok::create([
            'no_animo' => 'BA/00001/MOJOKERTO',
            'nama' => 'Calon Uji',
            'tgl_lahir' => '13-08-2007',
        ]);

        $this->post(route('login.calon'), [
            'no_animo' => 'BA/00001/MOJOKERTO',
            'tgl_lahir' => '13-08-2007',
        ])->assertRedirect(route('calon.form'));

        $this->assertTrue(Auth::guard('calon')->check());
        $this->assertNotNull(session(EnforceAdminSessionLifetime::CALON_SESSION_KEY));

        // 59 minutes later: still authenticated and activity resets the 1-hour idle timer
        $this->travel(59)->minutes();
        $okResponse = $this->get(route('calon.form'));
        $okResponse->assertOk();
        $okResponse->assertSee('id="calon-auto-logout-form"', false);
        $okResponse->assertDontSee('id="admin-auto-logout-form"', false);
        $this->assertTrue(Auth::guard('calon')->check());

        // 2 more minutes (61 minutes total from login, 2 minutes idle): still authenticated
        $this->travel(2)->minutes();
        $this->get(route('calon.form'))->assertOk();
        $this->assertTrue(Auth::guard('calon')->check());

        // 60 minutes without activity: auto logged out & redirected to calon login
        $this->travel(60)->minutes();
        $expiredResponse = $this->get(route('calon.form'));
        $expiredResponse->assertRedirect(route('login'));
        $expiredResponse->assertSessionHas('danger');
        $this->assertFalse(Auth::guard('calon')->check());

        // Calon login page is accessible and calon can log in again
        $this->get(route('login'))->assertOk();
        $this->post(route('login.calon'), [
            'no_animo' => 'BA/00001/MOJOKERTO',
            'tgl_lahir' => '13-08-2007',
        ])->assertRedirect(route('calon.form'));
        $this->assertTrue(Auth::guard('calon')->check());
    }

    public function test_page_expired_419_redirects_directly_to_login(): void
    {
        Route::middleware('web')->post('/pokok/test-token-mismatch', function () {
            throw new TokenMismatchException('CSRF token mismatch.');
        });

        Route::middleware('web')->post('/calon/administrasi/test-token-mismatch', function () {
            throw new TokenMismatchException('CSRF token mismatch.');
        });

        Route::middleware('web')->get('/test-abort-419', function () {
            abort(419);
        });

        // Admin-context 419 redirects directly to admin login
        $this->post('/pokok/test-token-mismatch')
            ->assertRedirect(route('login.admin'))
            ->assertSessionHas('danger');

        // Candidate-context 419 redirects directly to calon login
        $this->post('/calon/administrasi/test-token-mismatch')
            ->assertRedirect(route('login'))
            ->assertSessionHas('danger');

        // Generic 419 abort redirects directly to login
        $this->get('/test-abort-419')
            ->assertRedirect(route('login'))
            ->assertSessionHas('danger');

        // JSON request still receives 419 JSON response
        $this->postJson('/pokok/test-token-mismatch')
            ->assertStatus(419);
    }
}
