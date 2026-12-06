<?php

use App\Http\Controllers\ReportController;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

/*
| Public routes, loaded with the "public" middleware group (see bootstrap/app.php):
| no session, no cookie, IP address and user agent erased on arrival.
*/

Route::get('/', [ReportController::class, 'create'])->name('report.create');
Route::post('/reports', [ReportController::class, 'store'])->name('report.store');

Route::get('/track', [TrackController::class, 'show'])->name('track.show');
Route::post('/track', [TrackController::class, 'check'])->name('track.check');
