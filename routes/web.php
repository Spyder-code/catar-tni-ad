<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AdminManagementController;
use App\Http\Controllers\AdminActivityLogController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\StandaloneCalonController;
use App\Models\Calon;
use App\Models\LandingPage;
use App\Models\Pokok;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function (Request $request) {
    // Halaman landing lama langsung diarahkan ke portal informasi (/home).
    // Query string (mis. utm_*) tetap diteruskan agar atribusi kampanye tidak hilang.
    $query = $request->getQueryString();

    return redirect('/home' . ($query ? '?' . $query : ''));
});
Route::get('sync/date', function () {
    $data = Pokok::whereDate('created_at',date('Y-m-d'))->get();
    foreach ($data as $item ) {
        $item->update([
            'tgl_lahir' => date('d-m-Y', strtotime($item->tgl_lahir))
        ]);
    }
    return response('success');
})->middleware(['auth:web', 'superadmin']);
Route::get('/home', function () {
    // Baris settings bisa belum ada (database baru dimigrasi) — jangan sampai
    // view menerima null lalu error "Attempt to read property on null".
    $data = Setting::find(1) ?? new Setting();
    return view('layouts.user', compact('data'));
})->middleware('visitor')->name('portal.home');

Route::get('/pilih', function () {
    // Halaman pilihan jalur pendaftaran (kartu jalur reguler & santri).
    // Dipisah dari /home supaya / dan /home tetap halaman informasi.
    $setting = Setting::find(1) ?? new Setting();
    return view('home', compact('setting'));
})->name('portal.pilih');

Route::get('coba', function () {
    $data = Calon::find(4);
    dd($data->t2019);
    return view('export.calon',compact('data'));
})->middleware(['auth:web', 'superadmin']);

Route::get('/admin', function () {
    return view('auth.loginAdmin');
})->middleware('guest:web,calon')->name('login.admin');

Auth::routes(['register'=>false]);

