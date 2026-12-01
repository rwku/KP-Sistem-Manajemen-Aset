<?php

namespace App\Filament\Widgets;

use App\Models\Asset;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class AssetValuationByCategoryChart extends ChartWidget
{
    protected ?string $heading = 'Nilai Perolehan vs Nilai Buku per Kategori (Juta Rp)';

    protected static ?int $sort = 3;

    protected ?string $maxHeight = '250px';

    protected function getData(): array
    {
        $query = Asset::query()->with('kategori:id,nama_kategori');
        $user = Auth::user();

        if ($user instanceof User) {
            $assetSatkers = $user->accessibleSatkerIds('aset.view');
            if ($assetSatkers !== null) {
                $query->where(function (Builder $q) use ($assetSatkers): void {
                    $q->whereIn('satker_id', $assetSatkers)->orWhereNull('satker_id');
                });
            }
        }

        $grouped = $query->get()->groupBy(fn (Asset $asset): string => $asset->kategori?->nama_kategori ?? 'Tanpa Kategori');

        $labels = [];
        $perolehanData = [];
        $nilaiBukuData = [];

        foreach ($grouped as $kategori => $items) {
            $labels[] = $kategori;
            $perolehanData[] = round(((float) $items->sum('harga_beli')) / 1_000_000, 2);
            $nilaiBukuData[] = round(((float) $items->sum(fn (Asset $asset): float => $asset->nilai_buku_saat_ini)) / 1_000_000, 2);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Harga Perolehan (Jt)',
                    'data' => $perolehanData,
                    'backgroundColor' => 'rgba(148, 163, 184, 0.55)',
                    'borderColor' => '#94a3b8',
                    'borderWidth' => 1,
                ],
                [
                    'label' => 'Nilai Buku Saat Ini (Jt)',
                    'data' => $nilaiBukuData,
                    'backgroundColor' => 'rgba(37, 99, 235, 0.85)',
                    'borderColor' => '#2563eb',
                    'borderWidth' => 1,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
