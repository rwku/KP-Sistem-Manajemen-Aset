<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use SoftDeletes;

    protected $table = 'assets';

    protected $fillable = [
        'kode_aset',
        'nama_aset',
        'kategori_id',
        'lokasi_id',
        'merk',
        'model',
        'nomor_seri',
        'tanggal_beli',
        'harga_beli',
        'supplier',
        'nilai_sisa',
        'umur_ekonomis',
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
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAset::class, 'kategori_id');
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(LokasiAset::class, 'lokasi_id');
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

    public function getBebanDepresiasiTahunanAttribute(): float
    {
        if ((int) $this->umur_ekonomis <= 0) {
            return 0;
        }

        return round($this->dasar_depresiasi / (int) $this->umur_ekonomis, 2);
    }

    public function getBebanDepresiasiBulananAttribute(): float
    {
        if ((int) $this->umur_ekonomis <= 0) {
            return 0;
        }

        return round($this->dasar_depresiasi / ((int) $this->umur_ekonomis * 12), 2);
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
        if ((int) $this->umur_ekonomis <= 0 || $this->dasar_depresiasi <= 0) {
            return 0;
        }

        $totalBulanEkonomis = (int) $this->umur_ekonomis * 12;
        if ($this->bulan_pemakaian >= $totalBulanEkonomis) {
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
        $bebanTahunan = $umur > 0 ? round($dasarDepresiasi / $umur, 2) : 0;
        $tahunMulai = (int) $this->tanggal_beli->format('Y');

        $nilaiAwal = $hargaBeli;
        $akumulasi = 0;

        for ($i = 1; $i <= $umur; $i++) {
            if ($i === $umur) {
                $beban = max(0, $nilaiAwal - $nilaiSisa);
                $akumulasi = $dasarDepresiasi;
                $nilaiAkhir = $nilaiSisa;
            } else {
                $beban = min($bebanTahunan, max(0, $nilaiAwal - $nilaiSisa));
                $akumulasi = round($akumulasi + $beban, 2);
                $nilaiAkhir = max($nilaiSisa, round($nilaiAwal - $beban, 2));
            }

            $jadwal[] = [
                'tahun_ke' => $i,
                'tahun_kalender' => $tahunMulai + $i - 1,
                'nilai_awal' => $nilaiAwal,
                'beban_depresiasi' => $beban,
                'akumulasi_depresiasi' => $akumulasi,
                'nilai_akhir' => $nilaiAkhir,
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
