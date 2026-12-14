<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssetResource\Pages;
use App\Filament\Resources\AssetResource\RelationManagers;
use App\Models\Asset;
use App\Models\AssetStatusLog;
use App\Models\PeminjamanAset;
use App\Models\Satker;
use App\Models\User;
use App\Services\AssetExportService;
use Filament\Actions\Action as TableAction;
use Filament\Actions\BulkAction;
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
use Illuminate\Database\Eloquent\Collection;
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
                            Select::make('satker_id')
                                ->label('Satker / Unit Pemilik')
                                ->relationship('satker', 'nama_satker', function (Builder $query): Builder {
                                    $query->where('is_active', true);
                                    $user = Auth::user();
                                    if ($user instanceof User) {
                                        $allowed = $user->accessibleSatkerIds('aset.create') ?? $user->accessibleSatkerIds('aset.update');
                                        if ($allowed !== null) {
                                            $query->whereIn('id', $allowed);
                                        }
                                    }

                                    return $query;
                                })
                                ->getOptionLabelFromRecordUsing(fn (Satker $record): string => $record->label_lengkap)
                                ->default(function (): ?int {
                                    $user = Auth::user();
                                    if (! ($user instanceof User)) {
                                        return null;
                                    }
                                    $allowed = $user->accessibleSatkerIds('aset.create');

                                    return (is_array($allowed) && count($allowed) === 1) ? $allowed[0] : null;
                                })
                                ->searchable()
                                ->preload()
                                ->nullable(),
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
                            TextInput::make('persen_depresiasi_tahunan')
                                ->label('Tarif Penyusutan / Tahun (Opsional)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->step(0.01)
                                ->suffix('%')
                                ->placeholder('Otomatis (Garis Lurus)')
                                ->helperText('Kosongkan untuk kalkulasi otomatis metode Garis Lurus'),
                            FileUpload::make('dokumen_pembelian')
                                ->label('Dokumen Pembelian')
                                ->disk('public')
                                ->directory('dokumen-pembelian')
                                ->acceptedFileTypes(['application/pdf', 'image/*'])
                                ->maxSize(5120)
                                ->openable()
                                ->downloadable()
                                ->helperText('Opsional. Format PDF atau gambar (JPG/PNG/WebP), maksimal 5 MB. Contoh: faktur, kwitansi, atau PO.')
                                ->columnSpanFull(),
                        ])->columns(2),
                    ]),

                Tabs\Tab::make('Foto')
                    ->icon('heroicon-o-photo')
                    ->schema([
                        Section::make()->schema([
                            FileUpload::make('foto')
                                ->label('Foto Aset')
                                ->image()
                                ->disk('public')
                                ->directory('foto-aset')
                                ->imageEditor()
                                ->imageResizeMode('contain')
                                ->imageResizeTargetWidth('1200')
                                ->imageResizeTargetHeight('1200')
                                ->imageResizeUpscale(false)
                                ->openable()
                                ->downloadable()
                                ->maxSize(2048)
                                ->helperText('Format gambar (JPG/PNG/WebP), maksimal 2 MB. Foto beresolusi besar otomatis diperkecil agar tetap ringan.')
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
                Tables\Columns\TextColumn::make('index')
                    ->label('No.')
                    ->rowIndex()
                    ->toggleable(),
                Tables\Columns\ImageColumn::make('foto')
                    ->label('')->disk('public')->circular()
                    ->defaultImageUrl('data:image/svg+xml;utf8,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 80 80"><rect width="80" height="80" rx="16" fill="#2563eb"/><text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="sans-serif" font-size="24" font-weight="600">AST</text></svg>')),
                Tables\Columns\TextColumn::make('kode_aset')
                    ->label('Kode Aset')->badge()->color('primary')
                    ->searchable()->sortable()->copyable()->toggleable(),
                Tables\Columns\TextColumn::make('nama_aset')
                    ->label('Nama Aset')->searchable()->sortable()
                    ->description(fn (Asset $r) => trim("{$r->merk} {$r->model}"))->toggleable(),
                Tables\Columns\TextColumn::make('kategori.nama_kategori')
                    ->label('Kategori')->badge()->color('gray')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('lokasi.nama_lokasi')
                    ->label('Lokasi')->searchable()->icon('heroicon-m-map-pin')->toggleable(),
                Tables\Columns\TextColumn::make('satker.kode_satker')
                    ->label('Satker')
                    ->badge()
                    ->color('info')
                    ->tooltip(fn (Asset $record): ?string => $record->satker?->nama_satker)
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Baik' => 'success',
                        'Rusak' => 'danger',
                        'Hilang' => 'warning',
                        'Diperbaiki' => 'info',
                        default => 'gray',
                    })->toggleable(),
                Tables\Columns\TextColumn::make('status_penggunaan')
                    ->label('Penggunaan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Sedang Digunakan' => 'warning',
                        'Tersedia' => 'success',
                        default => 'gray',
                    })
                    ->description(fn (Asset $record): ?string => $record->keterangan_penggunaan)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('harga_beli')
                    ->label('Harga Beli')->money('IDR')->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('nilai_buku_saat_ini')
                    ->label('Nilai Buku')
                    ->money('IDR')
                    ->description(function (Asset $record): string {
                        $tarif = rtrim(rtrim(number_format($record->persen_depresiasi_tahunan_efektif, 2, ',', '.'), '0'), ',');
                        $mode = $record->is_depresiasi_manual ? ' · Manual' : '';

                        return "Sisa {$record->persentase_nilai_buku}% · {$tarif}%/thn{$mode}";
                    })
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status_depresiasi')
                    ->label('Penyusutan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Aktif Menyusut' => 'warning',
                        'Habis Masa Ekonomis' => 'gray',
                        'Belum Menyusut' => 'info',
                        default => 'gray',
                    })
                    ->toggleable(),
                Tables\Columns\TextColumn::make('tanggal_beli')
                    ->label('Tgl Beli')->date('d/m/Y')->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('maintenance_logs_count')
                    ->label('Maintenance')->counts('maintenanceLogs')
                    ->badge()->color('warning')->icon('heroicon-m-wrench-screwdriver')->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('Status')
                    ->options(['Baik' => 'Baik', 'Rusak' => 'Rusak', 'Hilang' => 'Hilang', 'Diperbaiki' => 'Diperbaiki', 'Dihapuskan' => 'Dihapuskan']),
                Tables\Filters\SelectFilter::make('status_penggunaan')
                    ->label('Status Penggunaan')
                    ->options([
                        'Tersedia' => 'Tersedia',
                        'Sedang Digunakan' => 'Sedang Digunakan',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (($data['value'] ?? null) === 'Sedang Digunakan') {
                            $query->whereHas('peminjamanAktif');
                        } elseif (($data['value'] ?? null) === 'Tersedia') {
                            $query->whereDoesntHave('peminjamanAktif');
                        }
                    }),
                Tables\Filters\SelectFilter::make('status_depresiasi')
                    ->label('Status Depresiasi')
                    ->options([
                        'Aktif Menyusut' => 'Aktif Menyusut',
                        'Habis Masa Ekonomis' => 'Habis Masa Ekonomis',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (($data['value'] ?? null) === 'Aktif Menyusut') {
                            $query->aktifMenyusut();
                        } elseif (($data['value'] ?? null) === 'Habis Masa Ekonomis') {
                            $query->habisMasaEkonomis();
                        }
                    }),
                Tables\Filters\SelectFilter::make('kategori_id')->label('Kategori')
                    ->relationship('kategori', 'nama_kategori'),
                Tables\Filters\SelectFilter::make('lokasi_id')->label('Lokasi')
                    ->relationship('lokasi', 'nama_lokasi'),
                Tables\Filters\SelectFilter::make('satker_id')->label('Satker / Unit')
                    ->relationship('satker', 'nama_satker'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                TableAction::make('ubah_status')
                    ->label('Ubah Status')
                    ->icon('heroicon-o-arrow-path')->color('warning')
                    ->visible(fn (Asset $record): bool => (bool) Auth::user()?->hasUnitPermission('aset.update', $record->satker_id))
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
                TableAction::make('pinjam')
                    ->label('Pinjam')
                    ->icon('heroicon-o-hand-raised')
                    ->color('info')
                    ->visible(fn (Asset $record): bool => $record->status_penggunaan === 'Tersedia'
                        && $record->status === 'Baik'
                        && (bool) Auth::user()?->hasUnitPermission('peminjaman.create', $record->satker_id))
                    ->form([
                        Select::make('peminjam_id')
                            ->label('Peminjam (Pengguna Sistem)')
                            ->relationship('pengguna', 'name')
                            ->searchable()
                            ->preload()
                            ->helperText('Pilih pengguna yang terdaftar atau kosongkan jika pihak luar'),
                        TextInput::make('nama_peminjam')
                            ->label('Nama Peminjam Manual')
                            ->maxLength(100)
                            ->helperText('Isi jika peminjam bukan pengguna sistem / tamu'),
                        DatePicker::make('tanggal_mulai')
                            ->label('Tanggal Mulai')
                            ->default(now())
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        DatePicker::make('tanggal_selesai')
                            ->label('Tanggal Selesai (Estimasi)')
                            ->default(now()->addDays(3))
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        Textarea::make('keperluan')
                            ->label('Keperluan Penggunaan')
                            ->rows(2)
                            ->required(),
                        Textarea::make('catatan')
                            ->label('Catatan Tambahan')
                            ->rows(2),
                    ])
                    ->action(function (Asset $record, array $data) {
                        if ($record->peminjamanAktif()->exists()) {
                            Notification::make()
                                ->title('Aset sedang digunakan')
                                ->danger()
                                ->send();

                            return;
                        }

                        if (empty($data['peminjam_id']) && empty($data['nama_peminjam'])) {
                            Notification::make()
                                ->title('Peminjam harus ditentukan')
                                ->body('Pilih pengguna sistem atau isi nama peminjam manual.')
                                ->danger()
                                ->send();

                            return;
                        }

                        PeminjamanAset::create([
                            'asset_id' => $record->id,
                            'peminjam_id' => $data['peminjam_id'] ?? null,
                            'nama_peminjam' => $data['nama_peminjam'] ?? null,
                            'tanggal_mulai' => $data['tanggal_mulai'],
                            'tanggal_selesai' => $data['tanggal_selesai'],
                            'status' => 'Sedang Digunakan',
                            'keperluan' => $data['keperluan'] ?? null,
                            'catatan' => $data['catatan'] ?? null,
                            'created_by' => Auth::id(),
                        ]);

                        Notification::make()
                            ->title('Aset berhasil dipinjamkan')
                            ->success()
                            ->send();
                    }),
                TableAction::make('kembalikan')
                    ->label('Kembalikan')
                    ->icon('heroicon-o-arrow-left-on-rectangle')
                    ->color('success')
                    ->visible(fn (Asset $record): bool => $record->status_penggunaan === 'Sedang Digunakan'
                        && (bool) Auth::user()?->hasUnitPermission('peminjaman.update', $record->satker_id))
                    ->form([
                        DatePicker::make('tanggal_kembali')
                            ->label('Tanggal Pengembalian')
                            ->default(now())
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        Textarea::make('catatan_pengembalian')
                            ->label('Catatan Pengembalian / Kondisi')
                            ->rows(2),
                    ])
                    ->action(function (Asset $record, array $data) {
                        $peminjaman = $record->peminjamanAktif;
                        if (! $peminjaman) {
                            Notification::make()
                                ->title('Tidak ada peminjaman aktif')
                                ->warning()
                                ->send();

                            return;
                        }

                        $peminjaman->kembalikan(
                            catatan: $data['catatan_pengembalian'] ?? null,
                            tanggalKembali: $data['tanggal_kembali']
                        );

                        Notification::make()
                            ->title('Aset berhasil dikembalikan')
                            ->success()
                            ->send();
                    }),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('export_terpilih_pdf')
                        ->label('Export Terpilih (PDF)')
                        ->icon('heroicon-o-document-text')
                        ->color('danger')
                        ->visible(fn (): bool => (bool) Auth::user()?->hasUnitPermission('aset.export'))
                        ->action(function (Collection $records, AssetExportService $service) {
                            return $service->exportPdf($records, [
                                'kategori' => 'Aset Terpilih ('.count($records).' item)',
                                'lokasi' => 'Aset Terpilih',
                                'status' => 'Aset Terpilih',
                                'periode' => '-',
                            ], download: true);
                        }),
                    BulkAction::make('export_terpilih_excel')
                        ->label('Export Terpilih (Excel)')
                        ->icon('heroicon-o-table-cells')
                        ->color('success')
                        ->visible(fn (): bool => (bool) Auth::user()?->hasUnitPermission('aset.export'))
                        ->action(function (Collection $records, AssetExportService $service) {
                            return $service->exportExcel($records, [
                                'kategori' => 'Aset Terpilih ('.count($records).' item)',
                                'lokasi' => 'Aset Terpilih',
                                'status' => 'Aset Terpilih',
                                'periode' => '-',
                            ]);
                        }),
                ]),
            ]);
    }

    public static function getRelationManagers(): array
    {
        return [
            RelationManagers\PeminjamanAsetRelationManager::class,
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

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['peminjamanAktif.peminjam']);
        $user = Auth::user();

        if ($user instanceof User) {
            $accessibleSatkerIds = $user->accessibleSatkerIds('aset.view');
            if ($accessibleSatkerIds !== null) {
                $query->where(function (Builder $q) use ($accessibleSatkerIds): void {
                    $q->whereIn('satker_id', $accessibleSatkerIds)
                        ->orWhereNull('satker_id');
                });
            }
        }

        return $query;
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'primary';
    }
}
