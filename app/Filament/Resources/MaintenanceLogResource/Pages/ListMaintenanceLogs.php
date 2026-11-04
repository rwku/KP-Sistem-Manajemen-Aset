<?php
namespace App\Filament\Resources\MaintenanceLogResource\Pages;
use App\Filament\Resources\MaintenanceLogResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListMaintenanceLogs extends ListRecords
{
    protected static string $resource = MaintenanceLogResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()->label('Tambah Log')]; }

    public function getTabs(): array
    {
        return [
            'semua'   => Tab::make('Semua'),
            'proses'  => Tab::make('Sedang Proses')->modifyQueryUsing(fn (Builder $q) => $q->where('status_hasil', 'Proses')),
            'pending' => Tab::make('Pending')->modifyQueryUsing(fn (Builder $q) => $q->where('status_hasil', 'Pending')),
            'selesai' => Tab::make('Selesai')->modifyQueryUsing(fn (Builder $q) => $q->where('status_hasil', 'Selesai')),
            'gagal'   => Tab::make('Gagal')->modifyQueryUsing(fn (Builder $q) => $q->where('status_hasil', 'Gagal')),
        ];
    }
}



