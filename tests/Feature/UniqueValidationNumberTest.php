<?php

namespace Tests\Feature;

use App\Http\Requests\CalonRequest;
use App\Models\Calon;
use App\Models\Pokok;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UniqueValidationNumberTest extends TestCase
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
        require_once database_path('migrations/update/2022_07_01_045919_update_wali_table.php');

        (new \CreateUsersTable)->up();
        (new \CreatePokoksTable)->up();
        (require database_path('migrations/2026_11_14_000001_add_admin_roles_to_users.php'))->up();
        (new \CreateCalonsTable)->up();
        (new \CreatePendidikansTable)->up();
        (require database_path('migrations/2026_12_15_000000_add_dikum_to_pendidikan_table.php'))->up();
        (new \CreateWalisTable)->up();
        (new \UpdateWaliTable)->up();
        (new \CreateT2020STable)->up();
        (new \CreateT2019STable)->up();
        (new \CreateSettingsTable)->up();
        DB::table('settings')->insert(['id' => 1]);
        (require database_path('migrations/2026_11_15_000000_create_validation_counters.php'))->up();
        (require database_path('migrations/2026_11_15_000002_make_calon_validation_number_nullable.php'))->up();
        (require database_path('migrations/2026_11_27_140000_add_validation_tracking_to_calon_and_pokok_tables.php'))->up();
        (require database_path('migrations/2026_11_28_000000_add_unique_no_online_to_pokok_and_calon_tables.php'))->up();
    }

    public function test_multiple_unvalidated_calon_store_null_and_sequential_validations_get_unique_numbers(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM A']);

        $p1 = Pokok::create(['id' => 1, 'no_animo' => 'BA/00001', 'no_online' => null, 'nama' => 'Calon Satu', 'tgl_lahir' => '2005-01-01', 'kodim' => 'KODIM A']);
        $p2 = Pokok::create(['id' => 2, 'no_animo' => 'BA/00002', 'no_online' => null, 'nama' => 'Calon Dua', 'tgl_lahir' => '2005-01-02', 'kodim' => 'KODIM A']);

        $payload1 = $this->validPayload(1);
        $payload2 = $this->validPayload(2);

        $this->actingAs($p1, 'calon')->post(route('calon.form.store'), $payload1)->assertRedirect();
        $this->actingAs($p2, 'calon')->post(route('calon.form.store'), $payload2)->assertRedirect();

        $this->assertNull(Calon::find(1)->no_online);
        $this->assertNull(Calon::find(2)->no_online);

        $this->actingAs($admin, 'web')->from(route('calon.verify.show', 1))->post(route('calon.verify.submit', 1), $payload1)->assertRedirect(route('calon.verify.show', 1));
        $this->actingAs($admin, 'web')->from(route('calon.verify.show', 2))->post(route('calon.verify.submit', 2), $payload2)->assertRedirect(route('calon.verify.show', 2));

        $this->assertSame('082.00001/BA', Calon::find(1)->no_online);
        $this->assertSame('082.00001/BA', Pokok::find(1)->no_online);
        $this->assertSame('082.00002/BA', Calon::find(2)->no_online);
        $this->assertSame('082.00002/BA', Pokok::find(2)->no_online);

        // Resubmitting validation for the same calon does not generate a second number
        $this->actingAs($admin, 'web')->from(route('calon.verify.show', 1))->post(route('calon.verify.submit', 1), $payload1)->assertRedirect(route('calon.verify.show', 1));
        $this->assertSame('082.00001/BA', Calon::find(1)->no_online);
    }

    public function test_submit_reuses_existing_pokok_no_online_without_creating_duplicate(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM A']);

        Pokok::create(['id' => 1, 'no_animo' => 'BA/00010', 'no_online' => '082.00005/BA', 'nama' => 'Calon Dari Excel', 'kodim' => 'KODIM A']);
        Calon::create(['id' => 1, 'no_online' => null, 'nama' => 'Calon Dari Excel']);

        $this->actingAs($admin, 'web')
            ->from(route('calon.verify.show', 1))
            ->post(route('calon.verify.submit', 1), $this->validPayload(1))
            ->assertRedirect(route('calon.verify.show', 1));

        $this->assertSame('082.00005/BA', Calon::find(1)->no_online);
        $this->assertSame('082.00005/BA', Pokok::find(1)->no_online);
    }

    public function test_manual_store_and_update_pokok_rejects_duplicate_no_online(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin, 'web');

        $p1 = Pokok::create(['no_animo' => 'BA/00101', 'no_online' => '082.00101/BA', 'nama' => 'Calon A']);
        $p2 = Pokok::create(['no_animo' => 'BA/00102', 'no_online' => null, 'nama' => 'Calon B']);

        $this->post(route('pokok.store'), [
            'no_animo' => 'BA/00103',
            'no_online' => '082.00101/BA',
            'nama' => 'Calon C',
            'tgl_lahir' => '01-01-2005',
        ])->assertSessionHasErrors('no_online');

        $this->put(route('pokok.update', $p2), [
            'no_animo' => 'BA/00102',
            'no_online' => '082.00101/BA',
            'nama' => 'Calon B',
            'tgl_lahir' => '01-01-2005',
        ])->assertSessionHasErrors('no_online');

        $this->put(route('pokok.update', $p1), [
            'no_animo' => 'BA/00101',
            'no_online' => '082.00101/BA',
            'nama' => 'Calon A Updated',
            'tgl_lahir' => '01-01-2005',
        ])->assertSessionHasNoErrors()->assertRedirect('pokok');
    }

    private function validPayload(int $pokokId): array
    {
        $payload = ['pokok_id' => $pokokId, 'calon' => [], 'pendidikan' => [], 'wali' => [], 'nilai' => [], 'nilai2019' => []];
        foreach ((new CalonRequest)->rules() as $field => $rule) {
            if (str_contains($rule, 'required')) {
                data_set($payload, $field, '-');
            }
        }
        $payload['calon']['ktp'] = str_pad((string) $pokokId, 16, '0', STR_PAD_LEFT);
        $payload['calon']['tgl_lahir'] = '2005-01-01';
        $payload['pendidikan']['l_sma'] = '2024';
        $payload['pendidikan']['dikum'] = 'SMA';

        return $payload;
    }
}
