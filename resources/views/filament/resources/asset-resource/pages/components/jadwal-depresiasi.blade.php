@php
    /** @var \App\Models\Asset $asset */
    $asset = $getRecord();
    $jadwal = $asset->jadwal_depresiasi ?? [];
    $hargaBeli = (float) $asset->harga_beli;
    $nilaiSisa = (float) $asset->nilai_sisa;
    $persenTahunan = (float) $asset->persen_depresiasi_tahunan_efektif;
    $bebanTahunan = (float) $asset->beban_depresiasi_tahunan;
    $bebanBulanan = (float) $asset->beban_depresiasi_bulanan;
    $akumulasi = (float) $asset->akumulasi_depresiasi;
    $nilaiBuku = (float) $asset->nilai_buku_saat_ini;
    $persenNilaiBuku = (float) $asset->persentase_nilai_buku;
    $persenTerdepresiasi = (float) $asset->persentase_terdepresiasi;
    $statusDepresiasi = $asset->status_depresiasi;
    $isManual = $asset->is_depresiasi_manual;
    $bulanPemakaian = (int) $asset->bulan_pemakaian;
    $umurEkonomis = (int) $asset->umur_ekonomis;

    $formatPersen = fn (float $val): string => rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',').'%';
    $formatRp = fn (float $val): string => 'Rp '.number_format($val, 0, ',', '.');

    $totalPersenJadwal = collect($jadwal)->sum('persen_depresiasi');
    $totalBebanJadwal = collect($jadwal)->sum('beban_depresiasi');
    $nilaiAkhirJadwal = ! empty($jadwal) ? end($jadwal)['nilai_akhir'] : $nilaiBuku;
@endphp

