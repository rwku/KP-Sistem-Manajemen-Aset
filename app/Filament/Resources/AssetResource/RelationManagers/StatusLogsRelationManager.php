<?php

namespace App\Filament\Resources\AssetResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class StatusLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'statusLogs';

    protected static ?string $title = 'Riwayat Status';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('status_baru')
            ->columns([
                Tables\Columns\TextColumn::make('index')
                    ->label('No.')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('changed_at')->label('Waktu')
                    ->dateTime('d/m/Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('status_lama')->label('Status Sebelumnya')
                    ->badge()->color(fn ($state): string => match ($state) {
                        'Baik' => 'success',
                        'Rusak' => 'danger',
                        'Hilang' => 'warning',
                        'Diperbaiki' => 'info',
                        default => 'gray',
                    })->default('—'),
                Tables\Columns\TextColumn::make('status_baru')->label('Status Baru')
                    ->badge()->color(fn (string $state): string => match ($state) {
                        'Baik' => 'success',
                        'Rusak' => 'danger',
                        'Hilang' => 'warning',
                        'Diperbaiki' => 'info',
                        'Dihapuskan' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('lokasiLama.nama_lokasi')->label('Lokasi Lama')->placeholder('—'),
                Tables\Columns\TextColumn::make('lokasiBaru.nama_lokasi')->label('Lokasi Baru')->placeholder('—'),
                Tables\Columns\TextColumn::make('changedBy.name')->label('Diubah Oleh')
                    ->icon('heroicon-m-user')->placeholder('—'),
                Tables\Columns\TextColumn::make('catatan')->label('Catatan')->limit(50)->placeholder('—'),
            ])
            ->defaultSort('changed_at', 'desc')
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
