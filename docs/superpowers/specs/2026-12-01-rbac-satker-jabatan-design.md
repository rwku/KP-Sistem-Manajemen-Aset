# Desain Sistem RBAC Berbasis Satker & Jenjang Jabatan (Model Kampus UNSADA)

**Tanggal:** 2026-12-01  
**Workspace:** Sistem Manajemen Aset (`c:\laragon\www\KP`)  
**Stack:** Laravel 13.17, PHP 8.3, FilamentPHP v5.10, Spatie Laravel Permission v8.3, MySQL / SQLite (Testing)

---

## 1. Tujuan & Latar Belakang

Pembimbing Kerja Praktik meminta agar mekanisme otorisasi (RBAC) ditingkatkan dari 3 role statis (`Admin`, `Teknisi`, `Viewer`) menjadi model **Manajemen User berbasis Satuan Kerja (Satker/Unit) dan Jenjang Jabatan** yang sesuai dengan tata kelola perguruan tinggi (Universitas Darma Persada / UNSADA).

Di lingkungan kampus:
- Setiap pengguna memiliki akun (`username`, `email`, `status` aktif/nonaktif) dan terhubung dengan data kepegawaian (`Karyawan`).
- Wewenang pengguna ditentukan oleh kombinasi **Jabatan/Role** (mis. *Warek*, *Kepala Satker*, *Staff*, *Staff Keuangan*) dan **Satker/Unit** tempat ia bertugas (mis. *UPT-IJK*, *Biro Perencanaan dan Keuangan*, *Biro Umum & Pengadaan*, *Rektorat*, *Fakultas*).
- Satu pegawai dapat memiliki **rangkap jabatan** di lebih dari satu satker tanpa harus membuat akun baru.
- Tiap satker dan jabatan bisa memiliki **perilaku/hak akses berbeda** (baik dari sisi menu/aksi maupun cakupan data aset yang dapat dilihat).

---

## 2. Goals, Non-Goals & Anti-Goals

### Goals
1. Mengimplementasikan 5 entitas sesuai sketsa pembimbing: **User**, **Karyawan**, **Manage Satker**, **Role Manager**, dan **Role User** (penugasan 3-arah `user_id + role_id + satker_id`).
2. Mengganti seluruh pengecekan `hasRole()` yang *hardcoded* di Policy menjadi pengecekan berbasis **Permission dinamis + Cakupan Satker (`semua_satker` vs `satker_sendiri`) + Override per Penugasan Unit**.
3. Mendukung login dengan **Username atau Email**, serta menolak akses akun berstatus **Nonaktif**.
4. Menyediakan pengelolaan penuh lewat Filament pada grup navigasi **Pengguna & Akses** (`Pengguna`, `Karyawan`, `Manage Satker`, `Role Manager`).
5. Menyediakan data awal (*seeder*) Satker & Role sesuai struktur resmi UNSADA, sambil tetap dapat diubah/ditambah dinamis oleh Super Admin.

### Non-Goals
- Integrasi SSO / LDAP eksternal kampus (autentikasi tetap lokal database Laravel).
- Alur *multi-step approval* pengadaan barang atau mutasi anggaran.
- Mengaktifkan mode `teams => true` global milik Spatie Permission (karena memaksa *tenant switcher* manual untuk pengguna lintas satker).

### Anti-Goals
- **Jangan** memutus kompatibilitas data aset lama yang `satker_id`-nya masih `NULL` (aset tanpa satker tetap dapat diakses oleh user berizin agar migrasi aman).
- **Jangan** memperbolehkan admin menonaktifkan atau menghapus akunnya sendiri secara tidak sengaja.
- **Jangan** membuat hak akses kembali *hardcoded* ke nama role di Policy/Controller (kecuali bypass khusus `Super Admin`).

---

## 3. Pendekatan yang Dipertimbangkan

