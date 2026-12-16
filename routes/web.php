<?php

use App\Enums\UserRole;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SSOController;
use App\Http\Controllers\BimbinganController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\LombaController;
use App\Http\Controllers\TimController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Dashboard Analitik Prestasi (publik)
Route::get('/', [DashboardController::class, 'index'])->name('dashboard.analitik');
Route::get('/analitik', [DashboardController::class, 'index'])->name('dashboard.analitik.alias');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/home', [DashboardController::class, 'index'])->name('home');

// Panel Administrator RuangLombaJTI (Berdasarkan Activity Diagram PBL)
Route::middleware(['admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');

    // 1. Verifikasi & Kelola Data Lomba
    Route::post('/lomba', [AdminController::class, 'storeLomba'])->name('lomba.store');
    Route::put('/lomba/{id}', [AdminController::class, 'updateLomba'])->name('lomba.update');
    Route::post('/lomba/{id}/verifikasi', [AdminController::class, 'verifikasiLomba'])->name('lomba.verifikasi');
    Route::delete('/lomba/{id}', [AdminController::class, 'destroyLomba'])->name('lomba.destroy');
    Route::delete('/lomba/{id}/poster', [AdminController::class, 'destroyPoster'])->name('lomba.destroy_poster');
    Route::delete('/lomba/{id}/pedoman', [AdminController::class, 'destroyPedoman'])->name('lomba.destroy_pedoman');

    // 2. Menyetujui / Menolak Ketua Tim
    Route::post('/tim/{id}/verifikasi', [AdminController::class, 'verifikasiTim'])->name('tim.verifikasi');
    Route::delete('/tim/{id}', [AdminController::class, 'destroyTim'])->name('tim.destroy');

    // 3. Kelola Data Dosen
    Route::post('/dosen', [AdminController::class, 'storeDosen'])->name('dosen.store');
    Route::put('/dosen/{nip}', [AdminController::class, 'updateDosen'])->name('dosen.update');
    Route::delete('/dosen/{nip}', [AdminController::class, 'destroyDosen'])->name('dosen.destroy');

    // 4. Kelola Data Mahasiswa
    Route::post('/mahasiswa', [AdminController::class, 'storeMahasiswa'])->name('mahasiswa.store');
    Route::put('/mahasiswa/{nim}', [AdminController::class, 'updateMahasiswa'])->name('mahasiswa.update');
    Route::delete('/mahasiswa/{nim}', [AdminController::class, 'destroyMahasiswa'])->name('mahasiswa.destroy');
});

// Modul Katalog & Eksplorasi Lomba Mahasiswa
Route::aliasMiddleware('mahasiswa', function (Request $request, Closure $next) {
    $user = auth()->user();
    $role = $user
        ? ($user->role instanceof UserRole ? $user->role->value : (string) $user->role)
        : null;

    if (! $role && session()->has('auth_user')) {
        $role = session('auth_user.role');
    }

    if (! in_array($role, ['mahasiswa', 'ketua_tim'], true)) {
        abort(403, 'Hanya Mahasiswa dan Ketua Tim yang dapat mengajukan info lomba.');
    }

    return $next($request);
});

Route::get('/lomba', [LombaController::class, 'index'])->name('lomba.index');
Route::post('/lomba', [LombaController::class, 'store'])
    ->middleware(['auth', 'mahasiswa', 'throttle:5,1'])
    ->name('lomba.store');
Route::get('/lomba/{id}', [LombaController::class, 'show'])->name('lomba.show')->whereNumber('id');
Route::get('/lomba/{id}/poster', [LombaController::class, 'viewPoster'])->name('lomba.poster')->whereNumber('id');
Route::get('/lomba/{id}/pedoman', [LombaController::class, 'downloadPedoman'])->name('lomba.pedoman.download')->whereNumber('id');
Route::get('/lomba/{id}/pedoman/view', [LombaController::class, 'viewPedoman'])->name('lomba.pedoman.view')->whereNumber('id');

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');

    // Portal SSO Politeknik Negeri Malang (SIAKAD) Mahasiswa
    Route::get('/auth/sso/polinema', [SSOController::class, 'create'])->name('sso.login');
    Route::post('/auth/sso/polinema', [SSOController::class, 'authenticate'])->name('sso.authenticate')->middleware('throttle:10,1');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
});

