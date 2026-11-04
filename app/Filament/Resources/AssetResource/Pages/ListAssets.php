<?php
namespace App\Filament\Resources\AssetResource\Pages;
use App\Filament\Resources\AssetResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAssets extends ListRecords
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Tambah Aset')];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua')
                ->icon('heroicon-m-squares-2x2'),
            'baik' => Tab::make('Baik')
                ->icon('heroicon-m-check-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Baik')),
            'rusak' => Tab::make('Rusak')
                ->icon('heroicon-m-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Rusak')),
            'diperbaiki' => Tab::make('Diperbaiki')
                ->icon('heroicon-m-wrench-screwdriver')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Diperbaiki')),
            'hilang' => Tab::make('Hilang')
                ->icon('heroicon-m-question-mark-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Hilang')),
        ];
    }
}



