<?php

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DestinationController as AdminDestinationController;
use App\Http\Controllers\Admin\OfflineReservationController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\RoomBlockController;
use App\Http\Controllers\Admin\VillaUnitController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\CustomerReservationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentNotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StayReviewController;
use App\Http\Controllers\VillaCatalogController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/bahasa', function (Request $request) {
    $language = $request->validate(['language' => ['required', 'string', 'in:id,en']]);
    $request->session()->put('language', $language['language']);

    return back(303);
})->name('language.update');

Route::get('/', VillaCatalogController::class)->name('home');
Route::get('/destinasi', DestinationController::class)->name('destinations.index');
Route::get('/unit-villa', VillaCatalogController::class)->name('villas.index');
Route::get('/unit-villa/{villaUnit}', [VillaCatalogController::class, 'show'])
    ->whereNumber('villaUnit')
    ->name('villas.show');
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
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/kata-sandi', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profil/foto', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])
        ->whereUuid('notification')->name('notifications.read');
    Route::post('/notifikasi/{notification}/buka', [NotificationController::class, 'open'])
        ->whereUuid('notification')->name('notifications.open');
});

Route::middleware(['auth', 'role:user'])->group(function (): void {
    Route::post('/reservasi-saya/{reservation}/ulasan', [StayReviewController::class, 'store'])
        ->whereNumber('reservation')->name('reservations.reviews.store');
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
        Route::get('/ulasan', [StayReviewController::class, 'index'])->name('reviews.index');
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        Route::get('/laporan/reservasi', [ReportController::class, 'reservations'])->name('reports.reservations');
        Route::get('/laporan/pembayaran', [ReportController::class, 'payments'])->name('reports.payments');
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
        Route::post('/blok-kamar', [RoomBlockController::class, 'store'])->name('room-blocks.store');
        Route::delete('/blok-kamar/{block}', [RoomBlockController::class, 'destroy'])->whereNumber('block')->name('room-blocks.destroy');
        Route::patch('/reservasi-offline/{reservation}', [OfflineReservationController::class, 'update'])->whereNumber('reservation')->name('offline-reservations.update');
        Route::post('/reservasi-offline/{reservation}/batalkan', [OfflineReservationController::class, 'cancel'])->whereNumber('reservation')->name('offline-reservations.cancel');
        Route::post('/reservasi-offline', OfflineReservationController::class)->name('offline-reservations.store');
        Route::resource('destinations', AdminDestinationController::class)->only(['index', 'create', 'store', 'edit', 'update']);
        Route::resource('villa-units', VillaUnitController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);
    });

Route::get('/owner/dashboard', OwnerDashboardController::class)
    ->middleware(['auth', 'role:owner'])
    ->name('owner.dashboard');

Route::get('/owner/pembayaran', [PaymentController::class, 'index'])
    ->middleware(['auth', 'role:owner'])
    ->name('owner.payments.index');

Route::get('/owner/jadwal', AvailabilityController::class)
    ->middleware(['auth', 'role:owner'])
    ->name('owner.schedule');

Route::middleware(['auth', 'role:owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function (): void {
        Route::get('/ulasan', [StayReviewController::class, 'index'])->name('reviews.index');
        Route::get('/laporan/reservasi', [ReportController::class, 'reservations'])->name('reports.reservations');
        Route::get('/laporan/pembayaran', [ReportController::class, 'payments'])->name('reports.payments');
    });
