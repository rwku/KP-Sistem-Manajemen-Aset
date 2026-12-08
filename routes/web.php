<?php

use App\Http\Controllers\AssetReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect('/admin');
    }

    return redirect()->route('filament.admin.auth.login');
});

Route::middleware(['auth'])->prefix('admin/reports/assets')->name('admin.reports.assets.')->group(function () {
    Route::get('/pdf', [AssetReportController::class, 'pdf'])->name('pdf');
    Route::get('/excel', [AssetReportController::class, 'excel'])->name('excel');
});
