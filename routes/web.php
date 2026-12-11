<?php

use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\Auth\AdminAuthenticatedSessionController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\InventoryMovementController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\StoreSettingController;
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

        Route::get('/configuracion', [StoreSettingController::class, 'edit'])
            ->name('settings.edit');

        Route::post('/configuracion', [StoreSettingController::class, 'update'])
            ->name('settings.update');

        // Categorías
        Route::get('/categorias', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/categorias/crear', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categorias', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categorias/{category}/editar', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::post('/categorias/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categorias/{category}/estado', [CategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
        Route::delete('/categorias/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // Productos
        Route::get('/productos', [ProductController::class, 'index'])->name('products.index');
        Route::get('/productos/crear', [ProductController::class, 'create'])->name('products.create');
        Route::post('/productos', [ProductController::class, 'store'])->name('products.store');
        Route::get('/productos/{product}/editar', [ProductController::class, 'edit'])->name('products.edit');
        Route::post('/productos/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('/productos/{product}/estado', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');
        Route::delete('/productos/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        // Inventario y movimientos
        Route::get('/inventario', [InventoryMovementController::class, 'index'])->name('inventory.index');
        Route::post('/inventario/movimientos', [InventoryMovementController::class, 'store'])->name('inventory.movements.store');
    });
});