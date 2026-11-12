# Fitur Kalkulasi Depresiasi & Status Penyusutan Aset Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menambahkan kalkulasi depresiasi metode garis lurus otomatis (beban tahunan, bulanan, akumulasi penyusutan, nilai buku saat ini, dan jadwal penyusutan tahunan) pada model `Asset`, menampilkan kolom nilai buku dan status depresiasi di tabel aset, menambahkan tab filter di `ListAssets`, serta menyajikan rincian tabel jadwal depresiasi pada halaman `ViewAsset`.

**Architecture:** Mengimplementasikan logika perhitungan depresiasi garis lurus pada model `Asset` (accessor dan query scope) tanpa membutuhkan migrasi skema tabel baru. Menghubungkan kolom dan tab filter di Filament `AssetResource` dan `ListAssets`, serta menambahkan section ringkasan dan tabel jadwal penyusutan di `ViewAsset`.

**Tech Stack:** PHP 8.3, Laravel 11, Filament v3/v4, Blade, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-12-depresiasi-aset-design.md`

## Global Constraints

- PHP 8.3 dengan constructor property promotion dan type declarations eksplisit.
- Menjalankan Pint code formatter: `vendor/bin/pint --format agent`.
- Menjalankan PHPUnit test suite: `php artisan test --filter=...`.
- Penanganan edge cases matematis: pembagian dengan nol (jika `umur_ekonomis <= 0`), nilai sisa lebih besar dari harga beli, dan pembatasan nilai buku tidak boleh lebih rendah dari nilai sisa.

## Review Focus

1. Aset dengan `umur_ekonomis = 0` atau `harga_beli <= nilai_sisa` tidak boleh menyebabkan error pembagian nol (division by zero) atau angka minus.
2. Akumulasi depresiasi tidak boleh melebihi $(harga\_beli - nilai\_sisa)$, dan nilai buku saat ini tidak boleh lebih kecil dari `nilai_sisa`.
3. Aset yang dibeli pada tanggal di masa depan harus berstatus `Belum Menyusut` dan nilai buku tetap sebesar `harga_beli`.
4. Baris terakhir pada jadwal depresiasi tahunan harus menghasilkan nilai akhir buku tepat sama dengan `nilai_sisa`.
5. Tab filter di `ListAssets` (`Aktif Menyusut` dan `Habis Umur Ekonomis`) harus memfilter query database dengan efisien tanpa memengaruhi tab kondisi fisik lainnya.

---

### Task 1: Logika Kalkulasi Depresiasi dan Scopes pada Model `Asset`

**Files:**
- Modify: `app/Models/Asset.php`
- Test: `tests/Feature/AssetDepreciationCalculationTest.php`

**Interfaces:**
- Consumes: Fields `harga_beli`, `nilai_sisa`, `umur_ekonomis`, `tanggal_beli` pada `Asset`.
- Produces:
  - Accessors:
    - `getBebanDepresiasiTahunanAttribute(): float`
    - `getBebanDepresiasiBulananAttribute(): float`
    - `getBulanPemakaianAttribute(): int`
    - `getAkumulasiDepresiasiAttribute(): float`
    - `getNilaiBukuSaatIniAttribute(): float`
    - `getPersentaseNilaiBukuAttribute(): float`
    - `getStatusDepresiasiAttribute(): string` (`Aktif Menyusut`, `Habis Masa Ekonomis`, `Belum Menyusut`)
    - `getJadwalDepresiasiAttribute(): array`
  - Query scopes:
    - `scopeAktifMenyusut(Builder $query): Builder`
    - `scopeHabisMasaEkonomis(Builder $query): Builder`

- [ ] **Step 1: Write the failing test for depreciation calculation and scopes**
Create `tests/Feature/AssetDepreciationCalculationTest.php` testing:
  - Straight-line annual and monthly calculation.
  - Accumulated depreciation and current book value.
  - Capping at salvage value (nilai sisa).
  - Status 'Aktif Menyusut' vs 'Habis Masa Ekonomis'.
  - Schedule array with accurate initial, depreciation, and final values.
  - Safe behavior when `umur_ekonomis = 0` or `harga_beli <= nilai_sisa`.
  - Scopes `scopeAktifMenyusut` and `scopeHabisMasaEkonomis`.

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test --filter=AssetDepreciationCalculationTest`
Expected: FAIL (methods or attributes do not exist).

- [ ] **Step 3: Implement calculation logic and scopes in `app/Models/Asset.php`**
Implement the mathematical formulas, safe zero division guard, depreciation status, schedule generator, and query scopes.

- [ ] **Step 4: Run test to verify it passes**
Run: `php artisan test --filter=AssetDepreciationCalculationTest`
Expected: PASS.

- [ ] **Step 5: Format code & commit**
Run Pint and commit:
`vendor/bin/pint --format agent`
`git add app/Models/Asset.php tests/Feature/AssetDepreciationCalculationTest.php`
`git commit -m "feat: add straight-line depreciation calculations and scopes to Asset model"`

---

### Task 2: Kolom Nilai Buku & Status Depresiasi pada Tabel `AssetResource`

**Files:**
- Modify: `app/Filament/Resources/AssetResource.php`
- Test: `tests/Feature/AssetResourceDepreciationTableTest.php`