<style>
    .dep-wrapper {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    .dep-header-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .dep-badges {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .dep-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        padding: 0.3rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.2;
    }

    .dep-meta-text {
        font-size: 0.8125rem;
        color: #6b7280;
    }

    .dep-meta-text strong {
        color: #111827;
        font-weight: 600;
    }

    .dep-note-box {
        padding: 0.875rem 1.125rem;
        border-radius: 0.75rem;
        background: rgba(245, 158, 11, 0.08);
        border: 1px solid rgba(245, 158, 11, 0.3);
        font-size: 0.875rem;
        line-height: 1.5;
        color: #374151;
    }

    .dep-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 1rem;
    }

    .dep-kpi-card {
        border: 1px solid #e5e7eb;
        border-radius: 0.75rem;
        background: #f9fafb;
        padding: 1rem 1.25rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .dep-kpi-card.dep-kpi-highlight {
        border-color: rgba(59, 130, 246, 0.35);
        background: rgba(59, 130, 246, 0.06);
    }

    .dep-kpi-label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #6b7280;
    }

    .dep-kpi-value {
        margin-top: 0.45rem;
        font-size: 1.25rem;
        font-weight: 700;
        line-height: 1.25;
        color: #111827;
        font-variant-numeric: tabular-nums;
    }

    .dep-kpi-sub {
        margin-top: 0.375rem;
        font-size: 0.75rem;
        color: #6b7280;
        line-height: 1.4;
        font-variant-numeric: tabular-nums;
    }

    .dep-progress-card {
        border: 1px solid #e5e7eb;
        border-radius: 0.75rem;
        background: #ffffff;
        padding: 1rem 1.25rem;
    }

    .dep-progress-head {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.625rem;
    }

    .dep-progress-title {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #4b5563;
    }

    .dep-progress-stats {
        font-size: 0.8rem;
        color: #4b5563;
        font-variant-numeric: tabular-nums;
    }

    .dep-progress-track {
        width: 100%;
        height: 0.625rem;
        border-radius: 9999px;
        background: #e5e7eb;
        overflow: hidden;
    }

    .dep-progress-fill {
        height: 100%;
        border-radius: 9999px;
        background: linear-gradient(90deg, #f59e0b 0%, #ef4444 100%);
        transition: width 0.3s ease;
    }

    .dep-schedule-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.75rem;
    }

    .dep-schedule-title {
        font-size: 0.9375rem;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }

    .dep-schedule-hint {
        font-size: 0.78rem;
        color: #6b7280;
    }

    .dep-table-wrap {
        width: 100%;
        overflow-x: auto;
        border: 1px solid #e5e7eb;
        border-radius: 0.75rem;
        background: #ffffff;
    }

    .dep-table {
        width: 100%;
        min-width: 860px;
        border-collapse: collapse;
        text-align: left;
        font-size: 0.84rem;
    }

    .dep-table thead th {
        background: #f9fafb;
        color: #4b5563;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.875rem 1rem;
        border-bottom: 1px solid #e5e7eb;
        white-space: nowrap;
    }

    .dep-table tbody td {
        padding: 0.85rem 1rem;
        border-bottom: 1px solid #f3f4f6;
        color: #374151;
        vertical-align: middle;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .dep-table tbody tr:last-child td {
        border-bottom: none;
    }

    .dep-table tbody tr:hover {
        background: rgba(243, 244, 246, 0.55);
    }

    .dep-table tbody tr.dep-row-current {
        background: rgba(59, 130, 246, 0.06);
    }

    .dep-table tbody tr.dep-row-current:hover {
        background: rgba(59, 130, 246, 0.1);
    }

    .dep-table tfoot td {
        background: #f9fafb;
        padding: 0.9rem 1rem;
        border-top: 2px solid #e5e7eb;
        font-weight: 700;
        font-size: 0.84rem;
        color: #111827;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .dep-col-center { text-align: center !important; }
    .dep-col-right { text-align: right !important; }
    .dep-col-note { white-space: normal !important; min-width: 150px; font-size: 0.8rem; }

    .dep-year-badge {
        display: inline-flex;
        align-items: center;
        margin-left: 0.4rem;
        padding: 0.125rem 0.5rem;
        border-radius: 9999px;
        font-size: 0.68rem;
        font-weight: 600;
        background: rgba(59, 130, 246, 0.14);
        color: #1d4ed8;
    }

    .dep-pct-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.2rem 0.55rem;
        border-radius: 0.375rem;
        font-size: 0.78rem;
        font-weight: 700;
        background: rgba(245, 158, 11, 0.14);
        color: #b45309;
    }

    .dep-edited-badge {
        display: inline-flex;
        align-items: center;
        margin-left: 0.35rem;
        padding: 0.125rem 0.45rem;
        border-radius: 9999px;
        font-size: 0.66rem;
        font-weight: 600;
        background: rgba(239, 68, 68, 0.14);
        color: #b91c1c;
    }

    /* Dark Mode Overrides */
    .dark .dep-meta-text,
    .dark .dep-kpi-label,
    .dark .dep-kpi-sub,
    .dark .dep-schedule-hint {
        color: #9ca3af;
    }

    .dark .dep-meta-text strong,
    .dark .dep-kpi-value,
    .dark .dep-schedule-title,
    .dark .dep-table tfoot td {
        color: #f9fafb;
    }

    .dark .dep-note-box {
        color: #e5e7eb;
    }

    .dark .dep-kpi-card {
        border-color: rgba(255, 255, 255, 0.1);
        background: rgba(255, 255, 255, 0.04);
    }

    .dark .dep-kpi-card.dep-kpi-highlight {
        border-color: rgba(59, 130, 246, 0.4);
        background: rgba(59, 130, 246, 0.12);
    }

    .dark .dep-progress-card,
    .dark .dep-table-wrap {
        border-color: rgba(255, 255, 255, 0.1);
        background: rgba(17, 24, 39, 0.6);
    }

    .dark .dep-progress-title,
    .dark .dep-progress-stats {
        color: #d1d5db;
    }

    .dark .dep-progress-track {
        background: rgba(255, 255, 255, 0.12);
    }

    .dark .dep-table thead th,
    .dark .dep-table tfoot td {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.1);
        color: #d1d5db;
    }

    .dark .dep-table tbody td {
        border-color: rgba(255, 255, 255, 0.06);
        color: #e5e7eb;
    }

    .dark .dep-table tbody tr:hover {
        background: rgba(255, 255, 255, 0.04);
    }
</style>

