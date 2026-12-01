<?php

namespace App\Filament\Widgets;

use App\Models\Asset;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class RingkasanSatkerDepresiasiWidget extends Widget
{
    protected static ?int $sort = 6;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.ringkasan-satker-depresiasi-widget';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $query = Asset::query()->with(['satker:id,kode_satker,nama_satker', 'peminjamanAktif:id,asset_id,status']);
        $user = Auth::user();

        if ($user instanceof User) {
            $satkers = $user->accessibleSatkerIds('aset.view');
            if ($satkers !== null) {
                $query->where(function (Builder $q) use ($satkers): void {
                    $q->whereIn('satker_id', $satkers)->orWhereNull('satker_id');
                });
            }
        }

        $assets = $query->get();

        $grouped = $assets->groupBy(fn (Asset $asset): string => (string) ($asset->satker_id ?? 'unassigned'));

        $rows = [];
        foreach ($grouped as $items) {
            /** @var Asset $first */
            $first = $items->first();
            $hargaPerolehan = (float) $items->sum('harga_beli');
            $akumulasi = (float) $items->sum(fn (Asset $asset): float => $asset->akumulasi_depresiasi);
            $nilaiBuku = (float) $items->sum(fn (Asset $asset): float => $asset->nilai_buku_saat_ini);
            $dipinjam = $items->filter(fn (Asset $asset): bool => $asset->peminjamanAktif !== null)->count();
            $persenSisa = $hargaPerolehan > 0 ? round(($nilaiBuku / $hargaPerolehan) * 100, 1) : 0.0;

            $rows[] = [
                'kode_satker' => $first->satker?->kode_satker ?? 'UMUM',
                'nama_satker' => $first->satker?->nama_satker ?? 'Belum Ditetapkan Satker',
                'jumlah_unit' => $items->count(),
                'dipinjam' => $dipinjam,
                'harga_perolehan' => $hargaPerolehan,
                'akumulasi_depresiasi' => $akumulasi,
                'nilai_buku' => $nilaiBuku,
                'persen_sisa' => $persenSisa,
            ];
        }

        usort($rows, fn (array $a, array $b): int => $b['nilai_buku'] <=> $a['nilai_buku']);

        $totalUnit = array_sum(array_column($rows, 'jumlah_unit'));
        $totalDipinjam = array_sum(array_column($rows, 'dipinjam'));
        $totalPerolehan = (float) array_sum(array_column($rows, 'harga_perolehan'));
        $totalAkumulasi = (float) array_sum(array_column($rows, 'akumulasi_depresiasi'));
        $totalNilaiBuku = (float) array_sum(array_column($rows, 'nilai_buku'));
        $totalPersenSisa = $totalPerolehan > 0 ? round(($totalNilaiBuku / $totalPerolehan) * 100, 1) : 0.0;

        return [
            'rows' => $rows,
            'totals' => [
                'jumlah_unit' => $totalUnit,
                'dipinjam' => $totalDipinjam,
                'harga_perolehan' => $totalPerolehan,
                'akumulasi_depresiasi' => $totalAkumulasi,
                'nilai_buku' => $totalNilaiBuku,
                'persen_sisa' => $totalPersenSisa,
            ],
        ];
    }
}
