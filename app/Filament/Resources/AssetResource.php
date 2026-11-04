<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssetResource\Pages;
use App\Filament\Resources\AssetResource\RelationManagers;
use App\Models\Asset;
use App\Models\AssetStatusLog;
use Filament\Actions\Action as TableAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class AssetResource extends Resource
{
    protected static ?string $model = Asset::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationLabel = 'Data Aset';

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen Aset';

    protected static ?string $modelLabel = 'Aset';

    protected static ?string $pluralModelLabel = 'Data Aset';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Tabs')->tabs([

                Tabs\Tab::make('Informasi Dasar')
                    ->icon('heroicon-o-information-circle')
                    ->schema([
                        Section::make('Identitas Aset')->schema([
                            TextInput::make('kode_aset')
                                ->label('Kode Aset')->required()
                                ->unique(ignoreRecord: true)->maxLength(30)
                                ->default(fn () => 'AST-'.date('Y').'-'.str_pad((Asset::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT))
                                ->helperText('Kode aset dibuat otomatis dan dapat disesuaikan')
                                ->placeholder('AST-2026-0001'),
                            TextInput::make('nama_aset')
                                ->label('Nama Aset')->required()->maxLength(150),
                            Select::make('kategori_id')
                                ->label('Kategori')
                                ->relationship('kategori', 'nama_kategori', fn (Builder $query) => $query->where('is_aktif', true))
                                ->searchable()->preload()->required()
                                ->createOptionForm([
                                    TextInput::make('kode_kategori')->required()->maxLength(10),
                                    TextInput::make('nama_kategori')->required()->maxLength(100),
                                ]),
                            Select::make('lokasi_id')
                                ->label('Lokasi')
                                ->relationship('lokasi', 'nama_lokasi', fn (Builder $query) => $query->where('is_aktif', true))
                                ->searchable()->preload()->required(),
                            TextInput::make('merk')->label('Merk / Brand')->maxLength(50),
                            TextInput::make('model')->label('Model / Tipe')->maxLength(50),
                            TextInput::make('nomor_seri')->label('Nomor Seri')->maxLength(100),
                            Select::make('pengguna_id')
                                ->label('Pengguna / PIC')
                                ->relationship('pengguna', 'name')
                                ->searchable()->preload()->nullable(),
                        ])->columns(2),
                        Section::make('Status Aset')->schema([
                            Select::make('status')
                                ->label('Status Aset')
                                ->options([
                                    'Baik' => 'Baik',
                                    'Rusak' => 'Rusak',
                                    'Hilang' => 'Hilang',
                                    'Diperbaiki' => 'Diperbaiki',
                                    'Dihapuskan' => 'Dihapuskan',
                                ])
                                ->default('Baik')->required()->native(false),
                            Textarea::make('deskripsi')
                                ->label('Deskripsi / Keterangan')
                                ->rows(3)->columnSpanFull(),
                        ])->columns(2),
                    ]),

                Tabs\Tab::make('Pembelian & Nilai')
                    ->icon('heroicon-o-banknotes')
                    ->schema([
                        Section::make('Data Pembelian')->schema([
                            DatePicker::make('tanggal_beli')
                                ->label('Tanggal Pembelian')->required()
                                ->default(now())
                                ->native(false)->displayFormat('d/m/Y'),
                            TextInput::make('supplier')
                                ->label('Supplier / Vendor')->maxLength(100),
                            TextInput::make('harga_beli')
                                ->label('Harga Beli (Rp)')->numeric()
                                ->prefix('Rp')->minValue(0)->default(0),
                            TextInput::make('nilai_sisa')
                                ->label('Nilai Sisa (Rp)')->numeric()
                                ->prefix('Rp')->minValue(0)->default(0),
                            TextInput::make('umur_ekonomis')
                                ->label('Umur Ekonomis')->numeric()
                                ->suffix('Tahun')->default(5),
                            FileUpload::make('dokumen_pembelian')
                                ->label('Dokumen Pembelian')
                                ->disk('public')->directory('dokumen-pembelian')
                                ->acceptedFileTypes(['application/pdf', 'image/*'])
                                ->maxSize(5120),
                        ])->columns(2),
                    ]),

                Tabs\Tab::make('Foto')
                    ->icon('heroicon-o-photo')
                    ->schema([
                        Section::make()->schema([
                            FileUpload::make('foto')
                                ->label('Foto Aset')->image()
                                ->disk('public')->directory('foto-aset')
                                ->imageEditor()->maxSize(2048)
                                ->columnSpanFull(),
                        ]),
                    ]),

            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('foto')
                    ->label('')->disk('public')->circular()
                    ->defaultImageUrl('https://ui-avatars.com/api/?name=Aset&background=3b82f6&color=fff'),
                Tables\Columns\TextColumn::make('kode_aset')
                    ->label('Kode Aset')->badge()->color('primary')
                    ->searchable()->sortable()->copyable(),
                Tables\Columns\TextColumn::make('nama_aset')
                    ->label('Nama Aset')->searchable()->sortable()
                    ->description(fn (Asset $r) => trim("{$r->merk} {$r->model}")),
                Tables\Columns\TextColumn::make('kategori.nama_kategori')
                    ->label('Kategori')->badge()->color('gray')->searchable(),
                Tables\Columns\TextColumn::make('lokasi.nama_lokasi')
                    ->label('Lokasi')->searchable()->icon('heroicon-m-map-pin'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Baik' => 'success',
                        'Rusak' => 'danger',
                        'Hilang' => 'warning',
                        'Diperbaiki' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('harga_beli')
                    ->label('Harga Beli')->money('IDR')->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('tanggal_beli')
                    ->label('Tgl Beli')->date('d/m/Y')->sortable(),
                Tables\Columns\TextColumn::make('maintenance_logs_count')
                    ->label('Maintenance')->counts('maintenanceLogs')
                    ->badge()->color('warning')->icon('heroicon-m-wrench-screwdriver'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('Status')
                    ->options(['Baik' => 'Baik', 'Rusak' => 'Rusak', 'Hilang' => 'Hilang', 'Diperbaiki' => 'Diperbaiki', 'Dihapuskan' => 'Dihapuskan']),
                Tables\Filters\SelectFilter::make('kategori_id')->label('Kategori')
                    ->relationship('kategori', 'nama_kategori'),
                Tables\Filters\SelectFilter::make('lokasi_id')->label('Lokasi')
                    ->relationship('lokasi', 'nama_lokasi'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                TableAction::make('ubah_status')
                    ->label('Ubah Status')
                    ->icon('heroicon-o-arrow-path')->color('warning')
                    ->form([
                        Select::make('status_baru')->label('Status Baru')
                            ->options(['Baik' => '✅ Baik', 'Rusak' => '❌ Rusak', 'Hilang' => '⚠️ Hilang', 'Diperbaiki' => '🔧 Diperbaiki', 'Dihapuskan' => '🗑️ Dihapuskan'])
                            ->required()->native(false),
                        Select::make('lokasi_baru_id')->label('Pindah Lokasi (opsional)')
                            ->relationship('lokasi', 'nama_lokasi')
                            ->searchable()->preload()->nullable(),
                        Textarea::make('catatan')->label('Catatan')->rows(2),
                    ])
                    ->action(function (Asset $record, array $data) {
                        AssetStatusLog::create([
                            'asset_id' => $record->id,
                            'status_lama' => $record->status,
                            'status_baru' => $data['status_baru'],
                            'lokasi_lama_id' => $record->lokasi_id,
                            'lokasi_baru_id' => $data['lokasi_baru_id'] ?? $record->lokasi_id,
                            'catatan' => $data['catatan'] ?? null,
                            'changed_by' => Auth::id(),
                            'changed_at' => now(),
                        ]);
                        $record->update([
                            'status' => $data['status_baru'],
                            'lokasi_id' => $data['lokasi_baru_id'] ?? $record->lokasi_id,
                        ]);
                        Notification::make()->title('Status berhasil diubah')->success()->send();
                    }),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelationManagers(): array
    {
        return [
            RelationManagers\StatusLogsRelationManager::class,
            RelationManagers\MaintenanceLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssets::route('/'),
            'create' => Pages\CreateAsset::route('/create'),
            'view' => Pages\ViewAsset::route('/{record}'),
            'edit' => Pages\EditAsset::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'primary';
    }
}
