# Design Document: Fitur Pencatatan Status & Riwayat Penggunaan Aset

## 1. Intent & Why
Pengguna membutuhkan pencatatan status penggunaan aset pada sistem inventaris sehingga diketahui secara jelas:
1. Kapan aset digunakan (rentang tanggal mulai s/d tanggal selesai).
2. Siapa yang menggunakan aset tersebut (pengguna/peminjam).
3. Status operasional aset (apakah sedang digunakan atau tersedia) tanpa menghilangkan histori peminjaman sebelumnya.

## 2. Goals & Non-Goals

### Goals
- Membuat tabel dan model riwayat peminjaman/penggunaan aset (`peminjaman_aset`).
- Menghubungkan aset dengan data penggunaan aktif dan riwayat peminjaman.
- Menampilkan status penggunaan pada tabel utama `AssetResource`:
  - Badge ketersediaan (`Tersedia` vs `Sedang Digunakan`).
  - Keterangan tanggal rentang penggunaan (`tgl_mulai` s/d `tgl_selesai`) dan nama peminjam.
- Menyediakan aksi langsung pada tabel aset:
  - Aksi **Gunakan / Pinjam Aset** untuk membuat catatan peminjaman baru (tersedia jika aset sedang tidak dipinjam).
  - Aksi **Kembalikan Aset** untuk menyelesaikan penggunaan aset yang sedang aktif.
- Menyediakan tab riwayat peminjaman (**Peminjaman / Penggunaan**) di halaman detail aset melalui Relation Manager.
- Menyediakan menu navigasi **Peminjaman Aset** di bawah grup "Manajemen Aset" untuk mengelola dan memonitor seluruh penggunaan aset secara terpusat.
- Membuat automated feature tests untuk memastikan fitur berjalan sesuai spesifikasi.

### Non-Goals
- Tidak mengubah status kondisi fisik dasar (`Baik`, `Rusak`, `Hilang`, `Diperbaiki`, `Dihapuskan`) yang sudah ada di tabel `assets`, melainkan membedakan status fisik dengan status operasional/penggunaan (`Tersedia` / `Sedang Digunakan`).
- Tidak membuat alur persetujuan (approval workflow) bertingkat yang rumit jika belum dibutuhkan.

## 3. Pendekatan yang Dipertimbangkan (Approaches)

- **Pendekatan 1 (Dipilih): Modul Riwayat Penggunaan / Peminjaman Aset (Dedicated Model & Relation)**
  - Menggunakan tabel terpisah `peminjaman_aset` yang mencatat setiap transaksi peminjaman.
  - *Trade-off*: Membutuhkan migrasi baru dan beberapa komponen Filament, namun data historis tersimpan rapi, ada audit trail, dan selaras dengan pola `MaintenanceLog` yang sudah ada di aplikasi.
- **Pendekatan 2: Tambah Kolom In-Place di Tabel `assets`**
  - Hanya menambahkan kolom status 'Digunakan' dan tanggal mulai/selesai di tabel `assets`.
  - *Trade-off*: Cepat dibuat, tetapi data peminjaman lama akan hilang/tertimpa setiap kali aset dikembalikan atau dipinjam ulang.

Pendekatan 1 dipilih karena memenuhi seluruh kebutuhan bisnis pengelolaan aset organisasi/institusi secara berkelanjutan.

## 4. Desain Skema Database & Model

### Tabel `peminjaman_aset`
- `id`: unsigned big integer (PK)
- `asset_id`: foreignId referensi ke tabel `assets` (cascade on delete)
- `peminjam_id`: foreignId nullable referensi ke tabel `users` (set null on delete) untuk pengguna internal terdaftar
- `nama_peminjam`: string (opsional jika peminjam pihak luar / bukan akun user)
- `tanggal_mulai`: date
- `tanggal_selesai`: date (rencana tanggal selesai/pengembalian)
- `tanggal_kembali`: date, nullable (tanggal pengembalian aktual)
- `status`: enum `['Sedang Digunakan', 'Sudah Dikembalikan']` default `'Sedang Digunakan'`
- `keperluan`: text, nullable (tujuan penggunaan)
- `catatan`: text, nullable
- `created_by`: foreignId nullable referensi ke tabel `users` (admin yang memproses)
- `timestamps`

### Relasi Model
- `Asset` hasMany `PeminjamanAset` (`peminjaman()`)
- `Asset` hasOne `PeminjamanAset` (`peminjamanAktif()`) yang memfilter status `'Sedang Digunakan'`
- `PeminjamanAset` belongsTo `Asset`
- `PeminjamanAset` belongsTo `User` sebagai `peminjam`
- `PeminjamanAset` belongsTo `User` sebagai `petugas` (`created_by`)

## 5. Tampilan & Interaksi Filament

1. **Tabel `AssetResource`**:
   - Kolom status penggunaan:
     - Jika `peminjamanAktif` ada: Badge warna warning/info `Sedang Digunakan`, dengan deskripsi: *"Oleh: [Nama] | [dd/mm/yyyy] s/d [dd/mm/yyyy]"*.
     - Jika tidak ada: Badge warna success `Tersedia`.
   - Action `pinjam`: Muncul jika aset sedang `Tersedia` (dan kondisi fisik `Baik`). Form modal meminta input: peminjam (user atau nama), tanggal mulai, tanggal selesai, keperluan.
   - Action `kembalikan`: Muncul jika aset sedang `Sedang Digunakan`. Form modal konfirmasi tanggal kembali aktual dan catatan kondisi saat dikembalikan.

2. **Tab Detail Aset (`PeminjamanAsetRelationManager`)**:
   - Menampilkan tabel riwayat peminjaman untuk aset tersebut (No, Peminjam, Tgl Mulai, Tgl Selesai, Tgl Kembali, Status, Keperluan, Catatan).

3. **Menu `PeminjamanAsetResource`**:
   - Ditempatkan di navigasi `Manajemen Aset`.
   - Menyediakan filter status (`Sedang Digunakan`, `Sudah Dikembalikan`), pencarian berdasarkan nama aset dan peminjam, serta export jika diperlukan.

## 6. Verifikasi & Pengujian
- Buat feature test `PeminjamanAsetTest` untuk memverifikasi:
  1. Pencatatan peminjaman aset baru berhasil dan status penggunaan aset terdeteksi sebagai `Sedang Digunakan`.
  2. Pengembalian aset berhasil memperbarui `tanggal_kembali` dan status peminjaman menjadi `Sudah Dikembalikan`, sehingga status aset kembali menjadi `Tersedia`.
  3. Validasi bahwa aset yang sedang dipinjam tidak dapat dipinjam kembali secara bersamaan.

