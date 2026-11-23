# Design Document: Peningkatan UI View Aset & Fitur Depresiasi Persentase Tahunan yang Dapat Disesuaikan

## 1. Intent & Why
Pengelola aset di UPT Infrastruktur dan Jaringan Komputer membutuhkan tampilan halaman **Lihat Aset** (`ViewAsset`) yang lebih modern dan informatif, khususnya untuk fitur depresiasi agar:
1. Menampilkan **persentase (%) penyusutan tahunan** secara eksplisit baik pada ringkasan maupun pada setiap baris tabel jadwal penyusutan tahunan.
2. Menyediakan kemampuan **penyesuaian/edit nilai depresiasi** langsung dari halaman Lihat Aset apabila hasil rumus Garis Lurus otomatis tidak sesuai dengan kondisi riil aset di lapangan (misalnya perangkat mengalami kerusakan fisik lebih cepat atau penilaian ulang kondisi).

## 2. Goals & Non-Goals

### Goals
- Menambahkan 3 kolom opsional pada tabel `assets` melalui migrasi baru:
  - `persen_depresiasi_tahunan` (`decimal(5,2)`, nullable): tarif penyusutan tahunan kustom (%) terhadap harga beli.
  - `penyesuaian_depresiasi` (`json`, nullable): daftar penyesuaian beban/persentase penyusutan per baris tahun beserta keterangannya.
  - `catatan_depresiasi` (`text`, nullable): catatan alasan penyesuaian manual di lapangan.
- Memperbarui kalkulasi pada model `Asset`:
  - Menambahkan accessor `persen_depresiasi_tahunan_efektif`, `persentase_terdepresiasi`, dan `is_depresiasi_manual`.
  - Mendukung kalkulasi jadwal tahunan yang otomatis menerapkan override per tahun (dan persentase kustom), sambil tetap menjaga nilai buku tidak pernah turun di bawah `nilai_sisa`.
  - Menyertakan kolom `persen_depresiasi`, `is_adjusted`, `is_current_year`, dan `keterangan` di setiap baris `jadwal_depresiasi`.
  - Menghitung `akumulasi_depresiasi` dan `nilai_buku_saat_ini` secara akurat mengikuti penyesuaian per tahun apabila ada.
- Merancang ulang tampilan bagian depresiasi pada halaman `ViewAsset`:
  - Kartu ringkasan KPI modern (Harga Perolehan, Tarif Penyusutan Tahunan % + nominal per tahun/bulan, Akumulasi Penyusutan, dan Nilai Buku Saat Ini) lengkap dengan **Progress Bar Penyusutan** dan badge mode (**Otomatis – Garis Lurus** vs **Disesuaikan Manual**).
  - Tabel **Jadwal Penyusutan Tahunan** yang diperkaya kolom **Penyusutan (%)**, penyorotan (*highlight*) baris tahun berjalan, badge **Diubah** untuk baris manual, keterangan lapangan, serta baris ringkasan **Total**.
- Menambahkan aksi langsung di header halaman `ViewAsset`:
  - Tombol **Sesuaikan Depresiasi** (modal dengan form parameter + Repeater per tahun yang reaktif antara `%` dan `Rp`, serta catatan lapangan).
  - Tombol **Reset Otomatis** (muncul saat aset memiliki penyesuaian manual) untuk mengembalikan perhitungan ke rumus Garis Lurus standar.
- Menambahkan *feature tests* otomatis untuk memverifikasi perhitungan persentase tahunan, penyimpanan override manual, reset otomatis, dan tampilan halaman `ViewAsset`.

### Non-Goals
- Tidak menghapus metode Garis Lurus bawaan; penyesuaian manual bersifat opsional (*override*) dan dapat dikembalikan ke otomatis kapan saja.
- Tidak mengubah struktur relasi peminjaman atau maintenance yang sudah berjalan.

## 3. Pendekatan yang Dipertimbangkan

- **Pendekatan 1 (Dipilih): Redesign UI Depresiasi + Penyesuaian Fleksibel (Parameter Aset & Override Per Baris Tahun)**
  - Menyimpan override pada 3 kolom ringan di tabel `assets` (termasuk JSON `penyesuaian_depresiasi`).
  - *Trade-off*: Sedikit lebih banyak logika rekalkulasi jadwal, namun sangat fleksibel menghadapi variasi kondisi lapangan per tahun dan sangat nyaman dipakai lewat satu modal di `ViewAsset`.
- **Pendekatan 2: Override Tunggal Nilai Buku / Persen Global Saja**
  - *Trade-off*: Lebih sederhana, tetapi tidak bisa membedakan persentase penyusutan antar tahun apabila pada tahun tertentu terjadi kerusakan berat.

## 4. Desain Skema & Perhitungan

### Perubahan Tabel `assets`
- `persen_depresiasi_tahunan` `decimal(5, 2) nullable`
- `penyesuaian_depresiasi` `json nullable` — struktur per item:
  ```json
  [
    {
      "tahun_ke": 1,
      "persen_depresiasi": 20.00,
      "beban_depresiasi": 2000000,
      "keterangan": "Kondisi normal"
    }
  ]
  ```
- `catatan_depresiasi` `text nullable`

### Logika Perhitungan
1. **Tarif Penyusutan Tahunan Efektif (%)**:
   - Jika `persen_depresiasi_tahunan` diisi: gunakan nilai tersebut.
   - Jika kosong: `(beban_depresiasi_tahunan / harga_beli) * 100`.
2. **Jadwal Penyusutan Tahunan**:
   - Untuk setiap tahun $i = 1 \dots \text{umur\_ekonomis}$:
     - Jika ada override pada `penyesuaian_depresiasi` untuk `tahun_ke = i`, gunakan `beban_depresiasi` tersebut (dibatasi maksimal `nilai_awal - nilai_sisa` dan minimal `0`), tandai `is_adjusted = true`.
     - Jika tidak ada override, gunakan beban tahunan efektif (pada tahun terakhir disesuaikan ke `nilai_sisa` jika tidak ada override manual).
     - Hitung `persen_depresiasi = harga_beli > 0 ? round((beban / harga_beli) * 100, 2) : 0`.
3. **Akumulasi Depresiasi Saat Ini**:
   - Jika terdapat `penyesuaian_depresiasi` (override per tahun), akumulasi dihitung berdasarkan jumlah beban tahun penuh yang sudah lewat ditambah proporsi bulan berjalan dari tahun aktif di `jadwal_depresiasi`, dibatasi maksimal `dasar_depresiasi`.
   - Jika tidak ada override per tahun, menggunakan beban bulanan efektif $\times$ bulan pemakaian, dibatasi maksimal `dasar_depresiasi`.

## 5. Verifikasi & Pengujian
- Buat/perbarui test di `tests/Feature/ViewAssetDepreciationTest.php` dan `tests/Feature/AssetDepreciationCalculationTest.php`:
  1. Verifikasi perhitungan `persen_depresiasi_tahunan_efektif` dan kolom `persen_depresiasi` pada setiap baris jadwal.
  2. Verifikasi override `persen_depresiasi_tahunan` dan override per baris tahun (`penyesuaian_depresiasi`) mengubah jadwal, akumulasi, dan nilai buku saat ini dengan tepat dan tetap menghormati batas `nilai_sisa`.
  3. Verifikasi aksi Filament `sesuaikan_depresiasi` dan `reset_depresiasi` pada `ViewAsset`.
  4. Verifikasi tampilan komponen baru (persentase tahunan, progress bar, badge mode, dan tabel jadwal) ter-render tanpa error.
