# Fitur Status & Riwayat Penggunaan Aset Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menambahkan sistem pencatatan status dan riwayat penggunaan aset (`PeminjamanAset`) sehingga status aset menampilkan keterangan sedang digunakan pada rentang tanggal tertentu oleh pengguna/peminjam terkait, serta riwayat historis tersimpan rapi.

**Architecture:** Membuat tabel dan model `PeminjamanAset` yang berelasi dengan `Asset` dan `User`. Menghubungkan relasi aktif ke `Asset` untuk menampilkan status operasional (`Tersedia` vs `Sedang Digunakan`) beserta rincian peminjam dan tanggalnya di tabel `AssetResource`. Menambahkan aksi pinjam/kembalikan, Relation Manager riwayat penggunaan pada detail aset, serta resource mandiri `PeminjamanAsetResource`.

**Tech Stack:** PHP 8.3, Laravel 11, Filament v3/v4, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-10-penggunaan-aset-design.md`

## Global Constraints

- PHP 8.3 dengan constructor property promotion dan return types eksplisit.
- Menjalankan Pint code formatting: `vendor/bin/pint --format agent` di setiap akhir task.
- Menjalankan pengujian lokal dengan PHPUnit: `php artisan test --filter=...`.
- Penamaan relasi dan model konsisten dengan konvensi Laravel dan project (misal `PeminjamanAset`, `MaintenanceLog`).

## Review Focus

1. Aset yang sedang berstatus `Sedang Digunakan` tidak boleh dapat dipinjam kembali secara tumpang tindih sebelum dikembalikan.
2. Form peminjaman mendukung peminjam dari `User` sistem maupun input manual `nama_peminjam` untuk pihak luar/tamu.
3. Saat dikembalikan (`kembalikan`), status berubah menjadi `Sudah Dikembalikan`, `tanggal_kembali` tercatat, dan status aset di tabel otomatis kembali menjadi `Tersedia`.
4. Format tampilan tanggal konsisten (`d/m/Y`) pada badge deskripsi di tabel dan riwayat relation manager.
5. Soft-delete atau penghapusan data tidak memicu query null exception pada relasi `asset` atau `peminjam`.

---

### Task 1: Migrasi Database dan Model `PeminjamanAset`

**Files:**
- Create: `database/migrations/2026_11_10_000001_create_peminjaman_aset_table.php`
- Create: `app/Models/PeminjamanAset.php`
- Test: `tests/Feature/PeminjamanAsetModelTest.php`

**Interfaces:**
- Consumes: Model `Asset`, Model `User`.
- Produces: Model `PeminjamanAset` dengan fillable, casts, relasi `asset()`, `peminjam()`, `createdBy()`, accessor `nama_peminjam_tampil`, dan method `kembalikan(?string $catatan, ?string $tanggalKembali): bool`.

- [ ] **Step 1: Write the failing model test**
Create `tests/Feature/PeminjamanAsetModelTest.php` testing creation of `PeminjamanAset`, relations to `Asset` and `User`, accessor `nama_peminjam_tampil`, and method `kembalikan()`.

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test --filter=PeminjamanAsetModelTest`
Expected: FAIL (Class or table does not exist).

- [ ] **Step 3: Create migration and implement `PeminjamanAset`**
Create migration `create_peminjaman_aset_table` with columns:
`id`, `asset_id`, `peminjam_id`, `nama_peminjam`, `tanggal_mulai`, `tanggal_selesai`, `tanggal_kembali`, `status`, `keperluan`, `catatan`, `created_by`, `timestamps`.
Run migration: `php artisan migrate`.
Create `app/Models/PeminjamanAset.php` with relations, scopes, and helper methods.

- [ ] **Step 4: Run test to verify it passes**
Run: `php artisan test --filter=PeminjamanAsetModelTest`
Expected: PASS.

- [ ] **Step 5: Format code & commit**
Run Pint and commit:
`git add database/migrations app/Models/PeminjamanAset.php tests/Feature/PeminjamanAsetModelTest.php`
`git commit -m "feat: add peminjaman_aset migration, model and unit tests"`

