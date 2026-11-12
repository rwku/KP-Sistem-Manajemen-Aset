@php
    $jadwal = $getRecord()->jadwal_depresiasi ?? [];
@endphp

@if(empty($jadwal))
    <div class="p-4 text-sm text-gray-500 italic">
        Jadwal depresiasi belum dapat dihitung (pastikan harga beli dan umur ekonomis telah diisi).
    </div>
@else
    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
        <table class="w-full text-left text-sm divide-y divide-gray-200 dark:divide-white/10">
            <thead class="bg-gray-50 dark:bg-white/5 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                <tr>
                    <th scope="col" class="px-4 py-3 text-center">Tahun Ke-</th>
                    <th scope="col" class="px-4 py-3">Tahun Kalender</th>
                    <th scope="col" class="px-4 py-3 text-right">Nilai Awal Buku</th>
                    <th scope="col" class="px-4 py-3 text-right">Beban Penyusutan</th>
                    <th scope="col" class="px-4 py-3 text-right">Akumulasi Penyusutan</th>
                    <th scope="col" class="px-4 py-3 text-right">Nilai Akhir Buku</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-white/5 bg-white dark:bg-gray-900">
                @foreach($jadwal as $baris)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-white/5 transition-colors">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white text-center">
                            {{ $baris['tahun_ke'] }}
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                            {{ $baris['tahun_kalender'] }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-300 font-mono">
                            Rp {{ number_format($baris['nilai_awal'], 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right text-danger-600 dark:text-danger-400 font-mono font-medium">
                            - Rp {{ number_format($baris['beban_depresiasi'], 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right text-warning-600 dark:text-warning-400 font-mono">
                            Rp {{ number_format($baris['akumulasi_depresiasi'], 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right text-primary-600 dark:text-primary-400 font-mono font-semibold">
                            Rp {{ number_format($baris['nilai_akhir'], 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
