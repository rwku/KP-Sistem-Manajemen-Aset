<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AssetResource;
use App\Models\PeminjamanAset;
use App\Models\User;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PeminjamanAktifWidget extends BaseWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Peminjaman Aktif & Jatuh Tempo';

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasUnitPermission('peminjaman.view');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $query = PeminjamanAset::query()
                    ->with(['asset:id,kode_aset,nama_aset,satker_id', 'peminjam:id,name'])
                    ->where('status', 'Sedang Digunakan')
                    ->orderBy('tanggal_selesai', 'asc');

                $user = Auth::user();
                if ($user instanceof User) {
                    $satkers = $user->accessibleSatkerIds('peminjaman.view');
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
                    ->description(fn (PeminjamanAset $record): string => $record->asset?->kode_aset ?? '—')
                    ->url(fn (PeminjamanAset $record): ?string => $record->asset ? AssetResource::getUrl('view', ['record' => $record->asset]) : null)
                    ->limit(28),
                Tables\Columns\TextColumn::make('nama_peminjam_tampil')
                    ->label('Peminjam')
                    ->description(fn (PeminjamanAset $record): ?string => $record->keperluan)
                    ->limit(24),
                Tables\Columns\TextColumn::make('tanggal_selesai')
                    ->label('Target Kembali')
                    ->date('d/m/Y')
                    ->badge()
                    ->color(fn (PeminjamanAset $record): string => $record->tanggal_selesai && $record->tanggal_selesai->isPast() ? 'danger' : 'info'),
            ])
            ->defaultPaginationPageOption(5)
            ->paginated([5])
            ->emptyStateHeading('Tidak ada peminjaman aktif')
            ->emptyStateDescription('Seluruh unit aset saat ini tersedia di lokasi penyimpanan.');
    }
}
