<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Data Aset</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 12mm 10mm 15mm 10mm;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.3;
        }

        /* Kop Laporan */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .kop-logo-cell {
            width: 66px;
            padding-right: 10px;
            text-align: left;
        }
        .kop-logo {
            width: 56px;
            height: 56px;
            display: block;
        }
        .kop-title {
            font-size: 13.5pt;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }
        .kop-subtitle {
            font-size: 9.5pt;
            font-weight: 600;
            color: #1d4ed8;
            margin: 2px 0 0 0;
            text-transform: uppercase;
        }
        .kop-meta {
            font-size: 8pt;
            color: #64748b;
            margin-top: 2px;
        }
        .kop-divider {
            border: none;
            border-top: 2px solid #0f172a;
            border-bottom: 0.5px solid #64748b;
            height: 2px;
            margin: 6px 0 10px 0;
        }

        /* Filter & KPI Box */
        .info-card {
            width: 100%;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            border-radius: 4px;
            margin-bottom: 10px;
            padding: 6px 10px;
            font-size: 8pt;
        }
        .info-card table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-card td {
            padding: 2px 4px;
            vertical-align: top;
        }
        .info-label {
            font-weight: 600;
            color: #475569;
            width: 14%;
        }
        .info-value {
            color: #0f172a;
            width: 36%;
        }

        /* Summary Badges */
        .kpi-container {
            width: 100%;
            margin-bottom: 10px;
            border-collapse: collapse;
        }
        .kpi-container td {
            padding: 4px;
            vertical-align: top;
        }
        .kpi-box {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #2563eb;
            border-radius: 4px;
            padding: 5px 8px;
        }
        .kpi-title {
            font-size: 7pt;
            font-weight: 600;
            text-transform: uppercase;
            color: #64748b;
        }
        .kpi-number {
            font-size: 10pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }

        /* Data Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.8pt;
            margin-bottom: 12px;
        }
        .data-table th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 7.2pt;
            letter-spacing: 0.3px;
            padding: 5px 4px;
            border: 1px solid #1e3a8a;
            text-align: left;
        }
        .data-table td {
            padding: 4.5px 4px;
            border: 0.5px solid #cbd5e1;
            vertical-align: top;
        }
        .data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-semibold { font-weight: 600; }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 1.5px 5px;
            border-radius: 3px;
            font-size: 6.8pt;
            font-weight: bold;
            text-align: center;
        }
        .badge-baik { background-color: #dcfce7; color: #15803d; border: 0.5px solid #86efac; }
        .badge-rusak { background-color: #fee2e2; color: #b91c1c; border: 0.5px solid #fca5a5; }
        .badge-diperbaiki { background-color: #e0f2fe; color: #0369a1; border: 0.5px solid #7dd3fc; }
        .badge-hilang { background-color: #fef3c7; color: #b45309; border: 0.5px solid #fde68a; }
        .badge-dihapuskan { background-color: #f1f5f9; color: #475569; border: 0.5px solid #cbd5e1; }

        /* Total Row */
        .total-row td {
            background-color: #e2e8f0 !important;
            font-weight: bold;
            border-top: 1.5px solid #94a3b8;
            font-size: 8pt;
        }

        /* Signatures */
        .signature-table {
            width: 100%;
            margin-top: 15px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5pt;
        }
        .signature-space {
            height: 55px;
        }
        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .signature-title {
            font-size: 8pt;
            color: #64748b;
        }

        /* Footer page numbering */
        .footer {
            position: fixed;
            bottom: -5mm;
            left: 0;
            right: 0;
            font-size: 7pt;
            color: #94a3b8;
            border-top: 0.5px solid #e2e8f0;
            padding-top: 3px;
        }
    </style>
