<?php

use App\Http\Controllers\AssetPurchaseDocumentController;
use App\Http\Controllers\AssetReportController;
use App\Http\Middleware\EnsureActiveRoleSelected;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        if (session(User::ROLE_SELECTION_PENDING_SESSION_KEY) === true) {
            return redirect()->route('filament.admin.auth.select-role');
        }

        return redirect('/admin');
    }

    return redirect()->route('filament.admin.auth.login');
});

Route::middleware(['auth', EnsureActiveRoleSelected::class])->prefix('admin/reports/assets')->name('admin.reports.assets.')->group(function () {
    Route::get('/pdf', [AssetReportController::class, 'pdf'])->name('pdf');
    Route::get('/excel', [AssetReportController::class, 'excel'])->name('excel');
});

Route::middleware(['auth', EnsureActiveRoleSelected::class])->prefix('admin/assets/{asset}/purchase-document')->name('admin.assets.purchase-document.')->group(function (): void {
    Route::get('/view', [AssetPurchaseDocumentController::class, 'view'])->name('view');
    Route::get('/download', [AssetPurchaseDocumentController::class, 'download'])->name('download');
});
