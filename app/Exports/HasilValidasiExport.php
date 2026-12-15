<?php

namespace App\Exports;

use App\Models\Calon;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class HasilValidasiExport implements FromView, ShouldAutoSize, WithStyles
{
    private array $calonIds;

    public function __construct(array $calonIds)
    {
        $this->calonIds = $calonIds;
    }

    public function view(): View
    {
        $data = Calon::with(['pendidikan', 'wali', 't2020', 't2019', 'pokok'])
            ->whereIn('id', $this->calonIds)
            ->orderBy('no_online', 'asc')
            ->orderBy('id', 'asc')
            ->get();
        $setting = Setting::find(1);

        return view('export.hasilValidasi', compact('data', 'setting'));
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => [
                'font' => ['bold' => true],
            ],
        ];
    }
}
