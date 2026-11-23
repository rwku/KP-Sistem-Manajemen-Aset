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

<div class="space-y-6">
    {{-- Header Status & Mode --}}
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
            @if($isManual)
                <span style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: rgba(245, 158, 11, 0.14); color: #b45309; border: 1px solid rgba(245, 158, 11, 0.35);">
                    <span style="width: 0.45rem; height: 0.45rem; border-radius: 9999px; background: #f59e0b;"></span>
                    Disesuaikan Manual
                </span>
            @else
                <span style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: rgba(16, 185, 129, 0.12); color: #047857; border: 1px solid rgba(16, 185, 129, 0.3);">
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
            <span style="display: inline-flex; align-items: center; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; {{ $statusStyles }}">
                {{ $statusDepresiasi }}
            </span>
        </div>

        <div class="text-xs text-gray-500 dark:text-gray-400">
            Masa Pakai: <strong class="text-gray-700 dark:text-gray-200">{{ $bulanPemakaian }} bulan</strong> dari {{ $umurEkonomis * 12 }} bulan ({{ $umurEkonomis }} tahun)
        </div>
    </div>

    {{-- Catatan Penyesuaian Lapangan --}}
    @if(! empty($asset->catatan_depresiasi))
        <div style="padding: 0.75rem 1rem; border-radius: 0.75rem; background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.3);" class="text-sm text-gray-700 dark:text-gray-200">
            <span style="font-weight: 600; color: #b45309;">Catatan Penyesuaian Lapangan:</span>
            <span>{{ $asset->catatan_depresiasi }}</span>
        </div>
    @endif

    {{-- 4 KPI Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
        {{-- Card 1: Harga Perolehan --}}
        <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50/70 dark:bg-white/5 p-4">
            <div class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                Harga Perolehan
            </div>
            <div class="mt-2 text-lg font-bold text-gray-900 dark:text-white" style="font-variant-numeric: tabular-nums;">
                {{ $formatRp($hargaBeli) }}
            </div>
            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Nilai Sisa: <span class="font-medium text-gray-700 dark:text-gray-300">{{ $formatRp($nilaiSisa) }}</span>
            </div>
        </div>

        {{-- Card 2: Tarif Penyusutan / Tahun (%) --}}
        <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50/70 dark:bg-white/5 p-4">
            <div class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                Tarif Penyusutan / Tahun
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold" style="color: #d97706; font-variant-numeric: tabular-nums;">
                    {{ $formatPersen($persenTahunan) }}
                </span>
                <span class="text-xs text-gray-500 dark:text-gray-400">/ tahun</span>
            </div>
            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400" style="font-variant-numeric: tabular-nums;">
                {{ $formatRp($bebanTahunan) }}/thn &middot; {{ $formatRp($bebanBulanan) }}/bln
            </div>
        </div>

        {{-- Card 3: Akumulasi Depresiasi --}}
        <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50/70 dark:bg-white/5 p-4">
            <div class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                Akumulasi Depresiasi
            </div>
            <div class="mt-2 text-lg font-bold" style="color: #dc2626; font-variant-numeric: tabular-nums;">
                - {{ $formatRp($akumulasi) }}
            </div>
            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Menyusut <span class="font-semibold" style="color: #dc2626;">{{ $formatPersen($persenTerdepresiasi) }}</span> dari harga beli
            </div>
        </div>

        {{-- Card 4: Nilai Buku Saat Ini --}}
        <div class="rounded-xl p-4" style="border: 1px solid rgba(59, 130, 246, 0.35); background: rgba(59, 130, 246, 0.06);">
            <div class="text-xs font-semibold uppercase tracking-wider" style="color: #2563eb;">
                Nilai Buku Saat Ini
            </div>
            <div class="mt-2 text-xl font-extrabold" style="color: #1d4ed8; font-variant-numeric: tabular-nums;">
                {{ $formatRp($nilaiBuku) }}
            </div>
            <div class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                Sisa <strong style="color: #1d4ed8;">{{ $formatPersen($persenNilaiBuku) }}</strong> dari nilai awal
            </div>
        </div>
    </div>

    {{-- Progress Bar Penyusutan --}}
    <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/50 p-4">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                Progres Penyusutan Nilai Aset
            </span>
            <span class="text-xs text-gray-600 dark:text-gray-300" style="font-variant-numeric: tabular-nums;">
                Terdepresiasi <strong style="color: #dc2626;">{{ $formatPersen($persenTerdepresiasi) }}</strong>
                &nbsp;&bull;&nbsp;
                Sisa Nilai <strong style="color: #2563eb;">{{ $formatPersen($persenNilaiBuku) }}</strong>
            </span>
        </div>
        <div style="width: 100%; height: 0.625rem; border-radius: 9999px; background: rgba(156, 163, 175, 0.25); overflow: hidden;">
            <div style="height: 100%; width: {{ min(100, max(0, $persenTerdepresiasi)) }}%; border-radius: 9999px; background: linear-gradient(90deg, #f59e0b 0%, #ef4444 100%); transition: width 0.3s ease;"></div>
        </div>
    </div>

    {{-- Tabel Jadwal Penyusutan Tahunan --}}
    <div>
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.75rem;">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                Jadwal Penyusutan Tahunan
            </h3>
            <span class="text-xs text-gray-500 dark:text-gray-400">
                Gunakan tombol <strong>Sesuaikan Depresiasi</strong> di kanan atas untuk mengubah persentase/nominal sesuai kondisi lapangan.
            </span>
        </div>

        @if(empty($jadwal))
            <div class="p-4 text-sm text-gray-500 italic rounded-lg border border-gray-200 dark:border-white/10">
                Jadwal depresiasi belum dapat dihitung (pastikan harga beli dan umur ekonomis telah diisi).
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
                <table class="w-full text-left text-sm divide-y divide-gray-200 dark:divide-white/10">
                    <thead class="bg-gray-50 dark:bg-white/5 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-center">Tahun Ke-</th>
                            <th scope="col" class="px-4 py-3">Kalender</th>
                            <th scope="col" class="px-4 py-3 text-right">Nilai Awal Buku</th>
                            <th scope="col" class="px-4 py-3 text-right">Penyusutan (%)</th>
                            <th scope="col" class="px-4 py-3 text-right">Beban Penyusutan</th>
                            <th scope="col" class="px-4 py-3 text-right">Akumulasi</th>
                            <th scope="col" class="px-4 py-3 text-right">Nilai Akhir Buku</th>
                            <th scope="col" class="px-4 py-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/5 bg-white dark:bg-gray-900">
                        @foreach($jadwal as $baris)
                            <tr @if($baris['is_current_year'] ?? false) style="background: rgba(59, 130, 246, 0.06);" @endif class="hover:bg-gray-50/70 dark:hover:bg-white/5 transition-colors">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white text-center whitespace-nowrap">
                                    <span>Tahun {{ $baris['tahun_ke'] }}</span>
                                    @if($baris['is_current_year'] ?? false)
                                        <span style="display: inline-block; margin-left: 0.25rem; padding: 0.1rem 0.45rem; border-radius: 9999px; font-size: 0.65rem; font-weight: 600; background: rgba(59, 130, 246, 0.15); color: #1d4ed8;">
                                            Tahun Ini
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                    {{ $baris['tahun_kalender'] }}
                                </td>
                                <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-300 font-mono whitespace-nowrap" style="font-variant-numeric: tabular-nums;">
                                    {{ $formatRp($baris['nilai_awal']) }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap" style="font-variant-numeric: tabular-nums;">
                                    <span style="display: inline-flex; align-items: center; padding: 0.15rem 0.5rem; border-radius: 0.375rem; font-size: 0.75rem; font-weight: 600; background: rgba(245, 158, 11, 0.12); color: #b45309;">
                                        {{ $formatPersen((float) ($baris['persen_depresiasi'] ?? 0)) }}
                                    </span>
                                    @if($baris['is_adjusted'] ?? false)
                                        <span style="display: inline-block; margin-left: 0.25rem; padding: 0.1rem 0.4rem; border-radius: 9999px; font-size: 0.65rem; font-weight: 600; background: rgba(239, 68, 68, 0.12); color: #b91c1c;">
                                            Diubah
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-medium whitespace-nowrap" style="color: #dc2626; font-variant-numeric: tabular-nums;">
                                    - {{ $formatRp($baris['beban_depresiasi']) }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono whitespace-nowrap" style="color: #d97706; font-variant-numeric: tabular-nums;">
                                    {{ $formatRp($baris['akumulasi_depresiasi']) }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-semibold whitespace-nowrap" style="color: #2563eb; font-variant-numeric: tabular-nums;">
                                    {{ $formatRp($baris['nilai_akhir']) }}
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">
                                    @if(! empty($baris['keterangan']))
                                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $baris['keterangan'] }}</span>
                                    @elseif($baris['is_adjusted'] ?? false)
                                        <span class="italic">Penyesuaian manual</span>
                                    @else
                                        <span class="text-gray-400">Rumus Garis Lurus</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 dark:bg-white/5 font-semibold text-gray-900 dark:text-white border-t-2 border-gray-200 dark:border-white/10">
                        <tr>
                            <td colspan="3" class="px-4 py-3 text-right text-xs uppercase tracking-wider text-gray-600 dark:text-gray-300">
                                Total Akhir Masa Ekonomis
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap" style="font-variant-numeric: tabular-nums;">
                                {{ $formatPersen((float) $totalPersenJadwal) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono whitespace-nowrap" style="color: #dc2626; font-variant-numeric: tabular-nums;">
                                - {{ $formatRp((float) $totalBebanJadwal) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono whitespace-nowrap" style="color: #d97706; font-variant-numeric: tabular-nums;">
                                {{ $formatRp((float) $totalBebanJadwal) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono whitespace-nowrap" style="color: #1d4ed8; font-variant-numeric: tabular-nums;">
                                {{ $formatRp((float) $nilaiAkhirJadwal) }}
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500">
                                Nilai Sisa Target
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>
