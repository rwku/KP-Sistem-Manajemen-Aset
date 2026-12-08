<?php

namespace App\Filament\Resources\AssetResource\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class MaintenanceLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'maintenanceLogs';

    protected static ?string $title = 'Riwayat Maintenance';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Servis')->schema([
                DatePicker::make('tanggal_servis')->label('Tanggal Servis')
                    ->required()->native(false)->displayFormat('d/m/Y')->default(now()),
                DatePicker::make('tanggal_selesai')->label('Tanggal Selesai')
                    ->native(false)->displayFormat('d/m/Y'),
                TextInput::make('nama_teknisi')->label('Nama Teknisi')
                    ->required()->maxLength(100),
                TextInput::make('vendor')->label('Vendor / Perusahaan')->maxLength(100),
                Select::make('jenis_maintenance')->label('Jenis Maintenance')
                    ->options(['Preventif' => 'Preventif (Rutin)', 'Korektif' => 'Korektif (Perbaikan)', 'Penggantian Part' => 'Penggantian Part'])
                    ->default('Korektif')->required()->native(false),
                Select::make('status_hasil')->label('Status')
                    ->options(['Proses' => '🔄 Sedang Proses', 'Selesai' => '✅ Selesai', 'Pending' => '⏳ Pending', 'Gagal' => '❌ Gagal'])
                    ->default('Proses')->required()->native(false),
            ])->columns(2),
            Section::make('Detail Kerusakan & Biaya')->schema([
                Textarea::make('deskripsi_kerusakan')->label('Deskripsi Kerusakan')
                    ->required()->rows(3)->columnSpanFull(),
                Textarea::make('tindakan')->label('Tindakan yang Dilakukan')
                    ->rows(3)->columnSpanFull(),
                TextInput::make('biaya')->label('Biaya (Rp)')
                    ->numeric()->prefix('Rp')->default(0),
                TextInput::make('no_invoice')->label('No. Invoice')->maxLength(50),
                Textarea::make('catatan')->label('Catatan Tambahan')
                    ->rows(2)->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('deskripsi_kerusakan')
            ->columns([
                Tables\Columns\TextColumn::make('index')
                    ->label('No.')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('tanggal_servis')->label('Tgl Servis')
                    ->date('d/m/Y')->sortable(),
                Tables\Columns\TextColumn::make('nama_teknisi')->label('Teknisi')->searchable(),
                Tables\Columns\TextColumn::make('vendor')->label('Vendor')->placeholder('—'),
                Tables\Columns\TextColumn::make('jenis_maintenance')->label('Jenis')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Preventif' => 'success',
                        'Korektif' => 'danger',
                        'Penggantian Part' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('deskripsi_kerusakan')->label('Kerusakan')
                    ->limit(40)->tooltip(fn ($record) => $record->deskripsi_kerusakan),
                Tables\Columns\TextColumn::make('biaya')->label('Biaya')->money('IDR')->sortable(),
                Tables\Columns\TextColumn::make('status_hasil')->label('Status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Selesai' => 'success',
                        'Pending' => 'warning',
                        'Gagal' => 'danger',
                        'Proses' => 'info',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('tanggal_servis', 'desc')
            ->headerActions([
                CreateAction::make()->label('Tambah Log Maintenance')
                    ->mutateFormDataUsing(fn (array $data): array => array_merge($data, ['created_by' => Auth::id()])),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