Route::get('/calon/administrasi', [App\Http\Controllers\CalonController::class, 'index'])->name('calon.form');
Route::post('/calon/administrasi', [App\Http\Controllers\CalonController::class, 'store'])->name('calon.form.store');
Route::post('pilih/akun', [LoginController::class, 'takeUser'])->middleware('guest:web,calon')->name('login.takeUser');
Route::get('/calon/data-diri', [App\Http\Controllers\CalonController::class, 'pdf'])->name('calon.pdf');
Route::get('/calon/biodata', [App\Http\Controllers\CalonController::class, 'biodata'])->name('calon.biodata');
Route::get('/calon/nilai', [App\Http\Controllers\CalonController::class, 'nilai'])->name('calon.nilai');
Route::get('/main', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::get('/pokok', [App\Http\Controllers\HomeController::class, 'pokok'])->name('pokok');
Route::middleware(['auth:web', 'superadmin'])->group(function () {
    Route::get('/admin-activity', [AdminActivityLogController::class, 'index'])->name('admin-activity.index');
    Route::match(['get', 'post'], '/pokok/export', [App\Http\Controllers\HomeController::class, 'exportPokok'])->name('pokok.export');
    Route::match(['get', 'post'], '/pokok/export-all', [App\Http\Controllers\HomeController::class, 'exportPokokAll'])->name('pokok.exportAll');
    Route::match(['get', 'post'], '/pokok/export-filter', [App\Http\Controllers\HomeController::class, 'exportPokokFilter'])->name('pokok.exportFilter');
    Route::get('/pokok-create', [App\Http\Controllers\HomeController::class, 'createPokok'])->name('pokok.create');
    Route::get('/pokok-edit/{pokok}', [App\Http\Controllers\HomeController::class, 'editPokok'])->name('pokok.edit');
    Route::put('/pokok-edit/{pokok}', [App\Http\Controllers\HomeController::class, 'updatePokok'])->name('pokok.update');
    Route::delete('/pokok-delete/{pokok}', [App\Http\Controllers\HomeController::class, 'deletePokok'])->name('pokok.delete');
    Route::post('/pokok-create', [App\Http\Controllers\HomeController::class, 'storePokok'])->name('pokok.store');
    Route::post('/pokok', [App\Http\Controllers\HomeController::class, 'importExcelPokok'])->name('pokok.import');
    Route::get('/pokok/import-report/{file}', [App\Http\Controllers\HomeController::class, 'downloadPokokImportReport'])
        ->where('file', 'import-pokok-[0-9]{8}-[0-9]{6}\.csv')
        ->name('pokok.importReport');
    Route::post('/pokok/destroy', [App\Http\Controllers\HomeController::class, 'pokokDestroy'])->name('pokok.destroy');
    Route::resource('admin-management', AdminManagementController::class)->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['admin-management' => 'admin']);
    Route::resource('landing-page', LandingPageController::class)->only(['edit', 'update']);
    Route::get('/monitoring/belum-ekg', [MonitoringController::class, 'belumEkg'])->name('monitoring.belum-ekg');
    Route::match(['get', 'post'], '/monitoring/belum-ekg/export', [MonitoringController::class, 'exportBelumEkg'])->name('monitoring.belum-ekg.export');
    Route::get('/monitoring/melengkapi-administrasi', [MonitoringController::class, 'melengkapiAdministrasi'])->name('monitoring.melengkapi-administrasi');
    Route::match(['get', 'post'], '/monitoring/melengkapi-administrasi/export', [MonitoringController::class, 'exportMelengkapiAdministrasi'])->name('monitoring.melengkapi-administrasi.export');
    Route::get('/monitoring/melengkapi-administrasi/{submission}/file', [MonitoringController::class, 'downloadFileKekurangan'])->name('monitoring.melengkapi-administrasi.file');
    Route::get('/monitoring/sudah-ekg-belum-panpus', [MonitoringController::class, 'sudahEkgBelumPanpus'])->name('monitoring.sudah-ekg-belum-panpus');
    Route::match(['get', 'post'], '/monitoring/sudah-ekg-belum-panpus/export', [MonitoringController::class, 'exportSudahEkgBelumPanpus'])->name('monitoring.sudah-ekg-belum-panpus.export');
});
Route::middleware('auth:web')->group(function () {
    Route::get('/calon/{calon}/verifikasi', [App\Http\Controllers\CalonVerificationController::class, 'show'])->name('calon.verify.show');
    Route::put('/calon/{calon}/verifikasi', [App\Http\Controllers\CalonVerificationController::class, 'update'])->name('calon.verify.update');
    Route::post('/calon/{calon}/verifikasi', [App\Http\Controllers\CalonVerificationController::class, 'submit'])->name('calon.verify.submit');
    Route::post('/calon/{calon}/batalkan-validasi', [App\Http\Controllers\CalonVerificationController::class, 'cancel'])->name('calon.verify.cancel');
});
Route::get('/calon', [App\Http\Controllers\HomeController::class, 'calon'])->name('calon');
Route::get('/hasil-validasi', [App\Http\Controllers\HomeController::class, 'hasilValidasi'])->name('calon.hasilValidasi');
Route::get('/rekapitulasi', [App\Http\Controllers\HomeController::class, 'rekapitulasi'])->middleware('auth:web')->name('rekapitulasi');
Route::match(['get', 'post'], '/rekapitulasi/export', [App\Http\Controllers\HomeController::class, 'exportRekapitulasi'])->middleware('auth:web')->name('rekapitulasi.export');
Route::post('/hasil-validasi/export', [App\Http\Controllers\HomeController::class, 'exportHasilValidasi'])->name('calon.hasilValidasi.export');
Route::post('/hasil-validasi/export-all', [App\Http\Controllers\HomeController::class, 'exportHasilValidasiAll'])->name('calon.hasilValidasi.exportAll');
Route::post('/hasil-validasi/export-filter', [App\Http\Controllers\HomeController::class, 'exportHasilValidasiFilter'])->name('calon.hasilValidasi.exportFilter');
Route::get('/calon/{calon}/print', [App\Http\Controllers\HomeController::class, 'printCalon'])->name('calon.print');
Route::post('/calon/destroyAll', [App\Http\Controllers\HomeController::class, 'calonDestroyAll'])->name('calon.deleteAll');
Route::delete('/calon/destroy', [App\Http\Controllers\HomeController::class, 'calonDestroy'])->name('calon.destroy');
Route::match(['get', 'post'], '/calon/export', [App\Http\Controllers\HomeController::class, 'export'])->name('calon.export');
Route::match(['get', 'post'], '/calon/data/exportAll', [App\Http\Controllers\HomeController::class, 'exportAll'])->name('calon.exportAll');
Route::match(['get', 'post'], '/calon/data/export', [App\Http\Controllers\HomeController::class, 'exportDataSelect'])->name('calon.data.export');
Route::match(['get', 'post'], '/calon/data/export-csv', [App\Http\Controllers\HomeController::class, 'exportDataCsvSelect'])->name('calon.data.exportCsv');
Route::match(['get', 'post'], '/calon/exportAll', [App\Http\Controllers\HomeController::class, 'exportDataAll'])->name('calon.data.exportAll');
Route::match(['get', 'post'], '/calon/data/export-csv-all', [App\Http\Controllers\HomeController::class, 'exportDataCsvAll'])->name('calon.data.exportCsvAll');
Route::match(['get', 'post'], '/calon/export-filter', [App\Http\Controllers\HomeController::class, 'exportCalonFilter'])->name('calon.exportFilter');
Route::match(['get', 'post'], '/calon/data/exportFilter', [App\Http\Controllers\HomeController::class, 'exportCalonFilter'])->name('calon.data.exportFilter');
Route::match(['get', 'post'], '/calon/data/export-csv-filter', [App\Http\Controllers\HomeController::class, 'exportCalonCsvFilter'])->name('calon.data.exportCsvFilter');
Route::post('/login-calon', [App\Http\Controllers\Auth\LoginController::class, 'loginCalon'])->middleware('guest:web,calon')->name('login.calon');
Route::post('/calon/logout', [App\Http\Controllers\CalonController::class, 'logout'])->name('logout.calon');
Route::middleware('auth:web')->group(function () {
    Route::get('/profile', [App\Http\Controllers\HomeController::class, 'profile'])->name('profile');
    Route::put('/profile/{id}', [App\Http\Controllers\UserController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password/{id}', [App\Http\Controllers\UserController::class, 'updatePassword'])->name('profile.update.password');
    Route::put('/profile/image/{id}', [App\Http\Controllers\UserController::class, 'updateImage'])->name('profile.update.image');
});

Route::get('/belum-ekg', [StandaloneCalonController::class, 'showBelumEkg'])->name('portal.belum-ekg');
Route::post('/belum-ekg/login', [StandaloneCalonController::class, 'loginBelumEkg'])->name('portal.belum-ekg.login');
Route::post('/belum-ekg', [StandaloneCalonController::class, 'storeBelumEkg'])->name('portal.belum-ekg.store');

Route::get('/melengkapi-administrasi', [StandaloneCalonController::class, 'showMelengkapiAdministrasi'])->name('portal.melengkapi-administrasi');
Route::post('/melengkapi-administrasi/login', [StandaloneCalonController::class, 'loginMelengkapiAdministrasi'])->name('portal.melengkapi-administrasi.login');
Route::post('/melengkapi-administrasi', [StandaloneCalonController::class, 'storeMelengkapiAdministrasi'])->name('portal.melengkapi-administrasi.store');

Route::get('/sudah-ekg-belum-panpus', [StandaloneCalonController::class, 'showSudahEkgBelumPanpus'])->name('portal.sudah-ekg-belum-panpus');
Route::post('/sudah-ekg-belum-panpus/login', [StandaloneCalonController::class, 'loginSudahEkgBelumPanpus'])->name('portal.sudah-ekg-belum-panpus.login');
Route::post('/sudah-ekg-belum-panpus', [StandaloneCalonController::class, 'storeSudahEkgBelumPanpus'])->name('portal.sudah-ekg-belum-panpus.store');

Route::post('/portal-calon/logout', [StandaloneCalonController::class, 'logout'])->name('portal.logout');
