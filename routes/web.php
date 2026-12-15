<?php

use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\Auth\AdminAuthenticatedSessionController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\InventoryMovementController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\StoreSettingController;
use App\Http\Controllers\Admin\SalesController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\CustomerAuthController;
use App\Http\Controllers\Store\OrderController as StoreOrderController;
use Illuminate\Support\Facades\Route;

// Tienda virtual pública
Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/producto/{slug}', [CatalogController::class, 'show'])->name('store.products.show');

// Autenticación, carrito y pedidos de clientes
Route::prefix('cliente')->name('store.')->group(function () {
    Route::get('/ingresar', [CustomerAuthController::class, 'showLogin'])
        ->middleware('guest:customer')
        ->name('login');
    Route::post('/ingresar', [CustomerAuthController::class, 'login'])
        ->middleware('guest:customer')
        ->name('login.store');

    Route::get('/registro', [CustomerAuthController::class, 'showRegister'])
        ->middleware('guest:customer')
        ->name('register');
    Route::post('/registro', [CustomerAuthController::class, 'register'])
        ->middleware('guest:customer')
        ->name('register.store');

    Route::middleware('auth:customer')->group(function () {
        Route::post('/salir', [CustomerAuthController::class, 'logout'])->name('logout');
        Route::get('/perfil', [CustomerAuthController::class, 'profile'])->name('profile');
        Route::patch('/perfil', [CustomerAuthController::class, 'updateProfile'])->name('profile.update');

        // Carrito
        Route::get('/carrito', [CartController::class, 'index'])->name('cart.index');
        Route::post('/carrito', [CartController::class, 'store'])->name('cart.store');
        Route::patch('/carrito/{cartItem}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/carrito/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');

        // Pedidos del cliente
        Route::get('/pedidos', [StoreOrderController::class, 'index'])->name('orders.index');
        Route::post('/pedidos', [StoreOrderController::class, 'store'])->name('orders.store');
        Route::get('/pedidos/{order}', [StoreOrderController::class, 'show'])->name('orders.show');
    });
});

// Panel administrativo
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

        // Compras y Proveedores
        Route::get('/compras', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::post('/compras', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::post('/proveedores', [PurchaseController::class, 'storeSupplier'])->name('suppliers.store');

        // Usuarios del sistema
        Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
        Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');
        Route::put('/usuarios/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/usuarios/{user}/estado', [UserController::class, 'toggleStatus'])->name('users.toggle-status');    
            

        // Alistamiento de pedidos (bandeja operativa antes de facturar)
        Route::get('/alistamiento', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::patch('/alistamiento/{order}/items', [AdminOrderController::class, 'updateItems'])->name('orders.update-items');
        Route::patch('/alistamiento/{order}/listo', [AdminOrderController::class, 'markReady'])->name('orders.mark-ready');
        Route::delete('/alistamiento/{order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');

        // Panel de venta: POS y Facturas separadas
        Route::get('/panel-venta/pos', [SalesController::class, 'pos'])->name('sales.pos');
        Route::post('/panel-venta/facturar', [SalesController::class, 'storeInvoice'])->name('sales.invoices.store');
        Route::get('/panel-venta/facturas', [SalesController::class, 'invoices'])->name('sales.invoices');    
            // Panel de venta: pedidos a estado facturado y comprobantes filtrables por cliente
        Route::get('/ventas', [SalesController::class, 'index'])->name('sales.index');
        Route::post('/ventas/pedidos/{order}/facturar', [SalesController::class, 'invoiceOrder'])->name('sales.orders.invoice');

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

        // Inventario, ajustes y Kardex
        Route::get('/inventario', [InventoryMovementController::class, 'index'])->name('inventory.index');
        Route::get('/inventario/kardex', [InventoryMovementController::class, 'kardex'])->name('inventory.kardex');
        Route::post('/inventario/ajustes', [InventoryMovementController::class, 'storeAdjustment'])->name('inventory.adjustments.store');

        // Pedidos en administración
        Route::get('/pedidos', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/pedidos/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('/pedidos/{order}/estado', [AdminOrderController::class, 'updateStatus'])->name('orders.update-status');

        // Clientes
        Route::get('/clientes', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/clientes', [CustomerController::class, 'store'])->name('customers.store');
        Route::patch('/clientes/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::patch('/clientes/{customer}/estado', [CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');
            });
        });