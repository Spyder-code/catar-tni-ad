<?php

namespace Tests\Feature;

use App\Http\Requests\CalonRequest;
use App\Models\Calon;
use App\Models\Pokok;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CrossKodimValidationConflictTest extends TestCase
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
        DB::table('settings')->insert(['id' => 1]);
        (require database_path('migrations/2026_11_15_000000_create_validation_counters.php'))->up();
        (require database_path('migrations/2026_11_15_000002_make_calon_validation_number_nullable.php'))->up();
        (require database_path('migrations/2026_11_27_140000_add_validation_tracking_to_calon_and_pokok_tables.php'))->up();
        (require database_path('migrations/2026_11_27_160000_add_batas_waktu_batal_validasi_to_settings_table.php'))->up();
        (require database_path('migrations/2026_11_28_000000_add_unique_no_online_to_pokok_and_calon_tables.php'))->up();
    }

    public function test_when_kodim_jombang_validates_kodim_tuban_attempting_validation_is_informed_already_validated(): void
    {
        $adminJombang = User::factory()->create([
            'name' => 'Petugas Jombang',
            'username' => 'petugas_jombang',
            'email' => 'jombang@example.test',
            'role' => 'admin',
            'kodim' => 'KODIM 0814/JOMBANG',
        ]);

        $adminTuban = User::factory()->create([
            'name' => 'Petugas Tuban',
            'username' => 'petugas_tuban',
            'email' => 'tuban@example.test',
            'role' => 'admin',
            'kodim' => 'KODIM 0811/TUBAN',
        ]);

        $pokok = Pokok::create([
            'id' => 1,
            'no_animo' => 'BA/00001',
            'no_online' => null,
            'nama' => 'Calon Jombang',
            'tgl_lahir' => '2005-01-01',
            'kodim' => 'KODIM 0814/JOMBANG',
        ]);

        Calon::create([
            'id' => 1,
            'no_online' => null,
            'nama' => 'Calon Jombang',
            'tgl_lahir' => '2005-01-01',
            'tem_lahir' => 'Jombang',
            'ktp' => '1234567890123456',
        ]);

        $payload = $this->validPayload(1);
        $payload['calon']['nama'] = 'Calon Jombang';

        // 1. Kodim Jombang memvalidasi dan berhasil
        $responseJombang = $this->actingAs($adminJombang, 'web')
            ->from(route('calon.verify.show', 1))
            ->post(route('calon.verify.submit', 1), $payload);

        $responseJombang->assertRedirect(route('calon.verify.show', 1));
        $responseJombang->assertSessionHas('validated_popup');
        $this->assertSame('082.00001/BA', Calon::find(1)->no_online);
        $this->assertSame($adminJombang->id, Calon::find(1)->validated_by);

        // 2. Kodim Tuban (sebelum refresh) mencoba memvalidasi calon dengan no animo yang sama
        $responseTuban = $this->actingAs($adminTuban, 'web')
            ->from(route('calon.verify.show', 1))
            ->post(route('calon.verify.submit', 1), $payload);

        $responseTuban->assertRedirect(route('calon.verify.show', 1));
        $responseTuban->assertSessionMissing('validated_popup');
        $responseTuban->assertSessionHas('already_validated_popup');
        $responseTuban->assertSessionHas('danger');

        $alreadyPopup = session('already_validated_popup');
        $this->assertSame('082.00001/BA', $alreadyPopup['no_validasi']);
        $this->assertSame('Calon Jombang', $alreadyPopup['nama']);
        $this->assertSame('KODIM 0814/JOMBANG', $alreadyPopup['kodim']);
        $this->assertStringContainsString('sudah divalidasi oleh KODIM 0814/JOMBANG', $alreadyPopup['message']);

        // Data validator tidak tertimpa oleh Kodim Tuban (tetap Kodim Jombang)
        $this->assertSame($adminJombang->id, Calon::find(1)->validated_by);
        $this->assertSame($adminJombang->id, Pokok::find(1)->validated_by);

        // Tampilan di formulir setelah redirect menampilkan modal peringatan dan tidak menampilkan modal sukses
        $follow = $this->actingAs($adminTuban, 'web')->get(route('calon.verify.show', 1));
        $follow->assertOk();
        $follow->assertSee('already-validated-modal');
        $follow->assertSee('Data Sudah Tervalidasi');
        $follow->assertSee('KODIM 0814/JOMBANG');
        $follow->assertDontSee('Selamat data sudah tervalidasi');
    }

    public function test_kodim_tuban_viewing_verification_form_sees_already_validated_notice_and_no_validasi_button(): void
    {
        $adminJombang = User::factory()->create([
            'name' => 'Petugas Jombang',
            'username' => 'petugas_jombang',
            'email' => 'jombang@example.test',
            'role' => 'admin',
            'kodim' => 'KODIM 0814/JOMBANG',
        ]);

        $adminTuban = User::factory()->create([
            'name' => 'Petugas Tuban',
            'username' => 'petugas_tuban',
            'email' => 'tuban@example.test',
            'role' => 'admin',
            'kodim' => 'KODIM 0811/TUBAN',
        ]);

        Pokok::create([
            'id' => 1,
            'no_animo' => 'BA/00001',
            'no_online' => '082.00001/BA',
            'nama' => 'Calon Jombang',
            'tgl_lahir' => '2005-01-01',
            'kodim' => 'KODIM 0814/JOMBANG',
            'tanggal_validasi' => '30-11-2026',
            'validated_by' => $adminJombang->id,
            'validated_at' => now(),
        ]);

        Calon::create([
            'id' => 1,
            'no_online' => '082.00001/BA',
            'nama' => 'Calon Jombang',
            'tgl_lahir' => '2005-01-01',
            'tem_lahir' => 'Jombang',
            'ktp' => '1234567890123456',
            'validated_by' => $adminJombang->id,
            'validated_at' => now(),
        ]);

        $response = $this->actingAs($adminTuban, 'web')->get(route('calon.verify.show', 1));
        $response->assertOk();
        $response->assertSee('Data Sudah Tervalidasi');
        $response->assertSee('KODIM 0814/JOMBANG');
        $response->assertSee('082.00001/BA');

        // Tombol Validasi (submit) tidak boleh muncul untuk calon yang sudah tervalidasi
        $response->assertDontSee('> Validasi</button>', false);
        $response->assertDontSee('Apakah Anda yakin ingin memvalidasi calon ini?');
    }

    private function validPayload(int $pokokId): array
    {
        $payload = [
            'pokok_id' => $pokokId,
            'calon' => [],
            'pendidikan' => [],
            'wali' => [],
        ];

        foreach ((new CalonRequest)->rules() as $field => $rule) {
            if (str_contains($rule, 'required')) {
                data_set($payload, $field, '-');
            }
        }

        $payload['calon']['ktp'] = '1234567890123456';
        $payload['calon']['tgl_lahir'] = '2005-01-01';
        $payload['pendidikan']['dikum'] = 'SMA';

        return $payload;
    }
}
