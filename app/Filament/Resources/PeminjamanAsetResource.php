<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PeminjamanAsetResource\Pages;
use App\Models\PeminjamanAset;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PeminjamanAsetResource extends Resource
{
    protected static ?string $model = PeminjamanAset::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'Peminjaman Aset';

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen Aset';

    protected static ?string $modelLabel = 'Peminjaman Aset';

    protected static ?string $pluralModelLabel = 'Data Peminjaman Aset';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Aset')->schema([
                Select::make('asset_id')
                    ->label('Aset')
                    ->relationship(
                        'asset',
                        'nama_aset',
                        modifyQueryUsing: function (Builder $query): Builder {
                            $user = Auth::user();
                            if ($user instanceof User) {
                                $allowed = $user->accessibleSatkerIds('peminjaman.create')
                                    ?? $user->accessibleSatkerIds('peminjaman.update');
                                if ($allowed !== null) {
                                    $query->where(function (Builder $q) use ($allowed): void {
                                        $q->whereIn('satker_id', $allowed)->orWhereNull('satker_id');
                                    });
                                }
                            }

                            return $query->orderBy('kode_aset');
                        }
                    )
                    ->searchable()
                    ->preload()
                    ->required()
                    ->getOptionLabelFromRecordUsing(fn ($record) => "[{$record->kode_aset}] {$record->nama_aset}"),
            ])->columnSpanFull(),
            Section::make('Informasi Peminjam & Periode')->schema([
                Select::make('peminjam_id')
                    ->label('Peminjam (Pengguna Sistem)')
                    ->relationship('peminjam', 'name')
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->helperText('Pilih pengguna internal jika ada'),
                TextInput::make('nama_peminjam')
                    ->label('Nama Peminjam Manual')
                    ->maxLength(100)
                    ->helperText('Isi jika pihak luar / tamu'),
                DatePicker::make('tanggal_mulai')
                    ->label('Tanggal Mulai')
                    ->required()
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->default(now()),
                DatePicker::make('tanggal_selesai')
                    ->label('Tanggal Selesai (Target)')
                    ->required()
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->default(now()->addDays(3))
                    ->afterOrEqual('tanggal_mulai'),
                DatePicker::make('tanggal_kembali')
                    ->label('Tanggal Kembali (Aktual)')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->afterOrEqual('tanggal_mulai'),
                Select::make('status')
                    ->label('Status Penggunaan')
                    ->options([
                        'Sedang Digunakan' => 'Sedang Digunakan',
                        'Sudah Dikembalikan' => 'Sudah Dikembalikan',
                    ])
                    ->default('Sedang Digunakan')
                    ->required()
                    ->native(false),
            ])->columns(2)->columnSpanFull(),
            Section::make('Keterangan')->schema([
                Textarea::make('keperluan')
                    ->label('Keperluan Penggunaan')
                    ->rows(3),
                Textarea::make('catatan')
                    ->label('Catatan Tambahan')
                    ->rows(3),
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
                    ->label('Kode Aset')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('asset.nama_aset')
                    ->label('Nama Aset')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nama_peminjam_tampil')
                    ->label('Peminjam')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where('nama_peminjam', 'like', "%{$search}%")
                            ->orWhereHas('peminjam', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                    }),
                Tables\Columns\TextColumn::make('tanggal_mulai')
                    ->label('Tgl Mulai')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tanggal_selesai')
                    ->label('Tgl Selesai')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tanggal_kembali')
                    ->label('Tgl Kembali')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Sedang Digunakan' => 'warning',
                        'Sudah Dikembalikan' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('keperluan')
                    ->label('Keperluan')
                    ->limit(35)
                    ->placeholder('—'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'Sedang Digunakan' => 'Sedang Digunakan',
                        'Sudah Dikembalikan' => 'Sudah Dikembalikan',
                    ]),
            ])
            ->actions([
                Action::make('kembalikan')
                    ->label('Kembalikan')
                    ->icon('heroicon-o-arrow-left-on-rectangle')
                    ->color('success')
                    ->visible(fn (PeminjamanAset $record): bool => $record->status === 'Sedang Digunakan')
                    ->form([
                        DatePicker::make('tanggal_kembali')
                            ->label('Tanggal Pengembalian')
                            ->default(now())
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        Textarea::make('catatan_pengembalian')
                            ->label('Catatan Pengembalian')
                            ->rows(2),
                    ])
                    ->action(function (PeminjamanAset $record, array $data) {
                        $record->kembalikan(
                            catatan: $data['catatan_pengembalian'] ?? null,
                            tanggalKembali: $data['tanggal_kembali']
                        );
                        Notification::make()
                            ->title('Aset berhasil dikembalikan')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPeminjamanAsets::route('/'),
            'create' => Pages\CreatePeminjamanAset::route('/create'),
            'edit' => Pages\EditPeminjamanAset::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user instanceof User) {
            $accessibleSatkerIds = $user->accessibleSatkerIds('peminjaman.view');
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
        $count = static::getEloquentQuery()->where('status', 'Sedang Digunakan')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }
}
