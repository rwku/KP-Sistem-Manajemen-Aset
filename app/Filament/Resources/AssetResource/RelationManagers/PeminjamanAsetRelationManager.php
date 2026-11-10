<?php

namespace App\Filament\Resources\AssetResource\RelationManagers;

use App\Models\PeminjamanAset;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PeminjamanAsetRelationManager extends RelationManager
{
    protected static string $relationship = 'peminjaman';

    protected static ?string $title = 'Riwayat Peminjaman & Penggunaan';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Peminjaman')->schema([
                Select::make('peminjam_id')
                    ->label('Peminjam (Pengguna Sistem)')
                    ->relationship('peminjam', 'name')
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->helperText('Pilih pengguna yang terdaftar atau kosongkan jika peminjam pihak luar'),
                TextInput::make('nama_peminjam')
                    ->label('Nama Peminjam Manual')
                    ->maxLength(100)
                    ->helperText('Isi jika peminjam pihak luar / tamu'),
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
                    ->default(now()->addDays(3)),
                DatePicker::make('tanggal_kembali')
                    ->label('Tanggal Kembali (Aktual)')
                    ->native(false)
                    ->displayFormat('d/m/Y'),
                Select::make('status')
                    ->label('Status Penggunaan')
                    ->options([
                        'Sedang Digunakan' => 'Sedang Digunakan',
                        'Sudah Dikembalikan' => 'Sudah Dikembalikan',
                    ])
                    ->default('Sedang Digunakan')
                    ->required()
                    ->native(false),
            ])->columns(2),
            Section::make('Keterangan Tambahan')->schema([
                Textarea::make('keperluan')
                    ->label('Keperluan Penggunaan')
                    ->rows(2)
                    ->columnSpanFull(),
                Textarea::make('catatan')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama_peminjam')
            ->columns([
                Tables\Columns\TextColumn::make('index')
                    ->label('No.')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('nama_peminjam_tampil')
                    ->label('Peminjam / Pengguna')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where('nama_peminjam', 'like', "%{$search}%")
                            ->orWhereHas('peminjam', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                    }),
                Tables\Columns\TextColumn::make('tanggal_mulai')
                    ->label('Tgl Mulai')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tanggal_selesai')
                    ->label('Tgl Selesai (Target)')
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
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Peminjaman')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['created_by'] = Auth::id();

                        return $data;
                    }),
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
}