---

### Task 2: Integrasi Relasi dan Status Penggunaan pada Model `Asset`

**Files:**
- Modify: `app/Models/Asset.php`
- Test: `tests/Feature/AssetPenggunaanRelationTest.php`

**Interfaces:**
- Consumes: `PeminjamanAset` dari Task 1.
- Produces: Relasi `peminjaman(): HasMany`, `peminjamanAktif(): HasOne`, accessor `status_penggunaan` (`'Tersedia'` / `'Sedang Digunakan'`), accessor `keterangan_penggunaan` (`"Oleh: {nama} ({tgl_mulai} s/d {tgl_selesai})"`).

- [ ] **Step 1: Write the failing test for Asset relations & accessors**
Create `tests/Feature/AssetPenggunaanRelationTest.php` testing that when an asset has no active loan, `status_penggunaan` is `'Tersedia'` and `keterangan_penggunaan` is null; when an active loan exists, `status_penggunaan` is `'Sedang Digunakan'` and `keterangan_penggunaan` contains the user's name and dates.

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test --filter=AssetPenggunaanRelationTest`
Expected: FAIL (methods or attributes do not exist).

- [ ] **Step 3: Update `app/Models/Asset.php`**
Add relations `peminjaman()`, `peminjamanAktif()`, and computed accessors `getStatusPenggunaanAttribute()` and `getKeteranganPenggunaanAttribute()`.

- [ ] **Step 4: Run test to verify it passes**
Run: `php artisan test --filter=AssetPenggunaanRelationTest`
Expected: PASS.

- [ ] **Step 5: Format code & commit**
Run Pint and commit:
`git add app/Models/Asset.php tests/Feature/AssetPenggunaanRelationTest.php`
`git commit -m "feat: add peminjaman relationships and status_penggunaan accessors to Asset model"`

---

### Task 3: Tambah Kolom Status Penggunaan dan Aksi Pinjam & Kembalikan pada `AssetResource`

**Files:**
- Modify: `app/Filament/Resources/AssetResource.php`
- Test: `tests/Feature/AssetResourceUsageActionsTest.php`

**Interfaces:**
- Consumes: Relasi dan atribut `status_penggunaan` dari Task 2.
- Produces:
  - Kolom `status_penggunaan` di tabel `AssetResource` dengan badge dan deskripsi tanggal serta peminjam.
  - TableAction `pinjam` (modal form peminjaman aset baru).
  - TableAction `kembalikan` (modal form pengembalian aset).

- [ ] **Step 1: Write the failing test for AssetResource usage actions and rendering**
Create `tests/Feature/AssetResourceUsageActionsTest.php` testing that the asset list renders the usage status column and that actions `pinjam` and `kembalikan` can be executed successfully.

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test --filter=AssetResourceUsageActionsTest`
Expected: FAIL (actions or columns not found).

- [ ] **Step 3: Update `AssetResource.php`**
Add `status_penggunaan` column to table definition.
Add TableAction `pinjam`: modal with `peminjam_id`, `nama_peminjam`, `tanggal_mulai`, `tanggal_selesai`, `keperluan`. Validates that asset is not already borrowed.
Add TableAction `kembalikan`: modal with `tanggal_kembali`, `catatan`.

- [ ] **Step 4: Run test to verify it passes**
Run: `php artisan test --filter=AssetResourceUsageActionsTest`
Expected: PASS.

- [ ] **Step 5: Format code & commit**
Run Pint and commit:
`git add app/Filament/Resources/AssetResource.php tests/Feature/AssetResourceUsageActionsTest.php`
`git commit -m "feat: add usage status column and pinjam/kembalikan actions to AssetResource"`

---

### Task 4: Tambah `PeminjamanAsetRelationManager` pada Halaman Detail Aset

**Files:**
- Create: `app/Filament/Resources/AssetResource/RelationManagers/PeminjamanAsetRelationManager.php`
- Modify: `app/Filament/Resources/AssetResource.php` (`getRelationManagers()`)
- Test: `tests/Feature/PeminjamanAsetRelationManagerTest.php`

