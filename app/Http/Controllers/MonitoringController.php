<?php

namespace App\Http\Controllers;

use App\Exports\BelumEkgExport;
use App\Exports\MelengkapiAdministrasiExport;
use App\Exports\SudahEkgBelumPanpusExport;
use App\Models\BelumEkgSubmission;
use App\Models\MelengkapiAdministrasiSubmission;
use App\Models\SudahEkgBelumPanpusSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class MonitoringController extends Controller
{
    public function belumEkg(Request $request)
    {
        $data = $this->applySearch(BelumEkgSubmission::query()->latest(), $request)
            ->paginate(50)
            ->withQueryString();

        return view('admin.monitoring.belum_ekg', compact('data'));
    }

    public function exportBelumEkg(Request $request)
    {
        $data = $this->applySearch(BelumEkgSubmission::query()->latest(), $request)->get();

        return Excel::download(
            new BelumEkgExport($data),
            'belum_ekg_' . date('Ymd_His') . '.xlsx'
        );
    }

    public function melengkapiAdministrasi(Request $request)
    {
        $data = $this->applySearch(MelengkapiAdministrasiSubmission::query()->latest(), $request)
            ->paginate(50)
            ->withQueryString();

        return view('admin.monitoring.melengkapi_administrasi', compact('data'));
    }

    public function exportMelengkapiAdministrasi(Request $request)
    {
        $data = $this->applySearch(MelengkapiAdministrasiSubmission::query()->latest(), $request)->get();

        return Excel::download(
            new MelengkapiAdministrasiExport($data),
            'melengkapi_administrasi_' . date('Ymd_His') . '.xlsx'
        );
    }

    public function downloadFileKekurangan(MelengkapiAdministrasiSubmission $submission)
    {
        abort_unless($submission->file_kekurangan && Storage::exists($submission->file_kekurangan), 404);

        $filename = $submission->file_kekurangan_original_name ?: basename($submission->file_kekurangan);

        return Storage::response($submission->file_kekurangan, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function sudahEkgBelumPanpus(Request $request)
    {
        $data = $this->applySearch(SudahEkgBelumPanpusSubmission::query()->latest(), $request)
            ->paginate(50)
            ->withQueryString();

        return view('admin.monitoring.sudah_ekg_belum_panpus', compact('data'));
    }

    public function exportSudahEkgBelumPanpus(Request $request)
    {
        $data = $this->applySearch(SudahEkgBelumPanpusSubmission::query()->latest(), $request)->get();

        return Excel::download(
            new SudahEkgBelumPanpusExport($data),
            'sudah_ekg_belum_panpus_' . date('Ymd_His') . '.xlsx'
        );
    }

    private function applySearch(Builder $query, Request $request): Builder
    {
        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('no_online', 'like', '%' . $search . '%')
                    ->orWhere('nama', 'like', '%' . $search . '%');
            });
        }

        return $query;
    }
}
