<?php

namespace App\Filament\Resources\AssetResource\Pages;

use App\Filament\Resources\AssetResource;
use App\Models\KategoriAset;
use App\Models\LokasiAset;
use App\Services\AssetExportService;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAssets extends ListRecords
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Tambah Aset'),
            Actions\Action::make('export_laporan')
                ->label('Export Laporan')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn (): bool => (bool) auth()->user()?->hasUnitPermission('aset.export'))
                ->modalHeading('Export Laporan Aset')
                ->modalDescription('Pilih format dokumen dan filter data aset yang ingin diexport.')
                ->modalSubmitActionLabel('Download Laporan')
                ->form([
                    Forms\Components\Radio::make('format')
                        ->label('Format Dokumen')
                        ->options([
                            'pdf' => 'Dokumen PDF (.pdf)',
                            'excel' => 'Spreadsheet Excel (.xlsx)',
                        ])
                        ->default('pdf')
                        ->inline()
                        ->required(),
                    Forms\Components\Select::make('kategori_id')
                        ->label('Kategori Aset')
                        ->options(fn () => KategoriAset::query()->pluck('nama_kategori', 'id'))
                        ->searchable()
                        ->placeholder('Semua Kategori'),
                    Forms\Components\Select::make('lokasi_id')
                        ->label('Lokasi Aset')
                        ->options(fn () => LokasiAset::query()->pluck('nama_lokasi', 'id'))
                        ->searchable()
                        ->placeholder('Semua Lokasi'),
                    Forms\Components\Select::make('status')
                        ->label('Status Aset')
                        ->options([
                            'Semua' => 'Semua Status',
                            'Baik' => 'Baik',
                            'Rusak' => 'Rusak',
                            'Hilang' => 'Hilang',
                            'Diperbaiki' => 'Diperbaiki',
                            'Dihapuskan' => 'Dihapuskan',
                        ])
                        ->default('Semua'),
                    Grid::make(2)->schema([
                        Forms\Components\DatePicker::make('tanggal_dari')
                            ->label('Tgl Pembelian Dari')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        Forms\Components\DatePicker::make('tanggal_sampai')
                            ->label('Tgl Pembelian Sampai')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                    ]),
                ])
                ->action(function (array $data, AssetExportService $service) {
                    $filters = [
                        'kategori_id' => $data['kategori_id'] ?? null,
                        'lokasi_id' => $data['lokasi_id'] ?? null,
                        'status' => $data['status'] ?? null,
                        'tanggal_dari' => $data['tanggal_dari'] ?? null,
                        'tanggal_sampai' => $data['tanggal_sampai'] ?? null,
                    ];

                    $filterLabels = $service->getFilterLabels($filters);
                    $query = $service->buildQuery($filters);

                    if ($data['format'] === 'excel') {
                        return $service->exportExcel($query, $filterLabels);
                    }

                    return $service->exportPdf($query, $filterLabels, download: true);
                }),
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua')
                ->icon('heroicon-m-squares-2x2'),
            'aktif_menyusut' => Tab::make('Aktif Menyusut')
                ->icon('heroicon-m-arrow-trending-down')
                ->modifyQueryUsing(fn (Builder $query) => $query->aktifMenyusut()),
            'habis_ekonomis' => Tab::make('Habis Umur Ekonomis')
                ->icon('heroicon-m-archive-box')
                ->modifyQueryUsing(fn (Builder $query) => $query->habisMasaEkonomis()),
            'baik' => Tab::make('Baik')
                ->icon('heroicon-m-check-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Baik')),
            'rusak' => Tab::make('Rusak')
                ->icon('heroicon-m-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Rusak')),
            'diperbaiki' => Tab::make('Diperbaiki')
                ->icon('heroicon-m-wrench-screwdriver')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Diperbaiki')),
            'hilang' => Tab::make('Hilang')
                ->icon('heroicon-m-question-mark-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Hilang')),
        ];
    }
}
