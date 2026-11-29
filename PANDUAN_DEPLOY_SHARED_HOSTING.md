# PANDUAN UPDATE & DEPLOY KE SHARED HOSTING (TANPA TERMINAL)

Panduan ini disusun khusus untuk memperbarui aplikasi **Sistem Pemantauan Produksi & Six Sigma DMAIC — PT. Trimitra Marganda Unggul** (Laravel 13 + Vite + Tailwind CSS v4) ke **shared hosting cPanel / DirectAdmin tanpa akses terminal (SSH)**, dengan struktur **folder terpisah** (*folder core Laravel di luar `public_html`*, dan *isi folder `public/` di dalam `public_html` atau folder subdomain dengan `index.php` yang sudah dimodifikasi*).

---

## 📌 Daftar Isi
1. [Ringkasan Perubahan Sejak Versi Oktober](#1-ringkasan-perubahan-sejak-versi-oktober)
2. [Pemetaan Susunan Folder Terpisah di Shared Hosting](#2-pemetaan-susunan-folder-terpisah-di-shared-hosting)
3. [Tahap 1 — Persiapan Paket Update di Komputer Lokal](#3-tahap-1--persiapan-paket-update-di-komputer-lokal)
4. [Tahap 2 — Backup Wajib Sebelum Update](#4-tahap-2--backup-wajib-sebelum-update)
5. [Tahap 3 — Pengecekan PHP & Database di cPanel](#5-tahap-3--pengecekan-php--database-di-cpanel)
6. [Tahap 4 — Proses Upload & Ekstrak File di File Manager](#6-tahap-4--proses-upload--ekstrak-file-di-file-manager)
7. [Tahap 5 — Pembersihan Cache Laravel Tanpa Terminal (Wajib)](#7-tahap-5--pembersihan-cache-laravel-tanpa-terminal-wajib)
8. [Tahap 6 — Verifikasi Hasil Update & Uji Cetak](#8-tahap-6--verifikasi-hasil-update--uji-cetak)
9. [Tahap 7 — Troubleshooting Error Umum Shared Hosting](#9-tahap-7--troubleshooting-error-umum-shared-hosting)

---

## 1. Ringkasan Perubahan Sejak Versi Oktober

Jika di shared hosting Anda saat ini sudah berjalan versi Oktober (yang sudah memiliki **logo TMU**, **2 peran Admin & QC**, serta input periode **Bulan & Minggu**), berikut ringkasan apa yang berubah pada pembaruan terbaru:

| Komponen | Status Perubahan | Keterangan untuk Update Hosting |
|---|---|---|
| **Kode Aplikasi (`app/`, `resources/`, `routes/`)** | ✅ **Diubah** | Penambahan fitur Edit & Soft Delete QC (satuan, terpilih, hapus semua), tampilan responsif *mobile*, serta standardisasi cetak 5 laporan dengan Kop Surat **PT. Trimitra Marganda Unggul**. |
| **Aset Frontend (`public/build/`)** | ✅ **Diubah** | Hasil kompilasi ulang Tailwind CSS v4 (aturan `@media print` A4 & kelas responsif terbaru). **Wajib di-upload** ke `build/` di `public_html`. |
| **Logo Perusahaan (`public/images/logo TMU.png`)** | ℹ️ **Tetap Ada** | Dipastikan ikut ter-paket di `images/` agar selalu tersedia untuk UI & Kop Surat cetak. |
| **Struktur Database (`database/migrations/`)** | 🟢 **Tidak Berubah** | Tidak ada file migrasi baru sejak versi Oktober. Kolom `deleted_at` di tabel `quality_inspections` sudah ada sejak migrasi awal. |
| **Library PHP (`composer.json` / `composer.lock`)** | 🟢 **Tidak Berubah** | Tidak ada penambahan package Composer baru sejak versi Oktober, sehingga folder `vendor/` di hosting tidak perlu di-upload ulang saat update biasa. |
| **Konfigurasi Server (`.env`, `storage/`, `index.php`, `.htaccess`)** | 🔒 **Dipertahankan** | **DILARANG menimpa** file `.env`, isi `storage/` data user, maupun `index.php` dan `.htaccess` kustom yang sudah berjalan di hosting. |

---

## 2. Pemetaan Susunan Folder Terpisah di Shared Hosting

Pada model deploy terpisah, aplikasi Laravel Anda terbagi menjadi **2 lokasi folder berbeda** di server hosting:

```mermaid
flowchart LR
    L["Komputer Lokal (Laragon)"] -->|"1_update_core.zip"| CORE["Folder Core Laravel (di luar public_html)"]
    L -->|"2_update_public_html.zip"| PUB["Folder Publik (public_html / folder subdomain)"]
    CORE -.->|"JANGAN DITIMPA"| K1[".env, storage/, vendor/"]
    PUB -.->|"JANGAN DITIMPA"| K2["index.php, .htaccess"]
```

### Cara Mengetahui Nama Folder Core Laravel Anda di cPanel
Jika Anda lupa di mana meletakkan folder core Laravel saat deploy pertama kali:
1. Login ke **cPanel** → buka **File Manager**.
2. Aktifkan tampilan file tersembunyi (*dotfiles*): klik tombol **Settings** di pojok kanan atas → centang **Show Hidden Files (dotfiles)** → klik **Save**.
3. Masuk ke `public_html/` (atau folder dokumen milik domain/subdomain Anda, tempat `index.php` berada).
4. Klik kanan **`index.php`** → pilih **View** atau **Edit**, lalu lihat dua baris path berikut:
   ```php
   require __DIR__.'/../nama_folder_core/vendor/autoload.php';
   $app = require_once __DIR__.'/../nama_folder_core/bootstrap/app.php';
   ```
   *(Atau bentuk path absolut seperti `/home/username_cpanel/nama_folder_core/...`)*.  
   Nama folder yang dituju di atas itulah **Folder Core Laravel** Anda!

---

## 3. Tahap 1 — Persiapan Paket Update di Komputer Lokal

Proyek ini sudah dilengkapi script helper **`package-shared-hosting.ps1`** agar Anda tidak salah memasukkan file development (seperti `public/hot`, `.env` lokal Laragon, `node_modules/`, atau `bootstrap/cache/*.php` lokal).

### Opsi A — Menggunakan Script Otomatis (Direkomendasikan)

1. Buka **PowerShell** atau **Terminal** di VS Code / Laragon pada folder proyek `C:\laragon\www\newwebapps`.
2. Jalankan perintah berikut:
   ```powershell
   powershell -ExecutionPolicy Bypass -File .\package-shared-hosting.ps1
   ```
3. Script ini secara otomatis akan:
   - Menghapus `public/hot` dan `public/fonts-manifest.dev.json` (mencegah website production memuat CSS dari `localhost:5173`).
   - Menjalankan `npm.cmd run build` untuk mengkompilasi CSS & JS terbaru ke `public/build/`.
   - Membuat folder `dist-hosting/` berisi **2 file ZIP bersih** (memakai format path `/` standar Linux agar terbaca sempurna oleh cPanel):
     - **`1_update_core.zip`** (~0.3 MB): berisi `app/`, `bootstrap/app.php`, `bootstrap/providers.php`, `bootstrap/cache/.gitignore`, `config/`, `database/` (tanpa SQLite), `resources/`, `routes/`, `artisan`, `composer.json`, `composer.lock`. **Otomatis tidak menyertakan** `.env`, `storage/`, `bootstrap/cache/*.php`, `public/`, `tests/`, `node_modules/`, `vendor/`, maupun `.git/`.
     - **`2_update_public_html.zip`** (~1.5 MB): berisi `build/` dan `images/` (termasuk `logo TMU.png`). **Otomatis tidak menyertakan** `index.php`, `.htaccess`, `favicon.ico`, `robots.txt`, `hot`, atau `storage`.

> [!TIP]
> **Kapan memakai `-IncludeVendor`?**  
> Untuk update dari versi Oktober ke versi sekarang, **Anda tidak perlu `-IncludeVendor`** karena tidak ada penambahan library Composer baru.  
> Jika di masa depan Anda menginstall package PHP baru via Composer, jalankan:
> ```powershell
> powershell -ExecutionPolicy Bypass -File .\package-shared-hosting.ps1 -IncludeVendor
> ```
> Script akan membuat file tambahan `dist-hosting/3_update_vendor.zip` dari folder sementara (`composer install --no-dev --optimize-autoloader --no-scripts`) tanpa merusak `vendor/` dev di Laragon Anda.

### Opsi B — Persiapan Manual (Jika Tidak Menggunakan Script)
Jika Anda memilih membungkus file ZIP secara manual di Windows:
1. Hapus `public\hot` dan `public\fonts-manifest.dev.json` jika ada.
2. Jalankan `npm.cmd run build` dan pastikan file `public\build\manifest.json` terbentuk.
3. Buat ZIP ke-1 untuk **Folder Core** dari folder/file berikut saja: `app`, `config`, `database`, `resources`, `routes`, `artisan`, `composer.json`, `composer.lock`, serta folder `bootstrap` (hanya `app.php` dan `providers.php`, **jangan sertakan** file `.php` di `bootstrap/cache/`).
4. Buat ZIP ke-2 untuk **Folder Publik** hanya dari `public\build` dan `public\images` (**jangan sertakan** `index.php` dan `.htaccess`).

---

## 4. Tahap 2 — Backup Wajib Sebelum Update

Jangan lewati langkah ini sebelum menimpa file di server agar Anda bisa *rollback* kapan saja dalam hitungan menit.

### 4.1 Backup Database MySQL (phpMyAdmin)
1. Login ke **cPanel** → klik menu **phpMyAdmin**.
2. Pada panel kiri, klik nama database aplikasi Anda (cek namanya di file `.env` server pada baris `DB_DATABASE=...`).
3. Klik tab **Export** di menu atas.
4. Pilih metode **Quick**, pastikan formatnya **SQL**, lalu klik **Export**.
5. Simpan file `.sql` hasil unduhan di komputer Anda sebagai cadangan.

### 4.2 Backup File Konfigurasi Penting (File Manager)
1. Buka **File Manager** (pastikan *Show Hidden Files* sudah aktif).
2. Dari **Folder Core Laravel**, klik file **`.env`** → klik **Download** dan simpan di komputer lokal.
3. Dari **Folder Publik (`public_html/` atau folder subdomain)**, klik **`index.php`** dan **`.htaccess`** → klik **Download** untuk cadangan.

---

## 5. Tahap 3 — Pengecekan PHP & Database di cPanel

### 5.1 Pastikan Versi PHP Minimal PHP 8.3
Aplikasi ini menggunakan Laravel 13 yang mensyaratkan **`"php": "^8.3"`** pada `composer.json`:
1. Di **cPanel**, buka **MultiPHP Manager** (atau **Select PHP Version** / **CloudLinux PHP Selector**).
2. Pilih domain/subdomain aplikasi Anda dan pastikan versinya diset ke **PHP 8.3** (atau **PHP 8.4**).
3. Jika memakai **Select PHP Version**, pastikan ekstensi berikut dalam keadaan aktif (*checked*):
   - `pdo_mysql`, `mysqli`, `mbstring`, `openssl`, `fileinfo`, `bcmath`, `ctype`, `tokenizer`, `xml`, `json`.

### 5.2 Verifikasi Struktur Database di phpMyAdmin
Untuk memastikan tidak ada migrasi lama yang tertinggal sebelum update kode dijalankan:
1. Buka **phpMyAdmin** → pilih database aplikasi Anda.
2. Periksa tabel **`quality_inspections`** → klik tab **Structure**, pastikan kolom berikut **sudah ada**:
   - `inspection_year` (`smallint unsigned`, Nullable)
   - `inspection_month` (`tinyint unsigned`, Nullable)
   - `inspection_week` (`tinyint unsigned`, Nullable)
   - `deleted_at` (`timestamp`, Nullable) — dipakai oleh fitur baru Hapus Soft Delete QC.
3. Periksa juga keberadaan tabel **`machine_risk_assessments`**, kolom `raw_material` di tabel **`products`**, serta tabel **`sessions`** dan **`cache`** (karena konfigurasi produksi default menggunakan `SESSION_DRIVER=database` dan `CACHE_STORE=database`).

<details>
<summary>Klik di sini hanya jika ternyata salah satu kolom/tabel di atas belum ada di database hosting Anda</summary>

Jalankan SQL yang relevan di tab **SQL** pada **phpMyAdmin** hanya untuk bagian yang belum ada, lalu catat ke tabel `migrations`:

```sql
-- 1. Jalankan HANYA jika tabel `products` belum punya kolom `raw_material`
ALTER TABLE `products`
    ADD COLUMN `raw_material` VARCHAR(255) NULL AFTER `description`;

-- 2. Jalankan HANYA jika tabel `quality_inspections` belum punya kolom periode Bulan/Minggu
ALTER TABLE `quality_inspections`
    ADD COLUMN `inspection_year` SMALLINT UNSIGNED NULL AFTER `inspector_id`,
    ADD COLUMN `inspection_month` TINYINT UNSIGNED NULL AFTER `inspection_year`,
    ADD COLUMN `inspection_week` TINYINT UNSIGNED NULL AFTER `inspection_month`;
```

</details>

---

## 6. Tahap 4 — Proses Upload & Ekstrak File di File Manager

Lakukan pengunggahan secara berurutan ke **2 lokasi terpisah** berikut ini.

### Langkah 4.1 — Update Folder Core Laravel (`1_update_core.zip`)
1. Di **cPanel File Manager**, masuk ke **Folder Core Laravel** Anda (misal `/home/username/newwebapps`).
2. Pastikan Anda melihat file `.env`, folder `storage/`, dan folder `vendor/` di dalamnya.
3. Klik tombol **Upload** di bilah menu atas → pilih file **`dist-hosting/1_update_core.zip`** dari komputer Anda → tunggu hingga progress bar hijau **100%**.
4. Klik link **Go Back to ...** untuk kembali ke File Manager.
5. Klik kanan **`1_update_core.zip`** → pilih **Extract** → pastikan path tujuan ekstraksi menunjuk tepat ke Folder Core Laravel saat ini → klik **Extract Files**.
6. Tunggu hasil ekstraksi selesai dan klik **Close**.
7. Pilih kembali file **`1_update_core.zip`** → klik **Delete** (centang *Skip the trash*) agar arsip tidak memenuhi ruang disk hosting.
8. Pastikan kembali file **`.env`** dan folder **`storage/`** tetap utuh.

### Langkah 4.2 — Update Folder Publik (`2_update_public_html.zip`)
1. Di **File Manager**, pindah ke **Folder Publik** tempat `index.php` berada (misal `/home/username/public_html/` atau `/home/username/public_html/sixsigma/`).
2. **Bersihkan folder `build/` lama dan cek file sisa dev**:
   - Jika ada folder **`build`** di dalam `public_html/`, hapus folder **`build`** lama tersebut agar file hash CSS/JS versi Oktober tidak menumpuk. *(Jangan pernah menghapus `index.php`, `.htaccess`, maupun `storage`!)*.
   - Jika ada file bernama **`hot`** atau **`fonts-manifest.dev.json`** di folder publik ini, **hapus** segera.
3. Klik **Upload** → unggah **`dist-hosting/2_update_public_html.zip`** hingga 100% → klik **Go Back**.
4. Klik kanan **`2_update_public_html.zip`** → **Extract** → pastikan target ekstraksi adalah folder publik saat ini (`public_html/` atau folder subdomain Anda) → klik **Extract Files**.
5. Verifikasi isi folder publik Anda sekarang memiliki:
   - Folder **`build/`** (di dalamnya ada **`manifest.json`**, `fonts-manifest.json`, dan folder `assets/`).
   - Folder **`images/`** (di dalamnya ada **`logo TMU.png`**).
   - File **`index.php`** dan **`.htaccess`** lama Anda **masih ada dan tidak tertimpa**.
6. Hapus file **`2_update_public_html.zip`** setelah selesai ekstrak.

### Langkah 4.3 — Catatan Jika Menggunakan Fitur Upload Foto Inventaris (`storage/`)
Jika pada aplikasi dipakai fitur upload gambar item (`ItemController` yang menyimpan ke disk `public`), pastikan folder `public_html/storage` mengarah ke `<folder-core>/storage/app/public`. Jika sebelumnya sudah berjalan lewat *symlink* saat deploy pertama, biarkan tetap seperti semula.

*(Opsional)* Jika suatu saat Anda menjalankan script dengan `-IncludeVendor` dan ingin memperbarui **`vendor/`**:
1. Di Folder Core Laravel, rename `vendor` lama menjadi `vendor_backup`.
2. Upload & Extract `3_update_vendor.zip` (folder `vendor/` baru akan terbentuk).
3. Tes aplikasi berjalan normal terlebih dahulu sebelum menghapus `vendor_backup`.

---

## 7. Tahap 5 — Pembersihan Cache Laravel Tanpa Terminal (Wajib)

Karena tidak memiliki akses terminal untuk menjalankan `php artisan optimize:clear`, Anda **wajib** membersihkan cache secara manual melalui File Manager agar rute baru, tampilan Edit/Hapus QC, dan layout cetak langsung aktif:

1. **Hapus Bootstrap Cache Lama**:
   - Masuk ke `<folder-core>/bootstrap/cache/`.
   - Pilih dan **hapus semua file `.php`** yang ada di folder tersebut (misalnya `packages.php`, `services.php`, `config.php`, `routes-v7.php`, `events.php`).
   - **Penting**: **JANGAN hapus file `.gitignore`**.
   - *(Laravel 13 secara otomatis akan membangun ulang `packages.php` yang bersih sesuai `vendor/` di hosting pada saat website pertama kali dibuka).*

2. **Hapus Compiled Blade Views Lama**:
   - Masuk ke `<folder-core>/storage/framework/views/`.
   - Pilih **semua file `.php`** (gunakan `Select All` lalu *deselect* `.gitignore` agar `.gitignore` tidak ikut terhapus) → klik **Delete**.

3. **Hapus Cache Data File (Jika Ada)**:
   - Masuk ke `<folder-core>/storage/framework/cache/data/`.
   - Jika terdapat subfolder/file acak di dalamnya, hapus semuanya **kecuali `.gitignore`**.

4. **Periksa Izin Folder (Permissions) & `.env` Production**:
   - Pastikan permission folder `storage/`, `storage/framework/`, `storage/logs/`, dan `bootstrap/cache/` bernilai **`0755`** (klik kanan → *Change Permissions*).
   - Pastikan isi `<folder-core>/.env` pada server sesuai lingkungan produksi:
     ```dotenv
     APP_NAME="PT. Trimitra Marganda Unggul"
     APP_ENV=production
     APP_DEBUG=false
     APP_URL=https://domain-atau-subdomain-anda.id
     ```
     *(Jangan mengganti `APP_KEY` yang sudah ada di hosting agar akun user & data terenkripsi tetap valid).*

---

## 8. Tahap 6 — Verifikasi Hasil Update & Uji Cetak

Buka browser dan lakukan *Hard Refresh* (**`Ctrl + Shift + R`** atau buka melalui jendela **Incognito/Private**):

- [ ] **Halaman Login**: Tampilan rapi (CSS Tailwind termuat), muncul logo **TMU** dan nama **PT. Trimitra Marganda Unggul**, favicon tab tampil.
- [ ] **Tidak Mengarah ke Localhost**: Tekan `F12` → tab **Network** → reload halaman → pastikan **tidak ada** request ke `localhost:5173` atau `[::1]:5173`, serta `app-*.css` & `app-*.js` berstatus `200 OK`.
- [ ] **Menu Data Hasil Inspeksi (`/inspections`)**:
  - Login sebagai **Admin** (`admin`) → pastikan tombol **Edit**, **Cetak Rekap QC**, checkbox pemilihan, tombol **Hapus Terpilih**, **Hapus Semua**, dan **Hapus** satuan tersedia.
  - Login sebagai **QC Inspector** (`qc`/`staff`) → pastikan tombol **Edit** dan **Cetak Rekap QC** tersedia, namun tombol hapus **tidak muncul**.
- [ ] **Uji Tampilan Mobile**: Perkecil lebar layar browser (atau buka lewat HP) → pastikan daftar inspeksi tampil dalam bentuk kartu rapi tanpa tabel kepotong ke samping.
- [ ] **Uji Fitur Cetak Resmi (`Ctrl + P` / Tombol Cetak)**:
  - Buka salah satu **Detail Sertifikat QC**, **Rekap QC**, **Analitik Mutu DMAIC**, **Analisa Resiko K3**, dan **Detail CAPA**.
  - Klik tombol **Cetak** (atau tekan `Ctrl + P`) → pastikan **menu sidebar & topbar website hilang**, muncul **Kop Surat resmi PT. Trimitra Marganda Unggul + Logo TMU**, dan pada Analitik DMAIC grafik Pareto serta SPC p-Chart ikut tercetak sebagai gambar.

---

## 9. Tahap 7 — Troubleshooting Error Umum Shared Hosting

| Gejala / Pesan Error | Penyebab Utama | Cara Mengatasi Tanpa Terminal |
|---|---|---|
| **Halaman tampil putih / polosan tanpa warna CSS** atau di Inspect muncul request gagal ke `http://[::1]:5173` | File `hot` ikut terbawa ke folder publik (`public_html/`) | Buka File Manager → masuk ke `public_html/` (folder `index.php`) → cari & **hapus file `hot`** (serta `fonts-manifest.dev.json` bila ada). Pastikan folder `build/manifest.json` ada di sana. |
| **`ViteException: Unable to locate file in Vite manifest`** | Folder `public_html/build/` masih versi lama atau belum ter-ekstrak | Hapus folder `build/` di `public_html/`, lalu upload ulang dan ekstrak `2_update_public_html.zip` langsung di dalam folder tempat `index.php` berada. |
| **`Class "Laravel\Boost\BoostServiceProvider" not found`** (atau error `CollisionServiceProvider` / `PailServiceProvider` / `PestServiceProvider`) | File `bootstrap/cache/packages.php` berasal dari komputer lokal yang masih memiliki package dev | Masuk ke `<folder-core>/bootstrap/cache/` via File Manager → **hapus semua file `.php`** (`packages.php`, `services.php`, dll) dan sisakan `.gitignore`. Muat ulang website. |
| **`500 Server Error`** (tanpa detail pesan) | Error PHP/Laravel di balik layar saat `APP_DEBUG=false` | **Jangan panik**: buka File Manager → `<folder-core>/storage/logs/` → klik kanan **`laravel.log`** → pilih **View** dan baca baris paling bawah untuk mengetahui penyebab pastinya. |
| **Error versi PHP / Syntax Error saat baru dibuka** | Versi PHP di cPanel masih di bawah PHP 8.3 (misal PHP 8.1/8.2) | Buka cPanel → **MultiPHP Manager / Select PHP Version** → ubah versi PHP domain/subdomain menjadi **PHP 8.3** atau **8.4**. |
| **`404 Not Found` saat klik tombol Edit QC / Hapus / Rute Baru** | Cache rute lama masih tersimpan atau `.htaccess` terhapus | Hapus `<folder-core>/bootstrap/cache/routes-v7.php` dan pastikan file `.htaccess` masih ada di `public_html/`. |
| **Tampilan lama masih muncul walau file di `resources/views/` sudah diganti** | File hasil kompilasi Blade lama di `storage/framework/views/` masih aktif | Masuk ke `<folder-core>/storage/framework/views/` → hapus seluruh file `.php` (kecuali `.gitignore`). |
| **`419 Page Expired` saat login / submit form** | `APP_URL` di `.env` tidak cocok (misal masih `http://` padahal akses `https://`), atau tabel `sessions` bermasalah | Cek `.env` pastikan `APP_URL=https://domainanda` (tanpa garis miring di akhir), lalu hapus cookie situs di browser. Jika masih terjadi, cek tabel `sessions` di phpMyAdmin apakah ada dan tidak korup. |
| **Gambar `logo TMU.png` gagal muncul saat cetak / halaman login** | Folder `images/` belum masuk ke folder publik (`public_html/images/logo TMU.png`) | Pastikan path di File Manager persis di `<folder publik>/images/logo TMU.png` (huruf kapital `TMU` sensitif di Linux!). |
| **`Permission denied` saat menulis ke `storage/logs` atau `bootstrap/cache`** | Hak akses folder di Linux kurang tepat | Di File Manager, klik kanan folder `storage` dan `bootstrap/cache` → *Change Permissions* ke **`0755`** (jika masih ditolak oleh konfigurasi suPHP tertentu, uji sementara `0775` pada subfolder `storage/framework` dan `storage/logs`). |
