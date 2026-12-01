# RBAC Berbasis Satker & Jenjang Jabatan (Model Kampus UNSADA) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengganti RBAC statis 3-role menjadi sistem otorisasi berbasis 5 entitas (User, Karyawan, Manage Satker, Role Manager, dan Role User 3-arah `user_id + role_id + satker_id`) lengkap dengan 18 permission granular, cakupan data per satker (`semua_satker` vs `satker_sendiri`), login Username/Email + cek status aktif, serta 4 resource manajemen di Filament v5.

**Architecture:** Memperluas model `Spatie\Permission\Models\Role` lewat `App\Models\Role` (didaftarkan di `config/permission.php`), menambahkan model `Satker`, `Karyawan`, dan `UserRoleSatker` (dengan sinkronisasi otomatis ke `model_has_roles` Spatie), lalu memusatkan evaluasi izin & scoping satker di `App\Models\User` (`isSuperAdmin()`, `hasUnitPermission()`, `accessibleSatkerIds()`) yang dikonsumsi seluruh Policy, Filament Resources, `ViewAsset`, Widgets, dan `AssetReportController`.

**Tech Stack:** PHP 8.3, Laravel 13.17, FilamentPHP v5.10, Spatie Laravel Permission v8.3, PHPUnit 12, MySQL (local) & SQLite (testing).

**Spec:** `docs/superpowers/specs/2026-12-01-rbac-satker-jabatan-design.md`

## Global Constraints

- PHP 8.3 strict style: kurung kurawal wajib untuk semua control structure, explicit return types & type hints, `vendor/bin/pint --dirty --format agent` sebelum finalisasi.
- Kompatibel dengan MySQL (Laragon local) dan SQLite (PHPUnit `RefreshDatabase`).
- Jangan aktifkan Spatie `teams => true`.
- Aset legacy dengan `satker_id === null` tetap terlihat oleh user yang memiliki izin `aset.view`.
- Seluruh 55 test eksisting harus tetap lulus (diperbarui hanya bila asumsi role statis berubah).
- Jalankan `php artisan migrate --no-interaction` dan seeder pada database MySQL lokal agar aplikasi di Laragon langsung sinkron.

## Review Focus

1. **Rangkap jabatan berbeda kewenangan:** User yang menjadi `Kepala Satker` di `UPT-IJK` sekaligus `Viewer` di `FT` hanya boleh mengedit/menyesuaikan depresiasi aset `UPT-IJK` dan tidak boleh mengubah aset `FT` (diuji di Task 2).
2. **Override perilaku khusus per unit (`custom_permissions`):** Penugasan `Staff` dengan `custom_permissions = ['allow' => ['aset.adjust_depreciation'], 'deny' => ['aset.update']]` mengizinkan depresiasi dan menolak edit pada unit tersebut (diuji di Task 2).
3. **Akun berstatus `nonaktif`:** User nonaktif ditolak oleh `canAccessPanel()`, `hasUnitPermission()`, dan form login dengan pesan validasi yang jelas (diuji di Task 2 & Task 3).
4. **Data scoping aset & ekspor laporan:** `Staff` di `UPT-IJK` tidak dapat melihat aset milik `BPK` di tabel maupun di ekspor PDF/Excel, sedangkan `Warek` dan `Staff Keuangan` dapat melihat lintas satker (diuji di Task 3).
5. **Proteksi diri sendiri & non-admin:** Admin tidak boleh menghapus atau menonaktifkan akunnya sendiri; user tanpa izin `akses.*.manage` mendapat 403 di resource manajemen RBAC (diuji di Task 4).

---

### Task 1: Migrasi Database, Model, Konfigurasi Spatie, dan Seeder UNSADA

