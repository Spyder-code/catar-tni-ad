<?php

namespace App\Console\Commands;

use App\Models\Calon;
use App\Models\Setting;
use App\Support\Age;
use Illuminate\Console\Command;

class RecomputeCalonAge extends Command
{
    protected $signature = 'calon:recompute-umur {--dry-run : Tampilkan perubahan tanpa menyimpan}';

    protected $description = 'Hitung ulang umur seluruh calon berdasarkan tgl_lahir dan DIK pada setting';

    public function handle(): int
    {
        $setting = Setting::find(1);
        $dik = $setting?->dik;

        if (!$dik) {
            $this->error('DIK belum diset pada Setting. Isi DIK terlebih dahulu.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $changed = 0;
        $skipped = 0;

        Calon::query()->orderBy('id')->chunkById(200, function ($calons) use ($setting, $dik, $dryRun, &$changed, &$skipped) {
            foreach ($calons as $calon) {
                $age = Age::between($calon->tgl_lahir, $dik);
                if (!$age) {
                    $skipped++;
                    continue;
                }

                $payload = [
                    'dik' => $dik,
                    'u_thn' => (string) $age['years'],
                    'u_bln' => (string) $age['months'],
                    'u_hri' => (string) $age['days'],
                    'umr' => Age::label($age),
                    'ket_umr' => Age::requirementLabel($calon->tgl_lahir, $setting),
                ];

                $isDirty = collect($payload)->contains(
                    fn ($value, $field) => (string) $calon->{$field} !== (string) $value
                );

                if (!$isDirty) {
                    continue;
                }

                $changed++;

                if ($dryRun) {
                    $this->line("ID {$calon->id}: {$calon->umr} -> {$payload['umr']}");
                    continue;
                }

                $calon->update($payload);
            }
        });

        $this->info(($dryRun ? 'DRY-RUN: ' : '') . "{$changed} baris " . ($dryRun ? 'akan diubah' : 'diperbarui') . ", {$skipped} dilewati (tanggal lahir tidak valid).");

        return self::SUCCESS;
    }
}
