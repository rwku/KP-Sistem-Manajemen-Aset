<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AssetResource;
use App\Models\MaintenanceLog;
use App\Models\User;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class MaintenanceTerbaruWidget extends BaseWidget
{
    protected static ?int $sort = 5;

    protected static ?string $heading = 'Antrean Maintenance Aktif';

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasUnitPermission('maintenance.view');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $query = MaintenanceLog::query()
                    ->with('asset:id,kode_aset,nama_aset,satker_id')
                    ->whereIn('status_hasil', ['Pending', 'Proses'])
                    ->orderByDesc('tanggal_servis');

                $user = Auth::user();
                if ($user instanceof User) {
                    $satkers = $user->accessibleSatkerIds('maintenance.view');
                    if ($satkers !== null) {
                        $query->whereHas('asset', function (Builder $q) use ($satkers): void {
                            $q->whereIn('satker_id', $satkers)->orWhereNull('satker_id');
                        });
                    }
                }

                return $query;
            })
            ->columns([
                Tables\Columns\TextColumn::make('asset.nama_aset')
                    ->label('Aset')
                    ->description(fn (MaintenanceLog $record): string => $record->asset?->kode_aset ?? '—')
                    ->url(fn (MaintenanceLog $record): ?string => $record->asset ? AssetResource::getUrl('view', ['record' => $record->asset]) : null)
                    ->limit(26),
                Tables\Columns\TextColumn::make('deskripsi_kerusakan')
                    ->label('Keluhan / Teknisi')
                    ->description(fn (MaintenanceLog $record): string => $record->nama_teknisi ?? '—')
                    ->limit(28),
                Tables\Columns\TextColumn::make('status_hasil')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Pending' => 'warning',
                        'Proses' => 'info',
                        default => 'gray',
                    }),
            ])
            ->defaultPaginationPageOption(5)
            ->paginated([5])
            ->emptyStateHeading('Antrean maintenance kosong')
            ->emptyStateDescription('Tidak ada tiket perbaikan yang berstatus pending atau sedang diproses.');
    }
}
