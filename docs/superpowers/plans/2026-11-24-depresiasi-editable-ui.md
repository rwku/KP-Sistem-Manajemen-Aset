# Peningkatan UI View Aset & Fitur Depresiasi Editable Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Memperbarui tampilan halaman `ViewAsset` agar menampilkan dashboard depresiasi modern lengkap dengan persentase penyusutan tahunan (%) dan progress bar, serta memungkinkan staf mengubah/menyesuaikan nilai depresiasi (baik tarif tahunan maupun per baris tahun di tabel jadwal) dan meresetnya kembali ke rumus Garis Lurus otomatis.

**Architecture:** Menambahkan 3 kolom opsional (`persen_depresiasi_tahunan`, `penyesuaian_depresiasi` JSON, `catatan_depresiasi`) pada tabel `assets` tanpa merusak rumus Garis Lurus standar. Memperluas accessor pada model `Asset` untuk mendukung persentase tahunan dan override per tahun yang otomatis memengaruhi akumulasi dan nilai buku saat ini. Merancang ulang komponen visual Blade dan aksi modal Filament di `ViewAsset`.

**Tech Stack:** PHP 8.3, Laravel 13, FilamentPHP v5, Tailwind CSS v4, Blade, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-24-depresiasi-editable-ui-design.md`

## Global Constraints

- PHP 8.3 dengan return types eksplisit dan kurung kurawal pada semua control structures.
- Menjalankan migrasi pada database lokal MySQL (`php artisan migrate --no-interaction`) agar tidak terjadi error tabel/kolom hilang.
- Menjalankan Pint formatter (`vendor/bin/pint --format agent`) dan PHPUnit (`php artisan test`).
- Nilai buku tidak boleh melebihi `harga_beli` dan tidak boleh turun di bawah `nilai_sisa` meskipun di-override manual.

## Review Focus

1. Nilai buku saat ini tetap terjaga di antara `[nilai_sisa, harga_beli]` meskipun user menginput persen > 100% atau beban tahunan melebihi sisa nilai yang dapat disusutkan.
2. Saat `penyesuaian_depresiasi` diisi untuk tahun tertentu, `akumulasi_depresiasi` dan `nilai_buku_saat_ini` langsung mengikuti penyesuaian tersebut.
3. Tombol `Reset Otomatis` hanya muncul saat `is_depresiasi_manual` bernilai `true` dan benar-benar membersihkan semua override.
4. Perubahan pada `umur_ekonomis` atau `nilai_sisa` di modal `Sesuaikan Depresiasi` langsung terefleksi pada jadwal tahunan.
5. Aset dengan `harga_beli = 0` atau `umur_ekonomis = 0` tidak memicu error pembagian nol di accessor maupun Blade view.

---

### Task 1: Migrasi Database & Logika Persentase/Override Depresiasi pada Model `Asset`

**Files:**
- Create: `database/migrations/2026_11_24_000001_add_depreciation_overrides_to_assets_table.php`
- Modify: `app/Models/Asset.php`
- Test: `tests/Feature/AssetDepreciationCalculationTest.php`

**Interfaces:**
- Consumes: Kolom `harga_beli`, `nilai_sisa`, `umur_ekonomis`, `tanggal_beli` pada `Asset`.
- Produces:
  - Kolom DB: `persen_depresiasi_tahunan`, `penyesuaian_depresiasi`, `catatan_depresiasi`.
  - Accessors baru pada `Asset`: `is_depresiasi_manual` (`bool`), `persen_depresiasi_tahunan_efektif` (`float`), `persentase_terdepresiasi` (`float`).
  - Baris `jadwal_depresiasi` menyertakan: `persen_depresiasi`, `is_adjusted`, `is_current_year`, `keterangan`.
  - `akumulasi_depresiasi` & `nilai_buku_saat_ini` memperhitungkan override per tahun & tarif kustom.

- [ ] **Step 1: Write failing tests in `tests/Feature/AssetDepreciationCalculationTest.php`**
Tambahkan test untuk `persen_depresiasi_tahunan_efektif`, `persen_depresiasi` pada jadwal, override `persen_depresiasi_tahunan`, override per tahun di `penyesuaian_depresiasi`, serta clamping nilai residu.

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test --filter=AssetDepreciationCalculationTest`
Expected: FAIL.

