<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\KategoriAset;
use App\Models\LokasiAset;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class AssetExportService
{
    /**
     * Membangun query aset berdasarkan filter yang diberikan.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Asset>
     */
    public function buildQuery(array $filters = [], ?User $user = null): Builder
    {
        $query = Asset::query()
            ->with(['kategori', 'lokasi', 'satker', 'pengguna'])
            ->withCount('maintenanceLogs');

        $actingUser = $user ?? Auth::user();
        if ($actingUser instanceof User) {
            $accessibleSatkerIds = $actingUser->accessibleSatkerIds('aset.export');
            if ($accessibleSatkerIds !== null) {
                $query->where(function (Builder $q) use ($accessibleSatkerIds): void {
                    $q->whereIn('satker_id', $accessibleSatkerIds)
                        ->orWhereNull('satker_id');
                });
            }
        }

        if (! empty($filters['satker_id'])) {
            $query->where('satker_id', $filters['satker_id']);
        }

        if (! empty($filters['asset_ids'])) {
            $query->whereIn('id', (array) $filters['asset_ids']);
        }

        if (! empty($filters['kategori_id'])) {
            $query->where('kategori_id', $filters['kategori_id']);
        }

        if (! empty($filters['lokasi_id'])) {
            $query->where('lokasi_id', $filters['lokasi_id']);
        }

        if (! empty($filters['status']) && $filters['status'] !== 'Semua') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['tanggal_dari'])) {
            $query->whereDate('tanggal_beli', '>=', $filters['tanggal_dari']);
        }

        if (! empty($filters['tanggal_sampai'])) {
            $query->whereDate('tanggal_beli', '<=', $filters['tanggal_sampai']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('kode_aset', 'like', "%{$search}%")
                    ->orWhere('nama_aset', 'like', "%{$search}%")
                    ->orWhere('merk', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('nomor_seri', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('kode_aset', 'asc');
    }

    /**
     * Mendapatkan label deskriptif dari filter yang aktif.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, string>
     */
    public function getFilterLabels(array $filters = []): array
    {
        $kategoriLabel = 'Semua Kategori';
        if (! empty($filters['kategori_id'])) {
            $kategori = KategoriAset::find($filters['kategori_id']);
            if ($kategori) {
                $kategoriLabel = $kategori->nama_kategori;
            }
        }

        $lokasiLabel = 'Semua Lokasi';
        if (! empty($filters['lokasi_id'])) {
            $lokasi = LokasiAset::find($filters['lokasi_id']);
            if ($lokasi) {
                $lokasiLabel = $lokasi->nama_lokasi;
            }
        }

        $statusLabel = (! empty($filters['status']) && $filters['status'] !== 'Semua')
            ? $filters['status']
            : 'Semua Status';

        $periodeLabel = 'Semua Periode';
        if (! empty($filters['tanggal_dari']) && ! empty($filters['tanggal_sampai'])) {
            $dari = Carbon::parse($filters['tanggal_dari'])->translatedFormat('d M Y');
            $sampai = Carbon::parse($filters['tanggal_sampai'])->translatedFormat('d M Y');
            $periodeLabel = "{$dari} s/d {$sampai}";
        } elseif (! empty($filters['tanggal_dari'])) {
            $dari = Carbon::parse($filters['tanggal_dari'])->translatedFormat('d M Y');
            $periodeLabel = "Sejak {$dari}";
        } elseif (! empty($filters['tanggal_sampai'])) {
            $sampai = Carbon::parse($filters['tanggal_sampai'])->translatedFormat('d M Y');
            $periodeLabel = "Hingga {$sampai}";
        }

        return [
            'kategori' => $kategoriLabel,
            'lokasi' => $lokasiLabel,
            'status' => $statusLabel,
            'periode' => $periodeLabel,
        ];
    }

    /**
     * Export data aset ke format Excel (.xlsx) menggunakan OpenSpout.
     *
     * @param  Builder<Asset>|Collection<int, Asset>|array<int, Asset>  $records
     * @param  array<string, string>  $filterLabels
     */
    public function exportExcel(Builder|Collection|array $records, array $filterLabels = []): BinaryFileResponse
    {
        /** @var Collection<int, Asset> $assets */
        $assets = $records instanceof Builder ? $records->get() : collect($records);

        $tempPath = tempnam(sys_get_temp_dir(), 'aset_export_').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($tempPath);

        $titleStyle = (new Style)
            ->setFontBold()
            ->setFontSize(14)
            ->setFontColor(Color::DARK_BLUE);

        $subTitleStyle = (new Style)
            ->setFontSize(10)
            ->setFontColor(Color::rgb(71, 85, 105));

        $headerStyle = (new Style)
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('1E3A8A');

        $totalStyle = (new Style)
            ->setFontBold()
            ->setFontSize(10)
            ->setBackgroundColor('F1F5F9');

        $writer->addRow(Row::fromValues(['SISTEM MANAJEMEN ASET - LAPORAN DATA ASET'], $titleStyle));
        $writer->addRow(Row::fromValues([
            'Tanggal Cetak: '.now()->translatedFormat('d F Y H:i').' WIB | Dicetak Oleh: '.(Auth::user()?->name ?? 'Admin'),
        ], $subTitleStyle));

        if (! empty($filterLabels)) {
            $filterText = sprintf(
                'Filter: Kategori: %s | Lokasi: %s | Status: %s | Periode: %s',
                $filterLabels['kategori'] ?? 'Semua',
                $filterLabels['lokasi'] ?? 'Semua',
                $filterLabels['status'] ?? 'Semua',
                $filterLabels['periode'] ?? 'Semua'
            );
            $writer->addRow(Row::fromValues([$filterText], $subTitleStyle));
        }

        $writer->addRow(Row::fromValues([]));

        $headers = [
            'No.',
            'Kode Aset',
            'Nama Aset',
            'Kategori',
            'Lokasi',
            'Status',
            'Merk / Model',
            'No. Seri',
            'Tanggal Beli',
            'Harga Beli (Rp)',
            'Nilai Sisa (Rp)',
            'Umur (Thn)',
            'Supplier',
            'Pengguna / PIC',
            'Maintenance',
        ];
        $writer->addRow(Row::fromValues($headers, $headerStyle));

        $totalHargaBeli = 0;
        $totalNilaiSisa = 0;

        foreach ($assets as $index => $asset) {
            $hargaBeli = (float) $asset->harga_beli;
            $nilaiSisa = (float) $asset->nilai_sisa;
            $totalHargaBeli += $hargaBeli;
            $totalNilaiSisa += $nilaiSisa;

            $merkModel = trim(($asset->merk ?? '').' '.($asset->model ?? ''));

            $writer->addRow(Row::fromValues([
                $index + 1,
                $asset->kode_aset,
                $asset->nama_aset,
                $asset->kategori?->nama_kategori ?? '-',
                $asset->lokasi?->nama_lokasi ?? '-',
                $asset->status,
                $merkModel ?: '-',
                $asset->nomor_seri ?? '-',
                $asset->tanggal_beli ? $asset->tanggal_beli->format('d/m/Y') : '-',
                $hargaBeli,
                $nilaiSisa,
                $asset->umur_ekonomis ?? 0,
                $asset->supplier ?? '-',
                $asset->pengguna?->name ?? '-',
                $asset->maintenance_logs_count ?? 0,
            ]));
        }

        $writer->addRow(Row::fromValues([
            'TOTAL',
            count($assets).' Aset',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            $totalHargaBeli,
            $totalNilaiSisa,
            '',
            '',
            '',
            '',
        ], $totalStyle));

        $writer->close();

        $filename = 'Laporan-Aset-'.now()->format('Ymd-His').'.xlsx';

        return response()->download(
            $tempPath,
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]
        )->deleteFileAfterSend(true);
    }

    /**
     * Export data aset ke format PDF menggunakan DomPDF.
     *
     * @param  Builder<Asset>|Collection<int, Asset>|array<int, Asset>  $records
     * @param  array<string, string>  $filterLabels
     */
    public function exportPdf(Builder|Collection|array $records, array $filterLabels = [], bool $download = true): Response
    {
        /** @var Collection<int, Asset> $assets */
        $assets = $records instanceof Builder ? $records->get() : collect($records);

        $totalHargaBeli = $assets->sum('harga_beli');
        $totalNilaiSisa = $assets->sum('nilai_sisa');

        $statusCounts = [
            'Baik' => $assets->where('status', 'Baik')->count(),
            'Rusak' => $assets->where('status', 'Rusak')->count(),
            'Diperbaiki' => $assets->where('status', 'Diperbaiki')->count(),
            'Hilang' => $assets->where('status', 'Hilang')->count(),
            'Dihapuskan' => $assets->where('status', 'Dihapuskan')->count(),
        ];

        $data = [
            'assets' => $assets,
            'filterLabels' => $filterLabels,
            'totalAset' => $assets->count(),
            'totalHargaBeli' => $totalHargaBeli,
            'totalNilaiSisa' => $totalNilaiSisa,
            'statusCounts' => $statusCounts,
            'printedBy' => Auth::user()?->name ?? 'Administrator',
            'printedAt' => now()->translatedFormat('d F Y H:i').' WIB',
            'logoDataUri' => $this->getUnsadaLogoDataUri(),
        ];

        $pdf = Pdf::loadView('reports.asset-report-pdf', $data)
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'defaultFont' => 'sans-serif',
            ]);

        $filename = 'Laporan-Aset-'.now()->format('Ymd-His').'.pdf';

        if ($download) {
            return response()->streamDownload(
                function () use ($pdf): void {
                    echo $pdf->output();
                },
                $filename,
                [
                    'Content-Type' => 'application/pdf',
                ]
            );
        }

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /**
     * Membaca logo resmi UNSADA dari penyimpanan lokal sebagai Base64 Data URI
     * agar proses render PDF berjalan 100% offline tanpa koneksi internet.
     */
    public function getUnsadaLogoDataUri(): ?string
    {
        $logoPath = public_path('images/logo-unsada.png');

        if (! is_file($logoPath)) {
            return null;
        }

        $contents = file_get_contents($logoPath);

        if ($contents === false) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($contents);
    }
}
