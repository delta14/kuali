<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicOrderController;
use App\Http\Controllers\PublicMenuController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Super\BusinessController;
use App\Http\Controllers\Business\AdminDashboardController;
use App\Http\Controllers\Business\CategoryController;
use App\Http\Controllers\Business\ProductController;
use App\Http\Controllers\Business\TableController;
use App\Http\Controllers\Business\OrderController;
use App\Http\Controllers\Business\ReportController;
use App\Http\Controllers\Business\SettingsController;
use App\Http\Controllers\Business\StaffController;
use App\Http\Controllers\Business\MeseroController;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Rutas públicas del menú (QR)
|--------------------------------------------------------------------------
*/

// Vistas del menú: límite generoso, un cliente recarga el menú varias veces
Route::middleware('throttle:60,1')->group(function () {
    // Splash por slug del negocio: /m/{slug}
    Route::get('/m/{slug}', [PublicMenuController::class, 'splash'])
        ->name('public.menu.splash');

    // Menú por slug: /m/{slug}/menu?table=CODIGO
    Route::get('/m/{slug}/menu', [PublicMenuController::class, 'menu'])
        ->name('public.menu.show');

    // Menú por QR de mesa: /qr/{token}
    Route::get('/qr/{token}', [PublicMenuController::class, 'showByTable'])
        ->name('public.menu.table');

    // Estado de un pedido propio (para detectar en vivo cuando se cierra la cuenta)
    Route::get('/m/orders/{order}/status', [PublicOrderController::class, 'status'])
        ->name('public.orders.status');
});

// Guardar pedido desde menú público: límite más estricto para frenar spam de pedidos
Route::post('/m/orders', [PublicOrderController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('public.orders.store');


// Rutas para usuarios autenticados (admin de comercio, etc.)
Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /*
    |--------------------------------------------------------------------------
    | Pedidos / POS (panel del comercio): admin Y mesero
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin,mesero')->group(function () {

        // Lista de pedidos
        Route::get('/orders', [OrderController::class, 'index'])
            ->name('orders.index');

        // Checar nuevos pedidos (real-time)
        Route::get('/orders/check-new', [OrderController::class, 'checkNew'])
            ->name('orders.check-new');

        // ===== Pantalla POS (tomar pedido en mostrador) =====
        Route::get('/orders/pos', [OrderController::class, 'createPos'])
            ->name('orders.pos');

        Route::post('/orders/pos', [OrderController::class, 'storePos'])
            ->name('orders.pos.store');

        // Autocomplete de cuentas abiertas (buscar por nombre/teléfono desde el POS)
        Route::get('/orders/tabs/search', [OrderController::class, 'searchTabs'])
            ->name('orders.tabs.search');

        // Cerrar una cuenta abierta (fuerza a completado todas sus rondas pendientes)
        Route::post('/orders/tabs/{tab}/close', [OrderController::class, 'closeTab'])
            ->name('orders.tabs.close')
            ->whereNumber('tab');

        // Detalle de pedido
        Route::get('/orders/{order}', [OrderController::class, 'show'])
            ->name('orders.show')
            ->whereNumber('order');

        // Actualizar estado (no POS, lo que ya tenías)
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])
            ->name('orders.update-status')
            ->whereNumber('order');

        // Asignar / cambiar la mesa de un pedido (p.ej. pedido en barra que se sienta después)
        Route::patch('/orders/{order}/table', [OrderController::class, 'assignTable'])
            ->name('orders.assign-table')
            ->whereNumber('order');

        // Marcar como completado (versión vieja por PATCH, la dejamos igual)
        Route::patch('/orders/{order}/complete', [OrderController::class, 'markAsCompleted'])
            ->name('orders.mark-completed')
            ->whereNumber('order');

        // Completar pedido (versión nueva que usa el JS del panel)
        Route::post('/orders/{order}/complete', [OrderController::class, 'complete'])
            ->name('orders.complete')
            ->whereNumber('order');

        // ===== Flujo de toma de pedido del mesero (celular/tablet) =====
        Route::get('/mesero', [MeseroController::class, 'home'])
            ->name('mesero.home');

        Route::get('/mesero/pedido', [MeseroController::class, 'newOrder'])
            ->name('mesero.order.create');

        Route::get('/mesero/pedidos', [MeseroController::class, 'myOrders'])
            ->name('mesero.orders');
    });

    /*
    |--------------------------------------------------------------------------
    | Resto del panel del comercio: sólo admin (el mesero no entra aquí)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {

        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        Route::resource('categories', CategoryController::class)->except(['show', 'create', 'edit']);
        Route::resource('products', ProductController::class)->except(['show', 'create', 'edit']);
        Route::resource('tables', TableController::class)->except(['show', 'create', 'edit']);

        // Acciones adicionales de mesas (QR / flyer)
        Route::get('tables/{table}/download-qr', [TableController::class, 'downloadQr'])
            ->name('tables.download-qr');

        Route::get('tables/{table}/flyer', [TableController::class, 'flyer'])
            ->name('tables.flyer');

        Route::get('tables/{table}/flyer-download', [TableController::class, 'downloadFlyer'])
            ->name('tables.flyer-download');

        Route::post('tables/{table}/regenerate-qr', [TableController::class, 'regenerateQr'])
            ->name('tables.regenerate-qr');

        // ===== Reportes (ventas) =====
        Route::get('/reports/sales', [ReportController::class, 'sales'])
            ->name('reports.sales');

        // ===== Mi Negocio (datos, logo, fondo del flyer autoadministrables) =====
        Route::get('/settings', [SettingsController::class, 'edit'])
            ->name('settings.edit');

        Route::put('/settings', [SettingsController::class, 'update'])
            ->name('settings.update');

        // ===== Meseros (alta/edición/baja de cuentas de staff) =====
        Route::get('/staff', [StaffController::class, 'index'])
            ->name('staff.index');

        Route::post('/staff', [StaffController::class, 'store'])
            ->name('staff.store');

        Route::put('/staff/{staff}', [StaffController::class, 'update'])
            ->name('staff.update')
            ->whereNumber('staff');

        Route::patch('/staff/{staff}/toggle-active', [StaffController::class, 'toggleActive'])
            ->name('staff.toggle-active')
            ->whereNumber('staff');
    });
});


// Rutas SÚPER ADMIN
Route::middleware(['auth', 'superadmin'])
    ->prefix('super')
    ->name('super.')
    ->group(function () {

        // DASHBOARD SÚPER ADMIN
        Route::get('/dashboard', [BusinessController::class, 'dashboard'])
            ->name('dashboard');

        // CRUD de comercios
        Route::resource('businesses', BusinessController::class)
            ->except(['show']);

        // TAB 2: crear / asignar admin
        Route::post('businesses/assign-admin', [BusinessController::class, 'assignAdmin'])
            ->name('businesses.assign-admin');
    });

require __DIR__.'/auth.php';
