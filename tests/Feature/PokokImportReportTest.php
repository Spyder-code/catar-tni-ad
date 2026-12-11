<?php

namespace Tests\Feature;

use App\Models\Pokok;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PokokImportReportTest extends TestCase
{
    private string $tempFile = '';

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
        require_once database_path('migrations/2021_06_04_145948_create_calons_table.php');
        require_once database_path('migrations/2021_06_04_150418_create_pendidikans_table.php');
        require_once database_path('migrations/2021_06_04_150646_create_walis_table.php');
        (new \CreateCalonsTable)->up();
        (new \CreatePendidikansTable)->up();
        (new \CreateWalisTable)->up();
        (require database_path('migrations/2026_11_27_140000_add_validation_tracking_to_calon_and_pokok_tables.php'))->up();
        (require database_path('migrations/2026_12_08_000000_add_no_animo_baru_to_pokok_table.php'))->up();
    }

    protected function tearDown(): void
    {
        if ($this->tempFile !== '' && file_exists($this->tempFile)) {
            @unlink($this->tempFile);
        }

        parent::tearDown();
    }

    private function makeImportFile(): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['NO', 'NO ANIMO', 'NO VALIDASI', 'NAMA', 'ALAMAT'], null, 'A1');
        $sheet->fromArray([
            // tersimpan baru
            [1, 'BA/00701/MOJOKERTO', '082.00701/BA', 'CALON BARU', 'DSN KARANGREJO KECAMATAN MERAKURAK'],
            // no validasi milik kandidat lain -> tidak boleh hilang diam-diam
            [2, 'BA/00702/MOJOKERTO', '082.00700/BA', 'CALON BENTROK', 'ALAMAT BENTROK'],
            // no animo duplikat di file yang sama
            [3, 'BA/00701/MOJOKERTO', '082.00703/BA', 'CALON DUPLIKAT', 'ALAMAT DUPLIKAT'],
        ], null, 'A2');

        $this->tempFile = sys_get_temp_dir() . '/pokok-import-http-' . uniqid() . '.xlsx';
        (new Xlsx($spreadsheet))->save($this->tempFile);

        return new UploadedFile(
            $this->tempFile,
            'data-pokok.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_import_reports_skipped_rows_and_provides_downloadable_report(): void
    {
        Pokok::create([
            'no_animo' => 'BA/00700/MOJOKERTO',
            'no_online' => '082.00700/BA',
            'nama' => 'PEMILIK NOMOR VALIDASI',
        ]);

        // no_animo BA/00702 sudah dipakai kandidat lain -> baris bentrok harus di-skip.
        $benC = Pokok::create([
            'no_animo' => 'BA/00702/MOJOKERTO',
            'no_online' => '082.00702/BA',
            'nama' => 'PEMILIK NOMOR ANIMO',
        ]);

        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);

        $response = $this->post(route('pokok.import'), ['file' => $this->makeImportFile()]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success', fn ($message) => str_contains($message, '1 baru')
            && str_contains($message, '2 dilewati'));

        $summary = session('import_summary');
        $this->assertSame(3, $summary['rows']);
        $this->assertSame(1, $summary['created']);
        $this->assertSame(0, $summary['updated']);
        $this->assertSame(2, $summary['skipped']);
        $this->assertNotEmpty($summary['report']);

        // Baris bentrok tidak membuat data ganda & tidak menimpa data pemilik.
        $benC->refresh();
        $this->assertNull($benC->no_animo_baru);
        $this->assertSame('082.00702/BA', $benC->no_online);
        $this->assertSame(1, Pokok::where('no_animo', 'BA/00702/MOJOKERTO')->count());
        $this->assertNotNull(Pokok::where('no_animo', 'BA/00701/MOJOKERTO')->first());

        $path = 'import-reports/' . $summary['report'];
        $disk = Storage::disk('local');
        $this->assertTrue($disk->exists($path));

        $csv = $disk->get($path);
        $this->assertStringContainsString('BARIS EXCEL', $csv);
        $this->assertStringContainsString('CALON BENTROK', $csv);
        $this->assertStringContainsString('CALON DUPLIKAT', $csv);
        $this->assertStringContainsString('NO ANIMO sudah dipakai kandidat lain', $csv);

        // Unduh laporan lewat rute.
        $download = $this->get(route('pokok.importReport', ['file' => $summary['report']]));
        $download->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('content-disposition'));

        $disk->delete($path);
    }

    public function test_import_report_route_rejects_unknown_file_names(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);

        $this->get('/pokok/import-report/import-pokok-20260101-000000.csv')->assertNotFound();
        $this->get('/pokok/import-report/..%2F..%2F.env')->assertNotFound();
    }
}
