<?php

use App\Http\Controllers\Admin\AdminBookingController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminInventoryController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminShiftController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\WaitingListController;
use Illuminate\Support\Facades\Route;

// Public Visitor / Guest
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/api/slots', [HomeController::class, 'slotsJson'])->name('api.slots');

// Auth (Email + Password, tanpa registrasi publik & tanpa OTP)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Authenticated & Active Accounts (USER, STAFF, ADMIN)
Route::middleware(['auth', 'active'])->group(function () {
    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Member Bookings
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');

    // Waiting List (Member Only, FCFS)
    Route::get('/waiting-list', [WaitingListController::class, 'index'])->name('waiting-list.index');
    Route::post('/waiting-list', [WaitingListController::class, 'store'])->name('waiting-list.store');
    Route::post('/waiting-list/{waitingList}/claim', [WaitingListController::class, 'claim'])->name('waiting-list.claim');
    Route::post('/waiting-list/{waitingList}/cancel', [WaitingListController::class, 'cancel'])->name('waiting-list.cancel');

    // STAFF & ADMIN
    Route::middleware('role:STAFF,ADMIN')->prefix('staff')->name('staff.')->group(function () {
        Route::get('/dashboard', [StaffController::class, 'dashboard'])->name('dashboard');
        Route::post('/bookings/{booking}/confirm', [StaffController::class, 'confirmBooking'])->name('bookings.confirm');
        Route::post('/bookings/{booking}/reject', [StaffController::class, 'rejectBooking'])->name('bookings.reject');
        Route::get('/scanner', [StaffController::class, 'scanner'])->name('scanner');
        Route::post('/scanner/verify', [StaffController::class, 'verifyQr'])->name('scanner.verify');
        Route::post('/bookings/{booking}/check-in', [StaffController::class, 'checkIn'])->name('bookings.check-in');
        Route::post('/bookings/{booking}/check-out', [StaffController::class, 'checkOut'])->name('bookings.check-out');
        Route::post('/inventory/{inventory}/report', [StaffController::class, 'reportEquipment'])->name('inventory.report');
    });

    // ADMIN ONLY
    Route::middleware('role:ADMIN')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Booking Management & Manual Special Guest Booking
        Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/manual/create', [AdminBookingController::class, 'createManual'])->name('bookings.manual.create');
        Route::post('/bookings/manual', [AdminBookingController::class, 'storeManual'])->name('bookings.manual.store');
        Route::post('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');

        // Daily Shift Management
        Route::get('/shifts', [AdminShiftController::class, 'index'])->name('shifts.index');
        Route::post('/shifts', [AdminShiftController::class, 'store'])->name('shifts.store');
        Route::put('/shifts/{shift}', [AdminShiftController::class, 'update'])->name('shifts.update');
        Route::delete('/shifts/{shift}', [AdminShiftController::class, 'destroy'])->name('shifts.destroy');

        // Inventory Management
        Route::get('/inventory', [AdminInventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventory', [AdminInventoryController::class, 'store'])->name('inventory.store');
        Route::put('/inventory/{inventory}', [AdminInventoryController::class, 'update'])->name('inventory.update');
        Route::delete('/inventory/{inventory}', [AdminInventoryController::class, 'destroy'])->name('inventory.destroy');

        // User Management + CSV Whitelist Import
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::post('/users/import-csv', [AdminUserController::class, 'importCsv'])->name('users.import-csv');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        // Settings
        Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [AdminSettingController::class, 'update'])->name('settings.update');

        // Reports, PDF/CSV Export & Activity Log
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-pdf', [AdminReportController::class, 'exportPdf'])->name('reports.export-pdf');
        Route::get('/reports/export-csv', [AdminReportController::class, 'exportCsv'])->name('reports.export-csv');
    });
});
