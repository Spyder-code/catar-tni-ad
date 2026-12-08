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
     * Cache active no_animo keys (no_animo_baru bila ada, atau no_animo)
     * mapped to DB row id (int) or true (new row in current batch).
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
     * Cache existing no_online keys in pokok table mapped specifically to pokok.id.
     *
     * @var array<string, int>|null
     */
    protected ?array $existingPokokByOnline = null;

    /**
     * Cache no_animo / no_animo_baru keys already processed in the current import file.
     *
     * @var array<string, bool>
     */
    protected array $processedAnimo = [];

    /**
     * Cache pokok.id rows already updated in the current import file.
     *
     * @var array<int, bool>
     */
    protected array $processedPokokIds = [];

    protected bool $hasNoAnimoBaruColumn = false;

    protected int $createdCount = 0;

    protected int $updatedCount = 0;

    protected int $skippedCount = 0;

    /**
     * Inisialisasi daftar kunci no_animo (memakai no_animo_baru jika ada) dan no_online yang sudah ada di database.
     */
    protected function initExistingKeys(): void
    {
        if ($this->existingAnimo !== null) {
            return;
        }

        $this->existingAnimo = [];
        $this->existingOnline = [];
        $this->existingPokokByOnline = [];

        try {
            $this->hasNoAnimoBaruColumn = Schema::hasColumn('pokok', 'no_animo_baru');
            $selectColumns = ['id', 'no_animo', 'no_online'];
            if ($this->hasNoAnimoBaruColumn) {
                $selectColumns[] = 'no_animo_baru';
            }

            $rows = Pokok::query()
                ->select($selectColumns)
                ->orderBy('id')
                ->get();

            foreach ($rows as $row) {
                $activeAnimo = $this->hasNoAnimoBaruColumn
                    ? ($this->normalizeCell($row->no_animo_baru) ?? $this->normalizeCell($row->no_animo))
                    : $this->normalizeCell($row->no_animo);

                $animoKey = $this->normalizeKey($activeAnimo);
                if ($animoKey !== '' && !isset($this->existingAnimo[$animoKey])) {
                    $this->existingAnimo[$animoKey] = (int) $row->id;
                }

                $onlineKey = $this->normalizeKey($row->no_online);
                if ($onlineKey !== '') {
                    if (!isset($this->existingOnline[$onlineKey])) {
                        $this->existingOnline[$onlineKey] = (int) $row->id;
                    }
                    if (!isset($this->existingPokokByOnline[$onlineKey])) {
                        $this->existingPokokByOnline[$onlineKey] = (int) $row->id;
                    }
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

    protected function isLookupableValidationNumber(string $onlineKey): bool
    {
        return $onlineKey !== '' && !in_array($onlineKey, ['-', 'BELUM-VALIDASI', 'BELUM VALIDASI'], true);
    }

    protected function syncActiveAnimoCache(int $existingId, string $newAnimoKey): void
    {
        if ($newAnimoKey === '' || $this->existingAnimo === null) {
            return;
        }

        foreach ($this->existingAnimo as $key => $mappedId) {
            if ($mappedId === $existingId) {
                unset($this->existingAnimo[$key]);
            }
        }

        $this->existingAnimo[$newAnimoKey] = $existingId;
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

    protected function updateExistingPokok(
        int $existingId,
        ?string $noOnline,
        ?string $status,
        ?string $tanggalValidasi,
        ?string $noAnimoBaru = null,
        bool $preserveNullMeta = false
    ): void {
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
        if ($oldOnlineKey !== '') {
            if (($this->existingOnline[$oldOnlineKey] ?? null) === $existingId) {
                unset($this->existingOnline[$oldOnlineKey]);
            }
            if (($this->existingPokokByOnline[$oldOnlineKey] ?? null) === $existingId) {
                unset($this->existingPokokByOnline[$oldOnlineKey]);
            }
        }

        $payload = [
            'no_online' => $noOnline,
            'tanggal_validasi' => $preserveNullMeta ? ($tanggalValidasi ?? $pokok->tanggal_validasi) : $tanggalValidasi,
            'status' => $preserveNullMeta ? ($status ?? $pokok->status) : $status,
        ];
        if ($this->hasNoAnimoBaruColumn && $noAnimoBaru !== null) {
            $payload['no_animo_baru'] = $noAnimoBaru;
        }

        // Pertahankan no_animo lama sebagai histori; hanya perbarui no_animo_baru dan data validasi.
        $pokok->update($payload);

        $newOnlineKey = $this->normalizeKey($noOnline);
        if ($newOnlineKey !== '') {
            $this->existingOnline[$newOnlineKey] = $existingId;
            $this->existingPokokByOnline[$newOnlineKey] = $existingId;
        }

        if ($noAnimoBaru !== null) {
            $this->syncActiveAnimoCache($existingId, $this->normalizeKey($noAnimoBaru));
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
        $noAnimoBaru = $this->normalizeCell($row[30] ?? null);
        $status = $this->normalizeCell($row[28] ?? null);
        $tanggalValidasi = $this->normalizeCell($row[29] ?? null);

        // Jika seluruh kunci kosong, skip baris.
        if ($noAnimo === null && $noOnline === null && $noAnimoBaru === null) {
            $this->skippedCount++;
            return null;
        }

        $this->initExistingKeys();

        $animoKey = $this->normalizeKey($noAnimo);
        $onlineKey = $this->normalizeKey($noOnline);
        $animoBaruKey = $this->normalizeKey($noAnimoBaru);

        // Jika no_animo_baru sudah diproses pada file import yang sama, skip baris duplikat.
        if ($animoBaruKey !== '' && isset($this->processedAnimo[$animoBaruKey])) {
            $this->skippedCount++;
            return null;
        }

        // Jika no_animo_baru terisi, cocokkan berdasarkan no_validasi (no_online) terlebih dahulu
        // untuk memperbarui no_animo_baru tanpa mengubah no_animo lama (histori).
        if ($noAnimoBaru !== null && $this->isLookupableValidationNumber($onlineKey)) {
            $existingByOnlineId = $this->existingPokokByOnline[$onlineKey] ?? null;
            if (is_int($existingByOnlineId)) {
                if (isset($this->processedPokokIds[$existingByOnlineId])) {
                    $this->skippedCount++;
                    return null;
                }

                $this->processedPokokIds[$existingByOnlineId] = true;
                $this->processedAnimo[$animoBaruKey] = true;
                if ($animoKey !== '') {
                    $this->processedAnimo[$animoKey] = true;
                }

                $this->updateExistingPokok(
                    $existingByOnlineId,
                    $noOnline,
                    $status,
                    $tanggalValidasi,
                    $noAnimoBaru,
                    true
                );

                return null;
            }
        }

        // Jika no_animo sudah diproses pada file import yang sama, skip baris duplikat.
        if ($animoKey !== '' && isset($this->processedAnimo[$animoKey])) {
            $this->skippedCount++;
            return null;
        }

        // Jika no_animo (mencocokkan no_animo_baru bila ada, atau no_animo) ditemukan di database,
        // update no_online, tanggal_validasi, status, dan no_animo_baru (bila diisi).
        if ($animoKey !== '' && isset($this->existingAnimo[$animoKey]) && is_int($this->existingAnimo[$animoKey])) {
            $existingId = $this->existingAnimo[$animoKey];
            if (isset($this->processedPokokIds[$existingId])) {
                $this->skippedCount++;
                return null;
            }

            $this->processedPokokIds[$existingId] = true;
            $this->processedAnimo[$animoKey] = true;
            if ($animoBaruKey !== '') {
                $this->processedAnimo[$animoBaruKey] = true;
            }

            $this->updateExistingPokok(
                $existingId,
                $noOnline,
                $status,
                $tanggalValidasi,
                $noAnimoBaru
            );

            return null;
        }

        // Jika no_online sudah ada di database atau sudah diproses sebelumnya, skip.
        if ($this->hasOnlineConflict($noOnline)) {
            $this->skippedCount++;
            return null;
        }

        // Tandai kunci sebagai sudah diproses agar baris duplikat di file yang sama juga diskip.
        if ($animoBaruKey !== '') {
            $this->existingAnimo[$animoBaruKey] = true;
            $this->processedAnimo[$animoBaruKey] = true;
        }
        if ($animoKey !== '') {
            if ($animoBaruKey === '') {
                $this->existingAnimo[$animoKey] = true;
            }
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

        if ($this->hasNoAnimoBaruColumn || $noAnimoBaru !== null) {
            $columns['no_animo_baru'] = 30;
        }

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
