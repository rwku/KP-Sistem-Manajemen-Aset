<?php

namespace App\Filament\Widgets;

use App\Models\Asset;
use App\Models\MaintenanceLog;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalAset      = Asset::count();
        $asetBaik       = Asset::where('status', 'Baik')->count();
        $asetRusak      = Asset::where('status', 'Rusak')->count();
        $asetHilang     = Asset::where('status', 'Hilang')->count();
        $asetDiperbaiki = Asset::where('status', 'Diperbaiki')->count();
        $maintenancePending  = MaintenanceLog::where('status_hasil', 'Pending')->count();
        $maintenanceProses   = MaintenanceLog::where('status_hasil', 'Proses')->count();
        $totalBiayaMaintenance = MaintenanceLog::where('status_hasil', 'Selesai')->sum('biaya');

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

            Stat::make('Total Biaya Maintenance', 'Rp ' . number_format($totalBiayaMaintenance, 0, ',', '.'))
                ->description('Akumulasi biaya servis selesai')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('info'),
        ];
    }
}


