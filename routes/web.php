<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FacilityController as AdminFacilityController;
use App\Http\Controllers\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Admin\RoomTypeController as AdminRoomTypeController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VoucherController as AdminVoucherController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\Receptionist\DashboardController as ReceptionistDashboardController;
use Illuminate\Support\Facades\Route;

// Public & Media
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/rooms', [HomeController::class, 'rooms'])->name('rooms.index');
Route::get('/rooms/{slug}', [HomeController::class, 'showRoom'])->name('rooms.show');
Route::get('/media/{path}', [MediaController::class, 'show'])->where('path', '.*')->name('media.show');

// Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('facilty', AdminFacilityController::class);
        Route::resource('room-typ', AdminRoomTypeController::class);
        Route::resource('room', AdminRoomController::class);
        Route::resource('service', AdminServiceController::class);
        Route::resource('voucher', AdminVoucherController::class);
        Route::resource('user', AdminUserController::class);
    });

// Receptionist
Route::middleware(['auth', 'role:receptionist'])->prefix('receptionist')->name('receptionist.')
    ->group(function (): void {
        Route::get('/dashboard', [ReceptionistDashboardController::class, 'index'])->name('dashboard');
    });
