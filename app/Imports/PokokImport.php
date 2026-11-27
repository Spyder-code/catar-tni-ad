<?php

namespace App\Imports;

use App\Models\Pokok;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithStartRow;

class PokokImport implements ToModel, WithStartRow
{
    /**
     * Cache existing / seen no_animo keys.
     *
     * @var array<string, bool>|null
     */
    protected ?array $existingAnimo = null;

    /**
     * Cache existing / seen no_online keys.
     *
     * @var array<string, bool>|null
     */
    protected ?array $existingOnline = null;

    /**
     * Inisialisasi daftar kunci no_animo dan no_online yang sudah ada di database.
     */
    protected function initExistingKeys(): void
    {
        if ($this->existingAnimo !== null) {
            return;
        }

        $this->existingAnimo = [];
        $this->existingOnline = [];

        try {
            $animoList = Pokok::whereNotNull('no_animo')
                ->where('no_animo', '!=', '')
                ->pluck('no_animo')
                ->all();

            foreach ($animoList as $animo) {
                $clean = strtoupper(trim((string) $animo));
                if ($clean !== '') {
                    $this->existingAnimo[$clean] = true;
                }
            }

            $onlineList = Pokok::whereNotNull('no_online')
                ->where('no_online', '!=', '')
                ->pluck('no_online')
                ->all();

            foreach ($onlineList as $online) {
                $clean = strtoupper(trim((string) $online));
                if ($clean !== '') {
                    $this->existingOnline[$clean] = true;
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika DB tidak tersedia (misal di unit test tanpa DB)
        }
    }

    public function model(array $row): Model|array|null
    {
        $noAnimo = trim((string) ($row[1] ?? ''));
        $noOnline = trim((string) ($row[2] ?? ''));

        // Jika kunci no_animo dan no_online sama-sama kosong, skip baris.
        if ($noAnimo === '' && $noOnline === '') {
            return null;
        }

        $this->initExistingKeys();

        $animoKey = strtoupper($noAnimo);
        $onlineKey = strtoupper($noOnline);

        // Jika no_animo atau no_online sudah ada di database atau sudah diproses sebelumnya, skip.
        if ($animoKey !== '' && isset($this->existingAnimo[$animoKey])) {
            return null;
        }

        if ($onlineKey !== '' && isset($this->existingOnline[$onlineKey])) {
            return null;
        }

        // Tandai kunci sebagai sudah diproses agar baris duplikat di file yang sama juga diskip.
        if ($animoKey !== '') {
            $this->existingAnimo[$animoKey] = true;
        }
        if ($onlineKey !== '') {
            $this->existingOnline[$onlineKey] = true;
        }

        $columns = [
            'no_animo' => 1,
            'no_online' => 2, // NO VALIDASI
            'nama' => 3,
            'nik' => 4,
            'tem_lahir' => 5,
            'tgl_lahir' => 6,
            'agama' => 7,
            'suku' => 8,
            'alamat_c' => 9,
            'tb' => 10,
            'bb' => 11,
            'ortu1' => 12,
            'kerja' => 13,
            'no_hp_ortu' => 14,
            'jenis_sekolah' => 15,
            'nama_sekolah' => 16,
            'jur' => 17,
            'th_lulus' => 18,
            'no_telp_wa' => 19,
            'email' => 20,
            'jenis_pendaftaran' => 21,
            'jalur_pendaftaran' => 22,
            'kdpanda' => 23,
            'kodam' => 24,
            'kodim' => 25,
            'koramil' => 26,
            'babinsa' => 27,
            'status' => 28,
            'tanggal_validasi' => 29,
        ];

        $attributes = [];
        foreach ($columns as $column => $index) {
            $value = $row[$index] ?? null;
            $attributes[$column] = $value === null || trim((string) $value) === ''
                ? null
                : trim((string) $value);
        }

        return new Pokok($attributes);
    }

    public function startRow(): int
    {
        return 2;
    }
}