</head>
<body>
    <!-- Footer Halaman -->
    <div class="footer">
        <table style="width: 100%;">
            <tr>
                <td style="text-align: left;">Universitas Darma Persada &middot; UPT-IJK &bull; Sistem Manajemen Aset &bull; Dicetak: {{ $printedAt }} &bull; Oleh: {{ $printedBy }}</td>
                <td style="text-align: right;">Dokumen Resmi Laporan Aset</td>
            </tr>
        </table>
    </div>

    <!-- Kop Laporan -->
    <table class="header-table">
        <tr>
            @if(! empty($logoDataUri))
            <td class="kop-logo-cell">
                <img src="{{ $logoDataUri }}" alt="Logo Universitas Darma Persada" class="kop-logo">
            </td>
            @endif
            <td style="width: {{ ! empty($logoDataUri) ? '62%' : '70%' }};">
                <h1 class="kop-title">UNIVERSITAS DARMA PERSADA</h1>
                <div class="kop-subtitle">UPT Infrastruktur dan Jaringan Komputer (UPT-IJK) &mdash; Sistem Manajemen Aset</div>
                <div class="kop-meta">Laporan resmi data &amp; inventaris aset: kondisi fisik, nilai perolehan, nilai sisa, dan lokasi penempatan.</div>
            </td>
            <td style="width: 30%; text-align: right; font-size: 8pt; color: #475569;">
                <div><strong>Waktu Cetak:</strong> {{ $printedAt }}</div>
                <div><strong>Dicetak Oleh:</strong> {{ $printedBy }}</div>
                <div><strong>Total Data:</strong> {{ number_format($totalAset, 0, ',', '.') }} Item</div>
            </td>
        </tr>
    </table>
    <div class="kop-divider"></div>

    <!-- Parameter Filter Aktif -->
    @if(!empty($filterLabels))
    <div class="info-card">
        <table>
            <tr>
                <td class="info-label">Kategori Aset</td>
                <td class="info-value">: {{ $filterLabels['kategori'] ?? 'Semua Kategori' }}</td>
                <td class="info-label">Status Aset</td>
                <td class="info-value">: {{ $filterLabels['status'] ?? 'Semua Status' }}</td>
            </tr>
            <tr>
                <td class="info-label">Lokasi Penempatan</td>
                <td class="info-value">: {{ $filterLabels['lokasi'] ?? 'Semua Lokasi' }}</td>
                <td class="info-label">Periode Pembelian</td>
                <td class="info-value">: {{ $filterLabels['periode'] ?? 'Semua Periode' }}</td>
            </tr>
        </table>
    </div>
    @endif

    <!-- Ringkasan Statistik / KPI Cards -->
    <table class="kpi-container">
        <tr>
            <td style="width: 25%;">
                <div class="kpi-box" style="border-left-color: #2563eb;">
                    <div class="kpi-title">Total Aset</div>
                    <div class="kpi-number">{{ number_format($totalAset, 0, ',', '.') }} Unit</div>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="kpi-box" style="border-left-color: #059669;">
                    <div class="kpi-title">Total Nilai Perolehan (Beli)</div>
                    <div class="kpi-number">Rp {{ number_format($totalHargaBeli, 0, ',', '.') }}</div>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="kpi-box" style="border-left-color: #0891b2;">
                    <div class="kpi-title">Total Nilai Sisa (Residu)</div>
                    <div class="kpi-number">Rp {{ number_format($totalNilaiSisa, 0, ',', '.') }}</div>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="kpi-box" style="border-left-color: #f59e0b;">
                    <div class="kpi-title">Kondisi Status Aset</div>
                    <div class="kpi-number" style="font-size: 8pt; font-weight: normal; margin-top: 3px;">
                        <span style="color: #15803d; font-weight: bold;">Baik: {{ $statusCounts['Baik'] ?? 0 }}</span> &bull;
                        <span style="color: #b91c1c; font-weight: bold;">Rusak: {{ $statusCounts['Rusak'] ?? 0 }}</span> &bull;
                        <span style="color: #0369a1; font-weight: bold;">Diperbaiki: {{ $statusCounts['Diperbaiki'] ?? 0 }}</span>
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Tabel Data Aset -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25px;" class="text-center">No.</th>
                <th style="width: 75px;">Kode Aset</th>
                <th style="width: 130px;">Nama Aset</th>
                <th style="width: 80px;">Kategori</th>
                <th style="width: 80px;">Lokasi</th>
                <th style="width: 60px;" class="text-center">Status</th>
                <th style="width: 90px;">Merk / Model</th>
                <th style="width: 70px;">No. Seri</th>
                <th style="width: 60px;" class="text-center">Tgl Beli</th>
                <th style="width: 85px;" class="text-right">Harga Beli</th>
                <th style="width: 80px;" class="text-right">Nilai Sisa</th>
                <th style="width: 30px;" class="text-center">Umur</th>
                <th style="width: 80px;">Pengguna/PIC</th>
            </tr>
        </thead>
        <tbody>
            @forelse($assets as $index => $asset)
            @php
                $badgeClass = match($asset->status) {
                    'Baik' => 'badge-baik',
                    'Rusak' => 'badge-rusak',
                    'Diperbaiki' => 'badge-diperbaiki',
                    'Hilang' => 'badge-hilang',
                    'Dihapuskan' => 'badge-dihapuskan',
                    default => 'badge-dihapuskan',
                };
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="font-semibold">{{ $asset->kode_aset }}</td>
                <td>{{ $asset->nama_aset }}</td>
                <td>{{ $asset->kategori?->nama_kategori ?? '-' }}</td>
                <td>{{ $asset->lokasi?->nama_lokasi ?? '-' }}</td>
                <td class="text-center">
                    <span class="badge {{ $badgeClass }}">{{ $asset->status }}</span>
                </td>
                <td>{{ trim(($asset->merk ?? '') . ' ' . ($asset->model ?? '')) ?: '-' }}</td>
                <td>{{ $asset->nomor_seri ?? '-' }}</td>
                <td class="text-center">{{ $asset->tanggal_beli ? $asset->tanggal_beli->format('d/m/Y') : '-' }}</td>
                <td class="text-right">Rp {{ number_format((float)$asset->harga_beli, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format((float)$asset->nilai_sisa, 0, ',', '.') }}</td>
                <td class="text-center">{{ $asset->umur_ekonomis ?? 0 }} Th</td>
                <td>{{ $asset->pengguna?->name ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="13" class="text-center" style="padding: 15px; color: #64748b;">
                    Tidak ada data aset yang sesuai dengan kriteria filter yang dipilih.
                </td>
            </tr>
            @endforelse

            @if($assets->isNotEmpty())
            <tr class="total-row">
                <td colspan="9" class="text-right" style="padding-right: 8px;">TOTAL KESELURUHAN ({{ count($assets) }} ASET):</td>
                <td class="text-right">Rp {{ number_format($totalHargaBeli, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($totalNilaiSisa, 0, ',', '.') }}</td>
                <td colspan="2"></td>
            </tr>
            @endif
        </tbody>
    </table>

    <!-- Tanda Tangan Dokumen -->
    <table class="signature-table">
        <tr>
            <td>
                <div>Mengetahui,</div>
                <div class="signature-title">Kepala UPT-IJK / Pimpinan</div>
                <div class="signature-space"></div>
                <div class="signature-name">( __________________________ )</div>
                <div class="signature-title">NIP. ........................................</div>
            </td>
            <td>
                <div>Dibuat Oleh,</div>
                <div class="signature-title">Pengelola &amp; Inventaris Aset</div>
                <div class="signature-space"></div>
                <div class="signature-name">( {{ $printedBy }} )</div>
                <div class="signature-title">Petugas Pengelola Aset</div>
            </td>
        </tr>
    </table>
</body>
</html>