| Pendekatan | Ringkasan | Trade-off | Keputusan |
|---|---|---|---|
| **1. Hybrid Spatie Permission + 5 Entitas Sketsa** | Memakai tabel Spatie `roles` & `permissions` (diperluas dengan `jenjang` & `scope_data`), ditambah `karyawans`, `satkers`, dan tabel penugasan 3-arah `user_role_satkers` (+ kolom opsional `custom_permissions` JSON), serta `assets.satker_id`. | Menambah 3 resource Filament baru di grup *Pengguna & Akses*, namun 100% cocok dengan sketsa pembimbing, mendukung rangkap jabatan & perilaku khusus per unit, dan tidak bentrok dengan Filament v5. | **Dipilih** |
| **2. Spatie Teams Mode (`teams => true`)** | Mengaktifkan fitur multi-tenancy bawaan Spatie dengan `satker_id` sebagai `team_foreign_key`. | Ribet di Filament v5 karena pimpinan lintas unit (*Warek*, *Keuangan*) harus terus mengganti tenant aktif untuk melihat satker lain; merombak banyak middleware & test. | Ditolak |
| **3. RBAC Fitur Saja (Tanpa `assets.satker_id`)** | Membuat 5 tabel sketsa tetapi tanpa relasi `satker_id` pada aset. | Lebih cepat dibuat, tetapi tidak bisa membatasi data aset per unit kerja bila diuji oleh pembimbing/penguji sidang. | Ditolak |

---

## 4. Rancangan Basis Data & Relasi

```mermaid
erDiagram
    users ||--o| karyawans : "memiliki profil"
    users ||--o{ user_role_satkers : "ditugaskan"
    roles ||--o{ user_role_satkers : "jabatan"
    satkers ||--o{ user_role_satkers : "unit kerja"
    roles ||--o{ role_has_permissions : "memiliki izin"
    permissions ||--o{ role_has_permissions : "diberikan ke"
    satkers ||--o{ assets : "memiliki aset"
```

### 4.1 Perubahan Tabel `users` (Tabel User)
Menambahkan kolom ke tabel `users` yang sudah ada:
- `username` (`string(50)`, `nullable`, `unique`) — dipakai untuk login selain email; migrasi otomatis mengisi username awal dari bagian sebelum `@` email pada data eksisting agar tetap unik.
- `status` (`string(20)`, default `'aktif'`) — nilai valid: `aktif`, `nonaktif`.

### 4.2 Tabel Baru `karyawans` (Tabel Karyawan)
- `id` (`bigIncrements`)
- `user_id` (`foreignId`, `nullable`, `unique`, `nullOnDelete()`) — relasi 1-ke-1 opsional ke `users`.
- `nip` (`string(30)`, `nullable`, `unique`) — NIP / NIK / ID Karyawan kampus.
- `nama` (`string(120)`) — nama lengkap pegawai.
- `no_hp` (`string(25)`, `nullable`)
- `jabatan_fungsional` (`string(100)`, `nullable`) — mis. Pranata Komputer, Staf Administrasi, Dosen.
- `is_active` (`boolean`, default `true`)
- `timestamps`

### 4.3 Tabel Baru `satkers` (Manage Satker)
- `id` (`bigIncrements`)
- `kode_satker` (`string(20)`, `unique`) — mis. `REK`, `UPT-IJK`, `BPK`, `BUP`, `FT`, `PERPUS`.
- `nama_satker` (`string(120)`) — mis. `UPT Infrastruktur dan Jaringan Komputer`.
- `jenis_satker` (`string(30)`, default `'UPT'`) — pilihan: `Pimpinan`, `Biro`, `UPT`, `Lembaga`, `Fakultas`.
- `deskripsi` (`text`, `nullable`)
- `is_active` (`boolean`, default `true`)
- `timestamps`

### 4.4 Perluasan Tabel `roles` (Role Manager)
Menggunakan tabel `roles` bawaan Spatie (`App\Models\Role extends Spatie\Permission\Models\Role`, didaftarkan di `config/permission.php`) dengan tambahan kolom:
- `kode_role` (`string(30)`, `nullable`, `unique`) — mis. `SUPER_ADMIN`, `WAREK`, `KEPALA_SATKER`, `STAFF`, `STAF_KEUANGAN`, `VIEWER`.
- `jenjang` (`unsignedTinyInteger`, default `3`) — urutan hierarki jabatan: `0 = Super Admin`, `1 = Pimpinan / Warek`, `2 = Kepala Satker`, `3 = Staff / Anggota`, `4 = Viewer / Auditor`.
- `scope_data` (`string(20)`, default `'satker_sendiri'`) — `'semua_satker'` atau `'satker_sendiri'`.
- `deskripsi` (`text`, `nullable`)

### 4.5 Tabel Baru `user_role_satkers` (Role User — Penugasan 3-Arah)
- `id` (`bigIncrements`)
- `user_id` (`foreignId`, `cascadeOnDelete()`)
- `role_id` (`foreignId`, `cascadeOnDelete()`)
- `satker_id` (`foreignId`, `cascadeOnDelete()`)
- `custom_permissions` (`json`, `nullable`) — opsional untuk perilaku khusus per unit/penugasan:
  ```json
  {
    "allow": ["aset.adjust_depreciation"],
    "deny": ["aset.delete"]
  }
  ```
