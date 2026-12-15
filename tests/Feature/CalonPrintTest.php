<?php

namespace Tests\Feature;

use App\Models\Calon;
use App\Models\Pendidikan;
use App\Models\Pokok;
use App\Models\T2020;
use App\Models\User;
use App\Models\Wali;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalonPrintTest extends TestCase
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
        require_once database_path('migrations/2021_06_04_145948_create_calons_table.php');
        require_once database_path('migrations/2021_06_04_150418_create_pendidikans_table.php');
        require_once database_path('migrations/2021_06_04_150646_create_walis_table.php');
        require_once database_path('migrations/2026_07_20_120133_wali_add_column.php');
        require_once database_path('migrations/2021_06_10_173837_create_t2020_s_table.php');
        require_once database_path('migrations/2021_06_15_125307_create_t2019_s_table.php');
        require_once database_path('migrations/2021_06_27_170009_create_settings_table.php');
        (new \CreateCalonsTable)->up();
        (new \CreatePendidikansTable)->up();
        (require database_path('migrations/2026_12_15_000000_add_dikum_to_pendidikan_table.php'))->up();
        (new \CreateWalisTable)->up();
        (new \WaliAddColumn)->up();
        (new \CreateT2020STable)->up();
        (new \CreateT2019STable)->up();
        (new \CreateSettingsTable)->up();
        (require database_path('migrations/2026_11_27_140000_add_validation_tracking_to_calon_and_pokok_tables.php'))->up();
        (require database_path('migrations/2026_11_15_000002_make_calon_validation_number_nullable.php'))->up();
        DB::table('settings')->insert(['id' => 1]);

        $pokok1 = Pokok::create([
            'id' => 1,
            'no_animo' => 'BA/00001/MOJOKERTO',
            'no_online' => '082.00001/TA',
            'nama' => 'Rendi Ariel Firdhaus',
            'nik' => '3517122810050001',
            'tem_lahir' => 'Mojokerto',
            'tgl_lahir' => '28-10-2005',
            'agama' => 'Islam',
            'suku' => 'Jawa',
            'tb' => '166',
            'bb' => '70',
            'ortu1' => 'Karjono',
            'jenis_sekolah' => 'SMK',
            'jur' => 'Teknik Elektro Industri',
            'th_lulus' => '2023',
            'kodim' => 'KODIM 0814/JOMBANG',
        ]);

        Calon::create([
            'id' => 1,
            'no_online' => '082.00001/TA',
            'nama' => 'Rendi Ariel Firdhaus',
            'ktp' => '3517122810050001',
            'tem_lahir' => 'Mojokerto',
            'tgl_lahir' => '2005-10-28',
            'suku' => 'Jawa',
            'agama' => 'Islam',
            'tb' => '166',
            'bb' => '70',
            'alamat' => 'Ds Mojorejo Kec Jetis Kab/kota Mojokerto',
        ]);

        Pendidikan::create([
            'calon_id' => 1,
            'sma' => 'SMK Negeri 1 Mojokerto',
            'jur' => 'Teknik Elektro Industri',
            'l_sma' => 2023,
            'rata' => '81.99',
        ]);

        Wali::create([
            'calon_id' => 1,
            'ayah' => 'Karjono',
            'o_alamat' => 'Dsn.pantesrejo Ds.mojorejo Rt.01 Rw.04 Kec.jetis Kab.mojokerto',
        ]);

        T2020::create([
            'calon_id' => 1,
            'rata_akhir' => '81.99',
        ]);

        // Calon 2 for Bojonegoro
        Pokok::create([
            'id' => 2,
            'no_animo' => 'BA/00002/MOJOKERTO',
            'no_online' => '082.00002/TA',
            'nama' => 'Calon Bojonegoro',
            'kodim' => 'KODIM 0813/BOJONEGORO',
        ]);
        Calon::create([
            'id' => 2,
            'no_online' => '082.00002/TA',
            'nama' => 'Calon Bojonegoro',
            'tgl_lahir' => '2005-01-01',
            'tem_lahir' => 'Bojonegoro',
        ]);
    }

    public function test_candidate_cannot_view_or_print_surat_pendaftaran(): void
    {
        $pokok = Pokok::find(1);
        $this->be($pokok, 'calon');

        // Candidate cannot access calon.pdf directly
        $response = $this->get(route('calon.pdf'));
        $response->assertForbidden();

        // Form page should not show 'Cetak Surat Pendaftaran' or 'Data diri PDF'
        $formResponse = $this->get(route('calon.form'));
        $formResponse->assertOk();
        $formResponse->assertDontSee('Cetak Surat Pendaftaran');
        $formResponse->assertDontSee('Data diri PDF');

        // Candidate cannot access admin print route
        $this->get(route('calon.print', 1))->assertRedirect(route('login'));
    }

    public function test_admin_can_review_calon_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM 0814/JOMBANG']);
        $this->actingAs($admin);
        $this->get(route('calon.verify.show', 1))->assertOk()
            ->assertSee('Update')
            ->assertSee('Validasi')
            ->assertSee('Cetak')
            ->assertSee(route('calon.print', 1), false);
        $this->get(route('calon.verify.show', 2))->assertOk();
    }

    public function test_cetak_button_is_hidden_until_calon_is_validated(): void
    {
        Pokok::create([
            'id' => 3,
            'no_animo' => 'BA/00003/MOJOKERTO',
            'no_online' => null,
            'nama' => 'Calon Belum Validasi',
            'kodim' => 'KODIM 0814/JOMBANG',
        ]);
        Calon::create([
            'id' => 3,
            'no_online' => null,
            'nama' => 'Calon Belum Validasi',
            'tgl_lahir' => '2005-03-03',
            'tem_lahir' => 'Jombang',
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM 0814/JOMBANG']);
        $this->actingAs($admin);

        // Before validation: Cetak button is hidden
        $before = $this->get(route('calon.verify.show', 3));
        $before->assertOk()
            ->assertSee('Update')
            ->assertSee('Validasi')
            ->assertDontSee(route('calon.print', 3), false);

        // Non-standard placeholder no_online is also treated as unvalidated
        Calon::find(3)->update(['no_online' => 'BELUM-VALIDASI']);
        $this->get(route('calon.verify.show', 3))
            ->assertOk()
            ->assertDontSee(route('calon.print', 3), false);

        // After validation (082.xxxxx/BA or TA): Cetak button is shown
        Calon::find(3)->update(['no_online' => '082.00003/BA']);
        $this->get(route('calon.verify.show', 3))
            ->assertOk()
            ->assertSee('Cetak')
            ->assertSee(route('calon.print', 3), false);
    }

    public function test_admin_can_print_calon_matching_own_kodim(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'kodim' => 'KODIM 0814/JOMBANG',
            'penanggung_jawab_kodim' => 'KODIM 0814/JOMBANG',
            'name' => 'Budi Santoso',
            'pangkat' => 'Kapten',
            'nrp' => '21980123450987',
        ]);
        $this->actingAs($admin);

        // Calon ID 1 is in KODIM 0814/JOMBANG
        $response = $this->get(route('calon.print', 1));
        $response->assertOk();

        // Header
        $response->assertSee('TENTARA NASIONAL INDONESIA');
        $response->assertSee('MARKAS BESAR ANGKATAN DARAT');
        $response->assertSee('SURAT PENDAFTARAN');
        $response->assertSee('Nomor : 082.00001/TA');

        // Form Fields matching user's PDF
        $response->assertSee('Nama Calon');
        $response->assertSee('Rendi Ariel Firdhaus');
        $response->assertSee('Tempat, Tanggal Lahir');
        $response->assertSee('Mojokerto, 28-10-2005');
        $response->assertSee('Jenis Kelamin');
        $response->assertSee('Pria/Wanita * )');
        $response->assertSee('Status');
        $response->assertSee('Nikah/belum pernah Nikah * )');
        $response->assertSee('Suku');
        $response->assertSee('Jawa');
        $response->assertSee('Agama');
        $response->assertSee('Islam');
        $response->assertSee('Tinggi & Berat Badan', false);
        $response->assertSee('166 Cm');
        $response->assertSee('70 Kg');
        $response->assertSee('Pendidikan Tertinggi');
        $response->assertSee('Dik Umum');
        $response->assertSee('SMK');
        $response->assertSee('Jurusan');
        $response->assertSee('Teknik Elektro Industri');
        $response->assertSee('Tahun Lulus');
        $response->assertSee('2023');
        $response->assertSee('Nilai Akhir (NA) / Rata-rata NA');
        $response->assertSee('81.99');
        $response->assertSee('Pekerjaan');
        $response->assertSee('Alamat (Kode Pos)');
        $response->assertSee('Ds Mojorejo Kec Jetis Kab/Kota Mojokerto');
        $response->assertSee('Orang Tua/Wali *)');
        $response->assertSee('Karjono');
        $response->assertSee('Dsn.pantesrejo Ds.mojorejo Rt.01 Rw.04 Kec.jetis Kab.mojokerto');
        $response->assertSee('Pernah mendaftar yang ke');
        $response->assertSee('Tahun &nbsp;&nbsp;&nbsp;&nbsp;.... &nbsp;&nbsp;&nbsp;&nbsp;sampai tingkat &nbsp;&nbsp;&nbsp;&nbsp;....', false);

        // Photo box & Signatures
        $response->assertSee('Foto Calon');
        $response->assertSee('4 X 6');
        $response->assertSee('Tanda Tangan Calon,');
        $response->assertSee('a.n Ketua Panitia');
        $response->assertSee('Petugas Pendaftaran,');
        $response->assertSee('Budi Santoso');
        $response->assertSee('Kapten NRP 21980123450987');
        $response->assertDontSee('Sertu NRP');
        $response->assertSee('white-space: nowrap;', false);

        // Footnotes
        $response->assertSee('Tulis dengan huruf cetak');
        $response->assertSee('*) Coret yang tidak perlu');

        // Calon ID 2 can also be printed by admin
        $this->get(route('calon.print', 2))->assertOk();
    }

    public function test_signature_follows_validating_admin_kodim(): void
    {
        User::factory()->create([
            'role' => 'admin',
            'kodim' => 'KODIM 0814/JOMBANG',
            'penanggung_jawab_kodim' => 'KODIM 0814/JOMBANG',
            'name' => 'Penanggung Jawab Jombang',
            'pangkat' => 'Serka',
            'nrp' => '21140000000001',
        ]);

        $mojokertoAdmin = User::factory()->create([
            'role' => 'admin',
            'kodim' => 'KODIM 0815/MOJOKERTO',
            'penanggung_jawab_kodim' => 'KODIM 0815/MOJOKERTO',
            'name' => 'Penanggung Jawab Mojokerto',
            'pangkat' => 'Serda',
            'nrp' => '21150000000002',
        ]);

        // Calon 1 terdaftar di Kodim Jombang, tetapi divalidasi admin Kodim Mojokerto.
        Calon::find(1)->update(['validated_by' => $mojokertoAdmin->id, 'validated_at' => now()]);
        Pokok::find(1)->update(['validated_by' => $mojokertoAdmin->id, 'validated_at' => now()]);

        $this->actingAs($mojokertoAdmin);
        $response = $this->get(route('calon.print', 1));

        $response->assertOk();
        $response->assertSee('Penanggung Jawab Mojokerto');
        $response->assertSee('Serda NRP 21150000000002');
        $response->assertDontSee('Penanggung Jawab Jombang');
    }

    public function test_place_follows_validating_admin_kodim_city(): void
    {
        $lamonganAdmin = User::factory()->create([
            'role' => 'admin',
            'kodim' => 'KODIM 0812/LAMONGAN',
            'penanggung_jawab_kodim' => 'KODIM 0812/LAMONGAN',
            'name' => 'Penanggung Jawab Lamongan',
            'pangkat' => 'Serma',
            'nrp' => '21120000000004',
        ]);

        // Kodim calon Jombang, tetapi divalidasi admin Lamongan.
        Calon::find(1)->update([
            'kab' => 'Kab/kota Mojokerto',
            'validated_by' => $lamonganAdmin->id,
            'validated_at' => now(),
        ]);
        Pokok::find(1)->update(['validated_by' => $lamonganAdmin->id, 'validated_at' => now()]);

        $this->actingAs($lamonganAdmin);
        $this->get(route('calon.print', 1))->assertOk()
            ->assertSee('Lamongan, ')
            ->assertDontSee('Kab/kota Mojokerto, ');
    }

    public function test_signature_shows_dash_when_kodim_has_no_pj(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'kodim' => 'KODIM 0815/MOJOKERTO',
            'penanggung_jawab_kodim' => null,
            'name' => 'Admin Mojokerto',
            'pangkat' => 'Serda',
            'nrp' => '21150000000003',
        ]);

        Calon::find(1)->update(['validated_by' => $admin->id, 'validated_at' => now()]);
        Pokok::find(1)->update(['validated_by' => $admin->id, 'validated_at' => now()]);

        $this->actingAs($admin);
        $this->get(route('calon.print', 1))->assertOk()
            ->assertSee('<div class="sig-name">-</div>', false)
            ->assertDontSee('Serda NRP 21150000000003');
    }

    public function test_data_fields_are_title_cased_except_dik_umum(): void
    {
        Pokok::find(1)->update([
            'tem_lahir' => 'MOJOKERTO',
            'suku' => 'JAWA',
            'agama' => 'ISLAM',
            'jur' => 'TEKNIK ELEKTRO INDUSTRI',
            'jenis_sekolah' => 'SMK',
            'ortu1' => 'KARJONO',
            'alamat_o' => 'DSN.PANTESREJO DS.MOJOREJO RT.01 RW.04 KEC.JETIS KAB.MOJOKERTO',
        ]);
        Calon::find(1)->update([
            'nama' => 'RENDI ARIEL FIRDHAUS',
            'tem_lahir' => 'MOJOKERTO',
            'suku' => 'JAWA',
            'agama' => 'ISLAM',
            'alamat' => 'DS MOJOREJO KEC JETIS KAB/KOTA MOJOKERTO',
        ]);
        Pendidikan::where('calon_id', 1)->update([
            'sma' => 'SMK NEGERI 1 MOJOKERTO',
            'jur' => 'TEKNIK ELEKTRO INDUSTRI',
        ]);
        Wali::where('calon_id', 1)->update([
            'ayah' => 'KARJONO',
            'o_alamat' => 'DSN.PANTESREJO DS.MOJOREJO RT.01 RW.04 KEC.JETIS KAB.MOJOKERTO',
        ]);

        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);

        $response = $this->get(route('calon.print', 1));
        $response->assertOk();

        // Nomor 1-12 tampil Capitalize Each Word.
        $response->assertSee('Rendi Ariel Firdhaus');
        $response->assertDontSee('RENDI ARIEL FIRDHAUS');
        $response->assertSee('Mojokerto, ');
        $response->assertSee('Jawa');
        $response->assertSee('Islam');
        $response->assertSee('TEKNIK ELEKTRO INDUSTRI');
        $response->assertSee('Karjono');
        $response->assertSee('Ds Mojorejo Kec Jetis Kab/Kota Mojokerto');
        $response->assertSee('Dsn.pantesrejo Ds.mojorejo Rt.01 Rw.04 Kec.jetis Kab.mojokerto');

        // Dik Umum & Jurusan dikecualikan, tetap mengikuti data asli (SMK/SMA & kode jurusan).
        $response->assertSee('SMK');
        $response->assertDontSee('Smk');
        $response->assertDontSee('Teknik Elektro Industri');
    }

    public function test_superadmin_can_print_any_calon(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);

        $this->get(route('calon.print', 1))->assertOk()->assertSee('Rendi Ariel Firdhaus');
        // Kodim calon 2 belum punya admin/PJ -> TTD harus jelas menampilkan "-".
        $this->get(route('calon.print', 2))->assertOk()->assertSee('Calon Bojonegoro')
            ->assertSee('<div class="sig-name">-</div>', false);
    }

    public function test_admin_can_update_calon_after_validation_and_keep_no_online(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'kodim' => 'KODIM 0814/JOMBANG']);
        $this->actingAs($admin);

        $calon = Calon::find(1);
        $originalNoOnline = $calon->no_online;
        $this->assertNotNull($originalNoOnline);

        $payload = [
            'pokok_id' => 1,
            'calon' => [
                'nama' => 'RENDI ARIEL UPDATED',
                'ktp' => $calon->ktp,
                'tgl_lahir' => $calon->tgl_lahir,
            ],
            'pendidikan' => [],
            'wali' => [],
        ];
        foreach ((new \App\Http\Requests\CalonRequest)->rules() as $field => $rule) {
            if (str_contains($rule, 'required') && !data_get($payload, $field)) {
                data_set($payload, $field, '-');
            }
        }
        $payload['calon']['ktp'] = $calon->ktp;
        $payload['calon']['tgl_lahir'] = $calon->tgl_lahir;
        $payload['pendidikan']['dikum'] = 'SMK';

        $response = $this->put(route('calon.verify.update', 1), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('calon.verify.show', 1));
        $response->assertSessionHas('success', 'Data calon berhasil diperbarui.');
        $response->assertSessionHas('updated_popup', function (array $popup) use ($originalNoOnline) {
            return $popup['nama'] === 'RENDI ARIEL UPDATED'
                && $popup['no_validasi'] === $originalNoOnline;
        });

        $follow = $this->get(route('calon.verify.show', 1));
        $follow->assertOk();
        $follow->assertSee('update-success-modal', false);
        $follow->assertSee('Data sudah terupdate');

        $calon->refresh();
        $this->assertSame('RENDI ARIEL UPDATED', $calon->nama);
        $this->assertSame($originalNoOnline, $calon->no_online);
        $this->assertSame('Rendi Ariel Firdhaus', $calon->pokok->nama);
    }
}
