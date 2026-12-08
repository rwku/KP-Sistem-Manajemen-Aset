# Sistem Informasi Manajemen Aset — UPT-IJK UNSADA

Aplikasi web **Sistem Informasi Manajemen Aset** untuk **UPT Infrastruktur dan Jaringan Komputer (UPT-IJK), Universitas Darma Persada (UNSADA)**. Dibangun menggunakan **Laravel 13**, **Filament v5**, **Tailwind CSS v4**, dan **DomPDF / OpenSpout**.

---

## Fitur Utama

- **Inventaris & Manajemen Aset:** Pencatatan detail perangkat, kategori, lokasi, penanggung jawab (PIC), foto/dokumen, serta riwayat perubahan status & mutasi lokasi.
- **Kalkulasi Depresiasi Otomatis & Penyesuaian:** Perhitungan nilai buku berjalan dan jadwal depresiasi tahunan yang dapat disesuaikan oleh pejabat berwenang (Kepala Satker / Staff Keuangan).
- **Peminjaman & Pengembalian Aset:** Pelacakan peminjaman perangkat dan pengembalian otomatis.
- **Log Maintenance:** Pencatatan servis, teknisi, vendor, biaya, dan status hasil pemeliharaan.
- **Multi-Satker RBAC (Role-Based Access Control):** Hak akses berbasis jabatan dan satuan kerja (`Super Admin`, `Warek`, `Kepala Satker`, `Staff`, `Staff Keuangan`, `Viewer`).
- **Registrasi & Verifikasi OTP Email:** Pendaftaran pengguna baru dilengkapi verifikasi kode OTP via email sebelum aktivasi akun.
- **Export Laporan PDF & Excel (100% Offline):** Export PDF berlogo resmi UNSADA (tersemat lokal via Base64 tanpa butuh koneksi internet) dan export spreadsheet `.xlsx`.
- **Integrasi Portal UPT-IJK:** Halaman root (`/`) otomatis mengarahkan ke `/admin/login` (atau `/admin` jika sudah login) dan menyediakan tombol **← Portal UPT-IJK** menuju aplikasi portal utama.

---

## Arsitektur Integrasi dengan Portal UPT-IJK

Proyek ini dirancang terpisah dari repositori **Portal Aplikasi UPT-IJK (`portal-ijk`)** agar tiap aplikasi KP mudah di-hosting dan dikelola secara independen:

| Aplikasi | Contoh Subdomain Production | Keterangan |
| :--- | :--- | :--- |
| **Portal UPT-IJK (`portal-ijk`)** | `https://portal-ijk.unsada.ac.id` | Halaman launcher utama berisi kartu tautan 6 proyek tim KP & layanan kampus |
| **Sistem Manajemen Aset (`KP`)** | `https://aset.ijk.unsada.ac.id` | Aplikasi ini; terhubung balik ke Portal melalui variabel `.env` `PORTAL_URL` |

---

## Persyaratan Server

- **PHP:** `>= 8.3`
- **Ekstensi PHP Wajib:** `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd` *(wajib untuk render logo PNG pada PDF)*, `intl`, `mbstring`, `openssl`, `pdo_mysql` (atau `pdo_sqlite`), `tokenizer`, `xml`, `zip`
- **Composer:** `>= 2.x`
- **Database:** MySQL `>= 8.0` / MariaDB `>= 10.6` (atau SQLite untuk pengujian lokal)
- **Web Server:** Nginx atau Apache (dengan `mod_rewrite` aktif)

> **Catatan Frontend:** Node.js **tidak wajib** di server produksi karena seluruh asset panel menggunakan asset terkompilasi bawaan Filament (`php artisan filament:assets`).

---

## Panduan Instalasi Lokal (Laragon / Development)

```bash
# 1. Clone repository
git clone https://github.com/rwku/KP-Sistem-Manajemen-Aset.git
cd KP-Sistem-Manajemen-Aset

# 2. Install dependency PHP
composer install

# 3. Salin file environment
cp .env.example .env
php artisan key:generate

# 4. Sesuaikan konfigurasi database & PORTAL_URL di .env, lalu jalankan migrasi + seeder
php artisan migrate --seed

# 5. Buat symlink storage & publikasikan asset Filament
php artisan storage:link
php artisan filament:assets

# 6. Jalankan server lokal (atau akses via Virtual Host Laragon, misal http://kp.test)
php artisan serve
```

---

## Panduan Deploy ke Production / Hosting

### A. Deploy di VPS (Ubuntu / Debian + Nginx atau Apache)

#### 1. Clone Repository ke Server

```bash
cd /var/www
git clone https://github.com/rwku/KP-Sistem-Manajemen-Aset.git aset-ijk
cd aset-ijk
```

#### 2. Install Dependency Production

```bash
composer install --no-dev --optimize-autoloader
```

#### 3. Konfigurasi File `.env`

```bash
cp .env.example .env
nano .env
```

Sesuaikan nilai berikut untuk environment production:

```dotenv
APP_NAME="Sistem Manajemen Aset UPT-IJK"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://aset.ijk.unsada.ac.id
APP_TIMEZONE=Asia/Jakarta

# Arahkan ke domain Portal UPT-IJK yang sudah dideploy
PORTAL_URL=https://portal-ijk.unsada.ac.id

APP_LOCALE=id
APP_FALLBACK_LOCALE=en

# Database MySQL / MariaDB
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kp_manajemen_aset
DB_USERNAME=user_db_anda
DB_PASSWORD=password_db_anda

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

# Konfigurasi SMTP Gmail (sementara untuk demo pengiriman kode OTP registrasi)
# Gunakan Google App Password 16 karakter (bukan password login Gmail biasa)
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=email-gmail-pengirim@gmail.com
MAIL_PASSWORD=16_karakter_app_password_gmail
MAIL_FROM_ADDRESS="email-gmail-pengirim@gmail.com"
MAIL_FROM_NAME="${APP_NAME}"
```

