<?php

namespace Tests\Feature;

use App\Http\Requests\CalonRequest;
use App\Models\Calon;
use App\Models\Pokok;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalonValidationCancellationTest extends TestCase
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
        (new \CreateUsersTable)->up();
        (new \CreatePokoksTable)->up();
        (require database_path('migrations/2026_11_14_000001_add_admin_roles_to_users.php'))->up();
        (require database_path('migrations/2026_12_03_000000_add_bisa_batal_validasi_to_users_table.php'))->up();
        (new \CreateCalonsTable)->up();
        (new \CreatePendidikansTable)->up();
        (require database_path('migrations/2026_12_15_000000_add_dikum_to_pendidikan_table.php'))->up();
        (new \CreateWalisTable)->up();
        require_once database_path('migrations/update/2022_07_01_045919_update_wali_table.php');
        (new \UpdateWaliTable)->up();
        (new \CreateT2020STable)->up();
        (new \CreateT2019STable)->up();
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');
        (new \CreateSettingsTable)->up();
        \Illuminate\Support\Facades\DB::table('settings')->insert(['id' => 1]);
        (require database_path('migrations/2026_11_15_000000_create_validation_counters.php'))->up();
        (require database_path('migrations/2026_11_15_000002_make_calon_validation_number_nullable.php'))->up();
        (require database_path('migrations/2026_11_27_140000_add_validation_tracking_to_calon_and_pokok_tables.php'))->up();
        (require database_path('migrations/2026_11_27_160000_add_batas_waktu_batal_validasi_to_settings_table.php'))->up();

        foreach ([1 => '082.00001/BA', 2 => null, 3 => '082.00003/BA'] as $id => $number) {
            Pokok::create(['id' => $id, 'no_animo' => 'BA-' . $id, 'no_online' => $number, 'kodim' => 'KODIM A']);
            Calon::create(['id' => $id, 'no_online' => $number, 'nama' => 'Calon ' . $id]);
        }
        $this->actingAs(User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM A']));
    }

    public function test_cancellation_requires_consent_and_smallest_empty_number_is_reused(): void
    {
        $this->post(route('calon.verify.cancel', 1))->assertSessionHasErrors('persetujuan');
        $this->assertSame('082.00001/BA', Calon::find(1)->no_online);

        $this->post(route('calon.verify.cancel', 1), ['persetujuan' => '1'])->assertRedirect(route('calon'));
        $this->assertNull(Calon::find(1)->no_online);
        $this->assertNull(Pokok::find(1)->no_online);
        $this->assertNull(Pokok::find(1)->tanggal_validasi);

        $payload = ['pokok_id' => 2, 'calon' => [], 'pendidikan' => [], 'wali' => []];
        foreach ((new CalonRequest)->rules() as $field => $rule) {
            if (str_contains($rule, 'required')) {
                data_set($payload, $field, '-');
            }
        }
        $payload['calon']['ktp'] = '1234567890123456';
        $payload['calon']['tgl_lahir'] = '2005-01-01';
        $payload['pendidikan']['dikum'] = 'SMA';
        $response = $this->from(route('calon.verify.show', 2))->post(route('calon.verify.submit', 2), $payload);
        $response->assertSessionHasNoErrors()->assertRedirect(route('calon.verify.show', 2));
        $response->assertSessionHas('validated_popup');
        $popup = session('validated_popup');
        $this->assertSame('082.00001/BA', $popup['no_validasi']);
        $this->assertSame('BINTARA', $popup['sumber']);

        $follow = $this->get(route('calon.verify.show', 2));
        $follow->assertOk()
            ->assertSee('Selamat data sudah tervalidasi')
            ->assertSee('no validasi')
            ->assertSee('082.00001/BA')
            ->assertSee('nama')
            ->assertSee('sumber')
            ->assertSee('BINTARA')
            ->assertSee('OK');

        $this->assertSame('082.00001/BA', Calon::find(2)->no_online);
        $this->assertSame('082.00001/BA', Pokok::find(2)->no_online);
        $this->assertSame('082.00003/BA', Calon::find(3)->no_online);
    }
}
