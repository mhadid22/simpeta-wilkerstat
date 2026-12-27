<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BatchPetaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MasterFileDesaController;
use App\Http\Controllers\MasterSubSlsController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PetaWilkerstatController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UnggahMasterController;
use App\Support\ImportMaster;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guest routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Authenticated routes (Administrator, Viewer, Operator)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    Route::redirect('/', '/beranda');
    Route::get('/beranda', [HomeController::class, 'index'])->name('home');

    // Peta Wilkerstat - semua role bisa lihat; unduh untuk admin & operator; unggah/hapus khusus admin
    Route::prefix('peta-wilkerstat')->name('peta.')->group(function () {
        Route::get('/', [PetaWilkerstatController::class, 'index'])->name('index');
        Route::post('/', [PetaWilkerstatController::class, 'store'])
            ->middleware(['role:administrator', 'throttle:unggah-peta'])->name('store');
        Route::post('/unggah/periksa', [PetaWilkerstatController::class, 'periksa'])
            ->middleware('role:administrator')->name('unggah.periksa');

        Route::middleware('role:administrator,operator')->group(function () {
            Route::get('/batch/template', [BatchPetaController::class, 'template'])->name('batch.template');
            Route::post('/batch/periksa', [BatchPetaController::class, 'periksa'])->name('batch.periksa');
            Route::post('/batch/unduh', [BatchPetaController::class, 'unduh'])->name('batch.unduh');
            Route::get('/{peta}/unduh', [PetaWilkerstatController::class, 'download'])->name('download');
        });

        Route::get('/{peta}/lihat', [PetaWilkerstatController::class, 'lihat'])->name('lihat');
        Route::get('/{peta}/thumbnail', [PetaWilkerstatController::class, 'thumbnail'])->name('thumbnail');
        Route::delete('/{peta}', [PetaWilkerstatController::class, 'destroy'])
            ->middleware('role:administrator')->name('destroy');
    });

    // Master File Desa & Master SubSLS - semua role bisa lihat, unggah dan ubah khusus admin
    Route::prefix('master-file-desa')->name('mfd.')->group(function () {
        Route::get('/', [MasterFileDesaController::class, 'index'])->name('index');
        Route::get('/data', [MasterFileDesaController::class, 'data'])->name('data'); // ajax datatable

        Route::middleware('role:administrator')->group(function () {
            Route::post('/unggah/periksa', [UnggahMasterController::class, 'periksa'])
                ->defaults('jenis', ImportMaster::MFD)->name('unggah.periksa');
            Route::post('/unggah/terapkan', [UnggahMasterController::class, 'terapkan'])
                ->defaults('jenis', ImportMaster::MFD)->name('unggah.terapkan');
        });
    });

    Route::prefix('master-subsls')->name('subsls.')->group(function () {
        Route::get('/', [MasterSubSlsController::class, 'index'])->name('index');
        Route::get('/data', [MasterSubSlsController::class, 'data'])->name('data');

        Route::middleware('role:administrator')->group(function () {
            Route::post('/unggah/periksa', [UnggahMasterController::class, 'periksa'])
                ->defaults('jenis', ImportMaster::SUBSLS)->name('unggah.periksa');
            Route::post('/unggah/terapkan', [UnggahMasterController::class, 'terapkan'])
                ->defaults('jenis', ImportMaster::SUBSLS)->name('unggah.terapkan');
            Route::patch('/{subsls}', [MasterSubSlsController::class, 'update'])->name('update');
        });
    });

    // Profil pengguna yang sedang login
    Route::get('/profil', [ProfileController::class, 'index'])->name('profile.index');

    // Pengaturan - khusus administrator
    Route::middleware('role:administrator')->prefix('pengaturan')->name('pengaturan.')->group(function () {
        Route::get('/', [PengaturanController::class, 'index'])->name('index');
        Route::post('/', [PengaturanController::class, 'store'])->name('store');
        Route::patch('/{user}/role', [PengaturanController::class, 'updateRole'])->name('updateRole');
        Route::delete('/{user}', [PengaturanController::class, 'destroy'])->name('destroy');
    });
});
