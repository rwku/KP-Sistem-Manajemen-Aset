<?php

namespace App\Filament\Widgets;

use App\Models\Asset;
use Filament\Widgets\ChartWidget;

class AssetStatusChart extends ChartWidget
{
    protected ?string $heading = 'Distribusi Status Aset';
    protected static ?int $sort = 2;
    protected ?string $maxHeight = '250px';

    protected function getData(): array
    {
        $statuses = ['Baik', 'Rusak', 'Hilang', 'Diperbaiki', 'Dihapuskan'];
        $counts   = [];
        foreach ($statuses as $status) {
            $counts[] = Asset::where('status', $status)->count();
        }

        return [
            'datasets' => [
                [
                    'label'           => 'Jumlah Aset',
                    'data'            => $counts,
                    'backgroundColor' => [
                        '#10b981', // Baik - emerald
                        '#ef4444', // Rusak - red
                        '#f59e0b', // Hilang - amber
                        '#3b82f6', // Diperbaiki - blue
                        '#6b7280', // Dihapuskan - gray
                    ],
                ],
            ],
            'labels' => $statuses,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
