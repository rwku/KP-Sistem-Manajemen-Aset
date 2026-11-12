# Design Document: Kalkulasi Depresiasi & Status Penyusutan Aset

## 1. Intent & Why
Aplikasi inventaris aset membutuhkan perhitungan depresiasi (penyusutan nilai barang) otomatis agar pengelola aset dapat:
1. Mengetahui beban penyusutan tahunan dan bulanan dari setiap aset.
2. Memantau akumulasi penyusutan dan nilai buku terkini (*current book value*) secara *real-time* tanpa penghitungan manual.
3. Melihat aset mana saja yang nilainya sedang aktif menyusut atau yang sudah habis masa ekonomisnya melalui tab filter di halaman daftar aset.
4. Melihat rincian tabel jadwal penyusutan dari tahun ke tahun (*depreciation schedule*) pada halaman detail aset.

## 2. Goals & Non-Goals

### Goals
- Mengimplementasikan rumus perhitungan depresiasi metode **Garis Lurus (*Straight-Line Method*)** pada model `Asset`.
- Menyediakan *computed attributes* pada model `Asset`:
  - `beban_depresiasi_tahunan`: $(Harga\ Beli - Nilai\ Sisa) / Umur\ Ekonomis$.
  - `beban_depresiasi_bulanan`: $(Harga\ Beli - Nilai\ Sisa) / (Umur\ Ekonomis \times 12)$.
  - `bulan_pemakaian`: jumlah bulan sejak `tanggal_beli` hingga hari ini.
  - `akumulasi_depresiasi`: total penyusutan hingga saat ini (maksimal $Harga\ Beli - Nilai\ Sisa$).
  - `nilai_buku_saat_ini`: $Harga\ Beli - Akumulasi\ Depresiasi$ (minimal $Nilai\ Sisa$).
  - `persentase_nilai_buku`: persentase sisa nilai buku terhadap harga beli.
  - `status_depresiasi`: `'Aktif Menyusut'` (belum habis masa ekonomis) atau `'Habis Masa Ekonomis'` (sudah mencapai nilai sisa/residu) atau `'Belum Menyusut'`.
  - `jadwal_depresiasi`: rincian simulasi depresiasi per tahun dari tahun ke-1 hingga akhir umur ekonomis.
- Menyediakan query scope pada `Asset`:
  - `scopeAktifMenyusut()`: aset yang umur pemakaiannya belum melebihi umur ekonomis.
  - `scopeHabisMasaEkonomis()`: aset yang umur pemakaiannya sudah melebihi umur ekonomis.
