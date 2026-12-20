<?php

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OfflineReservationController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\VillaUnitController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\CustomerReservationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentNotificationController;
use App\Http\Controllers\VillaCatalogController;
use Illuminate\Support\Facades\Route;

Route::get('/', VillaCatalogController::class)->name('home');
Route::get('/unit-villa', VillaCatalogController::class)->name('villas.index');
Route::get('/ketersediaan', AvailabilityController::class)->name('availability.index');
Route::post('/midtrans/notifications', PaymentNotificationController::class)->name('midtrans.notifications');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
});

Route::middleware(['auth', 'role:user'])->group(function (): void {
    Route::get('/reservasi-saya', [CustomerReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservasi-saya/buat', [CustomerReservationController::class, 'create'])->name('reservations.create');
    Route::post('/reservasi-saya', [CustomerReservationController::class, 'store'])->name('reservations.store');
    Route::get('/reservasi-saya/{reservation}', [CustomerReservationController::class, 'show'])
        ->whereNumber('reservation')
        ->name('reservations.show');
    Route::post('/reservasi-saya/{reservation}/batalkan', [CustomerReservationController::class, 'cancel'])
        ->whereNumber('reservation')
        ->name('reservations.cancel');
    Route::post('/reservasi-saya/{reservation}/pembayaran', [PaymentController::class, 'checkout'])
        ->whereNumber('reservation')
        ->name('reservations.payments.checkout');
    Route::post('/reservasi-saya/{reservation}/pembayaran/perbarui', [PaymentController::class, 'refresh'])
        ->whereNumber('reservation')
        ->name('reservations.payments.refresh');
});

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        Route::get('/pelanggan', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/pelanggan/{customer}', [CustomerController::class, 'show'])
            ->whereNumber('customer')
            ->name('customers.show');
        Route::get('/reservasi', [ReservationController::class, 'index'])->name('reservations.index');
        Route::get('/reservasi/{reservation}', [ReservationController::class, 'show'])
            ->whereNumber('reservation')
            ->name('reservations.show');
        Route::post('/reservasi/{reservation}/status', [ReservationController::class, 'updateStatus'])
            ->whereNumber('reservation')
            ->name('reservations.status');
        Route::get('/pembayaran', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/pembayaran/{payment}/perbarui', [PaymentController::class, 'adminRefresh'])
            ->whereNumber('payment')
            ->name('payments.refresh');
        Route::post('/pembayaran/{payment}/refund', [PaymentController::class, 'refund'])
            ->whereNumber('payment')
            ->name('payments.refund');
        Route::post('/pembayaran/{payment}/refund-manual', [PaymentController::class, 'manualRefund'])
            ->whereNumber('payment')
            ->name('payments.refund.manual');
        Route::get('/jadwal', AvailabilityController::class)->name('schedule');
        Route::post('/reservasi-offline', OfflineReservationController::class)->name('offline-reservations.store');
        Route::resource('villa-units', VillaUnitController::class)
            ->only(['index', 'edit', 'update']);
    });

Route::view('/owner/dashboard', 'owner.dashboard')
    ->middleware(['auth', 'role:owner'])
    ->name('owner.dashboard');

Route::get('/owner/pembayaran', [PaymentController::class, 'index'])
    ->middleware(['auth', 'role:owner'])
    ->name('owner.payments.index');

Route::get('/owner/jadwal', AvailabilityController::class)
    ->middleware(['auth', 'role:owner'])
    ->name('owner.schedule');
