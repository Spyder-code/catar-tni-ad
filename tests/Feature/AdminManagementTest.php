<?php

namespace Tests\Feature;

use App\Models\Pokok;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminManagementTest extends TestCase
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
        (require database_path('migrations/2026_11_28_000001_add_pangkat_to_users.php'))->up();
        (require database_path('migrations/2026_12_03_000000_add_bisa_batal_validasi_to_users_table.php'))->up();
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');
        (new \CreateSettingsTable)->up();
        require_once database_path('migrations/2021_06_05_022920_create_visitors_table.php');
        (new \CreateVisitorsTable)->up();
        DB::table('settings')->insert(['id' => 1]);

        Pokok::create(['nama' => 'Satu', 'kodim' => 'KODIM 0814']);
        Pokok::create(['nama' => 'Dua', 'kodim' => 'KODIM 0815']);
    }

    public function test_admin_can_read_all_pokok_without_kodim_restriction_and_cannot_change_or_export_pokok(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM 0814']);
        $this->actingAs($admin);

        $response = $this->get(route('pokok'));
        $response->assertOk()->assertDontSee('Import Excel')->assertDontSee('Export Semua')->assertDontSee('Tambah Data');
        $this->assertSame(2, $response->viewData('data')->total());
        $this->assertSame(['KODIM 0814', 'KODIM 0815'], $response->viewData('options')['kodim']->all());

        // Admin without kodim assigned can also view all data pokok
        $adminNoKodim = User::factory()->create(['role' => 'admin', 'kodim' => null]);
        $this->actingAs($adminNoKodim);
        $responseNoKodim = $this->get(route('pokok'));
        $responseNoKodim->assertOk();
        $this->assertSame(2, $responseNoKodim->viewData('data')->total());

        // Superadmin can also view all data pokok
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);
        $responseSuper = $this->get(route('pokok'));
        $responseSuper->assertOk();
        $this->assertSame(2, $responseSuper->viewData('data')->total());

        $this->actingAs($admin);
        $this->get(route('pokok.export'))->assertForbidden();
        $this->get(route('pokok.create'))->assertForbidden();
        $this->post(route('pokok.import'))->assertForbidden();
        $this->post(route('pokok.store', ['nama' => 'Baru']))->assertForbidden();
        $this->delete(route('pokok.delete', Pokok::first()))->assertForbidden();
        $this->post(route('pokok.destroy'))->assertForbidden();
        $this->get(route('admin-management.index'))->assertForbidden();
        $this->get(route('landing-page.edit', 1))->assertForbidden();
    }

    public function test_superadmin_can_manage_multiple_admins_and_replace_kodim_signer(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'superadmin']));
        $this->get(route('admin-management.index'))->assertOk()->assertSee('KODIM 0814');

        $first = $this->adminData('first', '1');
        $this->post(route('admin-management.store'), $first)->assertRedirect(route('admin-management.index'));
        $this->assertTrue(User::where('username', 'first')->first()->isPenanggungJawab());
        $this->assertSame('Serka', User::where('username', 'first')->first()->pangkat);
        $this->assertSame('12345678', User::where('username', 'first')->first()->nrp);
        $this->get(route('admin-management.index'))->assertOk()->assertSee('Pangkat')->assertSee('Serka');

        $second = $this->adminData('second', '1');
        $this->post(route('admin-management.store'), $second)->assertRedirect(route('admin-management.index'));
        $this->assertSame(2, User::where('role', 'admin')->where('kodim', 'KODIM 0814')->count());
        $this->assertFalse(User::where('username', 'first')->first()->isPenanggungJawab());
        $this->assertTrue(User::where('username', 'second')->first()->isPenanggungJawab());

        $this->post(route('admin-management.store'), $this->adminData('third', '0', 'UNKNOWN'))
            ->assertSessionHasErrors('kodim');
        $this->assertSame(2, User::where('role', 'admin')->count());
    }

    public function test_nrp_is_required_only_for_penanggung_jawab_on_create_and_update(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'superadmin']));

        $this->post(route('admin-management.store'), $this->adminData('signer', '1'))
            ->assertRedirect(route('admin-management.index'));
        $missingNrp = $this->adminData('missing', '1');
        unset($missingNrp['nrp']);
        $this->post(route('admin-management.store'), $missingNrp)->assertSessionHasErrors('nrp');

        $missingPangkat = $this->adminData('missingpangkat', '1');
        unset($missingPangkat['pangkat']);
        $this->post(route('admin-management.store'), $missingPangkat)->assertSessionHasErrors('pangkat');

        $optionalNrp = $this->adminData('optional', '0');
        unset($optionalNrp['nrp'], $optionalNrp['pangkat']);
        $this->post(route('admin-management.store'), $optionalNrp)
            ->assertRedirect(route('admin-management.index'));
        $admin = User::where('username', 'optional')->firstOrFail();
        $this->assertNull($admin->nrp);
        $this->assertNull($admin->pangkat);

        $update = $this->adminData('optional', '1');
        unset($update['nrp'], $update['pangkat']);
        $this->put(route('admin-management.update', $admin), $update)->assertSessionHasErrors(['nrp', 'pangkat']);
        $this->assertFalse($admin->fresh()->isPenanggungJawab());

        $update['pangkat'] = 'Kapten';
        $update['nrp'] = '00987654';
        $this->put(route('admin-management.update', $admin), $update)
            ->assertRedirect(route('admin-management.index'));
        $this->assertTrue($admin->fresh()->isPenanggungJawab());
        $this->assertSame('Kapten', $admin->fresh()->pangkat);
        $this->assertSame('00987654', $admin->fresh()->nrp);
    }

    public function test_superadmin_can_configure_bisa_batal_validasi_per_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'superadmin']));

        $page = $this->get(route('admin-management.index'));
        $page->assertOk()->assertSee('Bisa Batalkan Validasi');

        $deniedPayload = $this->adminData('cantcancel', '0');
        $deniedPayload['bisa_batal_validasi'] = '0';
        unset($deniedPayload['nrp'], $deniedPayload['pangkat']);

        $this->post(route('admin-management.store'), $deniedPayload)
            ->assertRedirect(route('admin-management.index'));

        $admin = User::where('username', 'cantcancel')->firstOrFail();
        $this->assertFalse($admin->canBatalValidasi());

        // Toggle from Tidak ('0') -> Ya ('1')
        $enablePayload = [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => $admin->email,
            'kodim' => $admin->kodim,
            'penanggung_jawab' => '0',
            'bisa_batal_validasi' => '1',
        ];
        $this->put(route('admin-management.update', $admin), $enablePayload)
            ->assertRedirect(route('admin-management.index'));

        $this->assertTrue($admin->fresh()->canBatalValidasi());

        // Toggle from Ya ('1') -> Tidak ('0')
        $disablePayload = $enablePayload;
        $disablePayload['bisa_batal_validasi'] = '0';
        $this->put(route('admin-management.update', $admin), $disablePayload)
            ->assertRedirect(route('admin-management.index'));

        $this->assertFalse($admin->fresh()->canBatalValidasi());
    }

    public function test_superadmin_can_update_admin_password_from_management(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);

        $admin = User::factory()->create([
            'role' => 'admin',
            'kodim' => 'KODIM 0814',
            'username' => 'adminkodim',
            'email' => 'adminkodim@example.test',
            'password' => Hash::make('oldpassword123'),
        ]);

        // 1. Update password without confirmation field (as per UI form)
        $payload1 = [
            'name' => 'Admin Kodim Updated',
            'username' => 'adminkodim',
            'email' => 'adminkodim@example.test',
            'kodim' => 'KODIM 0814',
            'penanggung_jawab' => '0',
            'password' => 'newpassword456',
        ];

        $response1 = $this->put(route('admin-management.update', $admin), $payload1);
        $response1->assertSessionHasNoErrors();
        $response1->assertRedirect(route('admin-management.index'));

        $this->assertTrue(Hash::check('newpassword456', $admin->fresh()->password));
        $this->assertFalse(Hash::check('oldpassword123', $admin->fresh()->password));

        // 2. Update with empty password leaves existing password unchanged
        $payload2 = [
            'name' => 'Admin Kodim Updated',
            'username' => 'adminkodim',
            'email' => 'adminkodim@example.test',
            'kodim' => 'KODIM 0814',
            'penanggung_jawab' => '0',
            'password' => '',
        ];

        $response2 = $this->put(route('admin-management.update', $admin), $payload2);
        $response2->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('newpassword456', $admin->fresh()->password));

        // 3. Update with confirmation field matching succeeds
        $payload3 = [
            'name' => 'Admin Kodim Updated',
            'username' => 'adminkodim',
            'email' => 'adminkodim@example.test',
            'kodim' => 'KODIM 0814',
            'penanggung_jawab' => '0',
            'password' => 'anotherpassword789',
            'password_confirmation' => 'anotherpassword789',
        ];

        $response3 = $this->put(route('admin-management.update', $admin), $payload3);
        $response3->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('anotherpassword789', $admin->fresh()->password));

        // 4. Update with mismatching confirmation fails
        $payload4 = [
            'name' => 'Admin Kodim Updated',
            'username' => 'adminkodim',
            'email' => 'adminkodim@example.test',
            'kodim' => 'KODIM 0814',
            'penanggung_jawab' => '0',
            'password' => 'newsecret999',
            'password_confirmation' => 'differentsecret111',
        ];

        $response4 = $this->put(route('admin-management.update', $admin), $payload4);
        $response4->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('anotherpassword789', $admin->fresh()->password));
    }

    public function test_admin_cannot_change_another_users_profile_or_role(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $admin = User::factory()->create([
            'role' => 'admin', 'kodim' => 'KODIM 0814',
            'username' => 'localadmin', 'email' => 'local@example.test',
        ]);
        $this->actingAs($admin);
        $this->put(route('profile.update', $superadmin->id), [
            'name' => 'Changed', 'username' => 'changed', 'role' => 'superadmin',
        ])->assertForbidden();
        $this->put(route('profile.update', $admin->id), [
            'name' => 'Updated', 'username' => 'localadmin', 'role' => 'superadmin',
        ])->assertRedirect();
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertSame('Updated', $admin->fresh()->name);
    }

    public function test_admin_sidebar_menu_only_shows_profile_pokok_calon_and_logout(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM 0814']);
        $this->actingAs($admin);

        $response = $this->get(route('pokok'));
        $response->assertOk();

        // Allowed menus
        $response->assertSee('<span class="hide-menu">Profile</span>', false);
        $response->assertSee('<span class="hide-menu">Data pokok</span>', false);
        $response->assertSee('<span class="hide-menu">Data calon</span>', false);
        $response->assertSee('<span class="hide-menu">Hasil Validasi</span>', false);
        $response->assertSee('Logout');

        // Forbidden menus for admin
        $response->assertDontSee('<span class="hide-menu">Dashboard</span>', false);
        $response->assertDontSee('<span class="hide-menu">Riwayat Aktivitas</span>', false);
        $response->assertDontSee('<span class="hide-menu">Manajemen Admin</span>', false);
        $response->assertDontSee('<span class="hide-menu">Setting</span>', false);

        // Accessing /main redirects admin to pokok
        $this->get(route('home'))->assertRedirect(route('pokok'));
    }

    public function test_superadmin_sidebar_menu_shows_dashboard_and_all_menus(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);

        $response = $this->get(route('home'));
        $response->assertOk();

        $response->assertSee('<span class="hide-menu">Dashboard</span>', false);
        $response->assertSee('<span class="hide-menu">Profile</span>', false);
        $response->assertSee('<span class="hide-menu">Data pokok</span>', false);
        $response->assertSee('<span class="hide-menu">Data calon</span>', false);
        $response->assertSee('<span class="hide-menu">Hasil Validasi</span>', false);
        $response->assertSee('<span class="hide-menu">Riwayat Aktivitas</span>', false);
        $response->assertSee('<span class="hide-menu">Manajemen Admin</span>', false);
        $response->assertSee('<span class="hide-menu">Setting</span>', false);
        $response->assertSee('Logout');
    }

    public function test_superadmin_is_listed_and_can_be_assigned_as_penanggung_jawab_without_role_change(): void
    {
        $superadmin = User::factory()->create([
            'role' => 'superadmin',
            'kodim' => null,
            'name' => 'Super Admin',
            'username' => 'rootadmin',
            'email' => 'rootadmin@example.test',
        ]);
        $this->actingAs($superadmin);

        $page = $this->get(route('admin-management.index'));
        $page->assertOk()->assertSee('rootadmin')->assertSee('Superadmin');

        $payload = [
            'name' => 'Super Admin',
            'username' => 'rootadmin',
            'email' => 'rootadmin@example.test',
            'kodim' => 'KODIM 0814',
            'penanggung_jawab' => '1',
            'bisa_batal_validasi' => '1',
            'pangkat' => 'Letkol',
            'nrp' => '11223344',
        ];

        $this->put(route('admin-management.update', $superadmin), $payload)
            ->assertRedirect(route('admin-management.index'));

        $superadmin->refresh();
        $this->assertSame('superadmin', $superadmin->role);
        $this->assertSame('KODIM 0814', $superadmin->kodim);
        $this->assertSame('KODIM 0814', $superadmin->penanggung_jawab_kodim);
        $this->assertTrue($superadmin->isPenanggungJawab());
        $this->assertTrue($superadmin->canBatalValidasi());
    }

    private function adminData(string $username, string $signer, string $kodim = 'KODIM 0814'): array
    {
        return [
            'name' => ucfirst($username), 'username' => $username,
            'email' => $username . '@example.test', 'kodim' => $kodim,
            'password' => 'password123', 'password_confirmation' => 'password123',
            'penanggung_jawab' => $signer,
            'pangkat' => 'Serka',
            'nrp' => '12345678',
        ];
    }
}
