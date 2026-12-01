<?php

namespace App\Filament\Widgets;

use App\Models\Asset;
use App\Models\MaintenanceLog;
use App\Models\PeminjamanAset;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $assetQuery = Asset::query();
        $loanQuery = PeminjamanAset::query();
        $maintenanceQuery = MaintenanceLog::query();
        $user = Auth::user();

        if ($user instanceof User) {
            $assetSatkers = $user->accessibleSatkerIds('aset.view');
            if ($assetSatkers !== null) {
                $assetQuery->where(function (Builder $q) use ($assetSatkers): void {
                    $q->whereIn('satker_id', $assetSatkers)->orWhereNull('satker_id');
                });
            }

            $loanSatkers = $user->accessibleSatkerIds('peminjaman.view');
            if ($loanSatkers !== null) {
                $loanQuery->whereHas('asset', function (Builder $q) use ($loanSatkers): void {
                    $q->whereIn('satker_id', $loanSatkers)->orWhereNull('satker_id');
                });
            }

            $maintSatkers = $user->accessibleSatkerIds('maintenance.view');
            if ($maintSatkers !== null) {
                $maintenanceQuery->whereHas('asset', function (Builder $q) use ($maintSatkers): void {
                    $q->whereIn('satker_id', $maintSatkers)->orWhereNull('satker_id');
                });
            }
        }

        $assets = (clone $assetQuery)->get([
            'id',
            'status',
            'harga_beli',
            'nilai_sisa',
            'umur_ekonomis',
            'tanggal_beli',
            'persen_depresiasi_tahunan',
            'penyesuaian_depresiasi',
        ]);

        $totalAset = $assets->count();
        $asetBaik = $assets->where('status', 'Baik')->count();
        $asetBermasalah = $assets->whereIn('status', ['Rusak', 'Hilang'])->count();
        $asetDiperbaiki = $assets->where('status', 'Diperbaiki')->count();

        $totalHargaBeli = (float) $assets->sum('harga_beli');
        $totalNilaiBuku = (float) $assets->sum(fn (Asset $asset): float => $asset->nilai_buku_saat_ini);
        $persenSisaNilai = $totalHargaBeli > 0
            ? round(($totalNilaiBuku / $totalHargaBeli) * 100, 1)
            : 0.0;

        $sedangDipinjam = (clone $loanQuery)->where('status', 'Sedang Digunakan')->count();
        $terlambat = (clone $loanQuery)
            ->where('status', 'Sedang Digunakan')
            ->whereDate('tanggal_selesai', '<', today())
            ->count();

        $maintenancePending = (clone $maintenanceQuery)->where('status_hasil', 'Pending')->count();
        $maintenanceProses = (clone $maintenanceQuery)->where('status_hasil', 'Proses')->count();
        $totalBiayaMaintenance = (float) (clone $maintenanceQuery)->where('status_hasil', 'Selesai')->sum('biaya');

        $formatRp = fn (float $amount): string => 'Rp '.number_format($amount, 0, ',', '.');

        return [
            Stat::make('Total Nilai Buku Aset', $formatRp($totalNilaiBuku))
                ->description("Sisa {$persenSisaNilai}% dari perolehan {$formatRp($totalHargaBeli)}")
                ->color('primary'),

            Stat::make('Total Unit Aset', "{$totalAset} unit")
                ->description("{$asetBaik} baik · {$asetDiperbaiki} servis · {$asetBermasalah} bermasalah")
                ->color($asetBermasalah > 0 ? 'warning' : 'success'),

            Stat::make('Sedang Dipinjam', "{$sedangDipinjam} unit")
                ->description($terlambat > 0
                    ? "{$terlambat} melewati target kembali"
                    : ($sedangDipinjam > 0 ? 'Seluruh peminjaman tepat waktu' : 'Tidak ada peminjaman aktif'))
                ->color($terlambat > 0 ? 'danger' : 'info'),

            Stat::make('Antrean Maintenance', ($maintenancePending + $maintenanceProses).' tiket')
                ->description("{$maintenancePending} pending · {$maintenanceProses} proses · Biaya selesai {$formatRp($totalBiayaMaintenance)}")
                ->color(($maintenancePending + $maintenanceProses) > 0 ? 'warning' : 'gray'),
        ];
    }
}
