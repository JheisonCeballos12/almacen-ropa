<?php

use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\Auth\AdminAuthenticatedSessionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthenticatedSessionController::class, 'create'])
        ->middleware('guest:web')
        ->name('login');

    Route::post('/login', [AdminAuthenticatedSessionController::class, 'store'])
        ->middleware('guest:web')
        ->name('login.store');

    Route::middleware(['auth:web', 'admin'])->group(function () {
        Route::post('/logout', [AdminAuthenticatedSessionController::class, 'destroy'])
            ->name('logout');

        Route::get('/perfil', [AdminProfileController::class, 'edit'])
            ->name('profile.edit');

        Route::patch('/perfil', [AdminProfileController::class, 'update'])
            ->name('profile.update');

        Route::put('/perfil/password', [AdminProfileController::class, 'updatePassword'])
            ->name('profile.password.update');
    });
});