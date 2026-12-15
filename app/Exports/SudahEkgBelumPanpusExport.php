<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SudahEkgBelumPanpusExport implements FromView, ShouldAutoSize, WithStyles
{
    public function __construct(private Collection $data)
    {
    }

    public function view(): View
    {
        return view('export.sudahEkgBelumPanpus', [
            'data' => $this->data,
        ]);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
