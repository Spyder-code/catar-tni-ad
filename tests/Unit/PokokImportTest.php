<?php

namespace Tests\Unit;

use App\Imports\PokokImport;
use App\Models\Pokok;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PokokImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        require_once database_path('migrations/2020_06_10_171053_create_pokoks_table.php');
        (new \CreatePokoksTable)->up();
        (require database_path('migrations/2026_12_08_000000_add_no_animo_baru_to_pokok_table.php'))->up();
    }

    public function test_import_maps_excel_columns_without_using_its_row_number_as_id(): void
    {
        $row = [
            1, 'BA/00001/MOJOKERTO', '082.00006/BA', 'BILLY ARYA WARDANA',
            '3517121308070002', 'JOMBANG', '13-08-2007', 'ISLAM', 'JAWA',
            'Alamat calon', 171, 61, 'AMIANTO', 'KARYAWAN SWASTA',
            '085608326005', 'SMA', 'SMA NEGERI MOJOAGUNG', 'IPA', 2026,
            '085645398130', 'aryabilly25@gmail.com', 'CABA PK',
            'Mendaftar Sendiri', 'Mojokerto', 'Kodam V/Brw',
            'KODIM 0814/JOMBANG', null, null,
            'Tervalidasi / Sedang Seleksi', '08-10-2026 11:54',
        ];

        $model = (new PokokImport)->model($row);

        $this->assertInstanceOf(Pokok::class, $model);
        $this->assertNull($model->id);
        $this->assertSame('BA/00001/MOJOKERTO', $model->no_animo);
        $this->assertSame('082.00006/BA', $model->no_online);
        $this->assertSame('3517121308070002', $model->nik);
        $this->assertSame('13-08-2007', $model->tgl_lahir);
        $this->assertSame('085608326005', $model->no_hp_ortu);
        $this->assertSame('Mojokerto', $model->kdpanda);
        $this->assertSame('08-10-2026 11:54', $model->tanggal_validasi);
        $this->assertNull($model->koramil);
    }

    public function test_unvalidated_row_keeps_no_online_empty_and_blank_rows_are_skipped(): void
    {
        $row = [null, 'BA/00004/MOJOKERTO', null, 'MUHAMMAD ROFIQ SYARIFUDDIN'];

        $model = (new PokokImport)->model($row);

        $this->assertSame('BA/00004/MOJOKERTO', $model->no_animo);
        $this->assertNull($model->no_online);
        $this->assertNull((new PokokImport)->model([]));
    }

    public function test_updates_validation_fields_when_no_animo_already_exists_in_database(): void
    {
        $existing = Pokok::create([
            'no_animo' => 'BA/00010/MOJOKERTO',
            'no_online' => null,
            'nama' => 'Calon Existing',
            'status' => 'Belum Tervalidasi',
            'tanggal_validasi' => null,
        ]);

        $import = new PokokImport;

        $rowUpdateByAnimo = array_fill(0, 30, null);
        $rowUpdateByAnimo[0] = 1;
        $rowUpdateByAnimo[1] = '  ba/00010/mojokerto  ';
        $rowUpdateByAnimo[2] = '082.00099/BA';
        $rowUpdateByAnimo[3] = 'NAMA TIDAK BOLEH BERUBAH';
        $rowUpdateByAnimo[28] = 'Tervalidasi / Sedang Seleksi';
        $rowUpdateByAnimo[29] = '08-10-2026 11:54';

        // Tidak membuat baris baru (return null), melainkan mengupdate record yang ada
        $this->assertNull($import->model($rowUpdateByAnimo));
        $this->assertSame(1, Pokok::count());
        $this->assertSame(1, $import->getUpdatedCount());

        $existing->refresh();
        $this->assertSame('082.00099/BA', $existing->no_online);
        $this->assertSame('Tervalidasi / Sedang Seleksi', $existing->status);
        $this->assertSame('08-10-2026 11:54', $existing->tanggal_validasi);
        $this->assertSame('Calon Existing', $existing->nama);

        // Baris duplikat dengan no_animo yang sama pada file yang sama harus diskip
        $this->assertNull($import->model($rowUpdateByAnimo));
        $this->assertSame(1, $import->getSkippedCount());

        // Beda no_animo tapi no_online sudah dipakai -> tetap diskip
        $rowDuplicateOnline = [
            1, 'BA/00099/MOJOKERTO', '082.00099/BA', 'CALON LAIN LAGI',
        ];
        $this->assertNull($import->model($rowDuplicateOnline));
        $this->assertSame(2, $import->getSkippedCount());

        // Tidak ada yang sama -> harus diimport (return Pokok)
        $rowUnique = [
            1, 'BA/00020/MOJOKERTO', '082.00020/BA', 'CALON BARU',
        ];
        $model = $import->model($rowUnique);
        $this->assertInstanceOf(Pokok::class, $model);
        $this->assertSame('BA/00020/MOJOKERTO', $model->no_animo);
        $this->assertSame('082.00020/BA', $model->no_online);
        $this->assertSame(1, $import->getCreatedCount());
    }

    public function test_updates_status_and_tanggal_validasi_even_when_no_online_matches_existing_record(): void
    {
        $existing = Pokok::create([
            'no_animo' => 'BA/00015/MOJOKERTO',
            'no_online' => '082.00015/BA',
            'nama' => 'Calon Sudah Ada Online',
            'status' => 'Belum Tervalidasi',
            'tanggal_validasi' => null,
        ]);

        $import = new PokokImport;

        $row = array_fill(0, 30, null);
        $row[1] = 'BA/00015/MOJOKERTO';
        $row[2] = '082.00015/BA';
        $row[28] = 'Tervalidasi / Sedang Seleksi';
        $row[29] = '09-10-2026 09:30';

        $this->assertNull($import->model($row));
        $this->assertSame(1, $import->getUpdatedCount());

        $existing->refresh();
        $this->assertSame('082.00015/BA', $existing->no_online);
        $this->assertSame('Tervalidasi / Sedang Seleksi', $existing->status);
        $this->assertSame('09-10-2026 09:30', $existing->tanggal_validasi);
    }

    public function test_skips_update_when_no_online_conflicts_with_another_record(): void
    {
        $owner = Pokok::create([
            'no_animo' => 'BA/00030/MOJOKERTO',
            'no_online' => '082.00030/BA',
            'nama' => 'Pemilik Asli',
        ]);

        $target = Pokok::create([
            'no_animo' => 'BA/00031/MOJOKERTO',
            'no_online' => null,
            'nama' => 'Calon Target',
            'status' => 'Belum Tervalidasi',
        ]);

        $import = new PokokImport;

        $rowConflictingOnline = array_fill(0, 30, null);
        $rowConflictingOnline[1] = 'BA/00031/MOJOKERTO';
        $rowConflictingOnline[2] = '082.00030/BA';
        $rowConflictingOnline[28] = 'Tervalidasi / Sedang Seleksi';
        $rowConflictingOnline[29] = '10-10-2026 10:00';

        $this->assertNull($import->model($rowConflictingOnline));
        $this->assertSame(0, $import->getUpdatedCount());
        $this->assertSame(1, $import->getSkippedCount());

        $target->refresh();
        $this->assertNull($target->no_online);
        $this->assertSame('Belum Tervalidasi', $target->status);
        $this->assertSame('082.00030/BA', $owner->fresh()->no_online);
    }

    public function test_skips_duplicate_rows_in_same_import_file(): void
    {
        $import = new PokokImport;

        $row1 = [
            1, 'BA/00050/MOJOKERTO', '082.00050/BA', 'CALON PERTAMA',
        ];
        $row2Duplicate = [
            2, 'BA/00050/MOJOKERTO', '082.00050/BA', 'CALON KEDUA',
        ];

        // Baris pertama berhasil
        $model1 = $import->model($row1);
        $this->assertInstanceOf(Pokok::class, $model1);

        // Baris kedua dengan nomor yang sama diskip
        $this->assertNull($import->model($row2Duplicate));
    }

    public function test_skips_row_when_both_keys_are_empty(): void
    {
        $import = new PokokImport;

        $rowWithoutKeys = [
            1, '', '', 'CALON TANPA KUNCI',
        ];
        $this->assertNull($import->model($rowWithoutKeys));

        $rowNullKeys = [
            1, null, null, 'CALON TANPA KUNCI NULL',
        ];
        $this->assertNull($import->model($rowNullKeys));
    }

    public function test_updates_no_animo_baru_by_no_online_and_uses_it_for_subsequent_imports_without_overwriting_old_no_animo(): void
    {
        $existing = Pokok::create([
            'no_animo' => 'BA/00100/MOJOKERTO',
            'no_online' => '082.00100/BA',
            'nama' => 'Calon Ganti Animo',
            'status' => 'Tervalidasi / Sedang Seleksi',
            'tanggal_validasi' => '01-12-2026 08:00',
        ]);

        // Import pertama: no_online cocok, no_animo Excel (TA/00999) berbeda dari
        // no_animo lama di database (BA/00100) -> no_animo_baru diisi TA/00999 tanpa
        // mengubah no_animo lama (histori). Kolom ke-30 (no_animo_baru) tidak dipakai lagi.
        $import1 = new PokokImport;
        $rowWithNewAnimo = array_fill(0, 31, null);
        $rowWithNewAnimo[0] = 1;
        $rowWithNewAnimo[1] = 'TA/00999/MOJOKERTO';
        $rowWithNewAnimo[2] = '082.00100/BA';
        $rowWithNewAnimo[28] = 'Tervalidasi / Sedang Seleksi';
        $rowWithNewAnimo[29] = '02-12-2026 09:00';
        $rowWithNewAnimo[30] = 'DIABAIKAN/XXX';

        $this->assertNull($import1->model($rowWithNewAnimo));
        $this->assertSame(1, Pokok::count());
        $this->assertSame(1, $import1->getUpdatedCount());
        $this->assertSame(0, $import1->getCreatedCount());

        $existing->refresh();
        $this->assertSame('BA/00100/MOJOKERTO', $existing->no_animo);
        $this->assertSame('TA/00999/MOJOKERTO', $existing->no_animo_baru);
        $this->assertSame('082.00100/BA', $existing->no_online);
        $this->assertSame('02-12-2026 09:00', $existing->tanggal_validasi);

        // Import selanjutnya: kolom no_animo di Excel memakai no_animo_baru,
        // kolom no_animo_baru kosong -> tetap update baris yang sama tanpa membuat data ganda.
        $import2 = new PokokImport;
        $rowSubsequent = array_fill(0, 31, null);
        $rowSubsequent[0] = 1;
        $rowSubsequent[1] = 'TA/00999/MOJOKERTO';
        $rowSubsequent[2] = '082.00100/BA';
        $rowSubsequent[28] = 'Tervalidasi / Selesai';
        $rowSubsequent[29] = '03-12-2026 10:15';

        $this->assertNull($import2->model($rowSubsequent));
        $this->assertSame(1, Pokok::count());
        $this->assertSame(1, $import2->getUpdatedCount());
        $this->assertSame(0, $import2->getCreatedCount());

        $existing->refresh();
        $this->assertSame('BA/00100/MOJOKERTO', $existing->no_animo);
        $this->assertSame('TA/00999/MOJOKERTO', $existing->no_animo_baru);
        $this->assertSame('Tervalidasi / Selesai', $existing->status);
        $this->assertSame('03-12-2026 10:15', $existing->tanggal_validasi);

        // Bila file lama dengan no_animo lama & no_online sama diimport ulang,
        // baris yang sama di-update (tidak membuat data ganda).
        $import3 = new PokokImport;
        $rowLegacy = array_fill(0, 31, null);
        $rowLegacy[1] = 'BA/00100/MOJOKERTO';
        $rowLegacy[2] = '082.00100/BA';
        $this->assertNull($import3->model($rowLegacy));
        $this->assertSame(1, Pokok::count());
        $this->assertSame(1, $import3->getUpdatedCount());
        $this->assertSame(0, $import3->getSkippedCount());

        // no_animo_baru hasil perbandingan sebelumnya tidak berubah.
        $existing->refresh();
        $this->assertSame('TA/00999/MOJOKERTO', $existing->no_animo_baru);
    }

    public function test_creates_new_pokok_ignoring_no_animo_baru_excel_column(): void
    {
        $import = new PokokImport;
        $row = array_fill(0, 31, null);
        $row[0] = 1;
        $row[1] = 'BA/00200/MOJOKERTO';
        $row[2] = '082.00200/BA';
        $row[3] = 'CALON BARU';
        $row[30] = 'TA/00200/MOJOKERTO'; // kolom no_animo_baru tidak lagi dipakai

        $model = $import->model($row);
        $this->assertInstanceOf(Pokok::class, $model);
        $this->assertSame('BA/00200/MOJOKERTO', $model->no_animo);
        $this->assertNull($model->no_animo_baru);
        $this->assertSame(1, $import->getCreatedCount());
    }

    public function test_skip_report_records_reason_for_every_dropped_row(): void
    {
        $ownerOnline = Pokok::create([
            'no_animo' => 'BA/00300/MOJOKERTO',
            'no_online' => '082.00300/BA',
            'nama' => 'PEMILIK NOMOR VALIDASI',
        ]);
        $ownerAnimo = Pokok::create([
            'no_animo' => 'BA/00350/MOJOKERTO',
            'no_online' => '082.00350/BA',
            'nama' => 'PEMILIK NOMOR ANIMO',
        ]);

        $import = new PokokImport;

        // Baris 1: nomor validasi baru -> tersimpan.
        $rowCreated = array_fill(0, 31, null);
        $rowCreated[1] = 'BA/00301/MOJOKERTO';
        $rowCreated[2] = '082.00301/BA';
        $rowCreated[3] = 'CALON BARU';

        $this->assertInstanceOf(Pokok::class, $import->model($rowCreated));

        // Duplikat no_animo di file yang sama.
        $rowDuplicate = array_fill(0, 31, null);
        $rowDuplicate[1] = 'BA/00301/MOJOKERTO';
        $rowDuplicate[2] = '082.00302/BA';
        $rowDuplicate[3] = 'CALON DUPLIKAT';

        $this->assertNull($import->model($rowDuplicate));

        // Nomor validasi sama dengan baris yang baru dibuat tetapi no_animo beda -> bentrok.
        $rowDuplicateOnline = array_fill(0, 31, null);
        $rowDuplicateOnline[1] = 'BA/00302/MOJOKERTO';
        $rowDuplicateOnline[2] = '082.00301/BA';
        $rowDuplicateOnline[3] = 'CALON DUPLIKAT ONLINE';

        $this->assertNull($import->model($rowDuplicateOnline));

        // No validasi milik record B, tetapi no_animo milik record A -> rebut no_animo, harus skip.
        $rowConflict = array_fill(0, 31, null);
        $rowConflict[1] = 'BA/00300/MOJOKERTO';
        $rowConflict[2] = '082.00350/BA';
        $rowConflict[3] = 'CALON BENTROK ANIMO';

        $this->assertNull($import->model($rowConflict));

        $reasons = $import->getSkipReasonCounts();
        $this->assertSame(3, $import->getSkippedCount());
        $this->assertSame(1, $reasons[PokokImport::SKIP_DUPLICATE_ONLINE]);
        $this->assertSame(1, $reasons[PokokImport::SKIP_DUPLICATE_ANIMO]);
        $this->assertSame(1, $reasons[PokokImport::SKIP_ANIMO_CONFLICT]);

        $skipped = collect($import->getSkippedRows());
        $this->assertCount(3, $skipped);

        $conflict = $skipped->firstWhere('alasan', PokokImport::SKIP_LABELS[PokokImport::SKIP_ANIMO_CONFLICT]);
        $this->assertSame('CALON BENTROK ANIMO', $conflict['nama']);
        $this->assertSame('082.00350/BA', $conflict['no_online']);
        $this->assertSame('BA/00300/MOJOKERTO', $conflict['no_animo']);

        // Data pemilik tetap utuh (tidak tertimpa).
        $this->assertSame('082.00300/BA', $ownerOnline->refresh()->no_online);
        $this->assertSame('082.00350/BA', $ownerAnimo->refresh()->no_online);
        $this->assertNull($ownerAnimo->refresh()->no_animo_baru);
    }

    public function test_fills_columns_that_are_still_empty_on_existing_row(): void
    {
        $existing = Pokok::create([
            'no_animo' => 'BA/00400/MOJOKERTO',
            'no_online' => null,
            'nama' => 'NAMA LAMA',
            'status' => 'Terdaftar Online',
        ]);

        $import = new PokokImport;

        $row = array_fill(0, 31, null);
        $row[1] = 'BA/00400/MOJOKERTO';
        $row[2] = '082.00400/BA';
        $row[3] = 'NAMA DARI EXCEL';
        $row[4] = '3523000000000001';
        $row[9] = 'DSN KARANGREJO KECAMATAN MERAKURAK';
        $row[26] = 'KORAMIL 0811/02 PALANG';
        $row[27] = 'SERKA TARKUN';
        $row[28] = 'Tervalidasi / Sedang Seleksi';
        $row[29] = '10-10-2026 14:32';

        $this->assertNull($import->model($row));
        $this->assertSame(1, $import->getUpdatedCount());
        $this->assertSame(0, $import->getSkippedCount());

        $existing->refresh();
        // Data lama tidak ditimpa.
        $this->assertSame('NAMA LAMA', $existing->nama);
        // Kolom yang kosong terisi dari Excel.
        $this->assertSame('3523000000000001', $existing->nik);
        $this->assertSame('DSN KARANGREJO KECAMATAN MERAKURAK', $existing->alamat_c);
        $this->assertSame('KORAMIL 0811/02 PALANG', $existing->koramil);
        $this->assertSame('SERKA TARKUN', $existing->babinsa);
        $this->assertSame('082.00400/BA', $existing->no_online);
        $this->assertSame('Tervalidasi / Sedang Seleksi', $existing->status);
        $this->assertSame('10-10-2026 14:32', $existing->tanggal_validasi);
    }

    public function test_updates_existing_row_when_excel_has_no_animo_but_no_online_matches(): void
    {
        $existing = Pokok::create([
            'no_animo' => 'BA/00500/MOJOKERTO',
            'no_online' => '082.00500/BA',
            'nama' => 'CALON TANPA ANIMO DI EXCEL',
            'status' => 'Terdaftar Online',
            'tanggal_validasi' => null,
            'koramil' => null,
        ]);

        $import = new PokokImport;

        $row = array_fill(0, 31, null);
        $row[1] = null; // NO ANIMO kosong
        $row[2] = '082.00500/BA';
        $row[26] = 'KORAMIL 0809/04 GAMPENGREJO';
        $row[28] = 'Tervalidasi / Sedang Seleksi';
        $row[29] = '10-10-2026 14:32';

        $this->assertNull($import->model($row));
        $this->assertSame(0, $import->getSkippedCount());
        $this->assertSame(1, $import->getUpdatedCount());

        $existing->refresh();
        $this->assertSame('Tervalidasi / Sedang Seleksi', $existing->status);
        $this->assertSame('10-10-2026 14:32', $existing->tanggal_validasi);
        $this->assertSame('KORAMIL 0809/04 GAMPENGREJO', $existing->koramil);
        $this->assertSame('CALON TANPA ANIMO DI EXCEL', $existing->nama);
    }

    public function test_chunk_reading_keeps_deduplication_across_chunk_boundaries(): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['NO', 'NO ANIMO', 'NO VALIDASI', 'NAMA'], null, 'A1');

        $rows = [];
        for ($i = 1; $i <= 12; $i++) {
            $animo = $i === 11 ? 'BA/00001/MOJOKERTO' : sprintf('BA/%05d/MOJOKERTO', $i);
            $rows[] = [$i, $animo, sprintf('082.%05d/BA', $i), 'CALON ' . $i];
        }
        $sheet->fromArray($rows, null, 'A2');

        $path = sys_get_temp_dir() . '/pokok-import-' . uniqid() . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        try {
            $import = new PokokImport(5);
            Excel::import($import, $path);

            $this->assertSame(12, $import->getReadCount());
            $this->assertSame(11, $import->getCreatedCount());
            $this->assertSame(1, $import->getSkippedCount());
            $this->assertSame(11, Pokok::count());
            $this->assertSame(1, $import->getSkipReasonCounts()[PokokImport::SKIP_DUPLICATE_ANIMO]);
        } finally {
            @unlink($path);
        }
    }

    public function test_blank_rows_are_counted_separately_from_skipped_rows(): void
    {
        $import = new PokokImport;

        $this->assertNull($import->model(array_fill(0, 31, null)));
        $this->assertSame(1, $import->getBlankCount());
        $this->assertSame(0, $import->getSkippedCount());
        $this->assertSame(0, $import->getReadCount());
    }
}