- `is_active` (`boolean`, default `true`)
- `timestamps`
- Unique index: `unique(['user_id', 'role_id', 'satker_id'])`

> **Sinkronisasi Spatie:** Setiap kali `UserRoleSatker` disimpan/diperbarui/dihapus, model observer/event menyinkronkan daftar role aktif user tersebut ke `model_has_roles` Spatie agar fungsi Spatie bawaan (`$user->roles`, `$user->hasRole()`) tetap konsisten.

### 4.6 Perluasan Tabel `assets`
- Menambahkan kolom `satker_id` (`foreignId`, `nullable`, `nullOnDelete()`) yang merujuk ke `satkers.id`.

---

## 5. Daftar Permission & Matriks Role Bawaan (UNSADA)

### 5.1 Daftar Granular Permissions (`permissions` table)
| Modul | Permission Keys |
|---|---|
| **Aset & Depresiasi** | `aset.view`, `aset.create`, `aset.update`, `aset.delete`, `aset.adjust_depreciation`, `aset.export` |
| **Peminjaman Aset** | `peminjaman.view`, `peminjaman.create`, `peminjaman.update`, `peminjaman.delete` |
| **Maintenance** | `maintenance.view`, `maintenance.create`, `maintenance.update`, `maintenance.delete` |
| **Master Data** | `master.kategori.manage`, `master.lokasi.manage` |
| **Pengguna & Akses** | `akses.user.manage`, `akses.karyawan.manage`, `akses.satker.manage`, `akses.role.manage` |

### 5.2 Data Awal Satker UNSADA (`SatkerSeeder`)
1. `REK` — Rektorat / Pimpinan Universitas (`Pimpinan`)
2. `UPT-IJK` — UPT Infrastruktur dan Jaringan Komputer (`UPT`)
3. `BPK` — Biro Perencanaan dan Keuangan (`Biro`)
4. `BUP` — Biro Umum dan Pengadaan (`Biro`)
5. `FT` — Fakultas Teknik (`Fakultas`)
6. `PERPUS` — UPT Perpustakaan (`UPT`)

### 5.3 Data Awal Role (`RoleSeeder`)
| Role | Jenjang | Scope Data | Hak Akses Bawaan |
|---|---|---|---|
| **Super Admin** | 0 | `semua_satker` | Seluruh permission (bypass via `Gate::before`) |
| **Warek** | 1 | `semua_satker` | `aset.view`, `aset.export`, `peminjaman.view`, `maintenance.view` |
| **Kepala Satker** | 2 | `satker_sendiri` | Full CRUD `aset` + `aset.adjust_depreciation` + `aset.export`, full CRUD `peminjaman`, full CRUD `maintenance`, `master.lokasi.manage` |
| **Staff** | 3 | `satker_sendiri` | `aset.view`, `aset.create`, `aset.update`, `peminjaman.view`, `peminjaman.create`, `peminjaman.update`, `maintenance.view`, `maintenance.create`, `maintenance.update` |
| **Staff Keuangan** | 3 | `semua_satker` | `aset.view`, `aset.adjust_depreciation`, `aset.export` |
| **Viewer** | 4 | `satker_sendiri` | `aset.view`, `peminjaman.view`, `maintenance.view` |

> **Catatan Seeder User Demo (`UserSeeder`):**
> - `admin@kp.ac.id` (`username: admin`) → `Super Admin` di `UPT-IJK`
> - `warek@kp.ac.id` (`username: warek2`) → `Warek` di `REK`
> - `kepala.ijk@kp.ac.id` (`username: kepala_ijk`) → `Kepala Satker` di `UPT-IJK`
> - `teknisi@kp.ac.id` (`username: teknisi_ijk`) → `Staff` di `UPT-IJK`
> - `keuangan@kp.ac.id` (`username: staf_keuangan`) → `Staff Keuangan` di `BPK`
> - `viewer@kp.ac.id` (`username: viewer`) → `Viewer` di `UPT-IJK`

---

## 6. Mekanisme Otorisasi, Evaluasi Rangkap Jabatan & Data Scoping

