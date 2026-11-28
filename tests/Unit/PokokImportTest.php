<?php

namespace Tests\Unit;

use App\Imports\PokokImport;
use App\Models\Pokok;
use Illuminate\Support\Facades\DB;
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
}