> **Catatan SMTP Gmail (Demo Sementara):**
> 1. Buat **App Password** di https://myaccount.google.com/apppasswords (memerlukan Verifikasi 2 Langkah aktif), lalu masukkan 16 karakter tanpa spasi ke `MAIL_PASSWORD` langsung di file `.env` server (**jangan pernah** commit App Password ke GitHub).
> 2. Pastikan `MAIL_FROM_ADDRESS` sama dengan `MAIL_USERNAME`.
> 3. Jika server hosting memblokir port `465`, ubah menjadi `MAIL_SCHEME=smtp` dan `MAIL_PORT=587` (STARTTLS).
> 4. Setelah demo selesai, bagian `MAIL_*` dapat diganti kapan saja ke SMTP resmi kampus tanpa mengubah kode (cukup edit `.env` lalu jalankan `php artisan config:clear && php artisan optimize`).

> **Catatan HTTPS:** Aplikasi sudah dikonfigurasi dengan `trustProxies(at: '*')` dan otomatis memaksa skema `https://` di production saat `APP_URL` diawali `https://`.

#### 4. Generate Key, Migrasi Database, Seeder & Optimasi

```bash
php artisan key:generate
php artisan migrate --force
```

Jalankan seeder **hanya pada instalasi awal** untuk membuat data Satker, Role, akun default, dan contoh aset:

```bash
php artisan db:seed --force
```

> Jika hanya ingin membuat struktur Satker, Role, dan Akun awal tanpa data contoh aset, jalankan seeder secara terpisah:
> ```bash
> php artisan db:seed --class=SatkerSeeder --force
> php artisan db:seed --class=RoleSeeder --force
> php artisan db:seed --class=UserSeeder --force
> ```

Lanjutkan dengan publikasi asset, storage symlink, dan cache optimasi:

```bash
php artisan storage:link
php artisan filament:assets
php artisan optimize
php artisan filament:optimize
```

#### 5. Atur Hak Akses Folder (Linux)

```bash
sudo chown -R www-data:www-data /var/www/aset-ijk
sudo chmod -R 775 /var/www/aset-ijk/storage /var/www/aset-ijk/bootstrap/cache
```

#### 6. Contoh Konfigurasi Web Server

Pastikan **Document Root** selalu mengarah ke folder **`/public`**, bukan root proyek!

**Nginx (`/etc/nginx/sites-available/aset-ijk.conf`):**

```nginx
server {
    listen 80;
    server_name aset.ijk.unsada.ac.id;
    root /var/www/aset-ijk/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan konfigurasi Nginx dan SSL (Certbot):

```bash
sudo ln -s /etc/nginx/sites-available/aset-ijk.conf /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d aset.ijk.unsada.ac.id
```

**Apache (VirtualHost):**

```apache
<VirtualHost *:80>
    ServerName aset.ijk.unsada.ac.id
    DocumentRoot /var/www/aset-ijk/public

    <Directory /var/www/aset-ijk/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

---

### B. Deploy di Shared Hosting / cPanel

1. Buat database MySQL dan user di menu **MySQL Databases** cPanel.
2. Clone / upload proyek ke folder di luar `public_html` (misalnya `/home/user/aset-ijk`) atau langsung ke folder subdomain.
3. Arahkan **Document Root** subdomain (`aset.ijk.unsada.ac.id`) ke `/home/user/aset-ijk/public`.
4. Pilih versi **PHP 8.3** di **Select PHP Version / MultiPHP Manager** dan pastikan ekstensi `gd`, `intl`, `zip`, `pdo_mysql`, `mbstring`, `fileinfo` aktif.
5. Jika SSH tersedia, jalankan langkah 2–4 dari bagian VPS di atas (tidak membutuhkan Node.js di server).

---

### C. Menghubungkan dengan Portal UPT-IJK

1. Di file `.env` aplikasi ini, isi `PORTAL_URL=https://portal-ijk.unsada.ac.id` lalu jalankan:
   ```bash
   php artisan config:clear && php artisan optimize
   ```
2. Di **Panel Admin Portal UPT-IJK** (`/admin/apps`), edit kartu **Manajemen Aset** dan ubah URL-nya menjadi:
   ```text
   https://aset.ijk.unsada.ac.id/admin/login
   ```

---

### D. Perintah Update Saat Ada Perubahan Baru dari GitHub

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan filament:assets
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize
```

---

## Akun Default Seeder

Password awal seluruh akun seeder adalah: `password`

> **PENTING (Keamanan Production):** Segera ganti seluruh password akun bawaan atau nonaktifkan akun demo setelah proses deploy selesai!

| Peran (Role) | Email | Username | Satker |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `admin@kp.ac.id` | `admin` | UPT-IJK |
| **Warek** | `warek@kp.ac.id` | `warek2` | REK |
| **Kepala Satker** | `kepala.ijk@kp.ac.id` | `kepala_ijk` | UPT-IJK |
| **Staff** | `teknisi@kp.ac.id` | `teknisi_ijk` | UPT-IJK |
| **Staff Keuangan** | `keuangan@kp.ac.id` | `staf_keuangan` | BPK |
| **Viewer** | `viewer@kp.ac.id` | `viewer` | UPT-IJK |

---

## Menjalankan Pengujian (Testing)

```bash
php artisan test --compact
```

## Lisensi

Proyek Kerja Praktik — UPT Infrastruktur dan Jaringan Komputer, Universitas Darma Persada (UNSADA).