### 6.1 Evaluasi Izin pada Model `User`
Menambahkan helper bersih di `App\Models\User`:
- `isSuperAdmin(): bool` — true jika user punya penugasan aktif ber-role `Super Admin` (atau Spatie role `Super Admin` / `Admin` legacy).
- `hasUnitPermission(string $permission, ?int $satkerId = null): bool`:
  1. Jika `$this->status !== 'aktif'` → `false`.
  2. Jika `$this->isSuperAdmin()` → `true`.
  3. Ambil semua penugasan aktif `userRoleSatkers()->where('is_active', true)->with(['role.permissions', 'satker'])` di mana satker-nya juga `is_active = true`.
  4. Untuk setiap penugasan:
     - Cek apakah `$permission` diizinkan oleh penugasan tersebut:
       - Mulai dari `$role->hasPermissionTo($permission)`.
       - Jika `$permission` ada di `custom_permissions['allow']` → izinkan.
       - Jika `$permission` ada di `custom_permissions['deny']` → tolak untuk penugasan ini.
     - Jika diizinkan:
       - Bila `$satkerId === null` (level menu/resource `viewAny` atau aset legacy tanpa satker) → `true`.
       - Bila `$role->scope_data === 'semua_satker'` → `true`.
       - Bila `$assignment->satker_id === $satkerId` → `true`.
  5. Jika tidak ada penugasan yang cocok → `false`.
- `accessibleSatkerIds(?string $permission = null): ?array`:
  - Mengembalikan `null` bila user berhak lintas semua satker (`Super Admin` atau memiliki penugasan yang memenuhi `$permission` dengan `scope_data === 'semua_satker'`).
  - Mengembalikan `array<int>` berisi daftar `satker_id` unik dari penugasan aktif yang memenuhi `$permission`.

### 6.2 Penanganan Edge Case (Hasil Builder Check)
1. **Rangkap Jabatan (Multi-Assignment):** Jika seorang user adalah *Kepala Satker* di `UPT-IJK` sekaligus *Viewer* di `FT`, maka saat membuka aset milik `UPT-IJK` ia boleh edit/hapus/sesuaikan depresiasi, sedangkan saat membuka aset milik `FT` ia hanya bisa melihat (*read-only*). Evaluasi per-penugasan di `hasUnitPermission($perm, $asset->satker_id)` menangani skenario ini secara tepat!
2. **Aset Legacy (`satker_id === null`):** Di query scoping (`getEloquentQuery()`), pengguna dengan `satker_sendiri` melihat `whereIn('satker_id', $ids)->orWhereNull('satker_id')` agar data lama sebelum migrasi tidak hilang mendadak sebelum dikelompokkan ke satker.
3. **User Nonaktif:** `User::canAccessPanel()` mewajibkan `$this->status === 'aktif'`. Di halaman login (`App\Filament\Pages\Auth\Login`), jika user mengetik kredensial benar namun `status === 'nonaktif'`, tampilkan pesan validasi jelas: *"Akun Anda sedang dinonaktifkan. Hubungi administrator."*
4. **Login dengan Username atau Email:** Input login pada `App\Filament\Pages\Auth\Login` diubah menjadi **`Username atau Email`** — jika string mengandung `@` cocokkan ke `email`, selain itu cocokkan ke `username`.
5. **Proteksi Diri Sendiri:** Di `UserPolicy`, admin tidak dapat menghapus akun miliknya sendiri, dan di `UserResource` form tidak bisa menonaktifkan akun sendiri saat sedang login.

### 6.3 Pembaruan Policy & Proteksi Aksi
Seluruh Policy diubah menggunakan `hasUnitPermission()`:
- `AssetPolicy` (`aset.view`, `aset.create`, `aset.update`, `aset.delete` + cek `$asset->satker_id`)
- `PeminjamanAsetPolicy` (baru: `peminjaman.*` + cek `$peminjaman->asset?->satker_id`)
- `MaintenanceLogPolicy` (`maintenance.*` + cek `$log->asset?->satker_id`)
- `KategoriAsetPolicy` (`master.kategori.manage`, `viewAny` untuk yang punya `aset.view` atau `master.kategori.manage`)
- `LokasiAsetPolicy` (`master.lokasi.manage`, `viewAny` untuk yang punya `aset.view` atau `master.lokasi.manage`)
- `UserPolicy` (`akses.user.manage`)
- `KaryawanPolicy` (`akses.karyawan.manage`)
- `SatkerPolicy` (`akses.satker.manage`)
- `RolePolicy` (`akses.role.manage`)
- `ViewAsset.php`: tombol `sesuaikan_depresiasi` & `reset_depresiasi` hanya tampil & bisa dijalankan bila `auth()->user()->hasUnitPermission('aset.adjust_depreciation', $this->record->satker_id)`.
- `AssetResource` & `AssetReportController`: tombol ekspor PDF/Excel dan endpoint `/admin/reports/assets/*` memverifikasi `aset.export` dan memfilter query sesuai `accessibleSatkerIds('aset.export')`.