- [ ] **Step 3: Create migration and update `app/Models/Asset.php`**
Buat migrasi menambah 3 kolom nullable, jalankan `php artisan migrate --no-interaction`, lalu implementasikan accessor & rekalkulasi jadwal/akumulasi di `Asset.php`.

- [ ] **Step 4: Run test to verify it passes**
Run: `php artisan test --filter=AssetDepreciationCalculationTest`
Expected: PASS.

- [ ] **Step 5: Format & commit**
Run `vendor/bin/pint --format agent`, commit perubahan Task 1.

---

### Task 2: Redesign Tampilan Depresiasi & Aksi Modal Edit/Reset pada `ViewAsset`

**Files:**
- Modify: `resources/views/filament/resources/asset-resource/pages/components/jadwal-depresiasi.blade.php`
- Modify: `app/Filament/Resources/AssetResource/Pages/ViewAsset.php`
- Test: `tests/Feature/ViewAssetDepreciationTest.php`

**Interfaces:**
- Consumes: Accessors & jadwal dari Task 1.
- Produces:
  - Dashboard depresiasi modern (KPI cards, tarif % tahunan, progress bar, badge mode Otomatis/Manual, catatan lapangan, tabel jadwal dengan kolom `%`, highlight tahun ini, badge Diubah, dan footer Total).
  - Header action `sesuaikan_depresiasi` (modal form + Repeater per tahun reaktif `%` <-> `Rp`) dan `reset_depresiasi`.

- [ ] **Step 1: Write failing tests in `tests/Feature/ViewAssetDepreciationTest.php`**
Test rendering persentase tahunan, progress bar, aksi Livewire `sesuaikan_depresiasi` (menyimpan override ke DB), dan aksi `reset_depresiasi` (membersihkan override).

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test --filter=ViewAssetDepreciationTest`
Expected: FAIL.

- [ ] **Step 3: Implement Blade dashboard view & Filament actions in `ViewAsset.php`**
Perbarui `jadwal-depresiasi.blade.php` dengan desain KPI cards + progress bar + tabel jadwal yang ditingkatkan, dan tambahkan action `sesuaikan_depresiasi` serta `reset_depresiasi` di `ViewAsset.php`.

- [ ] **Step 4: Run test to verify it passes**
Run: `php artisan test --filter=ViewAssetDepreciationTest`
Expected: PASS.

- [ ] **Step 5: Format & commit**
Run `vendor/bin/pint --format agent`, commit perubahan Task 2.

---

### Task 3: Sinkronisasi Tampilan Tabel `AssetResource` & Verifikasi Regresi Penuh

**Files:**
- Modify: `app/Filament/Resources/AssetResource.php`
- Test: Run full suite `php artisan test`

**Interfaces:**
- Consumes: `persen_depresiasi_tahunan_efektif`, `is_depresiasi_manual` dari Task 1.
- Produces: Deskripsi kolom `nilai_buku_saat_ini` menampilkan sisa % dan tarif penyusutan/tahun (serta label Manual bila disesuaikan).

- [ ] **Step 1: Update `AssetResource.php` table column description**
Perkaya deskripsi kolom `nilai_buku_saat_ini` agar menampilkan sisa % dan tarif tahunan %.

- [ ] **Step 2: Run full test suite & Pint**
Run: `php artisan test` dan `vendor/bin/pint --format agent`
Expected: Seluruh test suite PASS dengan 0 error.

- [ ] **Step 3: Commit final changes & docs**
Commit perubahan Task 3 serta dokumen spec & plan.
