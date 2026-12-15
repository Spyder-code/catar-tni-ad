<?php

namespace Tests\Feature;

use App\Http\Requests\CalonRequest;
use App\Models\Calon;
use App\Models\Pendidikan;
use App\Models\Pokok;
use App\Models\Setting;
use App\Models\User;
use App\Models\Wali;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegistrationStatusSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::create([
            'id' => 1,
            'dik' => '2026-09-01',
            'tertua' => '2004-01-01',
            'termuda' => '2009-01-01',
            'tahun_lulus_min' => 2017,
            'tahun_lulus_max' => 2030,
            'tahun_nilai_lama' => ['2017', '2018', '2019'],
            'status_pendaftaran' => Setting::STATUS_BUKA_SEMUA,
        ]);

        // Ensure validation_counters rows exist
        if (!DB::table('validation_counters')->where('type', 'BA')->exists()) {
            DB::table('validation_counters')->insert(['type' => 'BA', 'last_number' => 0]);
        }
        if (!DB::table('validation_counters')->where('type', 'TA')->exists()) {
            DB::table('validation_counters')->insert(['type' => 'TA', 'last_number' => 0]);
        }
    }

    private function createCandidate(int $id, string $jenisPendaftaran, string $noAnimo, ?string $pokokNoOnline = null): array
    {
        $pokok = new Pokok([
            'no_animo' => $noAnimo,
            'no_online' => $pokokNoOnline,
            'nama' => 'Calon ' . $id,
            'nik' => str_pad((string) $id, 16, '3', STR_PAD_LEFT),
            'tem_lahir' => 'Jombang',
            'tgl_lahir' => '01-01-2005',
            'jenis_pendaftaran' => $jenisPendaftaran,
            'kodim' => 'KODIM 0814',
            'password' => bcrypt('password'),
        ]);
        $pokok->id = $id;
        $pokok->save();

        $calon = Calon::create([
            'id' => $id,
            'nama' => 'Calon ' . $id,
            'no_kk' => '1234567890123456',
            'ktp' => str_pad((string) $id, 16, '1', STR_PAD_LEFT),
            'tem_lahir' => 'Jombang',
            'tgl_lahir' => '01-01-2005',
            'suku' => 'Jawa',
            'agama' => 'Islam',
            'alamat' => 'Jl. Merdeka',
            'rt' => '01',
            'rw' => '02',
            'no' => '1',
            'dsn' => 'Dusun',
            'ds' => 'Desa',
            'kec' => 'Kecamatan',
            'kab' => 'Kabupaten Jombang',
            'telp' => '081234567890',
            'daftar_ke' => '1',
            'aspek_tl' => '-',
            'keahlian' => '-',
        ]);

        Pendidikan::create(['calon_id' => $id]);
        Wali::create(['calon_id' => $id]);

        return [$pokok, $calon];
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
            if (is_string($rule) && str_contains($rule, 'required')) {
                data_set($payload, $field, '-');
            }
        }

        $payload['calon']['ktp'] = str_pad((string) $pokokId, 16, '1', STR_PAD_LEFT);
        $payload['calon']['tgl_lahir'] = '01-01-2005';
        $payload['calon']['kab'] = 'Kabupaten Jombang';
        $payload['pendidikan']['l_sma'] = '2024';
        $payload['pendidikan']['dikum'] = 'SMA';

        return $payload;
    }

    public function test_superadmin_can_view_and_update_all_six_status_pendaftaran_options(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $setting = Setting::findOrFail(1);

        $page = $this->actingAs($superadmin)->get(route('landing-page.edit', $setting));
        $page->assertOk()
            ->assertSee('Handle Pendaftaran')
            ->assertSee('Buka semua pendaftaran')
            ->assertSee('Tutup pendaftaran')
            ->assertSee('Pendaftaran CABA ditutup total')
            ->assertSee('Pendaftaran CABA ditutup terkecuali')
            ->assertSee('Pendaftaran CATA ditutup total')
            ->assertSee('Pendaftaran CATA ditutup terkecuali');

        foreach (array_keys(Setting::statusPendaftaranOptions()) as $mode) {
            $this->actingAs($superadmin)
                ->put(route('landing-page.update', $setting), ['status_pendaftaran' => $mode])
                ->assertSessionHas('success');
            $this->assertSame($mode, $setting->fresh()->status_pendaftaran);
        }

        $this->actingAs($superadmin)
            ->put(route('landing-page.update', $setting), ['status_pendaftaran' => 'invalid_mode'])
            ->assertSessionHas('error');
    }

    public function test_tutup_pendaftaran_blocks_all_validation_but_allows_edit_and_calon_store(): void
    {
        Setting::findOrFail(1)->update(['status_pendaftaran' => Setting::STATUS_TUTUP_SEMUA]);
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM 0814']);

        [$pokokBa, $calonBa] = $this->createCandidate(1, 'CABA PK PRIA', 'BA/00001/JOMBANG');
        [$pokokTa, $calonTa] = $this->createCandidate(2, 'CATA PK PRIA', 'TA/00002/JOMBANG');

        // Calon can still save formulir
        $calonPayload = $this->validPayload(1);
        $calonPayload['calon']['alamat'] = 'JL. BARU CALON';
        $this->actingAs($pokokBa, 'calon')
            ->post(route('calon.form.store'), $calonPayload)
            ->assertSessionHas('success');
        $this->assertSame('JL. BARU CALON', $calonBa->fresh()->alamat);

        // Admin cannot validate CABA or CATA, button hidden, Update still works
        $this->actingAs($admin, 'web');
        $this->get(route('calon.verify.show', 1))
            ->assertOk()
            ->assertDontSee('> Validasi', false)
            ->assertSee('> Update', false);
        $this->get(route('calon.verify.show', 2))
            ->assertOk()
            ->assertDontSee('> Validasi', false)
            ->assertSee('> Update', false);

        $updatePayload = $this->validPayload(1);
        $updatePayload['calon']['alamat'] = 'JL. DIEDIT ADMIN';
        $this->put(route('calon.verify.update', 1), $updatePayload)
            ->assertRedirect(route('calon.verify.show', 1))
            ->assertSessionHas('success');
        $this->assertSame('JL. DIEDIT ADMIN', $calonBa->fresh()->alamat);

        $this->post(route('calon.verify.submit', 1), $this->validPayload(1))
            ->assertSessionHas('danger');
        $this->post(route('calon.verify.submit', 2), $this->validPayload(2))
            ->assertSessionHas('danger');

        $this->assertNull($calonBa->fresh()->no_online);
        $this->assertNull($calonTa->fresh()->no_online);
    }

    public function test_caba_ditutup_total_blocks_only_caba_validation_while_cata_works(): void
    {
        Setting::findOrFail(1)->update(['status_pendaftaran' => Setting::STATUS_CABA_TUTUP_TOTAL]);
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM 0814']);
        $this->actingAs($admin, 'web');

        $this->createCandidate(1, 'CABA PK PRIA', 'BA/00001/JOMBANG');
        $this->createCandidate(2, 'CATA PK PRIA', 'TA/00002/JOMBANG');

        $this->get(route('calon.verify.show', 1))
            ->assertOk()
            ->assertDontSee('> Validasi', false)
            ->assertSee('> Update', false);
        $this->post(route('calon.verify.submit', 1), $this->validPayload(1))
            ->assertSessionHas('danger');
        $this->assertNull(Calon::find(1)->no_online);

        // Update still allowed for CABA
        $updateBa = $this->validPayload(1);
        $updateBa['calon']['alamat'] = 'JL. UPDATE SAAT TUTUP';
        $this->put(route('calon.verify.update', 1), $updateBa)->assertSessionHas('success');
        $this->assertSame('JL. UPDATE SAAT TUTUP', Calon::find(1)->alamat);

        // CATA still validates normally
        $this->get(route('calon.verify.show', 2))
            ->assertOk()
            ->assertSee('> Validasi', false);
        $this->post(route('calon.verify.submit', 2), $this->validPayload(2))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('validated_popup');
        $this->assertSame('082.00001/TA', Calon::find(2)->no_online);
    }

    public function test_caba_ditutup_terkecuali_uses_ta_format_ignores_ba_number_and_follows_validation_number_for_sumber_and_rekapitulasi(): void
    {
        Setting::findOrFail(1)->update(['status_pendaftaran' => Setting::STATUS_CABA_TUTUP_TERKECUALI]);
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM 0814']);
        $this->actingAs($admin, 'web');

        // Existing CATA validated #1
        $this->createCandidate(10, 'CATA PK PRIA', 'TA/00010/JOMBANG');
        $this->post(route('calon.verify.submit', 10), $this->validPayload(10))->assertSessionHasNoErrors();
        $this->assertSame('082.00001/TA', Calon::find(10)->no_online);

        // CABA with pre-existing /BA number on pokok (not validated yet) should ignore /BA and get next /TA
        $this->createCandidate(11, 'CABA PK PRIA', 'BA/00011/JOMBANG', '082.00099/BA');

        $res = $this->post(route('calon.verify.submit', 11), $this->validPayload(11));
        $res->assertSessionHasNoErrors();
        $popup = session('validated_popup');
        $this->assertSame('082.00002/TA', $popup['no_validasi']);
        $this->assertSame('TAMTAMA', $popup['sumber']);

        $this->assertSame('082.00002/TA', Calon::find(11)->no_online);
        $this->assertSame('082.00002/TA', Pokok::find(11)->no_online);

        // Hasil Validasi follows no_validasi (TAMTAMA / CATA) for Sumber badge, stats, and filter
        $hasil = $this->get(route('calon.hasilValidasi'));
        $hasil->assertOk();
        $stats = $hasil->viewData('statistics');
        $this->assertSame(2, $stats['total']);
        $this->assertSame(0, $stats['bintara']);
        $this->assertSame(2, $stats['tamtama']);
        $hasil->assertSee('<span class="badge bg-danger text-white">TAMTAMA</span>', false);
        $hasil->assertDontSee('<span class="badge bg-warning text-dark">BINTARA</span>', false);

        $hasilCata = $this->get(route('calon.hasilValidasi', ['jenis' => 'CATA']));
        $hasilCata->assertOk();
        $this->assertSame(2, $hasilCata->viewData('data')->total());

        $hasilCaba = $this->get(route('calon.hasilValidasi', ['jenis' => 'CABA']));
        $hasilCaba->assertOk();
        $this->assertSame(0, $hasilCaba->viewData('data')->total());

        // Rekapitulasi counts CABA with /TA validation number as CATA in both validasi and pokok totals
        $rekap = $this->get(route('rekapitulasi'));
        $rekap->assertOk();
        $this->assertSame(['caba' => 0, 'cata' => 2, 'total' => 2], $rekap->viewData('validasiTotals'));
        $this->assertSame(['caba' => 0, 'cata' => 2, 'total' => 2], $rekap->viewData('pokokTotals'));
        $jombang = collect($rekap->viewData('rows'))->firstWhere('wilayah', 'Kodim 0814/Jombang');
        $this->assertSame(['wilayah' => 'Kodim 0814/Jombang', 'caba' => 0, 'cata' => 2], $jombang);
    }

    public function test_cata_ditutup_total_blocks_only_cata_validation_while_caba_works(): void
    {
        Setting::findOrFail(1)->update(['status_pendaftaran' => Setting::STATUS_CATA_TUTUP_TOTAL]);
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM 0814']);
        $this->actingAs($admin, 'web');

        $this->createCandidate(1, 'CABA PK PRIA', 'BA/00001/JOMBANG');
        $this->createCandidate(2, 'CATA PK PRIA', 'TA/00002/JOMBANG');

        $this->get(route('calon.verify.show', 2))
            ->assertOk()
            ->assertDontSee('> Validasi', false)
            ->assertSee('> Update', false);
        $this->post(route('calon.verify.submit', 2), $this->validPayload(2))
            ->assertSessionHas('danger');
        $this->assertNull(Calon::find(2)->no_online);

        // CABA still validates normally
        $this->get(route('calon.verify.show', 1))
            ->assertOk()
            ->assertSee('> Validasi', false);
        $this->post(route('calon.verify.submit', 1), $this->validPayload(1))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('validated_popup');
        $this->assertSame('082.00001/BA', Calon::find(1)->no_online);
    }

    public function test_cata_ditutup_terkecuali_uses_ba_format_ignores_ta_number_and_follows_validation_number_for_sumber_and_rekapitulasi(): void
    {
        Setting::findOrFail(1)->update(['status_pendaftaran' => Setting::STATUS_CATA_TUTUP_TERKECUALI]);
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM 0814']);
        $this->actingAs($admin, 'web');

        // Existing CABA validated #1
        $this->createCandidate(20, 'CABA PK PRIA', 'BA/00020/JOMBANG');
        $this->post(route('calon.verify.submit', 20), $this->validPayload(20))->assertSessionHasNoErrors();
        $this->assertSame('082.00001/BA', Calon::find(20)->no_online);

        // CATA with pre-existing /TA number on pokok should ignore /TA and get next /BA
        $this->createCandidate(21, 'CATA PK PRIA', 'TA/00021/JOMBANG', '082.00088/TA');

        $res = $this->post(route('calon.verify.submit', 21), $this->validPayload(21));
        $res->assertSessionHasNoErrors();
        $popup = session('validated_popup');
        $this->assertSame('082.00002/BA', $popup['no_validasi']);
        $this->assertSame('BINTARA', $popup['sumber']);

        $this->assertSame('082.00002/BA', Calon::find(21)->no_online);
        $this->assertSame('082.00002/BA', Pokok::find(21)->no_online);

        // Hasil Validasi follows no_validasi (BINTARA / CABA) for Sumber badge, stats, and filter
        $hasil = $this->get(route('calon.hasilValidasi'));
        $hasil->assertOk();
        $stats = $hasil->viewData('statistics');
        $this->assertSame(2, $stats['total']);
        $this->assertSame(2, $stats['bintara']);
        $this->assertSame(0, $stats['tamtama']);
        $hasil->assertSee('<span class="badge bg-warning text-dark">BINTARA</span>', false);
        $hasil->assertDontSee('<span class="badge bg-danger text-white">TAMTAMA</span>', false);

        $hasilCaba = $this->get(route('calon.hasilValidasi', ['jenis' => 'CABA']));
        $hasilCaba->assertOk();
        $this->assertSame(2, $hasilCaba->viewData('data')->total());

        $hasilCata = $this->get(route('calon.hasilValidasi', ['jenis' => 'CATA']));
        $hasilCata->assertOk();
        $this->assertSame(0, $hasilCata->viewData('data')->total());

        // Rekapitulasi counts CATA with /BA validation number as CABA in both validasi and pokok totals
        $rekap = $this->get(route('rekapitulasi'));
        $rekap->assertOk();
        $this->assertSame(['caba' => 2, 'cata' => 0, 'total' => 2], $rekap->viewData('validasiTotals'));
        $this->assertSame(['caba' => 2, 'cata' => 0, 'total' => 2], $rekap->viewData('pokokTotals'));
        $jombang = collect($rekap->viewData('rows'))->firstWhere('wilayah', 'Kodim 0814/Jombang');
        $this->assertSame(['wilayah' => 'Kodim 0814/Jombang', 'caba' => 2, 'cata' => 0], $jombang);

        // Cancelling CATA that received /BA frees 082.00002/BA for reuse
        $this->post(route('calon.verify.cancel', 21), ['persetujuan' => '1'])->assertSessionHas('success');
        $this->assertNull(Calon::find(21)->no_online);

        $this->createCandidate(22, 'CABA PK PRIA', 'BA/00022/JOMBANG');
        $this->post(route('calon.verify.submit', 22), $this->validPayload(22))->assertSessionHasNoErrors();
        $this->assertSame('082.00002/BA', Calon::find(22)->no_online);
    }
}
