<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaintenanceLogResource\Pages;
use App\Models\MaintenanceLog;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class MaintenanceLogResource extends Resource
{
    protected static ?string $model = MaintenanceLog::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationLabel = 'Log Maintenance';

    protected static string|\UnitEnum|null $navigationGroup = 'Maintenance';

    protected static ?string $modelLabel = 'Log Maintenance';

    protected static ?string $pluralModelLabel = 'Log Maintenance';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pilih Aset')->schema([
                Select::make('asset_id')->label('Aset')
                    ->relationship(
                        'asset',
                        'nama_aset',
                        modifyQueryUsing: function (Builder $query): Builder {
                            $user = Auth::user();
                            if ($user instanceof User) {
                                $allowed = $user->accessibleSatkerIds('maintenance.create')
                                    ?? $user->accessibleSatkerIds('maintenance.update');
                                if ($allowed !== null) {
                                    $query->where(function (Builder $q) use ($allowed): void {
                                        $q->whereIn('satker_id', $allowed)->orWhereNull('satker_id');
                                    });
                                }
                            }

                            return $query->orderBy('kode_aset');
                        }
                    )
                    ->searchable()->preload()->required()
                    ->getOptionLabelFromRecordUsing(fn ($record) => "[{$record->kode_aset}] {$record->nama_aset}"),
            ])->columnSpanFull(),
            Section::make('Detail Maintenance')->schema([
                DatePicker::make('tanggal_servis')->label('Tanggal Servis')
                    ->required()->native(false)->displayFormat('d/m/Y')->default(now()),
                DatePicker::make('tanggal_selesai')->label('Tanggal Selesai')
                    ->native(false)->displayFormat('d/m/Y')
                    ->afterOrEqual('tanggal_servis'),
                TextInput::make('nama_teknisi')->label('Nama Teknisi')
                    ->required()->maxLength(100),
                TextInput::make('vendor')->label('Vendor / Perusahaan')->maxLength(100),
                Select::make('jenis_maintenance')->label('Jenis Maintenance')
                    ->options(['Preventif' => 'Preventif (Rutin)', 'Korektif' => 'Korektif (Perbaikan)', 'Penggantian Part' => 'Penggantian Part'])
                    ->default('Korektif')->required()->native(false),
                Select::make('status_hasil')->label('Status')
                    ->options(['Proses' => 'Sedang Proses', 'Selesai' => 'Selesai', 'Pending' => 'Pending', 'Gagal' => 'Gagal'])
                    ->default('Proses')->required()->native(false),
            ])->columns(2)->columnSpanFull(),
            Section::make('Kerusakan & Biaya')->schema([
                Textarea::make('deskripsi_kerusakan')->label('Deskripsi Kerusakan')
                    ->required()->rows(3)->columnSpanFull(),
                Textarea::make('tindakan')->label('Tindakan yang Dilakukan')
                    ->rows(3)->columnSpanFull(),
                TextInput::make('biaya')->label('Biaya (Rp)')->numeric()->prefix('Rp')->default(0),
                TextInput::make('no_invoice')->label('No. Invoice')->maxLength(50),
                Textarea::make('catatan')->label('Catatan Tambahan')->rows(2)->columnSpanFull(),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('index')
                    ->label('No.')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('asset.kode_aset')
                    ->label('Kode Aset')->badge()->color('primary')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('asset.nama_aset')
                    ->label('Nama Aset')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('tanggal_servis')
                    ->label('Tgl Servis')->date('d/m/Y')->sortable(),
                Tables\Columns\TextColumn::make('nama_teknisi')->label('Teknisi')->searchable(),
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
            ->filters([
                Tables\Filters\SelectFilter::make('status_hasil')->label('Status')
                    ->options(['Selesai' => 'Selesai', 'Pending' => 'Pending', 'Gagal' => 'Gagal', 'Proses' => 'Proses']),
                Tables\Filters\SelectFilter::make('jenis_maintenance')->label('Jenis')
                    ->options(['Preventif' => 'Preventif', 'Korektif' => 'Korektif', 'Penggantian Part' => 'Penggantian Part']),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMaintenanceLogs::route('/'),
            'create' => Pages\CreateMaintenanceLog::route('/create'),
            'edit' => Pages\EditMaintenanceLog::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user instanceof User) {
            $accessibleSatkerIds = $user->accessibleSatkerIds('maintenance.view');
            if ($accessibleSatkerIds !== null) {
                $query->whereHas('asset', function (Builder $q) use ($accessibleSatkerIds): void {
                    $q->whereIn('satker_id', $accessibleSatkerIds)->orWhereNull('satker_id');
                });
            }
        }

        return $query;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('status_hasil', 'Pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }
}
