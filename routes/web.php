<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\VerifierController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\UserController;

// rute public
Route::get('/', [PageController::class, 'index'])->middleware('throttle:30,1');

// rute guest kalau belum login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

// rute terautentikasi (wajib login)
Route::middleware(['auth', 'nocache'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // general dashboard
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::middleware('role:User,Verifier')->prefix('profil')->name('profile.')->group(function () {
        Route::get('/', [AuthController::class, 'profile'])->name('show');
        Route::get('/edit', [AuthController::class, 'editProfile'])->name('edit');
        Route::patch('/', [AuthController::class, 'updateProfile'])->name('update');
    });

    // notifikasi
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('/{id}/go', [NotificationController::class, 'readAndRedirect'])->name('readAndRedirect');
        Route::post('/mark-all-as-read', [NotificationController::class, 'markAllAsRead'])->name('markAllAsRead');
        Route::post('/{id}/mark-as-read', [NotificationController::class, 'markAsRead'])->name('markAsRead');
        Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('destroy');
    });

    // user workspace
    Route::middleware('role:User')->group(function () {
        Route::get('/laporan-saya', [ReportController::class, 'history'])->name('reports.history');
        Route::get('/reports/{id}/evidence', [ReportController::class, 'evidence'])->name('reports.evidence');
        Route::post('/reports', [ReportController::class, 'store'])
            ->name('reports.store')
            ->middleware('throttle:10,1');
        Route::resource('reports', ReportController::class)->except(['store', 'destroy']);
    });

    // verifier workspace
    Route::middleware('role:Verifier')->prefix('verifier')->name('verifier.')->group(function () {
        Route::get('/antrean', [VerifierController::class, 'index'])->name('index');
        Route::get('/laporan/{id}', [VerifierController::class, 'show'])->name('reports.show');
        Route::patch('/laporan/{id}/status', [VerifierController::class, 'updateStatus'])->name('reports.update');

        // rute streaming file privat
        Route::get('/laporan/{id}/evidence', [VerifierController::class, 'showEvidence'])->name('reports.evidence');
    });

    // admin workspace
    Route::middleware('role:Admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/antrean', [AdminController::class, 'index'])->name('index');

        Route::patch('/kategori/{category}/status', [CategoryController::class, 'updateStatus'])->name('categories.status');
        Route::resource('kategori', CategoryController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])
            ->parameters(['kategori' => 'category'])
            ->names('categories');
        Route::resource('akun', UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])
            ->parameters(['akun' => 'user'])
            ->names('users');

        Route::get('/laporan/{id}', [AdminController::class, 'show'])->name('reports.show');
        Route::get('/laporan/{id}/bukti', [AdminController::class, 'evidence'])->name('reports.evidence');
        Route::patch('/laporan/{id}/setujui', [AdminController::class, 'approve'])->name('reports.approve');
        Route::patch('/laporan/{id}/tolak', [AdminController::class, 'reject'])->name('reports.reject');
    });
});
