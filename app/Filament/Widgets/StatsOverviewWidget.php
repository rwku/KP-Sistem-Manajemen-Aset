<?php

namespace App\Filament\Widgets;

use App\Models\Asset;
use App\Models\MaintenanceLog;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $assetQuery = Asset::query();
        $maintenanceQuery = MaintenanceLog::query();
        $user = Auth::user();

        if ($user instanceof User) {
            $assetSatkers = $user->accessibleSatkerIds('aset.view');
            if ($assetSatkers !== null) {
                $assetQuery->where(function (Builder $q) use ($assetSatkers): void {
                    $q->whereIn('satker_id', $assetSatkers)->orWhereNull('satker_id');
                });
            }

            $maintSatkers = $user->accessibleSatkerIds('maintenance.view');
            if ($maintSatkers !== null) {
                $maintenanceQuery->whereHas('asset', function (Builder $q) use ($maintSatkers): void {
                    $q->whereIn('satker_id', $maintSatkers)->orWhereNull('satker_id');
                });
            }
        }

        $totalAset = (clone $assetQuery)->count();
        $asetBaik = (clone $assetQuery)->where('status', 'Baik')->count();
        $asetRusak = (clone $assetQuery)->where('status', 'Rusak')->count();
        $asetHilang = (clone $assetQuery)->where('status', 'Hilang')->count();
        $asetDiperbaiki = (clone $assetQuery)->where('status', 'Diperbaiki')->count();
        $maintenancePending = (clone $maintenanceQuery)->where('status_hasil', 'Pending')->count();
        $maintenanceProses = (clone $maintenanceQuery)->where('status_hasil', 'Proses')->count();
        $totalBiayaMaintenance = (clone $maintenanceQuery)->where('status_hasil', 'Selesai')->sum('biaya');

        return [
            Stat::make('Total Aset', $totalAset)
                ->description('Semua aset terdaftar')
                ->descriptionIcon('heroicon-m-cube')
                ->color('primary')
                ->chart([7, 3, 4, 5, 6, 3, $totalAset]),

            Stat::make('Aset Kondisi Baik', $asetBaik)
                ->description("{$asetDiperbaiki} sedang diperbaiki")
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('Aset Bermasalah', $asetRusak + $asetHilang)
                ->description("{$asetRusak} rusak • {$asetHilang} hilang")
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger'),

            Stat::make('Maintenance Pending', $maintenancePending + $maintenanceProses)
                ->description("{$maintenancePending} pending • {$maintenanceProses} proses")
                ->descriptionIcon('heroicon-m-wrench-screwdriver')
                ->color('warning'),

            Stat::make('Total Biaya Maintenance', 'Rp '.number_format($totalBiayaMaintenance, 0, ',', '.'))
                ->description('Akumulasi biaya servis selesai')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('info'),
        ];
    }
}
