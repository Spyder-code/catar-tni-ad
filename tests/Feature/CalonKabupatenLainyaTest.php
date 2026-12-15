<?php

namespace Tests\Feature;

use App\Http\Requests\CalonRequest;
use App\Models\Calon;
use App\Models\Pokok;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalonKabupatenLainyaTest extends TestCase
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
        ]);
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

        $payload['calon']['ktp'] = str_pad((string) $pokokId, 16, '0', STR_PAD_LEFT);
        $payload['calon']['tgl_lahir'] = '01-01-2005';
        $payload['calon']['kab'] = 'Kabupaten Jombang';
        $payload['pendidikan']['l_sma'] = '2024';
        $payload['pendidikan']['dikum'] = 'SMA';

        return $payload;
    }

    public function test_kab_lainya_input_is_hidden_and_not_required_for_standard_kabupaten(): void
    {
        $pokok = Pokok::create([
            'nama' => 'Calon Standar',
            'no_animo' => 'BA/00001/JOMBANG',
            'tgl_lahir' => '01-01-2005',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($pokok, 'calon')->get(route('calon.form'));
        $response->assertOk();
        $response->assertSee('Tuliskan kabupatenmu selain kabupaten diatas');
        $response->assertSee('id="kab-lainya-wrapper" style="display: none;"', false);
        $response->assertSee('id="input-kab-lainya"', false);

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*id="input-kab-lainya"[^>]*>/', $html);
        preg_match('/<input[^>]*id="input-kab-lainya"[^>]*>/', $html, $matches);
        $this->assertStringNotContainsString('required', $matches[0]);
    }

    public function test_selecting_lainya_requires_kab_lainya_and_saves_custom_kabupaten(): void
    {
        $pokok = Pokok::create([
            'nama' => 'Calon Lainya',
            'no_animo' => 'BA/00002/JOMBANG',
            'tgl_lahir' => '01-01-2005',
            'password' => bcrypt('password'),
        ]);

        $invalidPayload = $this->validPayload($pokok->id);
        $invalidPayload['calon']['kab'] = 'Lainya';
        $invalidPayload['calon']['kab_lainya'] = '   ';

        $this->actingAs($pokok, 'calon')
            ->from(route('calon.form'))
            ->post(route('calon.form.store'), $invalidPayload)
            ->assertSessionHasErrors('calon.kab_lainya')
            ->assertRedirect(route('calon.form'));

        $followed = $this->actingAs($pokok, 'calon')->get(route('calon.form'));
        $followed->assertOk();
        $followed->assertSee('<option value="Lainya" selected>Lainya</option>', false);
        $followed->assertSee('id="kab-lainya-wrapper" style=""', false);
        $followed->assertSee('Tuliskan kabupatenmu selain kabupaten diatas');

        $validPayload = $this->validPayload($pokok->id);
        $validPayload['calon']['kab'] = 'Lainya';
        $validPayload['calon']['kab_lainya'] = 'KABUPATEN SLEMAN';

        $this->actingAs($pokok, 'calon')
            ->post(route('calon.form.store'), $validPayload)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $calon = Calon::findOrFail($pokok->id);
        $this->assertSame('KABUPATEN SLEMAN', $calon->kab);

        // Reloading form shows Lainya selected with saved custom value prefilled and required
        $reloaded = $this->actingAs($pokok, 'calon')->get(route('calon.form'));
        $reloaded->assertOk();
        $reloaded->assertSee('<option value="Lainya" selected>Lainya</option>', false);
        $reloaded->assertSee('id="kab-lainya-wrapper" style=""', false);
        $reloaded->assertSee('value="KABUPATEN SLEMAN"', false);

        $reloadedHtml = $reloaded->getContent();
        preg_match('/<input[^>]*id="input-kab-lainya"[^>]*>/', $reloadedHtml, $reloadedMatches);
        $this->assertNotEmpty($reloadedMatches);
        $this->assertStringContainsString('required', $reloadedMatches[0]);
    }

    public function test_admin_verify_update_requires_and_saves_kab_lainya(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'kodim' => '0815',
        ]);

        $pokok = Pokok::create([
            'nama' => 'Calon Admin Edit',
            'no_animo' => 'BA/00003/JOMBANG',
            'tgl_lahir' => '01-01-2005',
            'kodim' => '0815',
            'password' => bcrypt('password'),
        ]);

        $calon = Calon::create([
            'id' => $pokok->id,
            'nama' => 'Calon Admin Edit',
            'no_kk' => '1234567890123456',
            'ktp' => '1234567890123456',
            'tem_lahir' => 'Jombang',
            'tgl_lahir' => '01-01-2005',
            'suku' => 'Jawa',
            'agama' => 'Islam',
            'alamat' => 'Jl. Merdeka',
            'rt' => '01',
            'rw' => '02',
            'no' => '10',
            'dsn' => 'Dusun',
            'ds' => 'Desa',
            'kec' => 'Kecamatan',
            'kab' => 'Kabupaten Jombang',
            'telp' => '081234567890',
            'daftar_ke' => '1',
            'aspek_tl' => '-',
            'keahlian' => '-',
        ]);

        $invalidPayload = $this->validPayload($pokok->id);
        $invalidPayload['calon']['kab'] = 'Lainya';
        $invalidPayload['calon']['kab_lainya'] = '';

        $this->actingAs($admin, 'web')
            ->from(route('calon.verify.show', $calon->id))
            ->put(route('calon.verify.update', $calon->id), $invalidPayload)
            ->assertSessionHasErrors('calon.kab_lainya');

        $validPayload = $this->validPayload($pokok->id);
        $validPayload['calon']['kab'] = 'Lainya';
        $validPayload['calon']['kab_lainya'] = 'KOTA YOGYAKARTA';

        $this->actingAs($admin, 'web')
            ->put(route('calon.verify.update', $calon->id), $validPayload)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('calon.verify.show', $calon->id));

        $this->assertSame('KOTA YOGYAKARTA', $calon->fresh()->kab);
    }
}
