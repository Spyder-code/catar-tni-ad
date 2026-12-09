<?php

namespace App\Http\Controllers;

use App\Models\LandingPage;
use App\Models\Setting;
use App\Support\BirthDate;
use Illuminate\Http\Request;

class LandingPageController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\LandingPage  $landingPage
     * @return \Illuminate\Http\Response
     */
    public function show(LandingPage $landingPage)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\LandingPage  $landingPage
     * @return \Illuminate\Http\Response
     */
    public function edit(Setting $landingPage)
    {
        return view('admin.setting', compact('landingPage'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\LandingPage  $landingPage
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Setting $landingPage)
    {
        $data = $request->all();

        // Validasi range tahun jika keduanya diisi
        if ($request->filled('tahun_lulus_min') && $request->filled('tahun_lulus_max')) {
            $min = (int)$request->tahun_lulus_min;
            $max = (int)$request->tahun_lulus_max;
            if ($min > $max) {
                return back()->with('error', 'Batas bawah tahun lulus SMA tidak boleh lebih besar dari batas atas!')->withInput();
            }
        }

        if ($request->filled('status_pendaftaran')) {
            $validStatuses = array_keys(Setting::statusPendaftaranOptions());
            if (!in_array($request->input('status_pendaftaran'), $validStatuses, true)) {
                return back()->with('error', 'Pilihan status pendaftaran tidak valid!')->withInput();
            }
        } else {
            unset($data['status_pendaftaran']);
        }

        // Pastikan tahun_nilai_lama menjadi array (kosong jika tidak ada yang dicentang)
        $data['tahun_nilai_lama'] = $request->input('tahun_nilai_lama', []);

        foreach (['tertua', 'termuda'] as $field) {
            if ($request->filled($field)) {
                $ymd = BirthDate::formatYmd($request->input($field));
                if ($ymd !== null) {
                    $data[$field] = $ymd;
                }
            }
        }

        // DIK tampil dd/mm/yyyy di form, disimpan sebagai Y-m-d.
        if ($request->filled('dik')) {
            $dik = BirthDate::formatYmd($request->input('dik'));
            if ($dik === null) {
                return back()->with('error', 'Format DIK tidak valid. Gunakan format dd/mm/yyyy.')->withInput();
            }
            $data['dik'] = $dik;
        } else {
            $data['dik'] = null;
        }

        if ($request->filled('batas_waktu_batal_validasi')) {
            $data['batas_waktu_batal_validasi'] = date('Y-m-d H:i:s', strtotime($request->batas_waktu_batal_validasi));
        } else {
            $data['batas_waktu_batal_validasi'] = null;
        }

        $landingPage->update($data);
        return back()->with('success', 'Data berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\LandingPage  $landingPage
     * @return \Illuminate\Http\Response
     */
    public function destroy(LandingPage $landingPage)
    {
        //
    }
}
