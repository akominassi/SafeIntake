<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\InstallController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SetupController;
use Illuminate\Support\Facades\Route;

/*
| Organisation area. Uses the regular "web" stack (session + CSRF).
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        // First run only: both redirect to the login page once an account exists.
        Route::get('install', [InstallController::class, 'show'])->name('install');
        Route::post('install', [InstallController::class, 'store'])->name('install.store');

        Route::get('login', [AuthController::class, 'show'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.attempt');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{report}/payload', [ReportController::class, 'payload'])->name('reports.payload');
        Route::get('reports/{report}/attachment', [ReportController::class, 'attachment'])->name('reports.attachment');
        Route::patch('reports/{report}/status', [ReportController::class, 'updateStatus'])->name('reports.status');
        Route::delete('reports/{report}', [ReportController::class, 'destroy'])->name('reports.destroy');

        Route::get('setup', [SetupController::class, 'show'])->name('setup');
        Route::post('setup/name', [SetupController::class, 'updateName'])->name('setup.name');
        Route::post('setup/key', [SetupController::class, 'storeKey'])->name('setup.key');
    });
});
