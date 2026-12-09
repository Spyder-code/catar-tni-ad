<?php

namespace Tests\Feature;

use App\Models\Calon;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DikSettingFormatTest extends TestCase
{
    use RefreshDatabase;

    private Setting $setting;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setting = Setting::create([
            'id' => 1,
            'dik' => '2026-09-01',
            'tertua' => '2004-01-01',
            'termuda' => '2009-01-01',
        ]);
    }

    public function test_admin_setting_renders_dik_as_text_input_with_slash_format(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        $response = $this->actingAs($admin)->get(route('landing-page.edit', $this->setting));

        $response->assertOk();
        $response->assertSee('class="form-control dik-setting"', false);
        $response->assertSee('placeholder="dd/mm/yyyy"', false);
        $response->assertSee('value="2026-09-01"', false);
        $response->assertSee("altFormat: 'd/m/Y'", false);
    }

    public function test_admin_setting_saves_dik_as_ymd_and_rejects_invalid_date(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($admin)
            ->put(route('landing-page.update', $this->setting), ['dik' => '06/03/2026'])
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-03-06', $this->setting->fresh()->dik);

        $this->actingAs($admin)
            ->from(route('landing-page.edit', $this->setting))
            ->put(route('landing-page.update', $this->setting), ['dik' => '31/02/2026'])
            ->assertSessionHas('error');

        $this->assertSame('2026-03-06', $this->setting->fresh()->dik);
    }

    public function test_recompute_command_updates_stale_calon_age_from_current_dik(): void
    {
        $calon = Calon::create([
            'no_online' => '082.00001/BA',
            'tgl_lahir' => '29-05-2003',
            'dik' => '2021-07-01',
            'umr' => '22 Tahun, 9 Bulan, 8 Hari',
            'u_thn' => '22',
            'u_bln' => '9',
            'u_hri' => '8',
        ]);

        $this->artisan('calon:recompute-umur')->assertSuccessful();

        $calon->refresh();
        $this->assertSame('2026-09-01', $calon->dik);
        $this->assertSame('23', $calon->u_thn);
        $this->assertSame('3', $calon->u_bln);
        $this->assertSame('3', $calon->u_hri);
        $this->assertSame('23 Tahun, 3 Bulan, 3 Hari', $calon->umr);
        $this->assertSame('Umur tidak memenuhi persyaratan', $calon->ket_umr);

        // Idempotent: run kedua tidak mengubah apa pun.
        $this->artisan('calon:recompute-umur --dry-run')
            ->expectsOutputToContain('0 baris akan diubah')
            ->assertSuccessful();
    }
}
