<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AssetResource;
use App\Filament\Resources\MaintenanceLogResource;
use App\Filament\Resources\PeminjamanAsetResource;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class DashboardHeaderWidget extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.dashboard-header-widget';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $assignments = [];
        $scopeLabel = 'Semua Satker';
        $canCreateAsset = false;
        $canExport = false;
        $canCreateLoan = false;
        $canCreateMaintenance = false;

        if ($user instanceof User) {
            $user->loadMissing(['activeRoleSatkers.role', 'activeRoleSatkers.satker']);
            $activeAssignment = $user->activeRoleAssignment();
            $assignments = $activeAssignment !== null
                ? [$activeAssignment->label_ringkas]
                : $user->penugasan_ringkas;
            $accessible = $user->accessibleSatkerIds('aset.view');
            $scopeLabel = $accessible === null
                ? 'Semua Satker (Lintas Unit)'
                : 'Terbatas pada '.count($accessible).' Satker';

            $canCreateAsset = $user->hasUnitPermission('aset.create');
            $canExport = $user->hasUnitPermission('aset.export');
            $canCreateLoan = $user->hasUnitPermission('peminjaman.create');
            $canCreateMaintenance = $user->hasUnitPermission('maintenance.create');
        }

        return [
            'userName' => $user?->name ?? 'Pengguna',
            'username' => $user?->username ?? $user?->email ?? '',
            'assignments' => $assignments,
            'scopeLabel' => $scopeLabel,
            'tanggalHariIni' => now()->translatedFormat('l, d F Y'),
            'canCreateAsset' => $canCreateAsset,
            'canExport' => $canExport,
            'canCreateLoan' => $canCreateLoan,
            'canCreateMaintenance' => $canCreateMaintenance,
            'createAssetUrl' => AssetResource::getUrl('create'),
            'assetsUrl' => AssetResource::getUrl('index'),
            'loansUrl' => PeminjamanAsetResource::getUrl('index'),
            'maintenanceUrl' => MaintenanceLogResource::getUrl('index'),
            'exportPdfUrl' => route('admin.reports.assets.pdf'),
        ];
    }
}
