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

<div class="dep-root" style="display: flex; flex-direction: column; gap: 20px; width: 100%; box-sizing: border-box;">
    <style>
        .dep-root {
            --dep-card-bg: #f8fafc;
            --dep-surface-bg: #ffffff;
            --dep-thead-bg: #f1f5f9;
            --dep-tfoot-bg: #f8fafc;
            --dep-border: #e2e8f0;
            --dep-row-border: #f1f5f9;
            --dep-text-primary: #0f172a;
            --dep-text-body: #334155;
            --dep-text-muted: #64748b;
            --dep-track-bg: #e2e8f0;
            --dep-row-hover: #f8fafc;
            --dep-row-current: rgba(59, 130, 246, 0.06);
            --dep-highlight-bg: rgba(59, 130, 246, 0.06);
            --dep-highlight-border: rgba(59, 130, 246, 0.32);
        }

        .dark .dep-root {
            --dep-card-bg: rgba(255, 255, 255, 0.04);
            --dep-surface-bg: rgba(15, 23, 42, 0.55);
            --dep-thead-bg: rgba(255, 255, 255, 0.06);
            --dep-tfoot-bg: rgba(255, 255, 255, 0.05);
            --dep-border: rgba(255, 255, 255, 0.12);
            --dep-row-border: rgba(255, 255, 255, 0.07);
            --dep-text-primary: #f8fafc;
            --dep-text-body: #e2e8f0;
            --dep-text-muted: #94a3b8;
            --dep-track-bg: rgba(255, 255, 255, 0.14);
            --dep-row-hover: rgba(255, 255, 255, 0.04);
            --dep-row-current: rgba(59, 130, 246, 0.12);
            --dep-highlight-bg: rgba(59, 130, 246, 0.14);
            --dep-highlight-border: rgba(59, 130, 246, 0.42);
        }

        .dep-root table.dep-table tbody tr:hover {
            background-color: var(--dep-row-hover) !important;
        }
    </style>

    {{-- Header Status & Mode --}}
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
            @if($isManual)
                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 9999px; font-size: 12px; font-weight: 600; line-height: 1.2; background: rgba(245, 158, 11, 0.14); color: #b45309; border: 1px solid rgba(245, 158, 11, 0.35);">
                    <span style="width: 7px; height: 7px; border-radius: 9999px; background: #f59e0b; display: inline-block;"></span>
                    Disesuaikan Manual
                </span>
            @else
                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 9999px; font-size: 12px; font-weight: 600; line-height: 1.2; background: rgba(16, 185, 129, 0.12); color: #047857; border: 1px solid rgba(16, 185, 129, 0.3);">
                    <span style="width: 7px; height: 7px; border-radius: 9999px; background: #10b981; display: inline-block;"></span>
                    Otomatis (Garis Lurus)
                </span>
            @endif

            @php
                $statusStyles = match ($statusDepresiasi) {
                    'Aktif Menyusut' => 'background: rgba(245, 158, 11, 0.12); color: #b45309; border: 1px solid rgba(245, 158, 11, 0.3);',
                    'Belum Menyusut' => 'background: rgba(59, 130, 246, 0.12); color: #1d4ed8; border: 1px solid rgba(59, 130, 246, 0.3);',
                    default => 'background: rgba(100, 116, 139, 0.12); color: #475569; border: 1px solid rgba(100, 116, 139, 0.3);',
                };
            @endphp
            <span style="display: inline-flex; align-items: center; padding: 5px 12px; border-radius: 9999px; font-size: 12px; font-weight: 600; line-height: 1.2; {{ $statusStyles }}">
                {{ $statusDepresiasi }}
            </span>
        </div>

        <div style="font-size: 13px; color: var(--dep-text-muted, #64748b); line-height: 1.4;">
            Masa Pakai:
            <strong style="color: var(--dep-text-primary, #0f172a); font-weight: 600;">{{ $bulanPemakaian }} bulan</strong>
            dari {{ $umurEkonomis * 12 }} bulan ({{ $umurEkonomis }} tahun)
        </div>
    </div>

    {{-- Catatan Penyesuaian Lapangan --}}
    @if(! empty($asset->catatan_depresiasi))
        <div style="padding: 14px 18px; border-radius: 12px; background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.32); font-size: 13.5px; line-height: 1.6; color: var(--dep-text-body, #334155);">
            <strong style="color: #b45309; font-weight: 600;">Catatan Penyesuaian Lapangan:</strong>
            <span style="margin-left: 4px;">{{ $asset->catatan_depresiasi }}</span>
        </div>
    @endif

    {{-- 4 KPI Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px;">
        {{-- Card 1: Harga Perolehan --}}
        <div style="border: 1px solid var(--dep-border, #e2e8f0); border-radius: 12px; background: var(--dep-card-bg, #f8fafc); padding: 16px 20px; display: flex; flex-direction: column; justify-content: space-between; gap: 6px; box-sizing: border-box;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--dep-text-muted, #64748b); line-height: 1.3;">
                Harga Perolehan
            </div>
            <div style="font-size: 20px; font-weight: 700; line-height: 1.25; color: var(--dep-text-primary, #0f172a); font-variant-numeric: tabular-nums;">
                {{ $formatRp($hargaBeli) }}
            </div>
            <div style="font-size: 12.5px; color: var(--dep-text-muted, #64748b); line-height: 1.4; font-variant-numeric: tabular-nums;">
                Nilai Sisa: <strong style="color: var(--dep-text-body, #334155); font-weight: 600;">{{ $formatRp($nilaiSisa) }}</strong>
            </div>
        </div>

        {{-- Card 2: Tarif Penyusutan / Tahun (%) --}}
        <div style="border: 1px solid var(--dep-border, #e2e8f0); border-radius: 12px; background: var(--dep-card-bg, #f8fafc); padding: 16px 20px; display: flex; flex-direction: column; justify-content: space-between; gap: 6px; box-sizing: border-box;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--dep-text-muted, #64748b); line-height: 1.3;">
                Tarif Penyusutan / Tahun
            </div>
            <div style="font-size: 20px; font-weight: 700; line-height: 1.25; color: #d97706; font-variant-numeric: tabular-nums;">
                {{ $formatPersen($persenTahunan) }}
                <span style="font-size: 12.5px; font-weight: 500; color: var(--dep-text-muted, #64748b); margin-left: 2px;">/ tahun</span>
            </div>
            <div style="font-size: 12.5px; color: var(--dep-text-muted, #64748b); line-height: 1.4; font-variant-numeric: tabular-nums;">
                {{ $formatRp($bebanTahunan) }}/thn &middot; {{ $formatRp($bebanBulanan) }}/bln
            </div>
        </div>

        {{-- Card 3: Akumulasi Depresiasi --}}
        <div style="border: 1px solid var(--dep-border, #e2e8f0); border-radius: 12px; background: var(--dep-card-bg, #f8fafc); padding: 16px 20px; display: flex; flex-direction: column; justify-content: space-between; gap: 6px; box-sizing: border-box;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--dep-text-muted, #64748b); line-height: 1.3;">
                Akumulasi Depresiasi
            </div>
            <div style="font-size: 20px; font-weight: 700; line-height: 1.25; color: #dc2626; font-variant-numeric: tabular-nums;">
                - {{ $formatRp($akumulasi) }}
            </div>
            <div style="font-size: 12.5px; color: var(--dep-text-muted, #64748b); line-height: 1.4; font-variant-numeric: tabular-nums;">
                Menyusut <strong style="color: #dc2626; font-weight: 600;">{{ $formatPersen($persenTerdepresiasi) }}</strong> dari harga beli
            </div>
        </div>

        {{-- Card 4: Nilai Buku Saat Ini --}}
        <div style="border: 1px solid var(--dep-highlight-border, rgba(59, 130, 246, 0.32)); border-radius: 12px; background: var(--dep-highlight-bg, rgba(59, 130, 246, 0.06)); padding: 16px 20px; display: flex; flex-direction: column; justify-content: space-between; gap: 6px; box-sizing: border-box;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #2563eb; line-height: 1.3;">
                Nilai Buku Saat Ini
            </div>
            <div style="font-size: 20px; font-weight: 700; line-height: 1.25; color: #1d4ed8; font-variant-numeric: tabular-nums;">
                {{ $formatRp($nilaiBuku) }}
            </div>
            <div style="font-size: 12.5px; color: var(--dep-text-muted, #64748b); line-height: 1.4; font-variant-numeric: tabular-nums;">
                Sisa <strong style="color: #1d4ed8; font-weight: 600;">{{ $formatPersen($persenNilaiBuku) }}</strong> dari nilai awal
            </div>
        </div>
    </div>

    {{-- Progress Bar Penyusutan --}}
    <div style="border: 1px solid var(--dep-border, #e2e8f0); border-radius: 12px; background: var(--dep-surface-bg, #ffffff); padding: 16px 20px; box-sizing: border-box;">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px;">
            <span style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--dep-text-body, #334155);">
                Progres Penyusutan Nilai Aset
            </span>
            <span style="font-size: 13px; color: var(--dep-text-muted, #64748b); font-variant-numeric: tabular-nums;">
                Terdepresiasi <strong style="color: #dc2626; font-weight: 600;">{{ $formatPersen($persenTerdepresiasi) }}</strong>
                <span style="margin: 0 6px;">&bull;</span>
                Sisa Nilai <strong style="color: #2563eb; font-weight: 600;">{{ $formatPersen($persenNilaiBuku) }}</strong>
            </span>
        </div>
        <div style="width: 100%; height: 10px; border-radius: 9999px; background: var(--dep-track-bg, #e2e8f0); overflow: hidden;">
            <div style="height: 100%; width: {{ min(100, max(0, $persenTerdepresiasi)) }}%; border-radius: 9999px; background: linear-gradient(90deg, #f59e0b 0%, #ef4444 100%); transition: width 0.3s ease;"></div>
        </div>
    </div>

    {{-- Tabel Jadwal Penyusutan Tahunan --}}
    <div style="display: flex; flex-direction: column; gap: 12px;">
        <div style="display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 8px;">
            <h3 style="font-size: 15px; font-weight: 700; color: var(--dep-text-primary, #0f172a); margin: 0; line-height: 1.4;">
                Jadwal Penyusutan Tahunan
            </h3>
            <span style="font-size: 12.5px; color: var(--dep-text-muted, #64748b); line-height: 1.4;">
                Gunakan tombol <strong style="color: var(--dep-text-body, #334155);">Sesuaikan Depresiasi</strong> di kanan atas untuk mengubah persentase/nominal sesuai kondisi lapangan.
            </span>
        </div>

        @if(empty($jadwal))
            <div style="border: 1px solid var(--dep-border, #e2e8f0); border-radius: 12px; background: var(--dep-surface-bg, #ffffff); padding: 18px 20px; font-size: 13.5px; font-style: italic; color: var(--dep-text-muted, #64748b);">
                Jadwal depresiasi belum dapat dihitung (pastikan harga beli dan umur ekonomis telah diisi).
            </div>
        @else
            <div style="width: 100%; overflow-x: auto; border: 1px solid var(--dep-border, #e2e8f0); border-radius: 12px; background: var(--dep-surface-bg, #ffffff); box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);">
                <table class="dep-table" style="width: 100%; min-width: 820px; border-collapse: separate; border-spacing: 0; text-align: left; font-size: 13.5px;">
                    <thead>
                        <tr>
                            <th scope="col" style="padding: 14px 18px; background: var(--dep-thead-bg, #f1f5f9); border-bottom: 1px solid var(--dep-border, #e2e8f0); font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--dep-text-muted, #64748b); text-align: left; white-space: nowrap;">
                                Periode
                            </th>
                            <th scope="col" style="padding: 14px 18px; background: var(--dep-thead-bg, #f1f5f9); border-bottom: 1px solid var(--dep-border, #e2e8f0); font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--dep-text-muted, #64748b); text-align: right; white-space: nowrap;">
                                Nilai Awal
                            </th>
                            <th scope="col" style="padding: 14px 18px; background: var(--dep-thead-bg, #f1f5f9); border-bottom: 1px solid var(--dep-border, #e2e8f0); font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--dep-text-muted, #64748b); text-align: center; white-space: nowrap;">
                                Penyusutan (%)
                            </th>
                            <th scope="col" style="padding: 14px 18px; background: var(--dep-thead-bg, #f1f5f9); border-bottom: 1px solid var(--dep-border, #e2e8f0); font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--dep-text-muted, #64748b); text-align: right; white-space: nowrap;">
                                Beban / Thn
                            </th>
                            <th scope="col" style="padding: 14px 18px; background: var(--dep-thead-bg, #f1f5f9); border-bottom: 1px solid var(--dep-border, #e2e8f0); font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--dep-text-muted, #64748b); text-align: right; white-space: nowrap;">
                                Akumulasi
                            </th>
                            <th scope="col" style="padding: 14px 18px; background: var(--dep-thead-bg, #f1f5f9); border-bottom: 1px solid var(--dep-border, #e2e8f0); font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--dep-text-muted, #64748b); text-align: right; white-space: nowrap;">
                                Nilai Akhir
                            </th>
                            <th scope="col" style="padding: 14px 18px; background: var(--dep-thead-bg, #f1f5f9); border-bottom: 1px solid var(--dep-border, #e2e8f0); font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--dep-text-muted, #64748b); text-align: left; white-space: nowrap;">
                                Keterangan
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($jadwal as $baris)
                            @php
                                $isCurrent = (bool) ($baris['is_current_year'] ?? false);
                                $rowBg = $isCurrent ? 'var(--dep-row-current, rgba(59, 130, 246, 0.06))' : 'transparent';
                            @endphp
                            <tr style="background-color: {{ $rowBg }}; transition: background-color 0.15s ease;">
                                <td style="padding: 14px 18px; border-bottom: 1px solid var(--dep-row-border, #f1f5f9); vertical-align: middle; white-space: nowrap; color: var(--dep-text-primary, #0f172a);">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span style="font-weight: 600;">Tahun {{ $baris['tahun_ke'] }}</span>
                                        @if($isCurrent)
                                            <span style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 600; line-height: 1.3; background: rgba(59, 130, 246, 0.15); color: #1d4ed8;">
                                                Tahun Ini
                                            </span>
                                        @endif
                                    </div>
                                    <div style="font-size: 12px; color: var(--dep-text-muted, #64748b); margin-top: 2px; font-variant-numeric: tabular-nums;">
                                        Kalender {{ $baris['tahun_kalender'] }}
                                    </div>
                                </td>
                                <td style="padding: 14px 18px; border-bottom: 1px solid var(--dep-row-border, #f1f5f9); vertical-align: middle; text-align: right; white-space: nowrap; color: var(--dep-text-body, #334155); font-variant-numeric: tabular-nums;">
                                    {{ $formatRp($baris['nilai_awal']) }}
                                </td>
                                <td style="padding: 14px 18px; border-bottom: 1px solid var(--dep-row-border, #f1f5f9); vertical-align: middle; text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                    <span style="display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 6px; font-size: 12.5px; font-weight: 700; background: rgba(245, 158, 11, 0.14); color: #b45309;">
                                        {{ $formatPersen((float) ($baris['persen_depresiasi'] ?? 0)) }}
                                    </span>
                                    @if($baris['is_adjusted'] ?? false)
                                        <span style="display: inline-flex; align-items: center; margin-left: 6px; padding: 2px 8px; border-radius: 9999px; font-size: 10.5px; font-weight: 600; background: rgba(239, 68, 68, 0.14); color: #b91c1c;">
                                            Diubah
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 14px 18px; border-bottom: 1px solid var(--dep-row-border, #f1f5f9); vertical-align: middle; text-align: right; white-space: nowrap; color: #dc2626; font-weight: 600; font-variant-numeric: tabular-nums;">
                                    - {{ $formatRp($baris['beban_depresiasi']) }}
                                </td>
                                <td style="padding: 14px 18px; border-bottom: 1px solid var(--dep-row-border, #f1f5f9); vertical-align: middle; text-align: right; white-space: nowrap; color: #d97706; font-weight: 500; font-variant-numeric: tabular-nums;">
                                    {{ $formatRp($baris['akumulasi_depresiasi']) }}
                                </td>
                                <td style="padding: 14px 18px; border-bottom: 1px solid var(--dep-row-border, #f1f5f9); vertical-align: middle; text-align: right; white-space: nowrap; color: #2563eb; font-weight: 700; font-variant-numeric: tabular-nums;">
                                    {{ $formatRp($baris['nilai_akhir']) }}
                                </td>
                                <td style="padding: 14px 18px; border-bottom: 1px solid var(--dep-row-border, #f1f5f9); vertical-align: middle; min-width: 150px; font-size: 13px; line-height: 1.45; color: var(--dep-text-body, #334155);">
                                    @if(! empty($baris['keterangan']))
                                        <span style="font-weight: 600;">{{ $baris['keterangan'] }}</span>
                                    @elseif($baris['is_adjusted'] ?? false)
                                        <span style="font-style: italic; color: var(--dep-text-muted, #64748b);">Penyesuaian manual</span>
                                    @else
                                        <span style="color: var(--dep-text-muted, #64748b);">Rumus Garis Lurus</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" style="padding: 15px 18px; background: var(--dep-tfoot-bg, #f8fafc); border-top: 2px solid var(--dep-border, #e2e8f0); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--dep-text-muted, #64748b); text-align: left; white-space: nowrap;">
                                Total Akhir Masa Ekonomis
                            </td>
                            <td style="padding: 15px 18px; background: var(--dep-tfoot-bg, #f8fafc); border-top: 2px solid var(--dep-border, #e2e8f0); font-weight: 700; color: var(--dep-text-primary, #0f172a); text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                {{ $formatPersen((float) $totalPersenJadwal) }}
                            </td>
                            <td style="padding: 15px 18px; background: var(--dep-tfoot-bg, #f8fafc); border-top: 2px solid var(--dep-border, #e2e8f0); font-weight: 700; color: #dc2626; text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                - {{ $formatRp((float) $totalBebanJadwal) }}
                            </td>
                            <td style="padding: 15px 18px; background: var(--dep-tfoot-bg, #f8fafc); border-top: 2px solid var(--dep-border, #e2e8f0); font-weight: 700; color: #d97706; text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                {{ $formatRp((float) $totalBebanJadwal) }}
                            </td>
                            <td style="padding: 15px 18px; background: var(--dep-tfoot-bg, #f8fafc); border-top: 2px solid var(--dep-border, #e2e8f0); font-weight: 700; color: #1d4ed8; text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                {{ $formatRp((float) $nilaiAkhirJadwal) }}
                            </td>
                            <td style="padding: 15px 18px; background: var(--dep-tfoot-bg, #f8fafc); border-top: 2px solid var(--dep-border, #e2e8f0); font-size: 12.5px; font-weight: 600; color: var(--dep-text-muted, #64748b); white-space: nowrap;">
                                Nilai Sisa Target
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>