**Files:**
- Create: `database/migrations/2026_12_01_000001_create_rbac_satker_tables.php`
- Create: `app/Models/Satker.php`
- Create: `app/Models/Karyawan.php`
- Create: `app/Models/Role.php`
- Create: `app/Models/UserRoleSatker.php`
- Create: `app/Support/PermissionCatalog.php`
- Create: `database/seeders/SatkerSeeder.php`
- Modify: `config/permission.php`
- Modify: `app/Models/Asset.php`
- Modify: `app/Models/User.php`
- Modify: `database/seeders/RoleSeeder.php`
- Modify: `database/seeders/UserSeeder.php`
- Modify: `database/seeders/AssetSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`

**Interfaces:**
- Produces:
  - `App\Support\PermissionCatalog::all(): array<string, string>` & `grouped(): array<string, array<string, string>>`
  - `App\Models\Satker`, `App\Models\Karyawan`, `App\Models\Role` (extends `Spatie\Permission\Models\Role`), `App\Models\UserRoleSatker`
  - `App\Models\Asset::satker(): BelongsTo`
  - `App\Models\User::karyawan(): HasOne`, `userRoleSatkers(): HasMany`, `activeRoleSatkers(): HasMany`

- [ ] **Step 1:** Buat migrasi `database/migrations/2026_12_01_000001_create_rbac_satker_tables.php` (menambah `username` & `status` pada `users`, membuat `karyawans`, `satkers`, memperluas `roles` dengan `kode_role`, `jenjang`, `scope_data`, `deskripsi`, membuat `user_role_satkers`, dan menambah `satker_id` pada `assets`, termasuk pengisian `username` awal untuk baris `users` eksisting).
- [ ] **Step 2:** Buat `app/Support/PermissionCatalog.php` berisi 18 permission granular sesuai Bagian 5.1 spec.
- [ ] **Step 3:** Buat model `Satker`, `Karyawan`, `Role`, dan `UserRoleSatker` (dengan event `saved`/`deleted` pada `UserRoleSatker` yang memanggil `$user->syncSpatieRolesFromAssignments()`), serta daftarkan `App\Models\Role::class` pada `config/permission.php`.
- [ ] **Step 4:** Perbarui `Asset.php` (fillable `satker_id` + relasi `satker()`) dan `User.php` (fillable `username`, `status` + relasi `karyawan()`, `userRoleSatkers()`, `activeRoleSatkers()`, `syncSpatieRolesFromAssignments()`).
- [ ] **Step 5:** Buat `SatkerSeeder` (6 satker UNSADA: `REK`, `UPT-IJK`, `BPK`, `BUP`, `FT`, `PERPUS`), perbarui `RoleSeeder` (18 permission + 6 role UNSADA: `Super Admin`, `Warek`, `Kepala Satker`, `Staff`, `Staff Keuangan`, `Viewer`), `UserSeeder` (6 akun demo + `Karyawan` + `UserRoleSatker`), `AssetSeeder` (mengaitkan aset contoh ke satker relevan), dan `DatabaseSeeder`.
- [ ] **Step 6:** Jalankan `php artisan migrate --no-interaction` dan verifikasi skema + seeder berjalan bersih.

---

### Task 2: Evaluasi Permission Dinamis, Rangkap Jabatan & Unit Tests

