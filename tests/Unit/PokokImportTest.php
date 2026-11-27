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

    public function test_skips_row_if_no_animo_or_no_online_already_exists_in_database(): void
    {
        Pokok::create([
            'no_animo' => 'BA/00010/MOJOKERTO',
            'no_online' => '082.00010/BA',
            'nama' => 'Calon Existing',
        ]);

        $import = new PokokImport;

        // Sama no_animo -> harus diskip (return null)
        $rowDuplicateAnimo = [
            1, 'BA/00010/MOJOKERTO', '082.00099/BA', 'CALON LAIN',
        ];
        $this->assertNull($import->model($rowDuplicateAnimo));

        // Sama no_online -> harus diskip (return null)
        $rowDuplicateOnline = [
            1, 'BA/00099/MOJOKERTO', '082.00010/BA', 'CALON LAIN LAGI',
        ];
        $this->assertNull($import->model($rowDuplicateOnline));

        // Tidak ada yang sama -> harus diimport (return Pokok)
        $rowUnique = [
            1, 'BA/00020/MOJOKERTO', '082.00020/BA', 'CALON BARU',
        ];
        $model = $import->model($rowUnique);
        $this->assertInstanceOf(Pokok::class, $model);
        $this->assertSame('BA/00020/MOJOKERTO', $model->no_animo);
        $this->assertSame('082.00020/BA', $model->no_online);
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
