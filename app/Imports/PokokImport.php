<?php

namespace App\Imports;

use App\Models\Calon;
use App\Models\Pokok;
use App\Support\BirthDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\RemembersRowNumber;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithStartRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class PokokImport implements ToModel, WithStartRow, WithChunkReading
{
    use RemembersRowNumber;

    /** Alasan baris tidak masuk, dipakai pada laporan import. */
    public const SKIP_KEYS_EMPTY = 'kunci_kosong';

    public const SKIP_DUPLICATE_ANIMO = 'duplikat_no_animo_di_file';

    public const SKIP_DUPLICATE_ONLINE = 'no_validasi_bentrok';

    public const SKIP_ALREADY_PROCESSED = 'sudah_diproses';

    public const SKIP_RECORD_MISSING = 'data_tujuan_hilang';

    public const SKIP_ANIMO_CONFLICT = 'no_animo_milik_kandidat_lain';

    public const SKIP_LABELS = [
        self::SKIP_KEYS_EMPTY => 'NO ANIMO & NO VALIDASI kosong (baris kosong)',
        self::SKIP_DUPLICATE_ANIMO => 'NO ANIMO duplikat di file (baris kedua dst)',
        self::SKIP_DUPLICATE_ONLINE => 'NO VALIDASI sudah dipakai kandidat lain',
        self::SKIP_ALREADY_PROCESSED => 'NO ANIMO sudah diproses di baris sebelumnya',
        self::SKIP_RECORD_MISSING => 'Data tujuan tidak ditemukan saat update',
        self::SKIP_ANIMO_CONFLICT => 'NO ANIMO sudah dipakai kandidat lain (tidak boleh dobel)',
    ];

    /**
     * Peta kolom Excel (index 0 = kolom NO pada template data pokok).
     */
    protected const COLUMNS = [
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

    /**
     * Kolom yang boleh diisi dari Excel saat baris sudah ada di database.
     * Hanya kolom yang masih kosong di database yang diisi (data lama tidak ditimpa).
     */
    protected const FILLABLE_ON_UPDATE = [
        'nama', 'nik', 'tem_lahir', 'tgl_lahir', 'agama', 'suku', 'alamat_c',
        'tb', 'bb', 'ortu1', 'kerja', 'no_hp_ortu', 'jenis_sekolah',
        'nama_sekolah', 'jur', 'th_lulus', 'no_telp_wa', 'email',
        'jenis_pendaftaran', 'jalur_pendaftaran', 'kdpanda', 'kodam', 'kodim',
        'koramil', 'babinsa',
    ];

    /** Batas jumlah baris yang disimpan di laporan agar pemakaian memori terbatas. */
    protected const MAX_REPORTED_SKIPS = 5000;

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

    protected int $readCount = 0;

    protected int $blankCount = 0;

    /**
     * Daftar baris yang dilewati beserta alasannya, untuk dilaporkan ke pengguna.
     *
     * @var list<array{row: int|null, no_animo: string|null, no_online: string|null, nama: string|null, alasan: string}>
     */
    protected array $skippedRows = [];

    /**
     * @var array<string, int>
     */
    protected array $skipReasonCounts = [];

    /**
     * @param  int  $chunkSize  Jumlah baris per chunk saat membaca file (menekan pemakaian memori).
     */
    public function __construct(protected int $chunkSize = 1000)
    {
    }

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

    /**
     * Catat baris yang tidak masuk beserta alasannya (dipakai untuk laporan import).
     */
    protected function skipRow(string $reason, ?string $noAnimo, ?string $noOnline, ?string $nama): void
    {
        $this->skippedCount++;
        $this->skipReasonCounts[$reason] = ($this->skipReasonCounts[$reason] ?? 0) + 1;

        if (count($this->skippedRows) >= self::MAX_REPORTED_SKIPS) {
            return;
        }

        $this->skippedRows[] = [
            'row' => $this->getRowNumber(),
            'no_animo' => $noAnimo,
            'no_online' => $noOnline,
            'nama' => $nama,
            'alasan' => self::SKIP_LABELS[$reason] ?? $reason,
        ];
    }

    protected function hasOnlineConflict(?string $noOnline, ?int $ignoreId = null): bool
    {
        $onlineKey = $this->normalizeKey($noOnline);
        if ($onlineKey === '') {
            return false;
        }

        if (!isset($this->existingOnline[$onlineKey])) {
            return false;
        }

        return $ignoreId === null || $this->existingOnline[$onlineKey] !== $ignoreId;
    }

    /**
     * @param  array<string, string|null>  $excelAttributes  Data lengkap dari baris Excel (dipakai untuk mengisi kolom yang masih kosong).
     */
    protected function updateExistingPokok(
        int $existingId,
        ?string $noOnline,
        ?string $status,
        ?string $tanggalValidasi,
        bool $preserveNullMeta = false,
        array $excelAttributes = []
    ): void {
        if ($this->hasOnlineConflict($noOnline, $existingId)) {
            $this->skipRow(
                self::SKIP_DUPLICATE_ONLINE,
                $excelAttributes['no_animo'] ?? null,
                $noOnline,
                $excelAttributes['nama'] ?? null
            );

            return;
        }

        $pokok = Pokok::find($existingId);
        if ($pokok === null) {
            $this->skipRow(
                self::SKIP_RECORD_MISSING,
                $excelAttributes['no_animo'] ?? null,
                $noOnline,
                $excelAttributes['nama'] ?? null
            );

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

        // Kolom no_animo_baru tidak ada di file Excel. Nilai "no animo baru" dihitung
        // dengan membandingkan no_animo dari Excel terhadap no_animo lama di database.
        // Bila berbeda, simpan nilai baru ke no_animo_baru (no_animo lama tetap sebagai histori).
        $excelAnimo = $this->normalizeCell($excelAttributes['no_animo'] ?? null);
        $dbAnimo = $this->normalizeCell($pokok->no_animo);
        $newAnimoBaru = null;
        if ($this->hasNoAnimoBaruColumn && $excelAnimo !== null) {
            if ($dbAnimo === null || strcasecmp($excelAnimo, $dbAnimo) !== 0) {
                $newAnimoBaru = $excelAnimo;
                $payload['no_animo_baru'] = $newAnimoBaru;
            }
        }

        // Isi kolom yang masih kosong di database dengan data dari Excel.
        // Data yang sudah ada tidak pernah ditimpa (no_animo lama tetap sebagai histori).
        foreach (self::FILLABLE_ON_UPDATE as $column) {
            $incoming = $this->normalizeCell($excelAttributes[$column] ?? null);
            if ($incoming === null) {
                continue;
            }

            $current = trim((string) ($pokok->{$column} ?? ''));
            if ($current === '') {
                $payload[$column] = $incoming;
            }
        }

        $pokok->update($payload);

        $newOnlineKey = $this->normalizeKey($noOnline);
        if ($newOnlineKey !== '') {
            $this->existingOnline[$newOnlineKey] = $existingId;
            $this->existingPokokByOnline[$newOnlineKey] = $existingId;
        }

        if ($newAnimoBaru !== null) {
            $this->syncActiveAnimoCache($existingId, $this->normalizeKey($newAnimoBaru));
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

    /**
     * Jumlah baris berisi data (punya NO ANIMO / NO VALIDASI / NO ANIMO BARU).
     */
    public function getReadCount(): int
    {
        return $this->readCount;
    }

    /**
     * Jumlah baris kosong yang tidak diproses.
     */
    public function getBlankCount(): int
    {
        return $this->blankCount;
    }

    /**
     * @return list<array{row: int|null, no_animo: string|null, no_online: string|null, nama: string|null, alasan: string}>
     */
    public function getSkippedRows(): array
    {
        return $this->skippedRows;
    }

    /**
     * @return array<string, int> Kode alasan => jumlah baris
     */
    public function getSkipReasonCounts(): array
    {
        return $this->skipReasonCounts;
    }

    public function model(array $row): Model|array|null
    {
        $noAnimo = $this->normalizeCell($row[1] ?? null);
        $noOnline = $this->normalizeCell($row[2] ?? null);
        $status = $this->normalizeCell($row[28] ?? null);
        $tanggalValidasi = $this->normalizeCell($row[29] ?? null);
        $nama = $this->normalizeCell($row[3] ?? null);

        // Baris tanpa kunci sama sekali: dihitung terpisah sebagai baris kosong.
        if ($noAnimo === null && $noOnline === null) {
            $this->blankCount++;

            return null;
        }

        $this->readCount++;

        $this->initExistingKeys();

        $animoKey = $this->normalizeKey($noAnimo);
        $onlineKey = $this->normalizeKey($noOnline);

        $attributes = $this->buildAttributes($row);

        // Jika no_animo sudah diproses pada file import yang sama, skip baris duplikat.
        if ($animoKey !== '' && isset($this->processedAnimo[$animoKey])) {
            $this->skipRow(self::SKIP_DUPLICATE_ANIMO, $noAnimo, $noOnline, $nama);

            return null;
        }

        // Cocokkan berdasarkan NO VALIDASI (no_online) saja — kolom no_animo_baru
        // tidak ada di file Excel. Bila no_online cocok dengan data pokok, bandingkan
        // no_animo Excel dengan no_animo lama di database: bila berbeda, simpan nilai
        // baru ke no_animo_baru tanpa mengubah no_animo lama (histori).
        if ($this->isLookupableValidationNumber($onlineKey)) {
            $existingByOnlineId = $this->existingPokokByOnline[$onlineKey] ?? null;
            if (is_int($existingByOnlineId)) {
                // no_animo dari Excel tidak boleh merebut no_animo milik record lain.
                $animoOwnerId = $animoKey !== '' ? ($this->existingAnimo[$animoKey] ?? null) : null;
                if (is_int($animoOwnerId) && $animoOwnerId !== $existingByOnlineId) {
                    $this->skipRow(self::SKIP_ANIMO_CONFLICT, $noAnimo, $noOnline, $nama);

                    return null;
                }

                if (isset($this->processedPokokIds[$existingByOnlineId])) {
                    $this->skipRow(self::SKIP_ALREADY_PROCESSED, $noAnimo, $noOnline, $nama);

                    return null;
                }

                $this->processedPokokIds[$existingByOnlineId] = true;
                if ($animoKey !== '') {
                    $this->processedAnimo[$animoKey] = true;
                }

                $this->updateExistingPokok(
                    $existingByOnlineId,
                    $noOnline,
                    $status,
                    $tanggalValidasi,
                    true,
                    $attributes
                );

                return null;
            }
        }

        // Jika no_animo (aktif: no_animo_baru bila ada, atau no_animo) ditemukan di
        // database, update no_online, tanggal_validasi, status, dan kolom yang masih kosong.
        if ($animoKey !== '' && isset($this->existingAnimo[$animoKey]) && is_int($this->existingAnimo[$animoKey])) {
            $existingId = $this->existingAnimo[$animoKey];
            if (isset($this->processedPokokIds[$existingId])) {
                $this->skipRow(self::SKIP_ALREADY_PROCESSED, $noAnimo, $noOnline, $nama);

                return null;
            }

            $this->processedPokokIds[$existingId] = true;
            $this->processedAnimo[$animoKey] = true;

            $this->updateExistingPokok(
                $existingId,
                $noOnline,
                $status,
                $tanggalValidasi,
                false,
                $attributes
            );

            return null;
        }

        // Jika no_online sudah ada di database atau sudah diproses sebelumnya, skip.
        if ($this->hasOnlineConflict($noOnline)) {
            $this->skipRow(self::SKIP_DUPLICATE_ONLINE, $noAnimo, $noOnline, $nama);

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

        $this->createdCount++;

        return new Pokok($attributes);
    }

    /**
     * @return array<string, string|null>
     */
    protected function buildAttributes(array $row): array
    {
        $attributes = [];
        foreach (self::COLUMNS as $column => $index) {
            $value = $this->normalizeCell($row[$index] ?? null);
            if ($column === 'tgl_lahir' && $value !== null) {
                $value = $this->normalizeBirthDate($value);
            }
            $attributes[$column] = $value;
        }

        return $attributes;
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

    public function chunkSize(): int
    {
        return $this->chunkSize;
    }
}
