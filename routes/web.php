<?php

use App\Http\Controllers\HistoryController;
use App\Http\Controllers\UsageController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('availability') : view('home'))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/availability', [PageController::class, 'availability'])->name('availability');
    Route::post('/borrow', [PageController::class, 'borrowStore'])->name('borrow.store');

    // Sections manage only their own classes; admins manage all (checked in the controller).
    Route::get('/manage', [PageController::class, 'manage'])->name('manage');
    Route::post('/manage/cancel', [PageController::class, 'cancel'])->name('manage.cancel');
    Route::delete('/manage/cancel', [PageController::class, 'restore'])->name('manage.restore');

    // Time in / time out, history, classroom situation photos
    Route::get('/usage', [UsageController::class, 'index'])->name('usage');
    Route::post('/usage/time-in', [UsageController::class, 'timeIn'])->name('usage.in');
    Route::post('/usage/{usage}/time-out', [UsageController::class, 'timeOut'])->name('usage.out');
    Route::post('/photos', [UsageController::class, 'photoStore'])->name('photos.store');
    Route::delete('/photos/{photo}', [UsageController::class, 'photoDestroy'])->name('photos.destroy');
    Route::get('/history', [HistoryController::class, 'index'])->name('history');
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/requests', [AdminController::class, 'requests'])->name('requests');
        Route::post('/requests/{roomRequest}', [AdminController::class, 'decide'])->name('decide');
        Route::get('/accounts', [AdminController::class, 'accounts'])->name('accounts');
        Route::post('/sections', [AdminController::class, 'sectionStore'])->name('sections.store');
        Route::post('/accounts/{section}', [AdminController::class, 'accountStore'])->name('accounts.store');
        Route::patch('/accounts/{section}', [AdminController::class, 'accountReset'])->name('accounts.reset');
        Route::get('/rooms', [AdminController::class, 'rooms'])->name('rooms');
        Route::patch('/rooms/{room}', [AdminController::class, 'roomUpdate'])->name('rooms.update');
        Route::get('/schedule', [AdminController::class, 'schedule'])->name('schedule');
        Route::post('/schedule', [AdminController::class, 'scheduleStore'])->name('schedule.store');
        Route::delete('/schedule/{scheduleEntry}', [AdminController::class, 'scheduleDestroy'])->name('schedule.destroy');
    });
});