- Menampilkan kolom nilai buku dan status penyusutan pada tabel daftar aset ([`AssetResource`](file:///c:/laragon/www/KP/app/Filament/Resources/AssetResource.php)).
- Menambahkan tab filter status depresiasi pada [`ListAssets`](file:///c:/laragon/www/KP/app/Filament/Resources/AssetResource/Pages/ListAssets.php):
  - Tab **Aktif Menyusut** (aset yang sedang mengalami penyusutan nilai).
  - Tab **Habis Umur Ekonomis** (aset yang nilai bukunya sudah mencapai nilai sisa).
- Menampilkan rincian kalkulasi dan tabel jadwal penyusutan tahunan pada halaman detail ([`ViewAsset`](file:///c:/laragon/www/KP/app/Filament/Resources/AssetResource/Pages/ViewAsset.php)).
- Melengkapi pengujian otomatis (*automated feature tests*) untuk kalkulasi matematika, filter tab, dan rendering halaman.

### Non-Goals
- Tidak mengubah kolom database yang sudah ada (tabel `assets` sudah memiliki `harga_beli`, `nilai_sisa`, `umur_ekonomis`, dan `tanggal_beli`).
- Tidak menerapkan metode depresiasi saldo menurun ganda (*double declining*) kecuali diminta secara spesifik nantinya (standar instansi umum adalah garis lurus).

## 3. Pendekatan yang Dipertimbangkan

- **Pendekatan 1 (Dipilih): Kalkulasi Otomatis + Kolom Nilai Buku + Tab Filter Status + Tabel Jadwal di Detail Aset**
  - Mengkalkulasi nilai secara dinamis dari data `harga_beli`, `nilai_sisa`, `umur_ekonomis`, dan `tanggal_beli`.
  - Memberikan visualisasi lengkap di detail aset dan tab filter langsung di daftar aset.
  - *Trade-off*: Membutuhkan penambahan accessor, tab query, dan komponen view jadwal di detail aset, namun sangat akurat dan tidak memerlukan cron job atau migrasi tabel baru.
- **Pendekatan 2: Ringkasan Nilai Buku Sederhana (Hanya Angka Saat Ini)**
  - Hanya menampilkan kolom nilai buku hari ini di tabel tanpa breakdown jadwal tahunan.
  - *Trade-off*: Tidak memenuhi kebutuhan pengguna yang ingin *"melihat perhitungan penyusutan nilai aset"*.

## 4. Rincian Rumus & Kalkulasi (Metode Garis Lurus)

Misalkan:
- $H$ = `harga_beli` (Rp)
- $S$ = `nilai_sisa` (Rp)
- $U$ = `umur_ekonomis` (Tahun)
- $T$ = `tanggal_beli`
- $N$ = `now()`

1. **Dasar Penyusutan ($D_{base}$)**:
   $$D_{base} = \max(0, H - S)$$
2. **Penyusutan per Tahun ($D_{tahun}$)**:
   $$D_{tahun} = U > 0 ? (D_{base} / U) : 0$$
3. **Penyusutan per Bulan ($D_{bulan}$)**:
   $$D_{bulan} = U > 0 ? (D_{base} / (U \times 12)) : 0$$
4. **Bulan Pemakaian ($M$)**:
   Selisih bulan antara $T$ dan $N$. Jika $T > N$, maka $M = 0$.
5. **Akumulasi Penyusutan ($A$)**:
   $$A = \min(D_{base}, D_{bulan} \times M)$$
6. **Nilai Buku Saat Ini ($NB$)**:
   $$NB = \max(S, H - A)$$
7. **Jadwal Penyusutan Tahunan**:
   Untuk tahun ke-$i$ ($i = 1 \dots U$):
   - Tahun Kalender: $\text{Year}(T) + i - 1$
   - Nilai Awal Tahun: $H - ((i - 1) \times D_{tahun})$
   - Beban Penyusutan: $D_{tahun}$ (disesuaikan pada tahun terakhir agar pas dengan $S$)
   - Akumulasi Depresiasi: $\min(D_{base}, i \times D_{tahun})$
   - Nilai Akhir Buku: $\max(S, H - (i \times D_{tahun}))$

## 5. Tampilan Filament UI

1. **Tabel [`AssetResource`](file:///c:/laragon/www/KP/app/Filament/Resources/AssetResource.php)**:
   - Kolom `Nilai Buku Saat Ini`: format mata uang IDR dengan deskripsi persentase sisa nilai.
   - Kolom `Status Depresiasi`: badge warna warning (`Aktif Menyusut`) atau gray (`Habis Umur Ekonomis`).
2. **Tab [`ListAssets`](file:///c:/laragon/www/KP/app/Filament/Resources/AssetResource/Pages/ListAssets.php)**:
   - Tab `Aktif Menyusut` dengan icon `heroicon-m-arrow-trending-down`.
   - Tab `Habis Umur Ekonomis` dengan icon `heroicon-m-archive-box`.
3. **Detail [`ViewAsset`](file:///c:/laragon/www/KP/app/Filament/Resources/AssetResource/Pages/ViewAsset.php)**:
   - Section **Kalkulasi Depresiasi**:
     - Beban Depresiasi / Tahun, Beban Depresiasi / Bulan, Akumulasi Depresiasi, Nilai Buku Terkini, Status Depresiasi.
   - Section / View **Jadwal Penyusutan Tahunan**:
     - Tabel interaktif/rapi yang menampilkan simulasi penurunan nilai tahun demi tahun hingga umur ekonomis berakhir.

## 6. Verifikasi & Pengujian
- Buat file test `tests/Feature/AssetDepreciationTest.php`:
  1. Verifikasi kalkulasi matematis beban tahunan, bulanan, akumulasi, dan nilai buku saat ini.
  2. Verifikasi status depresiasi berubah menjadi 'Habis Masa Ekonomis' saat usia aset $\ge$ umur ekonomis.
  3. Verifikasi jadwal depresiasi tahunan menghasilkan baris tabel yang sesuai dan nilai akhir sama dengan nilai sisa.
  4. Verifikasi tab filter di `ListAssets` menyaring aset sesuai status depresiasi.
  5. Verifikasi halaman `ViewAsset` berhasil merender informasi kalkulasi depresiasi.