**Interfaces:**
- Consumes: Atribut `nilai_buku_saat_ini`, `persentase_nilai_buku`, `status_depresiasi` dari Task 1.
- Produces: Kolom `nilai_buku_saat_ini` (money IDR dengan persentase) dan `status_depresiasi` (badge) pada tabel `AssetResource`, serta filter `status_depresiasi`.

- [ ] **Step 1: Write the failing test for AssetResource depreciation table columns**
Create `tests/Feature/AssetResourceDepreciationTableTest.php` verifying that table columns `nilai_buku_saat_ini` and `status_depresiasi` are visible in `ListAssets`.

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test --filter=AssetResourceDepreciationTableTest`
Expected: FAIL (column not found).

- [ ] **Step 3: Add columns and filter in `app/Filament/Resources/AssetResource.php`**
Add `nilai_buku_saat_ini` column with money format and description, `status_depresiasi` badge column, and select filter for depreciation status.

- [ ] **Step 4: Run test to verify it passes**
Run: `php artisan test --filter=AssetResourceDepreciationTableTest`
Expected: PASS.

- [ ] **Step 5: Format code & commit**
Run Pint and commit:
`vendor/bin/pint --format agent`
`git add app/Filament/Resources/AssetResource.php tests/Feature/AssetResourceDepreciationTableTest.php`
`git commit -m "feat: add depreciation value and status columns to AssetResource table"`

---

### Task 3: Tab Filter Status Depresiasi pada `ListAssets`

**Files:**
- Modify: `app/Filament/Resources/AssetResource/Pages/ListAssets.php`
- Test: `tests/Feature/AssetListDepreciationTabsTest.php`

**Interfaces:**
- Consumes: Query scopes `scopeAktifMenyusut` dan `scopeHabisMasaEkonomis` dari Task 1.
- Produces: Tab `aktif_menyusut` dan `habis_ekonomis` pada `ListAssets::getTabs()`.

- [ ] **Step 1: Write the failing test for depreciation tabs**
Create `tests/Feature/AssetListDepreciationTabsTest.php` verifying that the tabs exist and filter records accurately.

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test --filter=AssetListDepreciationTabsTest`
Expected: FAIL (tabs not found).

- [ ] **Step 3: Add tabs to `app/Filament/Resources/AssetResource/Pages/ListAssets.php`**
Add Tab `aktif_menyusut` and Tab `habis_ekonomis` using the model query scopes.

- [ ] **Step 4: Run test to verify it passes**
Run: `php artisan test --filter=AssetListDepreciationTabsTest`
Expected: PASS.

- [ ] **Step 5: Format code & commit**
Run Pint and commit:
`vendor/bin/pint --format agent`
`git add app/Filament/Resources/AssetResource/Pages/ListAssets.php tests/Feature/AssetListDepreciationTabsTest.php`
`git commit -m "feat: add depreciation status tabs to ListAssets page"`

---

### Task 4: Ringkasan & Tabel Jadwal Depresiasi pada `ViewAsset`

**Files:**
- Create: `resources/views/filament/resources/asset-resource/pages/components/jadwal-depresiasi.blade.php`
- Modify: `app/Filament/Resources/AssetResource/Pages/ViewAsset.php`
- Test: `tests/Feature/ViewAssetDepreciationTest.php`

**Interfaces:**
- Consumes: `jadwal_depresiasi`, `beban_depresiasi_tahunan`, `beban_depresiasi_bulanan`, `akumulasi_depresiasi`, `nilai_buku_saat_ini` pada `Asset`.
- Produces: Infolist section pada `ViewAsset` yang menampilkan ringkasan nilai penyusutan serta tabel HTML jadwal depresiasi tahunan.

- [ ] **Step 1: Write the failing test for ViewAsset depreciation details**
Create `tests/Feature/ViewAssetDepreciationTest.php` verifying that `ViewAsset` renders the depreciation summary and schedule table.

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test --filter=ViewAssetDepreciationTest`
Expected: FAIL.

- [ ] **Step 3: Create Blade view and update `ViewAsset.php`**
Create `resources/views/filament/resources/asset-resource/pages/components/jadwal-depresiasi.blade.php` with a clean table. Add Section `Kalkulasi Depresiasi & Nilai Buku` and ViewEntry/View Section for the schedule in `ViewAsset.php`.

- [ ] **Step 4: Run test to verify it passes**
Run: `php artisan test --filter=ViewAssetDepreciationTest`
Expected: PASS.

- [ ] **Step 5: Format code & commit**
Run Pint and commit:
`vendor/bin/pint --format agent`
`git add resources/views/filament/resources/asset-resource/pages/components/jadwal-depresiasi.blade.php app/Filament/Resources/AssetResource/Pages/ViewAsset.php tests/Feature/ViewAssetDepreciationTest.php`
`git commit -m "feat: add depreciation summary and annual schedule table to ViewAsset"`

---

### Task 5: Full Regression Testing & Code Style Finalization

**Files:**
- Test: Run all feature tests (`php artisan test`)
- Code style: Run Pint (`vendor/bin/pint --format agent`)

- [ ] **Step 1: Run full test suite**
Run: `php artisan test`
Expected: All tests pass with 0 failures.

- [ ] **Step 2: Run Laravel Pint**
Run: `vendor/bin/pint --format agent`
Expected: Code style matches project conventions.

- [ ] **Step 3: Final commit & status check**
`git status`