<div class="dep-wrapper">
    {{-- Header Status & Mode --}}
    <div class="dep-header-bar">
        <div class="dep-badges">
            @if($isManual)
                <span class="dep-pill" style="background: rgba(245, 158, 11, 0.14); color: #b45309; border: 1px solid rgba(245, 158, 11, 0.35);">
                    <span style="width: 0.45rem; height: 0.45rem; border-radius: 9999px; background: #f59e0b;"></span>
                    Disesuaikan Manual
                </span>
            @else
                <span class="dep-pill" style="background: rgba(16, 185, 129, 0.12); color: #047857; border: 1px solid rgba(16, 185, 129, 0.3);">
                    <span style="width: 0.45rem; height: 0.45rem; border-radius: 9999px; background: #10b981;"></span>
                    Otomatis (Garis Lurus)
                </span>
            @endif

            @php
                $statusStyles = match ($statusDepresiasi) {
                    'Aktif Menyusut' => 'background: rgba(245, 158, 11, 0.12); color: #b45309; border: 1px solid rgba(245, 158, 11, 0.3);',
                    'Belum Menyusut' => 'background: rgba(59, 130, 246, 0.12); color: #1d4ed8; border: 1px solid rgba(59, 130, 246, 0.3);',
                    default => 'background: rgba(107, 114, 128, 0.12); color: #4b5563; border: 1px solid rgba(107, 114, 128, 0.3);',
                };
            @endphp
            <span class="dep-pill" style="{{ $statusStyles }}">
                {{ $statusDepresiasi }}
            </span>
        </div>

        <div class="dep-meta-text">
            Masa Pakai: <strong>{{ $bulanPemakaian }} bulan</strong> dari {{ $umurEkonomis * 12 }} bulan ({{ $umurEkonomis }} tahun)
        </div>
    </div>

    {{-- Catatan Penyesuaian Lapangan --}}
    @if(! empty($asset->catatan_depresiasi))
        <div class="dep-note-box">
            <strong style="color: #b45309;">Catatan Penyesuaian Lapangan:</strong>
            <span>{{ $asset->catatan_depresiasi }}</span>
        </div>
    @endif

    {{-- 4 KPI Cards --}}
    <div class="dep-kpi-grid">
        {{-- Card 1: Harga Perolehan --}}
        <div class="dep-kpi-card">
            <div class="dep-kpi-label">Harga Perolehan</div>
            <div class="dep-kpi-value">{{ $formatRp($hargaBeli) }}</div>
            <div class="dep-kpi-sub">
                Nilai Sisa: <strong style="color: inherit;">{{ $formatRp($nilaiSisa) }}</strong>
            </div>
        </div>

        {{-- Card 2: Tarif Penyusutan / Tahun (%) --}}
        <div class="dep-kpi-card">
            <div class="dep-kpi-label">Tarif Penyusutan / Tahun</div>
            <div class="dep-kpi-value" style="color: #d97706;">
                {{ $formatPersen($persenTahunan) }}
                <span style="font-size: 0.78rem; font-weight: 500; color: #6b7280;">/ tahun</span>
            </div>
            <div class="dep-kpi-sub">
                {{ $formatRp($bebanTahunan) }}/thn &middot; {{ $formatRp($bebanBulanan) }}/bln
            </div>
        </div>

        {{-- Card 3: Akumulasi Depresiasi --}}
        <div class="dep-kpi-card">
            <div class="dep-kpi-label">Akumulasi Depresiasi</div>
            <div class="dep-kpi-value" style="color: #dc2626;">- {{ $formatRp($akumulasi) }}</div>
            <div class="dep-kpi-sub">
                Menyusut <strong style="color: #dc2626;">{{ $formatPersen($persenTerdepresiasi) }}</strong> dari harga beli
            </div>
        </div>

        {{-- Card 4: Nilai Buku Saat Ini --}}
        <div class="dep-kpi-card dep-kpi-highlight">
            <div class="dep-kpi-label" style="color: #2563eb;">Nilai Buku Saat Ini</div>
            <div class="dep-kpi-value" style="color: #1d4ed8;">{{ $formatRp($nilaiBuku) }}</div>
            <div class="dep-kpi-sub">
                Sisa <strong style="color: #1d4ed8;">{{ $formatPersen($persenNilaiBuku) }}</strong> dari nilai awal
            </div>
        </div>
    </div>

    {{-- Progress Bar Penyusutan --}}
    <div class="dep-progress-card">
        <div class="dep-progress-head">
            <span class="dep-progress-title">Progres Penyusutan Nilai Aset</span>
            <span class="dep-progress-stats">
                Terdepresiasi <strong style="color: #dc2626;">{{ $formatPersen($persenTerdepresiasi) }}</strong>
                &nbsp;&bull;&nbsp;
                Sisa Nilai <strong style="color: #2563eb;">{{ $formatPersen($persenNilaiBuku) }}</strong>
            </span>
        </div>
        <div class="dep-progress-track">
            <div class="dep-progress-fill" style="width: {{ min(100, max(0, $persenTerdepresiasi)) }}%;"></div>
        </div>
    </div>

    {{-- Tabel Jadwal Penyusutan Tahunan --}}
    <div>
        <div class="dep-schedule-head">
            <h3 class="dep-schedule-title">Jadwal Penyusutan Tahunan</h3>
            <span class="dep-schedule-hint">
                Gunakan tombol <strong>Sesuaikan Depresiasi</strong> di kanan atas untuk mengubah persentase/nominal sesuai kondisi lapangan.
            </span>
        </div>

        @if(empty($jadwal))
            <div class="dep-progress-card" style="font-size: 0.875rem; font-style: italic; color: #6b7280;">
                Jadwal depresiasi belum dapat dihitung (pastikan harga beli dan umur ekonomis telah diisi).
            </div>
        @else
            <div class="dep-table-wrap">
                <table class="dep-table">
                    <thead>
                        <tr>
                            <th scope="col">Tahun Ke-</th>
                            <th scope="col" class="dep-col-center">Kalender</th>
                            <th scope="col" class="dep-col-right">Nilai Awal Buku</th>
                            <th scope="col" class="dep-col-right">Penyusutan (%)</th>
                            <th scope="col" class="dep-col-right">Beban Penyusutan</th>
                            <th scope="col" class="dep-col-right">Akumulasi</th>
                            <th scope="col" class="dep-col-right">Nilai Akhir Buku</th>
                            <th scope="col">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($jadwal as $baris)
                            <tr class="{{ ($baris['is_current_year'] ?? false) ? 'dep-row-current' : '' }}">
                                <td style="font-weight: 600;">
                                    <span>Tahun {{ $baris['tahun_ke'] }}</span>
                                    @if($baris['is_current_year'] ?? false)
                                        <span class="dep-year-badge">Tahun Ini</span>
                                    @endif
                                </td>
                                <td class="dep-col-center">
                                    {{ $baris['tahun_kalender'] }}
                                </td>
                                <td class="dep-col-right">
                                    {{ $formatRp($baris['nilai_awal']) }}
                                </td>
                                <td class="dep-col-right">
                                    <span class="dep-pct-badge">
                                        {{ $formatPersen((float) ($baris['persen_depresiasi'] ?? 0)) }}
                                    </span>
                                    @if($baris['is_adjusted'] ?? false)
                                        <span class="dep-edited-badge">Diubah</span>
                                    @endif
                                </td>
                                <td class="dep-col-right" style="color: #dc2626; font-weight: 600;">
                                    - {{ $formatRp($baris['beban_depresiasi']) }}
                                </td>
                                <td class="dep-col-right" style="color: #d97706; font-weight: 500;">
                                    {{ $formatRp($baris['akumulasi_depresiasi']) }}
                                </td>
                                <td class="dep-col-right" style="color: #2563eb; font-weight: 700;">
                                    {{ $formatRp($baris['nilai_akhir']) }}
                                </td>
                                <td class="dep-col-note">
                                    @if(! empty($baris['keterangan']))
                                        <span style="font-weight: 600;">{{ $baris['keterangan'] }}</span>
                                    @elseif($baris['is_adjusted'] ?? false)
                                        <span style="font-style: italic; color: #6b7280;">Penyesuaian manual</span>
                                    @else
                                        <span style="color: #9ca3af;">Rumus Garis Lurus</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="dep-col-right" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.04em; color: #6b7280;">
                                Total Akhir Masa Ekonomis
                            </td>
                            <td class="dep-col-right">
                                {{ $formatPersen((float) $totalPersenJadwal) }}
                            </td>
                            <td class="dep-col-right" style="color: #dc2626;">
                                - {{ $formatRp((float) $totalBebanJadwal) }}
                            </td>
                            <td class="dep-col-right" style="color: #d97706;">
                                {{ $formatRp((float) $totalBebanJadwal) }}
                            </td>
                            <td class="dep-col-right" style="color: #1d4ed8;">
                                {{ $formatRp((float) $nilaiAkhirJadwal) }}
                            </td>
                            <td class="dep-col-note" style="font-weight: 500; color: #6b7280;">
                                Nilai Sisa Target
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>
