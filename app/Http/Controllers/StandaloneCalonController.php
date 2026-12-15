<?php

namespace App\Http\Controllers;

use App\Models\BelumEkgSubmission;
use App\Models\MelengkapiAdministrasiSubmission;
use App\Models\Pokok;
use App\Models\SudahEkgBelumPanpusSubmission;
use App\Support\BirthDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StandaloneCalonController extends Controller
{
    public const SESSION_KEY = 'standalone_calon_pokok_id';

    public function showBelumEkg(Request $request)
    {
        $pokok = $this->authenticatedPokok($request);

        return view('portal.belum_ekg', [
            'pokok' => $pokok,
            'latestSubmission' => $pokok ? BelumEkgSubmission::where('pokok_id', $pokok->id)->latest()->first() : null,
        ]);
    }

    public function loginBelumEkg(Request $request)
    {
        return $this->handleLogin($request, 'portal.belum-ekg');
    }

    public function storeBelumEkg(Request $request)
    {
        $pokok = $this->authenticatedPokok($request);
        if (!$pokok) {
            return redirect()->route('portal.belum-ekg')->with('danger', 'Silakan login terlebih dahulu.');
        }

        $validator = Validator::make($request->all(), [
            'sudah_ekg' => 'nullable|in:Sudah,Belum',
            'sudah_masuk_pusat' => 'nullable|in:Sudah,Belum',
            'tanggal_ekg_awal' => 'required|string',
            'tanggal_ekg_akhir' => 'required|string',
            'keterangan' => 'required|string',
        ], [
            'tanggal_ekg_awal.required' => 'Tanggal EKG Awal wajib diisi.',
            'tanggal_ekg_akhir.required' => 'Tanggal EKG Akhir wajib diisi.',
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        $tglAwal = null;
        $tglAkhir = null;
        $validator->after(function ($v) use ($request, &$tglAwal, &$tglAkhir) {
            $tglAwal = BirthDate::parse($request->input('tanggal_ekg_awal'));
            if (!$tglAwal) {
                $v->errors()->add('tanggal_ekg_awal', 'Format Tanggal EKG Awal harus dd-mm-yyyy.');
            }
            $tglAkhir = BirthDate::parse($request->input('tanggal_ekg_akhir'));
            if (!$tglAkhir) {
                $v->errors()->add('tanggal_ekg_akhir', 'Format Tanggal EKG Akhir harus dd-mm-yyyy.');
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        BelumEkgSubmission::create([
            'pokok_id' => $pokok->id,
            'no_online' => $pokok->no_online,
            'nama' => $pokok->nama,
            'tem_lahir' => $pokok->tem_lahir,
            'tgl_lahir' => BirthDate::formatOrNull($pokok->tgl_lahir),
            'sudah_ekg' => $request->input('sudah_ekg', 'Belum'),
            'sudah_masuk_pusat' => $request->input('sudah_masuk_pusat', 'Belum'),
            'tanggal_ekg_awal' => $tglAwal->format('Y-m-d'),
            'tanggal_ekg_akhir' => $tglAkhir->format('Y-m-d'),
            'keterangan' => trim((string) $request->input('keterangan')),
        ]);

        return redirect()->route('portal.belum-ekg')
            ->with('success', 'Data konfirmasi Belum EKG berhasil disimpan.');
    }

    public function showMelengkapiAdministrasi(Request $request)
    {
        $pokok = $this->authenticatedPokok($request);

        return view('portal.melengkapi_administrasi', [
            'pokok' => $pokok,
            'latestSubmission' => $pokok ? MelengkapiAdministrasiSubmission::where('pokok_id', $pokok->id)->latest()->first() : null,
        ]);
    }

    public function loginMelengkapiAdministrasi(Request $request)
    {
        return $this->handleLogin($request, 'portal.melengkapi-administrasi');
    }

    public function storeMelengkapiAdministrasi(Request $request)
    {
        $pokok = $this->authenticatedPokok($request);
        if (!$pokok) {
            return redirect()->route('portal.melengkapi-administrasi')->with('danger', 'Silakan login terlebih dahulu.');
        }

        $validator = Validator::make($request->all(), [
            'sudah_ekg' => 'nullable|in:Sudah,Belum',
            'sudah_masuk_pusat' => 'nullable|in:Sudah,Belum',
            'tanggal_masuk_pusat' => 'required|string',
            'keterangan' => 'required|string',
            'file_kekurangan' => 'required|file|mimes:pdf|max:10240',
        ], [
            'tanggal_masuk_pusat.required' => 'Tanggal Masuk Pusat wajib diisi.',
            'keterangan.required' => 'Keterangan kekurangan wajib diisi.',
            'file_kekurangan.required' => 'File kekurangan wajib diunggah.',
            'file_kekurangan.mimes' => 'File kekurangan harus berformat PDF.',
            'file_kekurangan.max' => 'Ukuran file kekurangan maksimal 10 MB.',
        ]);

        $tglMasukPusat = null;
        $validator->after(function ($v) use ($request, &$tglMasukPusat) {
            $tglMasukPusat = BirthDate::parse($request->input('tanggal_masuk_pusat'));
            if (!$tglMasukPusat) {
                $v->errors()->add('tanggal_masuk_pusat', 'Format Tanggal Masuk Pusat harus dd-mm-yyyy.');
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $file = $request->file('file_kekurangan');
        $storedPath = $file->store('melengkapi-administrasi');

        MelengkapiAdministrasiSubmission::create([
            'pokok_id' => $pokok->id,
            'no_online' => $pokok->no_online,
            'nama' => $pokok->nama,
            'tem_lahir' => $pokok->tem_lahir,
            'tgl_lahir' => BirthDate::formatOrNull($pokok->tgl_lahir),
            'sudah_ekg' => $request->input('sudah_ekg', 'Sudah'),
            'sudah_masuk_pusat' => $request->input('sudah_masuk_pusat', 'Sudah'),
            'tanggal_masuk_pusat' => $tglMasukPusat->format('Y-m-d'),
            'keterangan' => trim((string) $request->input('keterangan')),
            'file_kekurangan' => $storedPath,
            'file_kekurangan_original_name' => $file->getClientOriginalName(),
        ]);

        return redirect()->route('portal.melengkapi-administrasi')
            ->with('success', 'Data melengkapi administrasi berhasil dikirim.');
    }

    public function showSudahEkgBelumPanpus(Request $request)
    {
        $pokok = $this->authenticatedPokok($request);

        return view('portal.sudah_ekg_belum_panpus', [
            'pokok' => $pokok,
            'latestSubmission' => $pokok ? SudahEkgBelumPanpusSubmission::where('pokok_id', $pokok->id)->latest()->first() : null,
        ]);
    }

    public function loginSudahEkgBelumPanpus(Request $request)
    {
        return $this->handleLogin($request, 'portal.sudah-ekg-belum-panpus');
    }

    public function storeSudahEkgBelumPanpus(Request $request)
    {
        $pokok = $this->authenticatedPokok($request);
        if (!$pokok) {
            return redirect()->route('portal.sudah-ekg-belum-panpus')->with('danger', 'Silakan login terlebih dahulu.');
        }

        $validator = Validator::make($request->all(), [
            'sudah_ekg' => 'nullable|in:Sudah,Belum',
            'sudah_masuk_pusat' => 'nullable|in:Sudah,Belum',
            'tanggal_ekg_awal' => 'required|string',
            'tanggal_ekg_pelaksanaan' => 'required|string',
            'keterangan_ekg' => 'required|string',
            'tanggal_masuk_panpus' => 'nullable|string',
            'keterangan_panpus' => 'nullable|string',
        ], [
            'tanggal_ekg_awal.required' => 'Tanggal EKG Awal wajib diisi.',
            'tanggal_ekg_pelaksanaan.required' => 'Tanggal EKG Pelaksanaan wajib diisi.',
            'keterangan_ekg.required' => 'Keterangan kenapa tidak ikut EKG sesuai jadwal wajib diisi.',
        ]);

        $tglEkgAwal = null;
        $tglEkgPelaksanaan = null;
        $tglMasukPanpus = null;
        $validator->after(function ($v) use ($request, &$tglEkgAwal, &$tglEkgPelaksanaan, &$tglMasukPanpus) {
            $tglEkgAwal = BirthDate::parse($request->input('tanggal_ekg_awal'));
            if (!$tglEkgAwal) {
                $v->errors()->add('tanggal_ekg_awal', 'Format Tanggal EKG Awal harus dd-mm-yyyy.');
            }
            $tglEkgPelaksanaan = BirthDate::parse($request->input('tanggal_ekg_pelaksanaan'));
            if (!$tglEkgPelaksanaan) {
                $v->errors()->add('tanggal_ekg_pelaksanaan', 'Format Tanggal EKG Pelaksanaan harus dd-mm-yyyy.');
            }
            $rawPanpus = trim((string) $request->input('tanggal_masuk_panpus', ''));
            if ($rawPanpus !== '') {
                $tglMasukPanpus = BirthDate::parse($rawPanpus);
                if (!$tglMasukPanpus) {
                    $v->errors()->add('tanggal_masuk_panpus', 'Format Tanggal Masuk Panpus harus dd-mm-yyyy.');
                }
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $ketPanpus = trim((string) $request->input('keterangan_panpus', ''));

        SudahEkgBelumPanpusSubmission::create([
            'pokok_id' => $pokok->id,
            'no_online' => $pokok->no_online,
            'nama' => $pokok->nama,
            'tem_lahir' => $pokok->tem_lahir,
            'tgl_lahir' => BirthDate::formatOrNull($pokok->tgl_lahir),
            'sudah_ekg' => $request->input('sudah_ekg', 'Sudah'),
            'sudah_masuk_pusat' => $request->input('sudah_masuk_pusat', 'Belum'),
            'tanggal_ekg_awal' => $tglEkgAwal->format('Y-m-d'),
            'tanggal_ekg_pelaksanaan' => $tglEkgPelaksanaan->format('Y-m-d'),
            'keterangan_ekg' => trim((string) $request->input('keterangan_ekg')),
            'tanggal_masuk_panpus' => $tglMasukPanpus?->format('Y-m-d'),
            'keterangan_panpus' => $ketPanpus !== '' ? $ketPanpus : null,
        ]);

        return redirect()->route('portal.sudah-ekg-belum-panpus')
            ->with('success', 'Data Sudah EKG Belum Panpus berhasil disimpan.');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);
        $redirectTo = $request->input('redirect_to');
        $allowedRoutes = [
            route('portal.belum-ekg'),
            route('portal.melengkapi-administrasi'),
            route('portal.sudah-ekg-belum-panpus'),
        ];

        if (is_string($redirectTo) && in_array($redirectTo, $allowedRoutes, true)) {
            return redirect()->to($redirectTo)->with('success', 'Anda telah keluar.');
        }

        return back();
    }

    private function handleLogin(Request $request, string $redirectRoute)
    {
        $validator = Validator::make($request->all(), [
            'no_pendaftaran' => 'required|string',
            'tgl_lahir' => 'required|string',
        ], [
            'no_pendaftaran.required' => 'No pendaftaran wajib diisi.',
            'tgl_lahir.required' => 'Tanggal lahir wajib diisi.',
        ]);

        $parsedDate = null;
        $validator->after(function ($v) use ($request, &$parsedDate) {
            $parsedDate = BirthDate::parse($request->input('tgl_lahir'));
            if (!$parsedDate) {
                $v->errors()->add('tgl_lahir', 'Format tanggal lahir harus dd-mm-yyyy (contoh: 17-08-2005).');
            }
        });

        if ($validator->fails()) {
            return redirect()->route($redirectRoute)->withErrors($validator)->withInput();
        }

        $noPendaftaran = trim((string) $request->input('no_pendaftaran'));
        $targetDmy = $parsedDate->format('d-m-Y');

        $pokok = Pokok::where('no_online', $noPendaftaran)->get()->first(function (Pokok $row) use ($targetDmy) {
            return BirthDate::formatOrNull($row->tgl_lahir) === $targetDmy;
        });

        if (!$pokok) {
            return redirect()->route($redirectRoute)
                ->withInput($request->only('no_pendaftaran', 'tgl_lahir'))
                ->with('danger', 'Data tidak ditemukan. Pastikan No Pendaftaran dan Tanggal Lahir (dd-mm-yyyy) sesuai.');
        }

        $request->session()->put(self::SESSION_KEY, $pokok->id);

        return redirect()->route($redirectRoute);
    }

    private function authenticatedPokok(Request $request): ?Pokok
    {
        $pokokId = $request->session()->get(self::SESSION_KEY);
        if (!$pokokId) {
            return null;
        }

        $pokok = Pokok::find($pokokId);
        if (!$pokok || empty($pokok->no_online)) {
            $request->session()->forget(self::SESSION_KEY);
            return null;
        }

        return $pokok;
    }
}
