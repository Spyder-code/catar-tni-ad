<?php

namespace App\Http\Controllers;

use App\Exports\CalonExport;
use App\Exports\DataExport;
use App\Exports\HasilValidasiExport;
use App\Exports\PokokExport;
use App\Exports\RekapitulasiExport;
use App\Imports\PokokImport;
use App\Models\Calon;
use App\Models\Pendidikan;
use App\Models\Pokok;
use App\Models\Setting;
use App\Models\T2019;
use App\Models\T2020;
use App\Models\User;
use App\Models\Visitor;
use App\Models\Wali;
use App\Services\RekapitulasiService;
use App\Support\BirthDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth:web');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        if (Auth::user() && !Auth::user()->isSuperadmin()) {
            return redirect()->route('pokok');
        }
        $visitor = Visitor::all();
        $user = User::all();
        return view('admin.main', compact('visitor', 'user'));
    }

    public function profile()
    {
        return view('admin.profile');
    }

    public function calon(Request $request)
    {
        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [10, 25, 50, 100, 500, 1000], true)) {
            $perPage = 50;
        }

        $allowedSortColumns = ['id', 'no_animo', 'no_online', 'nama', 'tgl_lahir', 'tem_lahir', 'updated_at'];
        $sort = $request->input('sort');
        $direction = strtolower($request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $query = $this->calonQuery($request);
        $this->applyCalonFilters($query, $request);

        if (in_array($sort, $allowedSortColumns, true)) {
            if ($sort === 'no_animo') {
                $animoSelect = Pokok::select('no_animo')->whereColumn('pokok.id', 'calon.id')->limit(1);
                $query->orderBy($animoSelect, $direction);
                $query->orderByDesc('calon.id');
            } else {
                $query->orderBy('calon.' . $sort, $direction);
                if ($sort !== 'id') {
                    $query->orderByDesc('calon.id');
                }
            }
        } else {
            $sort = 'updated_at';
            $direction = 'desc';
            $query->orderByDesc('calon.updated_at')->orderByDesc('calon.id');
        }

        $data = $query->paginate($perPage)->withQueryString();

        $kodims = Pokok::whereNotNull('kodim')->where('kodim', '!=', '')->distinct()->orderBy('kodim')->pluck('kodim');
        return view('admin.calon', compact('data', 'sort', 'direction', 'perPage', 'kodims'));
    }

    public function printCalon(Request $request, $id)
    {
        $user = Auth::guard('web')->user();
        if (!$user || !($user instanceof User)) {
            abort(403);
        }
        $calon = Calon::with(['pendidikan', 'wali', 't2020', 'pokok'])->findOrFail($id);

        if (!$user->isSuperadmin()) {
            $isOwnKodim = $this->calonQuery($request)->where('calon.id', $id)->exists();
            if (!$isOwnKodim && $calon->validated_by !== $user->id) {
                abort(403);
            }
        }

        $pokok = $calon->pokok ?? Pokok::find($calon->id);
        $pendidikan = $calon->pendidikan ?? Pendidikan::where('calon_id', $calon->id)->first();
        $wali = $calon->wali ?? Wali::where('calon_id', $calon->id)->first();
        $nilai = $calon->t2020 ?? T2020::where('calon_id', $calon->id)->first();
        $setting = Setting::find(1);

        // Penanda tangan & tempat mengikuti kodim admin yang memvalidasi calon ini.
        // Admin yang tampil hanya yang ditetapkan sebagai penanggung jawab (PJ)
        // untuk kodim tersebut; jika belum ada PJ, TTD menampilkan "-".
        $kodimTtd = $this->resolveKodimPenandatangan($calon, $pokok);
        $petugas = $kodimTtd ? User::where('penanggung_jawab_kodim', $kodimTtd)->first() : null;
        $kotaTtd = $this->kotaDariKodim($kodimTtd);

        return view('calon.pdf', compact('pendidikan', 'setting', 'wali', 'nilai', 'calon', 'pokok', 'petugas', 'kotaTtd'));
    }

    /**
     * Kodim acuan TTD: kodim admin yang memvalidasi, fallback kodim calon.
     */
    private function resolveKodimPenandatangan(Calon $calon, ?Pokok $pokok): ?string
    {
        $validatorId = $calon->validated_by ?: $pokok?->validated_by;
        $validator = $validatorId ? User::find($validatorId) : null;

        $kodim = trim((string) ($validator?->kodim ?: $pokok?->kodim));

        return $kodim !== '' ? $kodim : null;
    }

    /**
     * Ambil nama kota dari string kodim, mis. "KODIM 0812/LAMONGAN" -> "Lamongan".
     */
    private function kotaDariKodim(?string $kodim): ?string
    {
        $kodim = trim((string) $kodim);
        if ($kodim === '') {
            return null;
        }

        $kota = str_contains($kodim, '/')
            ? substr($kodim, strrpos($kodim, '/') + 1)
            : preg_replace('/^KODIM\s*\d*\s*/i', '', $kodim);
        $kota = trim((string) $kota);

        return $kota !== '' ? ucwords(strtolower($kota)) : null;
    }

    public function calonDestroy(Request $request)
    {
        $user = $request->user();
        $calon = Calon::find($request->id);
        if (!$calon) {
            return back()->with('danger', 'Calon tidak ditemukan');
        }

        if ($user && !$user->isSuperadmin()) {
            $isOwnKodim = $user->kodim && $calon->pokok?->kodim === $user->kodim;
            if (!$isOwnKodim && $calon->validated_by !== $user->id) {
                abort(403);
            }
        }

        Calon::destroy($request->id);
        return back()->with('success', 'Calon dengan ID ' . $request->id . ' berhasil dihapus!');
    }

    public function calonDestroyAll(Request $request)
    {
        if (!$request->user()->isSuperadmin()) {
            abort(403);
        }

        Schema::disableForeignKeyConstraints();
        Calon::truncate();
        Wali::truncate();
        Pendidikan::truncate();
        T2019::truncate();
        T2020::truncate();
        Schema::enableForeignKeyConstraints();
        return back()->with('success', 'Data berhasil dihapus!');
    }

    private function calonQuery(Request $request)
    {
        return Calon::query()->with('pokok');
    }

    private function applyCalonFilters($query, Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('calon.nama', 'like', '%' . $search . '%')
                    ->orWhere('calon.no_online', 'like', '%' . $search . '%')
                    ->orWhere('calon.ktp', 'like', '%' . $search . '%')
                    ->orWhereHas('pokok', function ($pokok) use ($search) {
                        $pokok->where('no_animo', 'like', '%' . $search . '%');
                        if (Schema::hasColumn('pokok', 'no_animo_baru')) {
                            $pokok->orWhere('no_animo_baru', 'like', '%' . $search . '%');
                        }
                    });
            });
        }
        $this->applyCalonJenisFilter($query, $request->input('jenis'));
        $validasi = $request->input('validasi');
        if ($validasi === 'sudah') {
            $query->where(function ($q) {
                $q->where('calon.no_online', 'like', '082.%/BA')->orWhere('calon.no_online', 'like', '082.%/TA');
            });
        } elseif ($validasi === 'belum') {
            $query->where(function ($q) {
                $q->whereNull('calon.no_online')->orWhere(function ($notValidated) {
                    $notValidated->where('calon.no_online', 'not like', '082.%/BA')
                        ->where('calon.no_online', 'not like', '082.%/TA');
                });
            });
        }
        $kodim = $request->input('kodim');
        if (!empty($kodim)) {
            $query->whereHas('pokok', function ($pokok) use ($kodim) {
                $pokok->where('kodim', $kodim);
            });
        }

        return $query;
    }

    public function hasilValidasi(Request $request)
    {
        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [10, 25, 50, 100, 500, 1000], true)) {
            $perPage = 50;
        }

        $allowedSortColumns = ['id', 'no_animo', 'no_online', 'nama', 'tgl_lahir', 'tem_lahir', 'validated_at', 'validated_by', 'updated_at'];
        $sort = $request->input('sort');
        $direction = strtolower($request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $baseQuery = $this->hasilValidasiQuery($request);

        $tanggalValidasi = $request->query('tanggal_validasi');
        $applyDateFilter = function ($q) use ($tanggalValidasi) {
            if (!empty($tanggalValidasi)) {
                $q->where(function ($sub) use ($tanggalValidasi) {
                    $sub->whereDate('calon.validated_at', $tanggalValidasi)
                        ->orWhere(function ($nested) use ($tanggalValidasi) {
                            $formatted = date('d-m-Y', strtotime($tanggalValidasi));
                            $nested->whereHas('pokok', function ($p) use ($formatted, $tanggalValidasi) {
                                $p->where('tanggal_validasi', $formatted)
                                    ->orWhere('tanggal_validasi', $tanggalValidasi)
                                    ->orWhereDate('validated_at', $tanggalValidasi);
                            });
                        });
                });
            }
        };

        // Compute statistics for the current user scope and date filter
        $statsQuery = (clone $baseQuery);
        $applyDateFilter($statsQuery);

        $hasNewAnimoColumn = Schema::hasColumn('pokok', 'no_animo_baru');
        $animoExpr = $hasNewAnimoColumn
            ? "COALESCE(NULLIF(stat_pokok.no_animo_baru, ''), stat_pokok.no_animo)"
            : 'stat_pokok.no_animo';

        $statsRow = (clone $statsQuery)
            ->leftJoin('pokok as stat_pokok', 'stat_pokok.id', '=', 'calon.id')
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE
                    WHEN UPPER(COALESCE(calon.no_online, '')) LIKE '%/TA' THEN 1
                    WHEN UPPER(COALESCE(calon.no_online, '')) LIKE '%/BA' THEN 0
                    WHEN UPPER(COALESCE(stat_pokok.jenis_pendaftaran, '')) LIKE '%CATA%' OR UPPER(COALESCE(stat_pokok.jenis_pendaftaran, '')) LIKE '%TAMTAMA%' THEN 1
                    WHEN UPPER(COALESCE(stat_pokok.jenis_pendaftaran, '')) LIKE '%CABA%' OR UPPER(COALESCE(stat_pokok.jenis_pendaftaran, '')) LIKE '%BINTARA%' THEN 0
                    WHEN UPPER(COALESCE({$animoExpr}, '')) LIKE 'TA%' THEN 1
                    ELSE 0
                END) as tamtama
            ")
            ->first();
        $totalStats = (int) ($statsRow->total ?? 0);
        $tamtamaStats = (int) ($statsRow->tamtama ?? 0);
        $statistics = [
            'total' => $totalStats,
            'bintara' => $totalStats - $tamtamaStats,
            'tamtama' => $tamtamaStats,
        ];

        $query = (clone $baseQuery);
        $applyDateFilter($query);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('calon.nama', 'like', '%' . $search . '%')
                    ->orWhere('calon.no_online', 'like', '%' . $search . '%')
                    ->orWhere('calon.ktp', 'like', '%' . $search . '%')
                    ->orWhereHas('pokok', function ($pokok) use ($search) {
                        $pokok->where('no_animo', 'like', '%' . $search . '%');
                        if (Schema::hasColumn('pokok', 'no_animo_baru')) {
                            $pokok->orWhere('no_animo_baru', 'like', '%' . $search . '%');
                        }
                    })
                    ->orWhereHas('validator', function ($validator) use ($search) {
                        $validator->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $this->applyCalonJenisFilter($query, $request->query('jenis'));

        if ($request->filled('kodim') && $request->user()->isSuperadmin()) {
            $query->whereHas('pokok', function ($pokok) use ($request) {
                $pokok->where('kodim', $request->query('kodim'));
            });
        }

        if ($request->filled('admin_id')) {
            $query->where('calon.validated_by', $request->query('admin_id'));
        } elseif ($request->filled('admin')) {
            $adminVal = $request->query('admin');
            $query->where(function ($q) use ($adminVal) {
                if (is_numeric($adminVal)) {
                    $q->where('calon.validated_by', $adminVal);
                } else {
                    $q->whereHas('validator', function ($v) use ($adminVal) {
                        $v->where('name', 'like', '%' . $adminVal . '%');
                    });
                }
            });
        }

        if (in_array($sort, $allowedSortColumns, true)) {
            if ($sort === 'no_animo') {
                $animoSelect = Schema::hasColumn('pokok', 'no_animo_baru')
                    ? Pokok::selectRaw("COALESCE(NULLIF(no_animo_baru, ''), no_animo)")->whereColumn('pokok.id', 'calon.id')->limit(1)
                    : Pokok::select('no_animo')->whereColumn('pokok.id', 'calon.id')->limit(1);
                $query->orderBy($animoSelect, $direction);
                $query->orderByDesc('calon.id');
            } elseif ($sort === 'validated_by') {
                $query->orderBy(
                    User::select('username')->whereColumn('users.id', 'calon.validated_by')->limit(1),
                    $direction
                );
                $query->orderByDesc('calon.id');
            } else {
                $query->orderBy('calon.' . $sort, $direction);
                if ($sort !== 'id') {
                    $query->orderByDesc('calon.id');
                }
            }
        } else {
            $sort = 'validated_at';
            $direction = 'desc';
            $query->orderByRaw('COALESCE(calon.validated_at, calon.updated_at) DESC')->orderByDesc('calon.id');
        }

        $data = $query->paginate($perPage)->withQueryString();

        $kodims = $request->user()->isSuperadmin()
            ? Pokok::whereNotNull('kodim')->where('kodim', '!=', '')->distinct()->orderBy('kodim')->pluck('kodim')
            : collect();

        $adminValidators = $request->user()->isSuperadmin()
            ? User::where(function ($q) {
                $q->whereIn('role', ['admin', 'superadmin'])
                  ->orWhereIn('id', function ($sub) {
                      $sub->select('validated_by')->from('calon')->whereNotNull('validated_by');
                  });
            })->orderBy('username')->get()
            : collect([$request->user()]);

        $setting = Setting::find(1);
        $isBatalValidasiExpired = $setting && $setting->isBatalValidasiExpired();
        $canBatalValidasi = !$isBatalValidasiExpired && ($request->user()?->canBatalValidasi() ?? false);

        return view('admin.hasilValidasi', compact('data', 'sort', 'direction', 'perPage', 'kodims', 'adminValidators', 'statistics', 'setting', 'isBatalValidasiExpired', 'canBatalValidasi'));
    }

    public function rekapitulasi(Request $request, RekapitulasiService $rekapitulasiService)
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->isSuperadmin() || $user->role === 'admin'), 403);

        $tanggalValidasi = $request->query('tanggal_validasi');
        $tanggalAkhir = $request->query('tanggal_akhir');

        $data = $rekapitulasiService->build(
            tanggalValidasi: $tanggalValidasi,
            tanggalAkhir: $tanggalAkhir
        );

        return view('admin.rekapitulasi', array_merge($data, [
            'tanggalValidasi' => $tanggalValidasi,
            'tanggalAkhir' => $tanggalAkhir,
        ]));
    }

    public function exportRekapitulasi(Request $request, RekapitulasiService $rekapitulasiService)
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->isSuperadmin() || $user->role === 'admin'), 403);

        $tanggalValidasi = $request->input('tanggal_validasi', $request->query('tanggal_validasi'));
        $tanggalAkhir = $request->input('tanggal_akhir', $request->query('tanggal_akhir'));

        $data = $rekapitulasiService->build(
            tanggalValidasi: $tanggalValidasi,
            tanggalAkhir: $tanggalAkhir
        );

        $dateSuffix = $tanggalValidasi ? '_' . str_replace('-', '', $tanggalValidasi) : '_' . date('Ymd_His');
        $name = 'rekapitulasi_validasi' . $dateSuffix . '.xlsx';

        return Excel::download(new RekapitulasiExport($data), $name);
    }

    public function exportHasilValidasi(Request $request)
    {
        if (empty($request->calon)) {
            return back()->with('danger', 'Harap pilih data terlebih dahulu');
        }

        $calon = $this->hasilValidasiQuery($request)
            ->whereIn('calon.id', (array) $request->calon)
            ->pluck('calon.id')
            ->all();

        if (empty($calon)) {
            return back()->with('danger', 'Harap pilih data terlebih dahulu');
        }

        $name = 'hasil_validasi_' . date('Ymd_His') . '.xlsx';
        return Excel::download(new HasilValidasiExport($calon), $name);
    }

    public function exportHasilValidasiAll(Request $request)
    {
        $calon = $this->hasilValidasiQuery($request)->pluck('calon.id')->all();

        if (empty($calon)) {
            return back()->with('danger', 'Tidak ada data hasil validasi untuk diexport.');
        }

        $name = 'hasil_validasi_semua_' . date('Ymd_His') . '.xlsx';
        return Excel::download(new HasilValidasiExport($calon), $name);
    }

    public function exportHasilValidasiFilter(Request $request)
    {
        $query = $this->hasilValidasiQuery($request);

        if ($request->filled('tanggal_validasi')) {
            $tanggalValidasi = $request->query('tanggal_validasi');
            $query->where(function ($sub) use ($tanggalValidasi) {
                $sub->whereDate('calon.validated_at', $tanggalValidasi)
                    ->orWhere(function ($nested) use ($tanggalValidasi) {
                        $formatted = date('d-m-Y', strtotime($tanggalValidasi));
                        $nested->whereHas('pokok', function ($p) use ($formatted, $tanggalValidasi) {
                            $p->where('tanggal_validasi', $formatted)
                                ->orWhere('tanggal_validasi', $tanggalValidasi)
                                ->orWhereDate('validated_at', $tanggalValidasi);
                        });
                    });
            });
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('calon.nama', 'like', '%' . $search . '%')
                    ->orWhere('calon.no_online', 'like', '%' . $search . '%')
                    ->orWhere('calon.ktp', 'like', '%' . $search . '%')
                    ->orWhereHas('pokok', function ($pokok) use ($search) {
                        $pokok->where('no_animo', 'like', '%' . $search . '%');
                        if (Schema::hasColumn('pokok', 'no_animo_baru')) {
                            $pokok->orWhere('no_animo_baru', 'like', '%' . $search . '%');
                        }
                    });
            });
        }

        $this->applyCalonJenisFilter($query, $request->query('jenis'));

        if ($request->filled('kodim') && $request->user()->isSuperadmin()) {
            $query->whereHas('pokok', function ($pokok) use ($request) {
                $pokok->where('kodim', $request->query('kodim'));
            });
        }

        if ($request->filled('admin_id')) {
            $query->where('calon.validated_by', $request->query('admin_id'));
        } elseif ($request->filled('admin')) {
            $adminVal = $request->query('admin');
            $query->where(function ($q) use ($adminVal) {
                if (is_numeric($adminVal)) {
                    $q->where('calon.validated_by', $adminVal);
                } else {
                    $q->whereHas('validator', function ($v) use ($adminVal) {
                        $v->where('name', 'like', '%' . $adminVal . '%');
                    });
                }
            });
        }

        $calon = $query->pluck('calon.id')->all();

        if (empty($calon)) {
            return back()->with('danger', 'Tidak ada data hasil validasi sesuai filter untuk diexport.');
        }

        $name = 'hasil_validasi_filter_' . date('Ymd_His') . '.xlsx';
        return Excel::download(new HasilValidasiExport($calon), $name);
    }

    private function applyCalonJenisFilter($query, ?string $jenis): void
    {
        if (!in_array($jenis, ['CABA', 'CATA'], true)) {
            return;
        }

        $wantTA = $jenis === 'CATA';
        $animoExpr = Schema::hasColumn('pokok', 'no_animo_baru')
            ? "COALESCE(NULLIF(p.no_animo_baru, ''), p.no_animo)"
            : 'p.no_animo';
        $query->whereRaw("
            CASE
                WHEN UPPER(COALESCE(calon.no_online, '')) LIKE '%/TA' THEN 1
                WHEN UPPER(COALESCE(calon.no_online, '')) LIKE '%/BA' THEN 0
                WHEN EXISTS (
                    SELECT 1 FROM pokok p WHERE p.id = calon.id AND UPPER(COALESCE(p.no_online, '')) LIKE '%/TA'
                ) THEN 1
                WHEN EXISTS (
                    SELECT 1 FROM pokok p WHERE p.id = calon.id AND UPPER(COALESCE(p.no_online, '')) LIKE '%/BA'
                ) THEN 0
                WHEN EXISTS (
                    SELECT 1 FROM pokok p WHERE p.id = calon.id AND UPPER(COALESCE({$animoExpr}, '')) LIKE 'TA%'
                ) THEN 1
                WHEN EXISTS (
                    SELECT 1 FROM pokok p WHERE p.id = calon.id AND UPPER(COALESCE({$animoExpr}, '')) LIKE 'BA%'
                ) THEN 0
                WHEN EXISTS (
                    SELECT 1 FROM pokok p WHERE p.id = calon.id AND (
                        UPPER(COALESCE(p.jenis_pendaftaran, '')) LIKE '%CATA%'
                        OR UPPER(COALESCE(p.jenis_pendaftaran, '')) LIKE '%TAMTAMA%'
                    )
                ) THEN 1
                WHEN EXISTS (
                    SELECT 1 FROM pokok p WHERE p.id = calon.id AND (
                        UPPER(COALESCE(p.jenis_pendaftaran, '')) LIKE '%CABA%'
                        OR UPPER(COALESCE(p.jenis_pendaftaran, '')) LIKE '%BINTARA%'
                    )
                ) THEN 0
                ELSE NULL
            END = ?
        ", [$wantTA ? 1 : 0]);
    }

    private function hasilValidasiQuery(Request $request)
    {
        $user = $request->user();
        $query = Calon::query()
            ->with(['pokok', 'validator'])
            ->where(function ($q) {
                $q->where('calon.no_online', 'like', '082.%/BA')
                    ->orWhere('calon.no_online', 'like', '082.%/TA');
            });

        if ($user && !$user->isSuperadmin()) {
            $query->where('calon.validated_by', $user->id);
        }

        return $query;
    }

    public function pokok(Request $request)
    {
        $filters = $this->pokokFilters($request);
        $query = Pokok::query();
        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [10, 25, 50, 100, 500, 1000], true)) {
            $perPage = 50;
        }

        $allowedSortColumns = array_merge(['id', 'created_at'], array_keys(Pokok::EXCEL_COLUMNS));
        $sort = $request->input('sort');
        $direction = strtolower($request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        if (in_array($sort, $allowedSortColumns, true)) {
            $query->orderBy($sort, $direction);
            if ($sort !== 'id') {
                $query->orderByDesc('id');
            }
        } else {
            $sort = 'id';
            $direction = 'desc';
            $query->orderByDesc('id');
        }

        $data = $query->filtered($filters)->paginate($perPage)->withQueryString();
        $options = [];
        foreach (['jalur_pendaftaran', 'kdpanda', 'kodim'] as $column) {
            $options[$column] = Pokok::query()
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->distinct()
                ->orderBy($column)
                ->pluck($column);
        }

        return view('admin.pokok', compact('data', 'filters', 'options', 'sort', 'direction', 'perPage'));
    }

    public function exportPokokAll(Request $request)
    {
        $kodim = $request->user()->isSuperadmin() ? null : $request->user()->kodim;
        $query = Pokok::query();
        if ($kodim !== null) {
            $query->where('kodim', $kodim);
        } elseif (!$request->user()->isSuperadmin()) {
            $query->whereRaw('1 = 0');
        }

        if ($query->count() === 0) {
            return back()->with('danger', 'Tidak ada data pokok untuk diexport.');
        }

        $filters = $kodim !== null ? ['kodim' => $kodim] : [];
        return Excel::download(new PokokExport($filters), 'data-pokok-semua.xlsx');
    }

    public function exportPokokFilter(Request $request)
    {
        $filters = $this->pokokFilters($request);
        $kodim = $request->user()->isSuperadmin() ? null : $request->user()->kodim;
        if ($kodim !== null) {
            $filters['kodim'] = $kodim;
        }

        $query = Pokok::query();
        if ($kodim !== null) {
            $query->where('kodim', $kodim);
        } elseif (!$request->user()->isSuperadmin()) {
            $query->whereRaw('1 = 0');
        }

        if ($query->filtered($filters)->count() === 0) {
            return back()->with('danger', 'Tidak ada data pokok sesuai filter untuk diexport.');
        }

        return Excel::download(new PokokExport($filters), 'data-pokok.xlsx');
    }

    public function exportPokok(Request $request)
    {
        return $this->exportPokokFilter($request);
    }

    private function pokokFilters(Request $request): array
    {
        return $request->validate([
            'q' => 'nullable|string|max:100',
            'jenis' => 'nullable|in:CABA,CATA',
            'validasi' => 'nullable|in:sudah,belum',
            'jalur_pendaftaran' => 'nullable|string|max:255',
            'kdpanda' => 'nullable|string|max:255',
            'kodim' => 'nullable|string|max:255',
            'created_at' => 'nullable|date',
        ]);
    }

    public function createPokok()
    {
        return view('admin.createDataPokok');
    }

    public function storePokok(Request $request)
    {
        $data = $this->preparePokokPayload($request);
        Pokok::create($data);
        return redirect('pokok')->with('success', 'Data berhasil ditambahkan!');
    }

    public function deletePokok(Pokok $pokok)
    {
        $pokok->delete();
        return back()->with('success', 'Data berhasil dihapus!');
    }

    public function editPokok(Pokok $pokok)
    {
        return view('admin.editDataPokok', compact('pokok'));
    }

    public function updatePokok(Request $request, Pokok $pokok)
    {
        $data = $this->preparePokokPayload($request, $pokok->id);
        $pokok->update($data);
        return redirect('pokok')->with('success', 'Data berhasil diubah!');
    }

    private function preparePokokPayload(Request $request, ?int $ignorePokokId = null): array
    {
        $noOnline = trim((string) $request->input('no_online', ''));
        $request->merge(['no_online' => $noOnline === '' ? null : $noOnline]);

        $uniquePokokRule = \Illuminate\Validation\Rule::unique('pokok', 'no_online');
        $uniqueCalonRule = \Illuminate\Validation\Rule::unique('calon', 'no_online');
        if ($ignorePokokId !== null) {
            $uniquePokokRule->ignore($ignorePokokId);
            $uniqueCalonRule->ignore($ignorePokokId);
        }

        $calonTableExists = Schema::hasTable('calon');
        $rules = ['no_online' => array_filter([
            'nullable',
            'string',
            'max:255',
            $uniquePokokRule,
            $calonTableExists ? $uniqueCalonRule : null,
        ])];

        $request->validate($rules, [
            'no_online.unique' => 'No Validasi (No Online) sudah digunakan oleh data lain.',
        ]);

        $data = $request->all();
        $data['no_online'] = $request->input('no_online');
        if (array_key_exists('no_animo_baru', $data)) {
            $trimmedNewAnimo = trim((string) $data['no_animo_baru']);
            $data['no_animo_baru'] = $trimmedNewAnimo === '' ? null : $trimmedNewAnimo;
        }
        if (array_key_exists('tgl_lahir', $data)) {
            $data['tgl_lahir'] = BirthDate::formatOrNull($data['tgl_lahir']);
        }

        return $data;
    }

    public function importExcelPokok(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:csv,xls,xlsx'
        ]);

        if (! $request->file('file')) {
            return back()->with('danger', 'Import gagal');
        }

        $import = new PokokImport;

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('danger', sprintf(
                'Import gagal setelah %d baris diproses (%d baru, %d diperbarui). Penyebab: %s',
                $import->getReadCount(),
                $import->getCreatedCount(),
                $import->getUpdatedCount(),
                $e->getMessage()
            ));
        }

        $skipped = $import->getSkippedCount();

        $summary = [
            'rows' => $import->getReadCount(),
            'created' => $import->getCreatedCount(),
            'updated' => $import->getUpdatedCount(),
            'skipped' => $skipped,
            'blank' => $import->getBlankCount(),
            'reasons' => collect($import->getSkipReasonCounts())
                ->map(fn ($count, $reason) => [
                    'reason' => $reason,
                    'label' => PokokImport::SKIP_LABELS[$reason] ?? $reason,
                    'count' => $count,
                ])
                ->sortByDesc('count')
                ->values()
                ->all(),
        ];

        if ($skipped > 0) {
            $summary['report'] = $this->writePokokImportReport($import->getSkippedRows());
        }

        Log::info('Import data pokok selesai', $summary + ['userId' => Auth::id()]);

        $message = sprintf(
            'Import selesai — %d baris dibaca: %d baru, %d diperbarui, %d dilewati',
            $summary['rows'],
            $summary['created'],
            $summary['updated'],
            $summary['skipped']
        );

        return back()->with('success', $message)->with('import_summary', $summary);
    }

    /**
     * Simpan daftar baris yang dilewati ke file CSV agar bisa diperiksa/diperbaiki.
     *
     * @param  list<array{row: int|null, no_animo: string|null, no_online: string|null, nama: string|null, alasan: string}>  $rows
     */
    protected function writePokokImportReport(array $rows): ?string
    {
        if ($rows === []) {
            return null;
        }

        $file = 'import-pokok-' . now()->format('Ymd-His') . '.csv';
        $path = 'import-reports/' . $file;

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['BARIS EXCEL', 'NO ANIMO', 'NO VALIDASI', 'NAMA', 'ALASAN']);
        foreach ($rows as $row) {
            fputcsv($stream, [
                $row['row'] ?? '',
                $row['no_animo'] ?? '',
                $row['no_online'] ?? '',
                $row['nama'] ?? '',
                $row['alasan'] ?? '',
            ]);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        try {
            Storage::disk('local')->put($path, $csv);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        return $file;
    }

    /**
     * Unduh laporan baris yang dilewati pada import data pokok terakhir.
     */
    public function downloadPokokImportReport(string $file)
    {
        if (! preg_match('/^import-pokok-\d{8}-\d{6}\.csv$/', $file)) {
            abort(404);
        }

        $disk = Storage::disk('local');
        $path = 'import-reports/' . $file;

        abort_unless($disk->exists($path), 404);

        return response()->download($disk->path($path), $file, ['Content-Type' => 'text/csv']);
    }

    public function pokokDestroy()
    {
        Pokok::truncate();
        return back()->with('success', 'Data berhasil dihapus');
    }

    public function export(Request $request)
    {
        return $this->exportDataSelect($request);
    }

    public function exportAll(Request $request)
    {
        return $this->exportDataAll($request);
    }

    public function exportDataAll(Request $request)
    {
        return $this->downloadCalonAll($request, 'xlsx');
    }

    public function exportDataCsvAll(Request $request)
    {
        return $this->downloadCalonAll($request, 'csv');
    }

    public function exportCalonFilter(Request $request)
    {
        return $this->downloadCalonFilter($request, 'xlsx');
    }

    public function exportCalonCsvFilter(Request $request)
    {
        return $this->downloadCalonFilter($request, 'csv');
    }

    public function exportDataSelect(Request $request)
    {
        return $this->downloadCalonSelect($request, 'xlsx');
    }

    public function exportDataCsvSelect(Request $request)
    {
        return $this->downloadCalonSelect($request, 'csv');
    }

    private function downloadCalonAll(Request $request, string $format)
    {
        $calon = $this->calonQuery($request)->pluck('id')->all();

        if (empty($calon)) {
            return back()->with('danger', 'Tidak ada data calon untuk diexport.');
        }

        return $this->downloadCalonFile($calon, env('PONPES') ? 'santri' : 'calon', $format);
    }

    private function downloadCalonFilter(Request $request, string $format)
    {
        $query = $this->calonQuery($request);
        $this->applyCalonFilters($query, $request);

        $calon = $query->pluck('calon.id')->all();

        if (empty($calon)) {
            return back()->with('danger', 'Tidak ada data calon sesuai filter untuk diexport.');
        }

        return $this->downloadCalonFile($calon, env('PONPES') ? 'santri_filter' : 'calon_filter', $format);
    }

    private function downloadCalonSelect(Request $request, string $format)
    {
        if (empty($request->calon)) {
            return back()->with('danger', 'Harap pilih data terlebih dahulu');
        }

        $calon = $this->calonQuery($request)
            ->whereIn('id', (array) $request->calon)
            ->pluck('id')
            ->all();

        if (empty($calon)) {
            return back()->with('danger', 'Harap pilih data terlebih dahulu');
        }

        return $this->downloadCalonFile($calon, env('PONPES') ? 'santri' : 'calon', $format);
    }

    private function downloadCalonFile(array $calonIds, string $baseName, string $format)
    {
        if ($format === 'csv') {
            return Excel::download(
                new CalonExport($calonIds),
                $baseName . '.csv',
                \Maatwebsite\Excel\Excel::CSV
            );
        }

        return Excel::download(new DataExport($calonIds), $baseName . '.xlsx');
    }

    public function setting()
    {
        $data =  Setting::find(1);
        return view('admin.setting', compact('data'));
    }

    public function settingUpdate(Request $request, Setting $setting)
    {
        $data = $request->all();
        foreach (['tertua', 'termuda'] as $field) {
            if ($request->filled($field)) {
                $ymd = BirthDate::formatYmd($request->input($field));
                if ($ymd !== null) {
                    $data[$field] = $ymd;
                }
            }
        }
        $setting->update($data);
        return back()->with('success', 'Data berhasil diupdate!');
    }
}
