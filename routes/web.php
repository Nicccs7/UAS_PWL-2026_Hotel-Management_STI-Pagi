<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FacilityController as AdminFacilityController;
use App\Http\Controllers\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Admin\RoomTypeController as AdminRoomTypeController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VoucherController as AdminVoucherController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\ProfileController as CustomerProfileController;
use App\Http\Controllers\Customer\RoomServiceController as CustomerRoomServiceController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\Receptionist\DashboardController as ReceptionistDashboardController;
use App\Http\Controllers\Receptionist\PaymentController as ReceptionistPaymentController;
use App\Http\Controllers\Receptionist\ReservationController as ReceptionistReservationController;
use App\Http\Controllers\Receptionist\RoomBoardController as ReceptionistRoomBoardController;
use App\Http\Controllers\Receptionist\RoomServiceController as ReceptionistRoomServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/rooms', [HomeController::class, 'rooms'])->name('rooms.index');
Route::get('/rooms/{slug}', [HomeController::class, 'showRoom'])->name('rooms.show');
Route::get('/media/{path}', [MediaController::class, 'show'])->where('path', '.*')->name('media.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('facilities', AdminFacilityController::class)->except(['show']);
        Route::resource('room-types', AdminRoomTypeController::class)->except(['show']);
        Route::resource('rooms', AdminRoomController::class)->except(['show']);
        Route::resource('services', AdminServiceController::class)->except(['show']);
        Route::resource('vouchers', AdminVoucherController::class)->except(['show']);
        Route::resource('users', AdminUserController::class)->except(['show']);
    });

Route::middleware(['auth', 'role:receptionist'])->prefix('receptionist')->name('receptionist.')
    ->group(function (): void {
        Route::get('/dashboard', [ReceptionistDashboardController::class, 'index'])->name('dashboard');

        Route::get('/reservations', [ReceptionistReservationController::class, 'index'])->name('reservations.index');
        Route::get('/reservations/create', [ReceptionistReservationController::class, 'create'])->name('reservations.create');
        Route::post('/reservations', [ReceptionistReservationController::class, 'store'])->name('reservations.store');
        Route::get('/reservations/{reservation}', [ReceptionistReservationController::class, 'show'])->name('reservations.show');
        Route::post('/reservations/{reservation}/check-in', [ReceptionistReservationController::class, 'checkIn'])->name('reservations.check-in');
        Route::post('/reservations/{reservation}/check-out', [ReceptionistReservationController::class, 'checkOut'])->name('reservations.check-out');
        Route::post('/reservations/{reservation}/cancel', [ReceptionistReservationController::class, 'cancel'])->name('reservations.cancel');

        Route::get('/room-board', [ReceptionistRoomBoardController::class, 'index'])->name('room-board.index');
        Route::patch('/room-board/{room}/status', [ReceptionistRoomBoardController::class, 'updateStatus'])->name('room-board.update-status');

        Route::get('/payments', [ReceptionistPaymentController::class, 'index'])->name('payments.index');
        Route::post('/reservations/{reservation}/payments', [ReceptionistPaymentController::class, 'store'])->name('payments.store');
        Route::post('/payments/{payment}/verify', [ReceptionistPaymentController::class, 'verify'])->name('payments.verify');
        Route::post('/payments/{payment}/reject', [ReceptionistPaymentController::class, 'reject'])->name('payments.reject');

        Route::get('/room-services', [ReceptionistRoomServiceController::class, 'index'])->name('room-services.index');
        Route::post('/room-services', [ReceptionistRoomServiceController::class, 'store'])->name('room-services.store');
        Route::patch('/room-services/{serviceOrder}/status', [ReceptionistRoomServiceController::class, 'updateStatus'])->name('room-services.update-status');
    });

Route::middleware(['auth', 'role:customer'])->prefix('customer')->name('customer.')
    ->group(function (): void {
        Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [CustomerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');

        Route::get('/bookings', [CustomerBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create', [CustomerBookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings', [CustomerBookingController::class, 'store'])->name('bookings.store');
        Route::get('/bookings/{reservation}', [CustomerBookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{reservation}/payments', [CustomerBookingController::class, 'storePayment'])->name('bookings.payments.store');
        Route::post('/bookings/{reservation}/cancel', [CustomerBookingController::class, 'cancel'])->name('bookings.cancel');

        Route::get('/room-services', [CustomerRoomServiceController::class, 'index'])->name('room-services.index');
        Route::post('/room-services', [CustomerRoomServiceController::class, 'store'])->name('room-services.store');
        Route::post('/room-services/{serviceOrder}/cancel', [CustomerRoomServiceController::class, 'cancel'])->name('room-services.cancel');
    });