**Interfaces:**
- Consumes: Relasi `peminjaman` pada `Asset`.
- Produces: RelationManager tab pada `ViewAsset` / `EditAsset` yang menampilkan tabel riwayat peminjaman aset beserta tombol pengembalian untuk peminjaman aktif.

- [ ] **Step 1: Write the failing test for RelationManager**
Create `tests/Feature/PeminjamanAsetRelationManagerTest.php` verifying that `PeminjamanAsetRelationManager` is registered on `AssetResource` and renders table data.

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test --filter=PeminjamanAsetRelationManagerTest`
Expected: FAIL (class does not exist or relation manager not registered).

- [ ] **Step 3: Implement `PeminjamanAsetRelationManager` and register in `AssetResource`**
Create `app/Filament/Resources/AssetResource/RelationManagers/PeminjamanAsetRelationManager.php`.
Register in `AssetResource::getRelationManagers()`.

- [ ] **Step 4: Run test to verify it passes**
Run: `php artisan test --filter=PeminjamanAsetRelationManagerTest`
Expected: PASS.

- [ ] **Step 5: Format code & commit**
Run Pint and commit:
`git add app/Filament/Resources/AssetResource/RelationManagers/PeminjamanAsetRelationManager.php app/Filament/Resources/AssetResource.php tests/Feature/PeminjamanAsetRelationManagerTest.php`
`git commit -m "feat: add PeminjamanAsetRelationManager to AssetResource"`

---

### Task 5: Buat Resource Mandiri `PeminjamanAsetResource` untuk Monitoring Terpusat

**Files:**
- Create: `app/Filament/Resources/PeminjamanAsetResource.php`
- Create: `app/Filament/Resources/PeminjamanAsetResource/Pages/ListPeminjamanAsets.php`
- Create: `app/Filament/Resources/PeminjamanAsetResource/Pages/CreatePeminjamanAset.php`
- Create: `app/Filament/Resources/PeminjamanAsetResource/Pages/EditPeminjamanAset.php`
- Test: `tests/Feature/PeminjamanAsetResourceTest.php`

**Interfaces:**
- Consumes: Model `PeminjamanAset`.
- Produces: Filament resource di menu `Manajemen Aset` dengan tabel daftar peminjaman, filter status (`Sedang Digunakan`, `Sudah Dikembalikan`), dan form input/edit.

- [ ] **Step 1: Write the failing test for PeminjamanAsetResource**
Create `tests/Feature/PeminjamanAsetResourceTest.php` verifying that the list page and create page render for authenticated admin.

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test --filter=PeminjamanAsetResourceTest`
Expected: FAIL.

- [ ] **Step 3: Implement `PeminjamanAsetResource` and its Pages**
Implement form schema (pilih aset, peminjam/nama peminjam, tgl mulai, tgl selesai, keperluan, status, catatan) and table schema (No, Aset, Peminjam, Tgl Mulai, Tgl Selesai, Tgl Kembali, Status badge, Aksi Kembalikan).

- [ ] **Step 4: Run test to verify it passes**
Run: `php artisan test --filter=PeminjamanAsetResourceTest`
Expected: PASS.

- [ ] **Step 5: Format code & commit**
Run Pint and commit:
`git add app/Filament/Resources/PeminjamanAsetResource* tests/Feature/PeminjamanAsetResourceTest.php`
`git commit -m "feat: add PeminjamanAsetResource for centralized loan management"`

---

### Task 6: Comprehensive Regression Testing & Code Styling Finalization

**Files:**
- Test: Run all feature tests (`php artisan test`)
- Code style: Run Pint (`vendor/bin/pint --format agent`)

- [ ] **Step 1: Run full test suite**
Run: `php artisan test`
Expected: All tests pass with 0 failures.

- [ ] **Step 2: Run Laravel Pint**
Run: `vendor/bin/pint --format agent`
Expected: Code style matches project conventions.

- [ ] **Step 3: Final commit**
Commit any remaining polish:
`git status`
`git commit -am "chore: code style fixes and final verification"`

