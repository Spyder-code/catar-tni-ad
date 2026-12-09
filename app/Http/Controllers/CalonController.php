<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalonRequest;
use App\Models\Calon;
use App\Models\Pendidikan;
use App\Models\Setting;
use App\Models\T2020;
use App\Models\T2019;
use App\Models\User;
use App\Models\Wali;
use App\Support\Age;
use App\Support\BirthDate;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CalonController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:calon');
    }

    public function index()
    {
        $pokok = Auth::guard('calon')->user();
        $calon = Calon::find($pokok->id);
        $setting = Setting::find(1);
        if ($calon != null) {
            $pendidikan = Pendidikan::where('calon_id', $calon->id)->first();
            $wali = Wali::where('calon_id', $calon->id)->first();
            $nilai = T2020::where('calon_id', $calon->id)->first();
            $nilai2019 = T2019::where('calon_id', $calon->id)->first();
            $status = 1;
            return view('calon.formulir', compact('calon', 'pokok', 'setting', 'pendidikan', 'wali', 'status', 'nilai', 'nilai2019'));
        } else {
            $pendidikan = null;
            $wali = null;
            $nilai = null;
            $nilai2019 = null;
            $status = 0;
            return view('calon.formulir', compact('calon', 'pokok', 'setting', 'pendidikan', 'wali', 'status', 'nilai', 'nilai2019'));
        }
    }

    public function store(CalonRequest $request)
    {
        $check = Calon::find(Auth::guard('calon')->user()->id);
        // if($check!=null){
        //     return redirect()->back()->with('error','Silahkan refresh halaman ini');
        // }

        $birthDate = BirthDate::parse($request->calon['tgl_lahir'] ?? null);
        $day = $birthDate ? $birthDate->format('d') : null;
        $month = $birthDate ? $birthDate->format('m') : null;
        $year = $birthDate ? $birthDate->format('Y') : null;
        $setting = Setting::find(1);
        $c = array_merge($request->calon, [
            'kab' => $request->resolvedKab(),
            'tgl_lahir' => $birthDate ? $birthDate->format('d-m-Y') : ($request->calon['tgl_lahir'] ?? null),
            'l_hri' => $day,
            'l_bln' => $month,
            'l_thn' => $year,
        ]);

        // Umur selalu dihitung ulang di server berdasarkan tanggal lahir dan DIK pada setting.
        $c['dik'] = $setting?->dik;
        $age = Age::between($birthDate, $setting?->dik);
        if ($age) {
            $c['u_thn'] = (string) $age['years'];
            $c['u_bln'] = (string) $age['months'];
            $c['u_hri'] = (string) $age['days'];
            $c['umr'] = Age::label($age);
            $c['ket_umr'] = Age::requirementLabel($birthDate, $setting);
        }

        unset($c['kab_lainya']);
        $c['id'] = Auth::guard('calon')->user()->id;
        $existingNoOnline = $check?->no_online ?: Auth::guard('calon')->user()->no_online;
        $c['no_online'] = is_string($existingNoOnline) && trim($existingNoOnline) !== ''
            ? trim($existingNoOnline)
            : null;
        if ($check == null) {
            $calon = Calon::create($c);
        } else {
            $check->update($c);
            $calon = $check;
        }
        $pendidikan = array_merge($request->pendidikan, ['calon_id' => $calon->id]);
        $wali = array_merge($request->wali, ['calon_id' => $calon->id]);
        $nilai = array_merge($request->nilai, ['calon_id' => $calon->id]);
        $nilai2019 = array_merge($request->nilai2019, ['calon_id' => $calon->id]);
        if ($check == null) {
            $pen = Pendidikan::create($pendidikan);
            $a = Wali::create($wali);
        } else {
            $pen = Pendidikan::where('calon_id', $calon->id)->first();
            $pen->update($pendidikan);
            $a = Wali::where('calon_id', $calon->id)->first();
            if($a == null){
                $a = Wali::create($wali);
            }else{
                $a->update($wali);
            }
        }

        $thnLulus = (int)$pen->l_sma;
        $tahunNilaiLama = $setting && is_array($setting->tahun_nilai_lama)
            ? array_map('intval', $setting->tahun_nilai_lama)
            : [2017, 2018, 2019];

        if (in_array($thnLulus, $tahunNilaiLama)) {

            // Handle T2019
            $data_nilai19 = T2019::where('calon_id', $calon->id)->first();
            if ($data_nilai19) {
                $data_nilai19->update($nilai2019);
            } else {
                T2019::create($nilai2019);
            }

            // Handle T2020
            $data_nilai20 = T2020::where('calon_id', $calon->id)->first();
            if ($data_nilai20) {
                $data_nilai20->update($nilai);
            } else {
                T2020::create($nilai);
            }
        } else {

            // Handle T2020 saja
            $data_nilai20 = T2020::where('calon_id', $calon->id)->first();
            if ($data_nilai20) {
                $data_nilai20->update($nilai);
            } else {
                T2020::create($nilai);
            }
        }

        if ($a->status_wali == 1) {
            $status = 'Wali';
        } else if ($a->status_wali == 2) {
            $status = 'Tiri';
        } else if ($a->status_wali == 3) {
            $status = 'Perwalian';
        } else if ($a->status_wali == 4) {
            $status = 'Numpang alamat';
        } else {
            $status = '';
        }
        Wali::find($a->id)->update([
            'hub_calon_wali' => $status,
        ]);

        return back()->with('success', 'Data berhasil disimpan');
    }

    public function pdf()
    {
        abort(403, 'Fitur cetak surat pendaftaran khusus untuk Admin dan Superadmin.');
    }

    public function biodata()
    {
        $no = Auth::guard('calon')->user()->no_online;
        $calon = Calon::where('no_online', $no)->first();
        if ($calon == null) {
            return redirect()->route('calon.form')->with('danger', 'Harap Lengkapi data terlebih dahulu!');
        } else {
            $pendidikan = Pendidikan::where('calon_id', $calon->id)->first();
            $wali = Wali::where('calon_id', $calon->id)->first();
            $nilai = T2020::where('calon_id', $calon->id)->first();
            $data = ['Wali', 'Tiri', 'Perwalian', 'Numpang alamat'];
            $setting = Setting::find(1);
            return view('calon.riwayathidup', compact('pendidikan', 'setting', 'wali', 'nilai', 'calon', 'data'));
        }
    }

    public function nilai()
    {
        $no = Auth::guard('calon')->user()->no_online;
        $calon = Calon::where('no_online', $no)->first();
        if ($calon == null) {
            return redirect()->route('calon.form')->with('danger', 'Harap Lengkapi data terlebih dahulu!');
        } else {
            $pendidikan = Pendidikan::where('calon_id', $calon->id)->first();
            $nilai = T2020::where('calon_id', $calon->id)->first();
            $setting = Setting::find(1);
            // if ($nilai==null) {
            //     return redirect()->route('calon.form')->with('danger','Menu nilai PDF khusus untuk!');
            // }
            return view('calon.nilaipdf', compact('nilai', 'calon', 'pendidikan', 'setting'));
        }
    }

    public function logout(Request $request)
    {
        Auth::guard('calon')->logout();
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
