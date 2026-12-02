<?php

namespace App\Imports;

use App\Models\Calon;
use App\Models\Pokok;
use App\Support\BirthDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithStartRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class PokokImport implements ToModel, WithStartRow
{
    /**
     * Cache existing no_animo keys mapped to DB row id (int) or true (new row in current batch).
     *
     * @var array<string, int|bool>|null
     */
    protected ?array $existingAnimo = null;

    /**
     * Cache existing / seen no_online keys mapped to DB row id (int) or true (new row in current batch).
     *
     * @var array<string, int|bool>|null
     */
    protected ?array $existingOnline = null;

    /**
     * Cache no_animo keys already processed in the current import file.
     *
     * @var array<string, bool>
     */
    protected array $processedAnimo = [];

    protected int $createdCount = 0;

    protected int $updatedCount = 0;

    protected int $skippedCount = 0;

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
            $rows = Pokok::query()
                ->select(['id', 'no_animo', 'no_online'])
                ->orderBy('id')
                ->get();

            foreach ($rows as $row) {
                $animoKey = $this->normalizeKey($row->no_animo);
                if ($animoKey !== '' && !isset($this->existingAnimo[$animoKey])) {
                    $this->existingAnimo[$animoKey] = (int) $row->id;
                }

                $onlineKey = $this->normalizeKey($row->no_online);
                if ($onlineKey !== '' && !isset($this->existingOnline[$onlineKey])) {
                    $this->existingOnline[$onlineKey] = (int) $row->id;
                }
            }

            if (Schema::hasTable('calon')) {
                $calonRows = Calon::query()
                    ->select(['id', 'no_online'])
                    ->whereNotNull('no_online')
                    ->get();

                foreach ($calonRows as $calonRow) {
                    $onlineKey = $this->normalizeKey($calonRow->no_online);
                    if ($onlineKey !== '' && !isset($this->existingOnline[$onlineKey])) {
                        $this->existingOnline[$onlineKey] = (int) $calonRow->id;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika DB tidak tersedia (misal di unit test tanpa DB)
        }
    }

    protected function normalizeCell(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    protected function normalizeKey(mixed $value): string
    {
        $normalized = $this->normalizeCell($value);

        return $normalized === null ? '' : strtoupper($normalized);
    }

    protected function hasOnlineConflict(?string $noOnline, ?int $ignoreId = null): bool
    {
        $onlineKey = $this->normalizeKey($noOnline);
        if ($onlineKey === '') {
            return false;
        }

        if (isset($this->existingOnline[$onlineKey]) && ($ignoreId === null || $this->existingOnline[$onlineKey] !== $ignoreId)) {
            return true;
        }

        try {
            $pokokQuery = Pokok::query()->where('no_online', $noOnline);
            if ($ignoreId !== null) {
                $pokokQuery->where('id', '!=', $ignoreId);
            }
            if ($pokokQuery->exists()) {
                return true;
            }

            if (Schema::hasTable('calon')) {
                $calonQuery = Calon::query()->where('no_online', $noOnline);
                if ($ignoreId !== null) {
                    $calonQuery->where('id', '!=', $ignoreId);
                }
                if ($calonQuery->exists()) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika DB tidak tersedia
        }

        return false;
    }

    protected function updateExistingPokok(int $existingId, ?string $noOnline, ?string $status, ?string $tanggalValidasi): void
    {
        if ($this->hasOnlineConflict($noOnline, $existingId)) {
            $this->skippedCount++;
            return;
        }

        $pokok = Pokok::find($existingId);
        if ($pokok === null) {
            $this->skippedCount++;
            return;
        }

        $oldOnlineKey = $this->normalizeKey($pokok->no_online);
        if ($oldOnlineKey !== '' && ($this->existingOnline[$oldOnlineKey] ?? null) === $existingId) {
            unset($this->existingOnline[$oldOnlineKey]);
        }

        $pokok->update([
            'no_online' => $noOnline,
            'tanggal_validasi' => $tanggalValidasi,
            'status' => $status,
        ]);

        $newOnlineKey = $this->normalizeKey($noOnline);
        if ($newOnlineKey !== '') {
            $this->existingOnline[$newOnlineKey] = $existingId;
        }

        $this->updatedCount++;
    }

    public function getCreatedCount(): int
    {
        return $this->createdCount;
    }

    public function getUpdatedCount(): int
    {
        return $this->updatedCount;
    }

    public function getSkippedCount(): int
    {
        return $this->skippedCount;
    }

    public function model(array $row): Model|array|null
    {
        $noAnimo = $this->normalizeCell($row[1] ?? null);
        $noOnline = $this->normalizeCell($row[2] ?? null);

        // Jika kunci no_animo dan no_online sama-sama kosong, skip baris.
        if ($noAnimo === null && $noOnline === null) {
            $this->skippedCount++;
            return null;
        }

        $this->initExistingKeys();

        $animoKey = $this->normalizeKey($noAnimo);
        $onlineKey = $this->normalizeKey($noOnline);

        // Jika no_animo sudah diproses pada file import yang sama, skip baris duplikat.
        if ($animoKey !== '' && isset($this->processedAnimo[$animoKey])) {
            $this->skippedCount++;
            return null;
        }

        // Jika no_animo ditemukan di database, update no_online (no validasi),
        // tanggal_validasi, dan status sesuai data upload Excel.
        if ($animoKey !== '' && isset($this->existingAnimo[$animoKey]) && is_int($this->existingAnimo[$animoKey])) {
            $this->processedAnimo[$animoKey] = true;
            $this->updateExistingPokok(
                $this->existingAnimo[$animoKey],
                $noOnline,
                $this->normalizeCell($row[28] ?? null),
                $this->normalizeCell($row[29] ?? null)
            );

            return null;
        }

        // Jika no_online sudah ada di database atau sudah diproses sebelumnya, skip.
        if ($this->hasOnlineConflict($noOnline)) {
            $this->skippedCount++;
            return null;
        }

        // Tandai kunci sebagai sudah diproses agar baris duplikat di file yang sama juga diskip.
        if ($animoKey !== '') {
            $this->existingAnimo[$animoKey] = true;
            $this->processedAnimo[$animoKey] = true;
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
            $value = $this->normalizeCell($row[$index] ?? null);
            if ($column === 'tgl_lahir' && $value !== null) {
                $value = $this->normalizeBirthDate($value);
            }
            $attributes[$column] = $value;
        }

        $this->createdCount++;

        return new Pokok($attributes);
    }

    protected function normalizeBirthDate(string $value): string
    {
        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('d-m-Y');
            } catch (\Throwable $e) {
                // Fall back to string parsing
            }
        }

        return BirthDate::formatOrNull($value) ?? $value;
    }

    public function startRow(): int
    {
        return 2;
    }
}
