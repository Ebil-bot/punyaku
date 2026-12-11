<?php

use App\Http\Controllers\Web\AntreanController;
use App\Http\Controllers\Web\DaftarBakiController;
use App\Http\Controllers\Web\EtiketPrintController;
use App\Http\Controllers\Web\EvaluasiController;
use App\Http\Controllers\Web\LembarPasienController;
use App\Http\Controllers\Web\PenggunaController;
use App\Http\Controllers\Web\SiklusMenuController;
use App\Http\Controllers\Web\WebAuthController;
use App\Models\Pengguna;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', static function () {
    if (auth()->check()) {
        /** @var Pengguna $user */
        $user = auth()->user();

        return redirect($user->role->dashboardPath());
    }

    return Inertia::render('Landing');
})->name('home');

Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [WebAuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function (): void {
    Route::middleware('role:ahli_gizi,admin')->group(function (): void {
        Route::get('/antrean', [AntreanController::class, 'index'])->name('antrean');
        Route::get('/antrean/ekspor', [AntreanController::class, 'exportCsv'])->name('antrean.ekspor');
        Route::get('/antrean/template-csv', [AntreanController::class, 'templateCsv'])->name('antrean.template');
        Route::post('/antrean/pasien', [AntreanController::class, 'storePatient'])->name('antrean.pasien.store');
        Route::patch('/antrean/pasien/{patient}', [AntreanController::class, 'updatePatient'])->name('antrean.pasien.update');
        Route::post('/antrean/impor', [AntreanController::class, 'importCsv'])->name('antrean.impor');

        Route::get('/siklus-menu', [SiklusMenuController::class, 'index'])->name('siklus-menu');
        Route::post('/siklus-menu/unggah', [SiklusMenuController::class, 'upload'])->name('siklus-menu.upload');

        Route::get('/evaluasi', [EvaluasiController::class, 'index'])->name('evaluasi');
        Route::post('/evaluasi/blind-test', [EvaluasiController::class, 'storeBlindTest'])->name('evaluasi.blind-test');
    });

    Route::middleware('role:ahli_gizi')->group(function (): void {
        Route::get('/lembar-pasien', [LembarPasienController::class, 'show'])->name('lembar.index');
        Route::get('/lembar-pasien/{pasien}', [LembarPasienController::class, 'show'])->name('lembar.pasien');
        Route::post('/lembar-pasien/{pasien}/register', [LembarPasienController::class, 'saveRegister'])->name('lembar.register');
        Route::post('/lembar-pasien/{pasien}/klasifikasi', [LembarPasienController::class, 'classify'])->name('lembar.klasifikasi');
        Route::post('/lembar-pasien/{pasien}/saring-menu', [LembarPasienController::class, 'filterMenu'])->name('lembar.saring');
        Route::post('/lembar-pasien/{pasien}/validasi', [LembarPasienController::class, 'validatePrescription'])->name('lembar.validasi');
    });

    Route::middleware('role:ahli_gizi,juru_masak')->group(function (): void {
        Route::get('/baki', [DaftarBakiController::class, 'index'])->name('baki');
        Route::get('/etiket/cetak-semua', [EtiketPrintController::class, 'batch'])->name('etiket.print-batch');
        Route::get('/etiket/{etiket}/cetak', [EtiketPrintController::class, 'show'])->name('etiket.print');
    });

    Route::middleware('role:juru_masak')->group(function (): void {
        Route::post('/baki/{etiket}/cetak', [DaftarBakiController::class, 'printOne'])->name('baki.print-one');
        Route::post('/baki/cetak-semua', [DaftarBakiController::class, 'printAll'])->name('baki.print-all');
    });

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::patch('/pengguna/{user}/peran', [PenggunaController::class, 'updateRole'])->name('pengguna.role');
        Route::patch('/pengguna/{user}/password', [PenggunaController::class, 'resetPassword'])->name('pengguna.password');
        Route::post('/pengguna/{user}/toggle', [PenggunaController::class, 'toggleActive'])->name('pengguna.toggle');
    });
});
