<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Asset extends Model
{
    use SoftDeletes;

    protected $table = 'assets';

    protected $fillable = [
        'kode_aset',
        'nama_aset',
        'kategori_id',
        'lokasi_id',
        'satker_id',
        'merk',
        'model',
        'nomor_seri',
        'tanggal_beli',
        'harga_beli',
        'supplier',
        'nilai_sisa',
        'umur_ekonomis',
        'persen_depresiasi_tahunan',
        'penyesuaian_depresiasi',
        'catatan_depresiasi',
        'status',
        'deskripsi',
        'foto',
        'qr_code_path',
        'dokumen_pembelian',
        'pengguna_id',
    ];

    protected $casts = [
        'tanggal_beli' => 'date',
        'harga_beli' => 'decimal:2',
        'nilai_sisa' => 'decimal:2',
        'persen_depresiasi_tahunan' => 'decimal:2',
        'penyesuaian_depresiasi' => 'array',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $asset): void {
            foreach (['foto', 'dokumen_pembelian'] as $attribute) {
                if (! $asset->isDirty($attribute)) {
                    continue;
                }

                $oldPath = trim((string) ($asset->getOriginal($attribute) ?? ''));
                self::deleteStoredPublicFile($oldPath);
            }
        });

        static::forceDeleted(function (self $asset): void {
            foreach (['foto', 'dokumen_pembelian'] as $attribute) {
                $path = trim((string) ($asset->getOriginal($attribute) ?? $asset->{$attribute} ?? ''));
                self::deleteStoredPublicFile($path);
            }
        });
    }

    protected static function deleteStoredPublicFile(string $path): void
    {
        if ($path === '' || str_contains($path, '..')) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAset::class, 'kategori_id');
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(LokasiAset::class, 'lokasi_id');
    }

    public function satker(): BelongsTo
    {
        return $this->belongsTo(Satker::class, 'satker_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(AssetStatusLog::class, 'asset_id')->orderByDesc('changed_at');
    }

    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class, 'asset_id')->orderByDesc('tanggal_servis');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(PeminjamanAset::class, 'asset_id')->orderByDesc('created_at');
    }

    public function peminjamanAktif(): HasOne
    {
        return $this->hasOne(PeminjamanAset::class, 'asset_id')
            ->where('status', 'Sedang Digunakan')
            ->latestOfMany();
    }

    public function getStatusPenggunaanAttribute(): string
    {
        return $this->peminjamanAktif ? 'Sedang Digunakan' : 'Tersedia';
    }

    public function getKeteranganPenggunaanAttribute(): ?string
    {
        $aktif = $this->peminjamanAktif;
        if (! $aktif) {
            return null;
        }

        $mulai = $aktif->tanggal_mulai ? $aktif->tanggal_mulai->format('d/m/Y') : '-';
        $selesai = $aktif->tanggal_selesai ? $aktif->tanggal_selesai->format('d/m/Y') : '-';

        return "Oleh: {$aktif->nama_peminjam_tampil} ({$mulai} s/d {$selesai})";
    }

    public function getUmurAsetAttribute(): int
    {
        return (int) $this->tanggal_beli->diffInYears(now());
    }

    public function getDasarDepresiasiAttribute(): float
    {
        return max(0, (float) $this->harga_beli - (float) $this->nilai_sisa);
    }

    public function getIsDepresiasiManualAttribute(): bool
    {
        return ! is_null($this->persen_depresiasi_tahunan) || ! empty($this->penyesuaian_depresiasi);
    }

    public function getBebanDepresiasiTahunanAttribute(): float
    {
        if ((int) $this->umur_ekonomis <= 0 || $this->dasar_depresiasi <= 0) {
            return 0;
        }

        if (! is_null($this->persen_depresiasi_tahunan)) {
            $bebanCustom = round((float) $this->harga_beli * ((float) $this->persen_depresiasi_tahunan / 100), 2);

            return min($this->dasar_depresiasi, max(0, $bebanCustom));
        }

        return round($this->dasar_depresiasi / (int) $this->umur_ekonomis, 2);
    }

    public function getBebanDepresiasiBulananAttribute(): float
    {
        if ((int) $this->umur_ekonomis <= 0 || $this->dasar_depresiasi <= 0) {
            return 0;
        }

        if (! is_null($this->persen_depresiasi_tahunan)) {
            return round($this->beban_depresiasi_tahunan / 12, 2);
        }

        return round($this->dasar_depresiasi / ((int) $this->umur_ekonomis * 12), 2);
    }

    public function getPersenDepresiasiTahunanEfektifAttribute(): float
    {
        if (! is_null($this->persen_depresiasi_tahunan)) {
            return round((float) $this->persen_depresiasi_tahunan, 2);
        }

        if ((float) $this->harga_beli <= 0) {
            return 0;
        }

        return round(($this->beban_depresiasi_tahunan / (float) $this->harga_beli) * 100, 2);
    }

    public function getBulanPemakaianAttribute(): int
    {
        if (! $this->tanggal_beli || $this->tanggal_beli->isFuture()) {
            return 0;
        }

        return (int) $this->tanggal_beli->diffInMonths(now());
    }

    public function getAkumulasiDepresiasiAttribute(): float
    {
        if ((int) $this->umur_ekonomis <= 0 || $this->dasar_depresiasi <= 0 || $this->bulan_pemakaian <= 0) {
            return 0;
        }

        if (! empty($this->penyesuaian_depresiasi)) {
            $jadwal = $this->jadwal_depresiasi;
            $tahunPenuh = intdiv($this->bulan_pemakaian, 12);
            $sisaBulan = $this->bulan_pemakaian % 12;
            $total = 0.0;

            for ($i = 0; $i < min($tahunPenuh, count($jadwal)); $i++) {
                $total += (float) $jadwal[$i]['beban_depresiasi'];
            }

            if ($sisaBulan > 0 && isset($jadwal[$tahunPenuh])) {
                $total += round(((float) $jadwal[$tahunPenuh]['beban_depresiasi'] / 12) * $sisaBulan, 2);
            }

            return min($this->dasar_depresiasi, round($total, 2));
        }

        $totalBulanEkonomis = (int) $this->umur_ekonomis * 12;
        if (is_null($this->persen_depresiasi_tahunan) && $this->bulan_pemakaian >= $totalBulanEkonomis) {
            return $this->dasar_depresiasi;
        }

        return min($this->dasar_depresiasi, round($this->beban_depresiasi_bulanan * $this->bulan_pemakaian, 2));
    }

    public function getNilaiBukuSaatIniAttribute(): float
    {
        $hargaBeli = (float) $this->harga_beli;
        $nilaiSisa = (float) $this->nilai_sisa;

        if ($this->dasar_depresiasi <= 0) {
            return $hargaBeli;
        }

        return max($nilaiSisa, $hargaBeli - $this->akumulasi_depresiasi);
    }

    public function getPersentaseNilaiBukuAttribute(): float
    {
        if ((float) $this->harga_beli <= 0) {
            return 0;
        }

        return round(($this->nilai_buku_saat_ini / (float) $this->harga_beli) * 100, 2);
    }

    public function getPersentaseTerdepresiasiAttribute(): float
    {
        if ((float) $this->harga_beli <= 0) {
            return 0;
        }

        return round(max(0, min(100, 100 - $this->persentase_nilai_buku)), 2);
    }

    public function getStatusDepresiasiAttribute(): string
    {
        if (! $this->tanggal_beli || $this->tanggal_beli->isFuture()) {
            return 'Belum Menyusut';
        }

        if ((int) $this->umur_ekonomis <= 0) {
            return 'Habis Masa Ekonomis';
        }

        if ($this->bulan_pemakaian >= ((int) $this->umur_ekonomis * 12) || $this->nilai_buku_saat_ini <= (float) $this->nilai_sisa) {
            return 'Habis Masa Ekonomis';
        }

        return 'Aktif Menyusut';
    }

    public function getJadwalDepresiasiAttribute(): array
    {
        $jadwal = [];
        $umur = (int) $this->umur_ekonomis;
        if ($umur <= 0 || ! $this->tanggal_beli) {
            return $jadwal;
        }

        $hargaBeli = (float) $this->harga_beli;
        $nilaiSisa = (float) $this->nilai_sisa;
        $dasarDepresiasi = max(0, $hargaBeli - $nilaiSisa);
        $bebanTahunan = $this->beban_depresiasi_tahunan;
        $tahunMulai = (int) $this->tanggal_beli->format('Y');
        $hasAnyManual = $this->is_depresiasi_manual;

        $adjustmentsByYear = [];
        foreach ((array) ($this->penyesuaian_depresiasi ?? []) as $item) {
            $tahunKe = (int) ($item['tahun_ke'] ?? 0);
            if ($tahunKe > 0) {
                $adjustmentsByYear[$tahunKe] = $item;
            }
        }

        $nilaiAwal = $hargaBeli;
        $akumulasi = 0.0;

        for ($i = 1; $i <= $umur; $i++) {
            $sisaBisaDisusutkan = max(0, round($nilaiAwal - $nilaiSisa, 2));
            $isAdjusted = false;
            $keterangan = null;

            if (isset($adjustmentsByYear[$i])) {
                $override = $adjustmentsByYear[$i];
                if (isset($override['beban_depresiasi']) && $override['beban_depresiasi'] !== '' && $override['beban_depresiasi'] !== null) {
                    $bebanTarget = (float) $override['beban_depresiasi'];
                } elseif (isset($override['persen_depresiasi']) && $override['persen_depresiasi'] !== '' && $override['persen_depresiasi'] !== null) {
                    $bebanTarget = round($hargaBeli * ((float) $override['persen_depresiasi'] / 100), 2);
                } else {
                    $bebanTarget = $bebanTahunan;
                }

                $beban = min($sisaBisaDisusutkan, max(0, round($bebanTarget, 2)));
                $isAdjusted = true;
                $keterangan = $override['keterangan'] ?? null;
            } elseif ($i === $umur && ! $hasAnyManual) {
                $beban = $sisaBisaDisusutkan;
            } else {
                $beban = min($bebanTahunan, $sisaBisaDisusutkan);
            }

            $akumulasi = min($dasarDepresiasi, round($akumulasi + $beban, 2));
            $nilaiAkhir = max($nilaiSisa, round($nilaiAwal - $beban, 2));
            $persenBaris = $hargaBeli > 0 ? round(($beban / $hargaBeli) * 100, 2) : 0;
            $tahunKalender = $tahunMulai + $i - 1;

            $jadwal[] = [
                'tahun_ke' => $i,
                'tahun_kalender' => $tahunKalender,
                'nilai_awal' => $nilaiAwal,
                'persen_depresiasi' => $persenBaris,
                'beban_depresiasi' => $beban,
                'akumulasi_depresiasi' => $akumulasi,
                'nilai_akhir' => $nilaiAkhir,
                'is_adjusted' => $isAdjusted,
                'is_current_year' => $tahunKalender === now()->year,
                'keterangan' => $keterangan,
            ];

            $nilaiAwal = $nilaiAkhir;
        }

        return $jadwal;
    }

    public function scopeAktifMenyusut(Builder $query): Builder
    {
        $driver = $query->getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            return $query->whereRaw("date(tanggal_beli, '+' || umur_ekonomis || ' years') > date('now')")
                ->whereDate('tanggal_beli', '<=', now());
        }

        return $query->whereRaw('DATE_ADD(tanggal_beli, INTERVAL umur_ekonomis YEAR) > CURDATE()')
            ->whereDate('tanggal_beli', '<=', now());
    }

    public function scopeHabisMasaEkonomis(Builder $query): Builder
    {
        $driver = $query->getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            return $query->whereRaw("date(tanggal_beli, '+' || umur_ekonomis || ' years') <= date('now')");
        }

        return $query->whereRaw('DATE_ADD(tanggal_beli, INTERVAL umur_ekonomis YEAR) <= CURDATE()');
    }

    public function getTotalBiayaMaintenanceAttribute(): float
    {
        return $this->maintenanceLogs()->sum('biaya');
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status) {
            'Baik' => 'success',
            'Rusak' => 'danger',
            'Hilang' => 'warning',
            'Diperbaiki' => 'info',
            'Dihapuskan' => 'gray',
            default => 'gray',
        };
    }
}