Route::match(['get', 'post'], '/logout', [LoginController::class, 'destroy'])->name('logout');

Route::middleware('auth')->group(function () {
    // Modul Tim Mahasiswa (Papan Lowongan Tim, Form Ketua Tim, & Pengajuan Anggota Tim)
    Route::prefix('tim')->name('tim.')->group(function () {
        Route::get('/', [TimController::class, 'index'])->name('index');
        Route::get('/lowongan', [TimController::class, 'lowongan'])->name('lowongan');
        Route::get('/buat', [TimController::class, 'create'])->name('create');
        Route::post('/buat', [TimController::class, 'store'])->name('store');
        Route::get('/{id}/gabung', [TimController::class, 'formGabung'])->name('gabung.form');
        Route::post('/{id}/gabung', [TimController::class, 'gabung'])->name('gabung');
        Route::post('/anggota/{id}/respon', [TimController::class, 'responAnggota'])->name('anggota.respon');
        Route::get('/permintaan/{permintaan}/profil', [TimController::class, 'profilPelamar'])->name('permintaan.profil')->whereNumber('permintaan');
        Route::get('/cv/{type}/{id}', [TimController::class, 'downloadCv'])->name('cv');
    });

    // Modul Bimbingan Tim Lomba & Dosen Pembimbing
    Route::get('/bimbingan', [BimbinganController::class, 'index'])->name('bimbingan.index');
    Route::post('/bimbingan/ajukan', [BimbinganController::class, 'ajukan'])->name('bimbingan.ajukan');
    Route::post('/bimbingan/logbook', [BimbinganController::class, 'storeLogbook'])->name('bimbingan.logbook.store');
    Route::put('/bimbingan/logbook/{id}', [BimbinganController::class, 'updateLogbook'])->name('bimbingan.logbook.update');
    Route::delete('/bimbingan/logbook/{id}', [BimbinganController::class, 'destroyLogbook'])->name('bimbingan.logbook.destroy');
    Route::post('/bimbingan/logbook/{id}/validasi', [BimbinganController::class, 'validasiLogbook'])->middleware('dosen')->name('bimbingan.logbook.validasi');
    Route::post('/bimbingan/progres', [BimbinganController::class, 'storeProgres'])->name('bimbingan.progres.store');
    Route::put('/bimbingan/progres/{id}', [BimbinganController::class, 'updateProgres'])->name('bimbingan.progres.update')->whereNumber('id');
    Route::get('/bimbingan/progres/{id}/bukti', [BimbinganController::class, 'lihatBuktiProgres'])->name('bimbingan.progres.bukti')->whereNumber('id');
    Route::post('/bimbingan/progres/{id}/respon', [BimbinganController::class, 'responProgresBabak'])->name('bimbingan.progres.respon')->whereNumber('id');
    Route::post('/bimbingan/rab', [BimbinganController::class, 'storeOrUpdateRab'])->name('bimbingan.rab.store');
    Route::post('/bimbingan/rab/{id}/respon', [BimbinganController::class, 'responRab'])->middleware('dosen')->name('bimbingan.rab.respon');
    Route::post('/bimbingan/pengajuan/{id}/respon', [BimbinganController::class, 'responPengajuan'])->middleware('dosen')->name('bimbingan.pengajuan.respon');
    Route::post('/bimbingan/daftar-tim-cepat', [BimbinganController::class, 'gabungLombaCepat'])->name('bimbingan.daftar_tim');

    // Profil & Pengaturan Kuota Dosen Pembimbing (Dipertahankan untuk kompatibilitas route internal)
    Route::middleware('dosen')->prefix('dosen')->name('dosen.')->group(function () {
        Route::get('/profil', [DosenController::class, 'profil'])->name('profil');
        Route::put('/profil', [DosenController::class, 'updateProfil'])->name('profil.update');
    });

    // Profil Saya & Ganti Kata Sandi (Tersedia untuk Seluruh Role yang Sudah Login: Mahasiswa, Dosen, Admin)
    Route::get('/profil', [TimController::class, 'profil'])->name('profil.show');
    Route::put('/profil', [TimController::class, 'updateProfil'])->name('profil.update');
    Route::put('/profil/password', [TimController::class, 'updatePassword'])->name('profil.password');
});