**Files:**
- Modify: `app/Models/User.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Test: `tests/Feature/RbacPermissionEvaluationTest.php`

**Interfaces:**
- Consumes: `UserRoleSatker`, `Role`, `Satker`, `PermissionCatalog`
- Produces:
  - `User::isSuperAdmin(): bool`
  - `User::hasUnitPermission(string $permission, ?int $satkerId = null): bool`
  - `User::accessibleSatkerIds(?string $permission = null): ?array`
  - `User::canAccessPanel(Panel $panel): bool` (mewajibkan `$this->status === 'aktif'`)
  - `Gate::before` di `AppServiceProvider` untuk `Super Admin` aktif

- [ ] **Step 1:** Tulis test `tests/Feature/RbacPermissionEvaluationTest.php` mencakup:
  - `Super Admin` memiliki semua permission lintas satker.
  - `Staff Keuangan` (`semua_satker`) boleh `aset.view`, `aset.adjust_depreciation`, `aset.export` lintas satker tetapi ditolak `aset.delete` dan `maintenance.create`.
  - Rangkap jabatan (`Kepala Satker` di `UPT-IJK` + `Viewer` di `FT`) boleh `aset.update`/`aset.adjust_depreciation` pada `UPT-IJK` dan ditolak pada `FT`.
  - `custom_permissions` override (`allow` menambah izin, `deny` mencabut izin bawaan role pada penugasan satker tersebut).
  - User dengan `status = 'nonaktif'` mengembalikan `false` pada `canAccessPanel()` dan `hasUnitPermission()`.
- [ ] **Step 2:** Implementasikan method evaluasi di `App\Models\User` dan `Gate::before` di `App\Providers\AppServiceProvider`.
- [ ] **Step 3:** Jalankan `php artisan test --compact --filter=RbacPermissionEvaluationTest` — Expected: PASS.

---

### Task 3: Pembaruan Policies, Login Username/Email + Status, Data Scoping Aset/Peminjaman/Maintenance/Widgets/Export

**Files:**
- Create: `app/Policies/PeminjamanAsetPolicy.php`
- Create: `app/Policies/KaryawanPolicy.php`
- Create: `app/Policies/SatkerPolicy.php`
- Create: `app/Policies/RolePolicy.php`
- Modify: `app/Policies/AssetPolicy.php`
- Modify: `app/Policies/MaintenanceLogPolicy.php`
- Modify: `app/Policies/KategoriAsetPolicy.php`
- Modify: `app/Policies/LokasiAsetPolicy.php`
- Modify: `app/Policies/UserPolicy.php`
- Modify: `app/Filament/Pages/Auth/Login.php`
- Modify: `app/Filament/Resources/AssetResource.php`
- Modify: `app/Filament/Resources/AssetResource/Pages/ViewAsset.php`
- Modify: `app/Filament/Resources/PeminjamanAsetResource.php`
- Modify: `app/Filament/Resources/MaintenanceLogResource.php`
- Modify: `app/Filament/Widgets/StatsOverviewWidget.php`
- Modify: `app/Filament/Widgets/AssetStatusChart.php`
- Modify: `app/Http/Controllers/AssetReportController.php`
- Modify: `app/Services/AssetExportService.php`
- Test: `tests/Feature/RbacDataScopingTest.php`
- Modify: `tests/Feature/AdminLoginPageTest.php`

**Interfaces:**
- Consumes: `User::hasUnitPermission()`, `User::accessibleSatkerIds()`
- Produces: Policy berbasis permission + satker scope di seluruh modul, login dengan `username` atau `email` + validasi status aktif, scoping query di Filament Resources, Widgets, dan Export Report.

- [ ] **Step 1:** Perbarui 5 policy lama dan buat 4 policy baru menggunakan `hasUnitPermission()` tanpa *hardcode* nama role.
- [ ] **Step 2:** Perbarui `App\Filament\Pages\Auth\Login`: field `login` berlabel `Username atau Email`, `getCredentialsFromFormData()` mendeteksi email vs username, dan cek `status !== 'aktif'` menampilkan pesan validasi jelas.
- [ ] **Step 3:** Perbarui `AssetResource` (tambah field/kolom/filter `satker_id`, `getEloquentQuery()` scoping satker, hapus duplikasi bulk action export, guard tombol `ubah_status`, `pinjam`, `kembalikan`, dan export bulk actions dengan `hasUnitPermission()`), `ViewAsset` (guard `sesuaikan_depresiasi` & `reset_depresiasi` dengan `aset.adjust_depreciation`), `PeminjamanAsetResource`, `MaintenanceLogResource`, `StatsOverviewWidget`, `AssetStatusChart`, `AssetReportController`, dan `AssetExportService`.
- [ ] **Step 4:** Tulis `tests/Feature/RbacDataScopingTest.php` dan perbarui `tests/Feature/AdminLoginPageTest.php` (uji login username, login email, dan penolakan user nonaktif).
- [ ] **Step 5:** Jalankan `php artisan test --compact --filter="RbacDataScopingTest|AdminLoginPageTest"` — Expected: PASS.

---

### Task 4: Filament Resources Manajemen RBAC (`Pengguna`, `Karyawan`, `Manage Satker`, `Role Manager` & `Role User`)

**Files:**
- Create: `app/Filament/Resources/KaryawanResource.php` (+ Pages `ListKaryawans`, `CreateKaryawan`, `EditKaryawan`)
- Create: `app/Filament/Resources/SatkerResource.php` (+ Pages `ListSatkers`, `CreateSatker`, `EditSatker`)
- Create: `app/Filament/Resources/RoleResource.php` (+ Pages `ListRoles`, `CreateRole`, `EditRole`)
- Create: `app/Filament/Resources/UserResource/RelationManagers/RoleUserRelationManager.php`
- Modify: `app/Filament/Resources/UserResource.php`
- Test: `tests/Feature/RbacManagementResourcesTest.php`

**Interfaces:**
- Consumes: `Satker`, `Karyawan`, `Role`, `UserRoleSatker`, `PermissionCatalog`, Policies dari Task 3.
- Produces: 4 menu lengkap di grup navigasi `Pengguna & Akses` + `RoleUserRelationManager` pada `UserResource`.

- [ ] **Step 1:** Buat `KaryawanResource` beserta pages-nya (CRUD `nip`, `nama`, `no_hp`, `jabatan_fungsional`, `user_id`, `is_active`).
- [ ] **Step 2:** Buat `SatkerResource` beserta pages-nya (CRUD `kode_satker`, `nama_satker`, `jenis_satker`, `deskripsi`, `is_active`, + kolom hitung penugasan & aset).
- [ ] **Step 3:** Buat `RoleResource` beserta pages-nya (CRUD `name`, `kode_role`, `jenjang`, `scope_data`, `deskripsi`, + `CheckboxList` permission dikelompokkan per modul dari `PermissionCatalog::grouped()`, sinkronisasi ke Spatie permissions).
- [ ] **Step 4:** Buat `RoleUserRelationManager` (kelola `role_id`, `satker_id`, `is_active`, serta bagian opsional `custom_permissions.allow` & `custom_permissions.deny`) dan perbarui `UserResource` (tambah `username`, `status` dengan proteksi tidak bisa menonaktifkan diri sendiri, kolom badge `Role @ Satker`, dan daftarkan `RoleUserRelationManager`).
- [ ] **Step 5:** Tulis `tests/Feature/RbacManagementResourcesTest.php` menguji akses Super Admin (CRUD Satker, Role+Permissions, Karyawan, User+RoleUser) dan penolakan 403 bagi non-admin.
- [ ] **Step 6:** Jalankan `php artisan test --compact --filter=RbacManagementResourcesTest` — Expected: PASS.

---

### Task 5: Verifikasi Akhir, Migrasi MySQL Lokal, Formatting Pint, dan Commit

- [ ] **Step 1:** Jalankan `vendor/bin/pint --dirty --format agent` untuk merapikan seluruh file PHP.
- [ ] **Step 2:** Jalankan seluruh test suite `php artisan test --compact` dan pastikan **100% lulus** (termasuk seluruh 55+ test lama & baru).
- [ ] **Step 3:** Jalankan migrasi & seeder aman pada database MySQL lokal (`php artisan migrate --no-interaction; php artisan db:seed --class=SatkerSeeder --no-interaction; php artisan db:seed --class=RoleSeeder --no-interaction; php artisan db:seed --class=UserSeeder --no-interaction`) dan `php artisan optimize:clear`.
- [ ] **Step 4:** Commit file-file RBAC secara rapi di branch `feat/status-penggunaan-aset` (tanpa menyertakan file unrelated yang sebelumnya sudah unstaged).
