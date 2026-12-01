<x-filament-widgets::widget>
    @php
        $formatRp = fn (float $val): string => 'Rp '.number_format($val, 0, ',', '.');
    @endphp

    <div class="sma-satker-ledger" style="border-radius: 12px; border: 1px solid var(--sl-border, #e4e4e7); background: var(--sl-bg, #ffffff); overflow: hidden;">
        <style>
            .sma-satker-ledger {
                --sl-bg: #ffffff;
                --sl-head-bg: #fafafa;
                --sl-foot-bg: #fafafa;
                --sl-border: #e4e4e7;
                --sl-row-border: #f4f4f5;
                --sl-ink: #09090b;
                --sl-body: #3f3f46;
                --sl-muted: #71717a;
                --sl-badge-bg: #f4f4f5;
                --sl-badge-ink: #27272a;
            }

            .dark .sma-satker-ledger {
                --sl-bg: #18181b;
                --sl-head-bg: rgba(255, 255, 255, 0.03);
                --sl-foot-bg: rgba(255, 255, 255, 0.03);
                --sl-border: rgba(255, 255, 255, 0.1);
                --sl-row-border: rgba(255, 255, 255, 0.06);
                --sl-ink: #f4f4f5;
                --sl-body: #d4d4d8;
                --sl-muted: #a1a1aa;
                --sl-badge-bg: rgba(255, 255, 255, 0.08);
                --sl-badge-ink: #e4e4e7;
            }
        </style>

        <div style="padding: 18px 22px; border-bottom: 1px solid var(--sl-border, #e4e4e7); display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 8px;">
            <div>
                <h3 style="margin: 0; font-size: 15px; font-weight: 600; color: var(--sl-ink, #09090b);">
                    Ringkasan Aset &amp; Nilai Buku per Satuan Kerja
                </h3>
                <p style="margin: 4px 0 0 0; font-size: 12.5px; color: var(--sl-muted, #71717a);">
                    Rekapitulasi nilai perolehan, akumulasi depresiasi, dan nilai buku aktif sesuai cakupan satker Anda.
                </p>
            </div>
            <span style="font-size: 12px; color: var(--sl-muted, #71717a); font-variant-numeric: tabular-nums;">
                {{ count($rows) }} satuan kerja &middot; {{ $totals['jumlah_unit'] }} unit aset
            </span>
        </div>

        @if(empty($rows))
            <div style="padding: 24px 22px; font-size: 13.5px; color: var(--sl-muted, #71717a);">
                Belum ada data aset pada satuan kerja yang dapat Anda akses.
            </div>
        @else
            <div style="width: 100%; overflow-x: auto;">
                <table style="width: 100%; min-width: 780px; border-collapse: collapse; font-size: 13.5px; text-align: left;">
                    <thead>
                        <tr>
                            <th style="padding: 12px 20px; background: var(--sl-head-bg, #fafafa); border-bottom: 1px solid var(--sl-border, #e4e4e7); font-size: 12px; font-weight: 600; color: var(--sl-muted, #71717a); white-space: nowrap;">
                                Satuan Kerja
                            </th>
                            <th style="padding: 12px 16px; background: var(--sl-head-bg, #fafafa); border-bottom: 1px solid var(--sl-border, #e4e4e7); font-size: 12px; font-weight: 600; color: var(--sl-muted, #71717a); text-align: right; white-space: nowrap;">
                                Unit
                            </th>
                            <th style="padding: 12px 16px; background: var(--sl-head-bg, #fafafa); border-bottom: 1px solid var(--sl-border, #e4e4e7); font-size: 12px; font-weight: 600; color: var(--sl-muted, #71717a); text-align: right; white-space: nowrap;">
                                Dipinjam
                            </th>
                            <th style="padding: 12px 16px; background: var(--sl-head-bg, #fafafa); border-bottom: 1px solid var(--sl-border, #e4e4e7); font-size: 12px; font-weight: 600; color: var(--sl-muted, #71717a); text-align: right; white-space: nowrap;">
                                Harga Perolehan
                            </th>
                            <th style="padding: 12px 16px; background: var(--sl-head-bg, #fafafa); border-bottom: 1px solid var(--sl-border, #e4e4e7); font-size: 12px; font-weight: 600; color: var(--sl-muted, #71717a); text-align: right; white-space: nowrap;">
                                Akumulasi Depresiasi
                            </th>
                            <th style="padding: 12px 16px; background: var(--sl-head-bg, #fafafa); border-bottom: 1px solid var(--sl-border, #e4e4e7); font-size: 12px; font-weight: 600; color: var(--sl-muted, #71717a); text-align: right; white-space: nowrap;">
                                Nilai Buku Saat Ini
                            </th>
                            <th style="padding: 12px 20px; background: var(--sl-head-bg, #fafafa); border-bottom: 1px solid var(--sl-border, #e4e4e7); font-size: 12px; font-weight: 600; color: var(--sl-muted, #71717a); text-align: right; white-space: nowrap;">
                                Sisa Nilai
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr>
                                <td style="padding: 13px 20px; border-bottom: 1px solid var(--sl-row-border, #f4f4f5); color: var(--sl-ink, #09090b); white-space: nowrap;">
                                    <span style="display: inline-block; padding: 2px 7px; margin-right: 8px; border-radius: 5px; font-size: 11.5px; font-weight: 600; background: var(--sl-badge-bg, #f4f4f5); color: var(--sl-badge-ink, #27272a);">
                                        {{ $row['kode_satker'] }}
                                    </span>
                                    <span style="font-weight: 500;">{{ $row['nama_satker'] }}</span>
                                </td>
                                <td style="padding: 13px 16px; border-bottom: 1px solid var(--sl-row-border, #f4f4f5); text-align: right; color: var(--sl-body, #3f3f46); font-variant-numeric: tabular-nums;">
                                    {{ $row['jumlah_unit'] }}
                                </td>
                                <td style="padding: 13px 16px; border-bottom: 1px solid var(--sl-row-border, #f4f4f5); text-align: right; color: var(--sl-body, #3f3f46); font-variant-numeric: tabular-nums;">
                                    {{ $row['dipinjam'] }}
                                </td>
                                <td style="padding: 13px 16px; border-bottom: 1px solid var(--sl-row-border, #f4f4f5); text-align: right; color: var(--sl-body, #3f3f46); white-space: nowrap; font-variant-numeric: tabular-nums;">
                                    {{ $formatRp($row['harga_perolehan']) }}
                                </td>
                                <td style="padding: 13px 16px; border-bottom: 1px solid var(--sl-row-border, #f4f4f5); text-align: right; color: #dc2626; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                    - {{ $formatRp($row['akumulasi_depresiasi']) }}
                                </td>
                                <td style="padding: 13px 16px; border-bottom: 1px solid var(--sl-row-border, #f4f4f5); text-align: right; font-weight: 600; color: var(--sl-ink, #09090b); white-space: nowrap; font-variant-numeric: tabular-nums;">
                                    {{ $formatRp($row['nilai_buku']) }}
                                </td>
                                <td style="padding: 13px 20px; border-bottom: 1px solid var(--sl-row-border, #f4f4f5); text-align: right; font-weight: 500; color: #2563eb; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                    {{ number_format($row['persen_sisa'], 1, ',', '.') }}%
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td style="padding: 14px 20px; background: var(--sl-foot-bg, #fafafa); border-top: 1px solid var(--sl-border, #e4e4e7); font-weight: 600; color: var(--sl-ink, #09090b);">
                                Total Keseluruhan
                            </td>
                            <td style="padding: 14px 16px; background: var(--sl-foot-bg, #fafafa); border-top: 1px solid var(--sl-border, #e4e4e7); text-align: right; font-weight: 600; color: var(--sl-ink, #09090b); font-variant-numeric: tabular-nums;">
                                {{ $totals['jumlah_unit'] }}
                            </td>
                            <td style="padding: 14px 16px; background: var(--sl-foot-bg, #fafafa); border-top: 1px solid var(--sl-border, #e4e4e7); text-align: right; font-weight: 600; color: var(--sl-ink, #09090b); font-variant-numeric: tabular-nums;">
                                {{ $totals['dipinjam'] }}
                            </td>
                            <td style="padding: 14px 16px; background: var(--sl-foot-bg, #fafafa); border-top: 1px solid var(--sl-border, #e4e4e7); text-align: right; font-weight: 600; color: var(--sl-ink, #09090b); white-space: nowrap; font-variant-numeric: tabular-nums;">
                                {{ $formatRp($totals['harga_perolehan']) }}
                            </td>
                            <td style="padding: 14px 16px; background: var(--sl-foot-bg, #fafafa); border-top: 1px solid var(--sl-border, #e4e4e7); text-align: right; font-weight: 600; color: #dc2626; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                - {{ $formatRp($totals['akumulasi_depresiasi']) }}
                            </td>
                            <td style="padding: 14px 16px; background: var(--sl-foot-bg, #fafafa); border-top: 1px solid var(--sl-border, #e4e4e7); text-align: right; font-weight: 700; color: var(--sl-ink, #09090b); white-space: nowrap; font-variant-numeric: tabular-nums;">
                                {{ $formatRp($totals['nilai_buku']) }}
                            </td>
                            <td style="padding: 14px 20px; background: var(--sl-foot-bg, #fafafa); border-top: 1px solid var(--sl-border, #e4e4e7); text-align: right; font-weight: 600; color: #2563eb; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                {{ number_format($totals['persen_sisa'], 1, ',', '.') }}%
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
