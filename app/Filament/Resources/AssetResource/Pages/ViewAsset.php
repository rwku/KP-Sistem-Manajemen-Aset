<?php

namespace App\Filament\Resources\AssetResource\Pages;

use App\Filament\Resources\AssetResource;
use Filament\Actions;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

class ViewAsset extends ViewRecord
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\EditAction::make()];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Aset')->schema([
                ImageEntry::make('foto')->hiddenLabel()
                    ->disk('public')
                    ->imageHeight(200)
                    ->extraImgAttributes([
                        'class' => 'rounded-xl object-cover shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 w-full',
                        'style' => 'width: 100%; max-width: 260px; height: 200px; object-fit: cover;',
                    ])
                    ->defaultImageUrl(fn ($record) => 'https://ui-avatars.com/api/?name='.urlencode($record->nama_aset ?? 'Aset').'&background=3b82f6&color=fff')
                    ->columnSpan(['default' => 1, 'md' => 1]),
                Group::make([
                    TextEntry::make('kode_aset')->label('Kode Aset')
                        ->badge()->color('primary'),
                    TextEntry::make('nama_aset')->label('Nama Aset')
                        ->size(TextSize::Large)->weight(FontWeight::Bold),
                    TextEntry::make('status')->label('Status')->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'Baik' => 'success','Rusak' => 'danger',
                            'Hilang' => 'warning','Diperbaiki' => 'info', default => 'gray',
                        }),
                    TextEntry::make('merk')->label('Merk / Model')
                        ->formatStateUsing(fn ($record) => trim("{$record->merk} {$record->model}") ?: null)
                        ->placeholder('—'),
                ])->columnSpan(['default' => 1, 'md' => 2]),
            ])->columns(['default' => 1, 'md' => 3])->columnSpanFull(),

            Section::make('Lokasi & Kategori')->schema([
                TextEntry::make('kategori.nama_kategori')->label('Kategori')->badge()->color('gray'),
                TextEntry::make('lokasi.nama_lokasi')->label('Lokasi')->icon('heroicon-m-map-pin'),
                TextEntry::make('pengguna.name')->label('Pengguna / PIC')->placeholder('—'),
                TextEntry::make('nomor_seri')->label('Nomor Seri')->placeholder('—'),
            ])->columns(2),

            Section::make('Data Pembelian & Nilai')->schema([
                TextEntry::make('tanggal_beli')->label('Tanggal Beli')->date('d/m/Y'),
                TextEntry::make('supplier')->label('Supplier')->placeholder('—'),
                TextEntry::make('harga_beli')->label('Harga Beli')->money('IDR'),
                TextEntry::make('nilai_sisa')->label('Nilai Sisa')->money('IDR'),
                TextEntry::make('umur_ekonomis')->label('Umur Ekonomis')->suffix(' Tahun'),
                TextEntry::make('umur_aset')->label('Umur Aset Saat Ini')->suffix(' Tahun'),
            ])->columns(3),

            Section::make('Kalkulasi Depresiasi & Nilai Buku')->schema([
                TextEntry::make('beban_depresiasi_tahunan')
                    ->label('Beban Penyusutan / Tahun')
                    ->money('IDR'),
                TextEntry::make('beban_depresiasi_bulanan')
                    ->label('Beban Penyusutan / Bulan')
                    ->money('IDR'),
                TextEntry::make('akumulasi_depresiasi')
                    ->label('Akumulasi Depresiasi')
                    ->money('IDR'),
                TextEntry::make('nilai_buku_saat_ini')
                    ->label('Nilai Buku Saat Ini')
                    ->money('IDR')
                    ->weight(FontWeight::Bold)
                    ->color('primary'),
                TextEntry::make('persentase_nilai_buku')
                    ->label('Sisa Nilai Buku')
                    ->suffix('%'),
                TextEntry::make('status_depresiasi')
                    ->label('Status Depresiasi')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Aktif Menyusut' => 'warning',
                        'Habis Masa Ekonomis' => 'gray',
                        'Belum Menyusut' => 'info',
                        default => 'gray',
                    }),
            ])->columns(3),

            Section::make('Jadwal Penyusutan Tahunan')->schema([
                ViewEntry::make('jadwal_depresiasi')
                    ->hiddenLabel()
                    ->view('filament.resources.asset-resource.pages.components.jadwal-depresiasi')
                    ->columnSpanFull(),
            ])->columnSpanFull(),

            Section::make('Deskripsi')->schema([
                TextEntry::make('deskripsi')->label('')->placeholder('Tidak ada deskripsi.')->columnSpanFull(),
            ])->columnSpanFull(),
        ]);
    }
}