---

## 7. Antarmuka Filament (Grup Navigasi `Pengguna & Akses`)

1. **`Pengguna` (`UserResource`, sort 1):**
   - Form: Nama Lengkap, Username, Email, Password, Status (`Aktif` / `Nonaktif`), tautan opsional ke data Karyawan.
   - Tabel: No., Nama, Username, Email, Badge Penugasan (`Role @ KodeSatker`), Status badge.
   - **Relation Manager `RoleUserRelationManager` ("Penugasan Role & Satker"):** Kelola baris `user_role_satkers` langsung dari halaman edit User — pilih `Role`, pilih `Satker`, toggle `Aktif`, serta bagian opsional *Penyesuaian Perilaku Khusus Unit* (`Tambah Izin Khusus` / `Cabut Izin Bawaan`).
2. **`Karyawan` (`KaryawanResource`, sort 2):**
   - Form & Tabel: NIP/Kode Karyawan, Nama Lengkap, No. HP, Jabatan Fungsional, Akun User terhubung (opsional), Status Aktif.
3. **`Manage Satker` (`SatkerResource`, sort 3):**
   - Form & Tabel: Kode Satker, Nama Satker, Jenis Satker, Deskripsi, Status Aktif, kolom hitung jumlah Penugasan User & jumlah Aset.
4. **`Role Manager` (`RoleResource`, sort 4):**
   - Form: Nama Role, Kode Role, Jenjang (0–4), Cakupan Data (`Semua Satker` / `Hanya Satker Sendiri`), Deskripsi, serta **CheckboxList Permissions** yang dikelompokkan per modul (Aset & Depresiasi, Peminjaman, Maintenance, Master Data, Pengguna & Akses).
   - Tabel: No., Nama Role, Jenjang badge, Cakupan Data badge, Jumlah Permission, Jumlah Pengguna.
5. **Pembaruan `AssetResource`:**
   - Menambahkan pilihan `Satker / Unit Pemilik` (`satker_id`) pada form Aset (otomatis terisi & terkunci ke satker user jika user hanya memiliki 1 satker dengan scope `satker_sendiri`), kolom Satker di tabel, serta filter Satker.

---

## 8. Strategi Pengujian (PHPUnit Feature & Unit Tests)

- `RbacPermissionEvaluationTest`: menguji `hasUnitPermission()`, `accessibleSatkerIds()`, skenario rangkap jabatan (Kepala di `UPT-IJK` + Viewer di `FT`), `custom_permissions` allow/deny override, serta user nonaktif ditolak.
- `RbacDataScopingTest`: menguji isolasi data aset di `ListAssets` & `AssetReportController` antara `Warek` / `Staff Keuangan` (lintas satker) vs `Kepala Satker` / `Staff` (hanya satker sendiri).
- `RbacManagementResourcesTest`: menguji CRUD Filament untuk `SatkerResource`, `RoleResource`, `KaryawanResource`, dan `UserResource` + `RoleUserRelationManager`.
- `AdminLoginPageTest` (diperbarui): menguji login dengan **username**, login dengan **email**, dan penolakan login untuk akun berstatus **nonaktif**.
- Seluruh test eksisting (55 tests) diperbarui/diverifikasi agar lulus 100%.

---

## 9. Keputusan Teknis yang Diambil (Untuk Ditinjau Pengguna)

1. **`Role` model custom (`App\Models\Role`)** memperluas `Spatie\Permission\Models\Role` agar tetap kompatibel penuh dengan Spatie Permission v8 tanpa membuang package yang sudah terpasang.
2. **Aset eksisting (`satker_id = null`)** sementara tetap dapat diakses oleh user berizin (sebelum diisi satkernya, dan seeder akan mengisi satker awal pada aset contoh).
3. **Login mendukung Username ATAU Email** dalam satu kotak input agar pengguna lama (email) maupun skema baru pembimbing (`username`) sama-sama nyaman dipakai.
4. **Perilaku khusus per unit** diwujudkan lewat 2 lapisan: (a) pemilihan Role spesifik seperti *Staff Keuangan* vs *Staff*, dan (b) kolom opsional `custom_permissions` (`allow`/`deny`) di tabel `Role User` bila satu unit butuh pengecualian khusus tanpa membuat role baru.
