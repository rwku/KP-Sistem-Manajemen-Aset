<?php

namespace App\Filament\Resources\AssetResource\Pages;

use App\Filament\Resources\AssetResource;
use Filament\Actions;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

class ViewAsset extends ViewRecord
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('sesuaikan_depresiasi')
                ->label('Sesuaikan Depresiasi')
                ->icon('heroicon-o-adjustments-horizontal')
                ->color('warning')
                ->modalHeading('Sesuaikan Perhitungan Depresiasi Aset')
                ->modalDescription('Ubah tarif penyusutan tahunan (%) atau sesuaikan persentase dan nominal per tahun jika kondisi di lapangan berbeda dengan hasil rumus otomatis.')
                ->modalWidth('5xl')
                ->modalSubmitActionLabel('Simpan Penyesuaian')
                ->visible(fn (): bool => (bool) auth()->user()?->hasUnitPermission('aset.adjust_depreciation', $this->record->satker_id))
                ->fillForm(function (): array {
                    $record = $this->record;
                    $jadwal = $record->jadwal_depresiasi;

                    $barisPenyesuaian = array_map(fn (array $baris): array => [
                        'tahun_ke' => $baris['tahun_ke'],
                        'tahun_kalender' => $baris['tahun_kalender'],
                        'persen_depresiasi' => $baris['persen_depresiasi'],
                        'beban_depresiasi' => $baris['beban_depresiasi'],
                        'keterangan' => $baris['keterangan'] ?? '',
                    ], $jadwal);

                    return [
                        'umur_ekonomis' => $record->umur_ekonomis,
                        'nilai_sisa' => $record->nilai_sisa,
                        'persen_depresiasi_tahunan' => $record->persen_depresiasi_tahunan,
                        'catatan_depresiasi' => $record->catatan_depresiasi,
                        'penyesuaian_depresiasi' => $barisPenyesuaian,
                    ];
                })
                ->form([
                    Grid::make(3)->schema([
                        TextInput::make('umur_ekonomis')
                            ->label('Umur Ekonomis')
                            ->numeric()
                            ->minValue(1)
                            ->suffix('Tahun')
                            ->required(),
                        TextInput::make('nilai_sisa')
                            ->label('Nilai Sisa / Residu')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->required(),
                        TextInput::make('persen_depresiasi_tahunan')
                            ->label('Tarif Penyusutan Tahunan (Opsional)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step(0.01)
                            ->suffix('% / thn')
                            ->placeholder('Otomatis (Garis Lurus)')
                            ->helperText('Kosongkan untuk mengikuti rumus Garis Lurus standar'),
                    ]),
                    Repeater::make('penyesuaian_depresiasi')
                        ->label('Penyesuaian Penyusutan Per Tahun (Kondisi Lapangan)')
                        ->helperText('Ubah persentase (%) atau nominal (Rp) pada tahun yang berbeda dari hitungan rumus. Keduanya otomatis saling menghitung.')
                        ->schema([
                            TextInput::make('tahun_ke')
                                ->label('Thn Ke-')
                                ->numeric()
                                ->required()
                                ->readOnly()
                                ->columnSpan(1),
                            TextInput::make('persen_depresiasi')
                                ->label('Penyusutan (%)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->step(0.01)
                                ->suffix('%')
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    $hargaBeli = (float) $this->record->harga_beli;
                                    if ($hargaBeli > 0 && is_numeric($state)) {
                                        $set('beban_depresiasi', round($hargaBeli * ((float) $state / 100), 2));
                                    }
                                })
                                ->columnSpan(2),
                            TextInput::make('beban_depresiasi')
                                ->label('Beban Penyusutan (Rp)')
                                ->numeric()
                                ->minValue(0)
                                ->prefix('Rp')
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    $hargaBeli = (float) $this->record->harga_beli;
                                    if ($hargaBeli > 0 && is_numeric($state)) {
                                        $set('persen_depresiasi', round(((float) $state / $hargaBeli) * 100, 2));
                                    }
                                })
                                ->columnSpan(3),
                            TextInput::make('keterangan')
                                ->label('Keterangan Lapangan')
                                ->placeholder('Contoh: Kondisi normal / rusak berat')
                                ->maxLength(150)
                                ->columnSpan(4),
                        ])
                        ->columns(10)
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false)
                        ->defaultItems(0),
                    Textarea::make('catatan_depresiasi')
                        ->label('Catatan Umum Penyesuaian Lapangan')
                        ->placeholder('Jelaskan alasan penyesuaian depresiasi (misal: hasil audit fisik UPT-IJK)...')
                        ->rows(2)
                        ->columnSpanFull(),
                ])
                ->action(function (array $data): void {
                    $rows = [];
                    foreach ($data['penyesuaian_depresiasi'] ?? [] as $row) {
                        $tahunKe = (int) ($row['tahun_ke'] ?? 0);
                        if ($tahunKe <= 0) {
                            continue;
                        }

                        $rows[] = [
                            'tahun_ke' => $tahunKe,
                            'persen_depresiasi' => is_numeric($row['persen_depresiasi'] ?? null) ? round((float) $row['persen_depresiasi'], 2) : null,
                            'beban_depresiasi' => is_numeric($row['beban_depresiasi'] ?? null) ? round((float) $row['beban_depresiasi'], 2) : null,
                            'keterangan' => filled($row['keterangan'] ?? null) ? trim((string) $row['keterangan']) : null,
                        ];
                    }

                    $this->record->update([
                        'umur_ekonomis' => (int) $data['umur_ekonomis'],
                        'nilai_sisa' => (float) $data['nilai_sisa'],
                        'persen_depresiasi_tahunan' => filled($data['persen_depresiasi_tahunan'] ?? null)
                            ? round((float) $data['persen_depresiasi_tahunan'], 2)
                            : null,
                        'penyesuaian_depresiasi' => ! empty($rows) ? $rows : null,
                        'catatan_depresiasi' => filled($data['catatan_depresiasi'] ?? null)
                            ? trim((string) $data['catatan_depresiasi'])
                            : null,
                    ]);

                    $this->record->refresh();

                    Notification::make()
                        ->title('Penyesuaian depresiasi berhasil disimpan')
                        ->success()
                        ->send();
                }),

            Actions\Action::make('reset_depresiasi')
                ->label('Reset Otomatis')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Reset ke Rumus Depresiasi Otomatis?')
                ->modalDescription('Semua penyesuaian manual persentase dan nominal per tahun akan dihapus dan dikembalikan ke perhitungan Garis Lurus standar.')
                ->visible(fn (): bool => (bool) $this->record->is_depresiasi_manual
                    && (bool) auth()->user()?->hasUnitPermission('aset.adjust_depreciation', $this->record->satker_id))
                ->action(function (): void {
                    $this->record->update([
                        'persen_depresiasi_tahunan' => null,
                        'penyesuaian_depresiasi' => null,
                        'catatan_depresiasi' => null,
                    ]);

                    $this->record->refresh();

                    Notification::make()
                        ->title('Depresiasi dikembalikan ke perhitungan otomatis')
                        ->success()
                        ->send();
                }),

            Actions\EditAction::make(),
        ];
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
                    ->defaultImageUrl(function ($record): string {
                        $words = preg_split('/\s+/', trim((string) ($record->nama_aset ?? 'Aset'))) ?: ['A'];
                        $initials = strtoupper(substr($words[0] ?? 'A', 0, 1).substr($words[1] ?? '', 0, 1));
                        $safeInitials = htmlspecialchars($initials !== '' ? $initials : 'AS', ENT_XML1);

                        return 'data:image/svg+xml;utf8,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="260" height="200" viewBox="0 0 260 200"><rect width="260" height="200" fill="#1e3a8a"/><text x="50%" y="52%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="sans-serif" font-size="56" font-weight="600">'.$safeInitials.'</text></svg>');
                    })
                    ->columnSpan(['default' => 1, 'md' => 1]),
                Group::make([
                    TextEntry::make('kode_aset')->label('Kode Aset')
                        ->badge()->color('primary'),
                    TextEntry::make('nama_aset')->label('Nama Aset')
                        ->size(TextSize::Large)->weight(FontWeight::Bold),
                    Grid::make(2)->schema([
                        TextEntry::make('status')->label('Kondisi Fisik')->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'Baik' => 'success',
                                'Rusak' => 'danger',
                                'Hilang' => 'warning',
                                'Diperbaiki' => 'info',
                                default => 'gray',
                            }),
                        TextEntry::make('status_penggunaan')->label('Status Penggunaan')->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'Sedang Digunakan' => 'warning',
                                'Tersedia' => 'success',
                                default => 'gray',
                            })
                            ->helperText(fn ($record) => $record->keterangan_penggunaan),
                    ]),
                    TextEntry::make('merk')->label('Merk / Model')
                        ->formatStateUsing(fn ($record) => trim("{$record->merk} {$record->model}") ?: null)
                        ->placeholder('—'),
                ])->columnSpan(['default' => 1, 'md' => 2]),
            ])->columns(['default' => 1, 'md' => 3])->columnSpanFull(),

            Section::make('Lokasi & Kategori')->schema([
                TextEntry::make('kategori.nama_kategori')->label('Kategori')->badge()->color('gray'),
                TextEntry::make('lokasi.nama_lokasi')->label('Lokasi')->icon('heroicon-m-map-pin'),
                TextEntry::make('satker.nama_satker')->label('Satker / Unit')->badge()->color('info')->placeholder('—'),
                TextEntry::make('pengguna.name')->label('Pengguna / PIC')->placeholder('—'),
                TextEntry::make('nomor_seri')->label('Nomor Seri')->placeholder('—'),
            ])->columns(3)->columnSpanFull(),

            Section::make('Data Pembelian & Nilai')->schema([
                TextEntry::make('tanggal_beli')->label('Tanggal Beli')->date('d/m/Y'),
                TextEntry::make('supplier')->label('Supplier')->placeholder('—'),
                TextEntry::make('harga_beli')->label('Harga Beli')->money('IDR'),
                TextEntry::make('nilai_sisa')->label('Nilai Sisa')->money('IDR'),
                TextEntry::make('umur_ekonomis')->label('Umur Ekonomis')->suffix(' Tahun'),
                TextEntry::make('umur_aset')->label('Umur Aset Saat Ini')->suffix(' Tahun'),
                ViewEntry::make('dokumen_pembelian')
                    ->hiddenLabel()
                    ->view('filament.resources.asset-resource.pages.components.dokumen-pembelian')
                    ->columnSpanFull(),
            ])->columns(3)->columnSpanFull(),

            Section::make('Kalkulasi Depresiasi & Nilai Buku')
                ->description('Ringkasan penyusutan nilai aset, persentase tarif tahunan, dan jadwal depresiasi yang dapat disesuaikan dengan kondisi aktual di lapangan.')
                ->icon('heroicon-o-chart-bar')
                ->schema([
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
