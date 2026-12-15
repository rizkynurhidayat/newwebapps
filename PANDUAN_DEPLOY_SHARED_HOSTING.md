# PANDUAN UPDATE & DEPLOY KE CPANEL SHARED HOSTING (TANPA TERMINAL)

Panduan ini disusun khusus untuk memperbarui aplikasi **Sistem Pemantauan Produksi & Six Sigma DMAIC — PT. Trimitra Marganda Unggul** (Laravel 13 + Vite 8 + Tailwind CSS v4) ke **cPanel Shared Hosting tanpa akses terminal (SSH)**, menggunakan struktur **folder terpisah** (*folder core Laravel di luar `public_html`*, dan *isi folder `public/` di dalam `public_html` atau folder subdomain dengan `index.php` yang sudah disesuaikan*).

---

## 📌 Daftar Isi
1. [Ringkasan Perubahan Terbaru (Desember 2026 & Akumulasi Sebelumnya)](#1-ringkasan-perubahan-terbaru-desember-2026--akumulasi-sebelumnya)
2. [Pemetaan Susunan Folder Terpisah di cPanel](#2-pemetaan-susunan-folder-terpisah-di-cpanel)
3. [Tahap 1 — Persiapan Paket Update di Komputer Lokal](#3-tahap-1--persiapan-paket-update-di-komputer-lokal)
4. [Tahap 2 — Backup Wajib di cPanel Sebelum Update](#4-tahap-2--backup-wajib-di-cpanel-sebelum-update)
5. [Tahap 3 — Pengecekan PHP & Database di cPanel](#5-tahap-3--pengecekan-php--database-di-cpanel)
6. [Tahap 4 — Proses Upload & Ekstrak File di cPanel File Manager](#6-tahap-4--proses-upload--ekstrak-file-di-cpanel-file-manager)
7. [Tahap 5 — Pembersihan Cache Laravel Tanpa Terminal (Wajib)](#7-tahap-5--pembersihan-cache-laravel-tanpa-terminal-wajib)
8. [Tahap 6 — Verifikasi Hasil Update, SPC p-Chart, & Uji Cetak](#8-tahap-6--verifikasi-hasil-update-spc-p-chart--uji-cetak)
9. [Tahap 7 — Troubleshooting Error Umum cPanel](#9-tahap-7--troubleshooting-error-umum-cpanel)

---

## 1. Ringkasan Perubahan Terbaru (Desember 2026 & Akumulasi Sebelumnya)

Paket update yang dibuat dengan script `package-shared-hosting.ps1` bersifat **kumulatif**. Artinya, baik cPanel Anda saat ini sudah berada di **versi 29 November 2026** maupun masih di **versi Oktober 2026**, mengunggah `1_update_core.zip` dan `2_update_public_html.zip` akan langsung membawa aplikasi ke versi terbaru tanpa menimpa `.env`, `storage/`, maupun database Anda.

### A. Pembaruan Terbaru — 15 Desember 2026 (Perbaikan Diagram SPC p-Chart)

| Komponen / File | Status | Ringkasan Perubahan |
|---|---|---|
| `app/Services/SixSigmaCalculatorService.php` | ✅ **Diubah** | Perhitungan `p`, `CL`, `UCL`, dan `LCL` berpresisi 6 desimal dengan batas kendali dinamis per ukuran sampel ($n_i$) tiap minggu/inspeksi, `period_label`, serta rentang min–maks. |
| `app/Http/Controllers/ManufacturingDashboardController.php` | ✅ **Diubah** | Mengambil 20 data inspeksi terbaru secara deterministik dan menampilkannya dalam urutan kronologis pada grafik Dashboard. |
| `app/Http/Controllers/SixSigmaAnalyticsController.php` | ✅ **Diubah** | Menambahkan tie-breaker `orderBy('id', 'asc')` agar urutan kronologis inspeksi selalu konsisten. |
| `resources/views/admin/dashboard.blade.php` & `resources/views/admin/analytics/index.blade.php` | ✅ **Diubah** | Mengganti label `'Defect Rate (%)'` menjadi `'P'`, menampilkan 4 badge (`P`, `CL`, `UCL`, `LCL`), garis `UCL`/`LCL` bertangga (`stepped: 'middle'`) ala Minitab, sumbu-X periode mingguan, dan tooltip 6 desimal + `%`. |
| `resources/views/partials/spc-badges.blade.php` & `resources/views/partials/spc-chart-script.blade.php` | 🆕 **File Baru** | Partial Blade baru untuk menampilkan 4 badge ringkasan SPC dan skrip Chart.js p-Chart bersama. |
| `public/build/` | ✅ **Diubah** | Hasil kompilasi ulang Tailwind CSS v4 & Vite (memuat kelas warna baru seperti `bg-sky-50`, `text-sky-700`, `border-sky-200`). **Wajib diganti** di `public_html/build/`. |
| `database/migrations/` & `composer.json` / `composer.lock` | 🟢 **Tidak Berubah** | **Tidak ada migrasi database baru** dan **tidak ada package Composer baru** (`vendor/` di cPanel tidak perlu di-upload ulang). |
| `.env`, `storage/`, `index.php`, `.htaccess` | 🔒 **Dipertahankan** | **DILARANG menimpa** konfigurasi `.env`, isi `storage/`, `index.php`, dan `.htaccess` yang sudah berjalan di cPanel. |

### B. Jika Server cPanel Anda Masih Versi Oktober 2026
Selain perbaikan SPC p-Chart di atas, paket ZIP juga otomatis menyertakan fitur rilis **29 November 2026**:
- Fitur Edit & Soft Delete data hasil inspeksi QC (satuan, terpilih, dan hapus semua untuk Admin).
- Tampilan responsif *mobile* pada daftar QC serta standardisasi cetak 5 laporan resmi berkop surat **PT. Trimitra Marganda Unggul** + logo `logo TMU.png`.

---

## 2. Pemetaan Susunan Folder Terpisah di cPanel

Pada model deploy terpisah di cPanel, aplikasi Laravel terbagi menjadi **2 lokasi folder berbeda**:

```mermaid
flowchart LR
    L["Komputer Lokal (Laragon)"] -->|"1_update_core.zip"| CORE["Folder Core Laravel (di luar public_html)"]
    L -->|"2_update_public_html.zip"| PUB["Folder Publik (public_html / folder subdomain)"]
    CORE -.->|"JANGAN DITIMPA"| K1[".env, storage/, vendor/"]
    PUB -.->|"JANGAN DITIMPA"| K2["index.php, .htaccess"]
```

### Cara Memastikan Lokasi Folder Core Laravel di cPanel
Jika Anda lupa letak Folder Core Laravel di server cPanel:
1. Login ke **cPanel** → buka menu **File Manager**.
2. Aktifkan tampilan file tersembunyi (*dotfiles*): klik **Settings** di pojok kanan atas → centang **Show Hidden Files (dotfiles)** → klik **Save**.
3. Masuk ke `public_html/` (atau folder dokumen domain/subdomain tempat website dibuka, lokasi file `index.php`).
4. Klik kanan **`index.php`** → pilih **View** atau **Edit**, lalu lihat dua baris path berikut:
   ```php
   require __DIR__.'/../nama_folder_core/vendor/autoload.php';
   $app = require_once __DIR__.'/../nama_folder_core/bootstrap/app.php';
   ```
   *(Atau bentuk path absolut seperti `/home/username_cpanel/nama_folder_core/...`)*.  
   Nama folder yang dituju itulah **Folder Core Laravel** Anda.

---

## 3. Tahap 1 — Persiapan Paket Update di Komputer Lokal

Proyek ini sudah menyediakan script **`package-shared-hosting.ps1`** agar paket yang di-upload ke cPanel selalu bersih dari file development (`public/hot`, `.env` lokal Laragon, `node_modules/`, maupun `bootstrap/cache/*.php` lokal).

### Opsi A — Menggunakan Script Otomatis (Direkomendasikan)

1. Buka **PowerShell** atau Terminal VS Code di folder proyek `C:\laragon\www\newwebapps`.
2. Jalankan perintah berikut:
   ```powershell
   powershell -ExecutionPolicy Bypass -File .\package-shared-hosting.ps1
   ```
3. Script ini otomatis:
   - Menghapus `public/hot` dan `public/fonts-manifest.dev.json` jika ada (mencegah web production mencari Vite dev server `localhost:5173`).
   - Menjalankan `npm.cmd run build` untuk mengkompilasi CSS & JS terbaru ke `public/build/`.
   - Membuat folder `dist-hosting/` berisi **2 file ZIP bersih** (memakai separator `/` standar Linux agar terbaca sempurna oleh cPanel):
     - **`1_update_core.zip`**: berisi `app/`, `bootstrap/app.php`, `bootstrap/providers.php`, `bootstrap/cache/.gitignore`, `config/`, `database/` (tanpa SQLite), `resources/` (termasuk `resources/views/partials/spc-badges.blade.php` & `spc-chart-script.blade.php`), `routes/`, `artisan`, `composer.json`, dan `composer.lock`. **Otomatis mengecualikan** `.env`, `storage/`, `bootstrap/cache/*.php`, `public/`, `tests/`, `node_modules/`, `vendor/`, serta `.git/`.
     - **`2_update_public_html.zip`**: berisi `build/` dan `images/` (termasuk `logo TMU.png`). **Otomatis mengecualikan** `index.php`, `.htaccess`, `favicon.ico`, `robots.txt`, `hot`, dan `storage`.

> [!TIP]
> **Kapan memakai `-IncludeVendor`?**  
> Untuk update ke versi Desember 2026 ini (baik dari versi Oktober maupun November), **Anda tidak perlu `-IncludeVendor`** karena tidak ada penambahan library di `composer.json`/`composer.lock`.  
> Jika di masa depan Anda menambah package PHP baru, jalankan `powershell -ExecutionPolicy Bypass -File .\package-shared-hosting.ps1 -IncludeVendor` untuk menghasilkan `dist-hosting/3_update_vendor.zip`.

### Opsi B — Alternatif Upload File Satuan (Khusus Jika cPanel Sudah Versi 29 Nov 2026)

Jika di cPanel Anda **sudah berjalan versi 29 November 2026** dan Anda lebih nyaman mengunggah file satu per satu tanpa ZIP penuh:
1. Pastikan `npm.cmd run build` sudah dijalankan di komputer lokal.
2. Unggah **7 file berikut** ke **Folder Core Laravel** di cPanel (timpa file lama / upload file baru ke folder yang sesuai):
   - `app/Services/SixSigmaCalculatorService.php`
   - `app/Http/Controllers/ManufacturingDashboardController.php`
   - `app/Http/Controllers/SixSigmaAnalyticsController.php`
   - `resources/views/admin/dashboard.blade.php`
   - `resources/views/admin/analytics/index.blade.php`
   - `resources/views/partials/spc-badges.blade.php` *(file baru — pastikan folder `resources/views/partials/` sudah ada)*
   - `resources/views/partials/spc-chart-script.blade.php` *(file baru)*
3. Di **Folder Publik (`public_html/` atau folder subdomain)**, hapus folder `build/` lama, lalu upload seluruh folder `public/build/` terbaru (bisa di-zip dulu folder `build/` saja, upload, lalu extract di folder publik).
4. Lanjutkan ke **Tahap 5** (wajib hapus cache Blade!).

### Opsi C — Pembuatan ZIP Manual

Jika membuat ZIP sendiri tanpa script PowerShell:
1. Hapus `public\hot` dan `public\fonts-manifest.dev.json` jika ada, lalu jalankan `npm.cmd run build`.
2. ZIP ke-1 (untuk Folder Core): masukkan `app`, `config`, `database`, `resources`, `routes`, `artisan`, `composer.json`, `composer.lock`, serta `bootstrap/app.php` & `bootstrap/providers.php` (**jangan sertakan** `.env`, `storage/`, `vendor/`, maupun file `.php` di `bootstrap/cache/`).
3. ZIP ke-2 (untuk Folder Publik): masukkan hanya `public\build` dan `public\images` (**jangan sertakan** `index.php` dan `.htaccess`).

---

## 4. Tahap 2 — Backup Wajib di cPanel Sebelum Update

Selalu lakukan backup sebelum menimpa file di cPanel agar *rollback* dapat dilakukan dalam hitungan menit jika terjadi kendala.

### 4.1 Backup Database MySQL (phpMyAdmin)
1. Login ke **cPanel** → buka **phpMyAdmin**.
2. Pada panel kiri, klik nama database aplikasi Anda (cek di `<folder-core>/.env` pada baris `DB_DATABASE=...`).
3. Klik tab **Export** → pilih **Quick** → format **SQL** → klik **Export**.
4. Simpan file `.sql` hasil unduhan di komputer Anda.

### 4.2 Backup File Konfigurasi Server (File Manager)
1. Buka **File Manager** (pastikan *Show Hidden Files* aktif).
2. Di **Folder Core Laravel**, klik **`.env`** → klik **Download** untuk cadangan.
3. Di **Folder Publik (`public_html/` atau folder subdomain)**, klik **`index.php`** dan **`.htaccess`** → klik **Download** untuk cadangan.

---

## 5. Tahap 3 — Pengecekan PHP & Database di cPanel

### 5.1 Pastikan Versi PHP Minimal PHP 8.3
Aplikasi ini menggunakan Laravel 13 (`"php": "^8.3"` pada `composer.json`):
1. Di **cPanel**, buka **MultiPHP Manager** (atau **Select PHP Version**).
2. Pastikan domain/subdomain aplikasi menggunakan **PHP 8.3** atau **PHP 8.4**.
3. Bila memakai **Select PHP Version**, pastikan ekstensi berikut aktif: `pdo_mysql`, `mysqli`, `mbstring`, `openssl`, `fileinfo`, `bcmath`, `ctype`, `tokenizer`, `xml`, `json`.

### 5.2 Verifikasi Kolom Database di phpMyAdmin
Untuk update dari versi 29 November 2026 ke versi Desember 2026, **tidak ada perubahan tabel/kolom sama sekali**.  
Jika cPanel Anda masih berasal dari versi lama (Oktober atau sebelumnya), pastikan di **phpMyAdmin** struktur berikut sudah ada:
1. Tabel `quality_inspections` memiliki kolom `inspection_year`, `inspection_month`, `inspection_week`, dan `deleted_at`.
2. Tabel `products` memiliki kolom `raw_material`.
3. Tabel `machine_risk_assessments`, `sessions`, dan `cache` sudah tersedia.

<details>
<summary>Klik di sini hanya jika ternyata kolom periode/bahan baku belum ada di database cPanel lama Anda</summary>

Jalankan SQL yang diperlukan saja di tab **SQL** pada **phpMyAdmin**:

```sql
-- 1. HANYA jika tabel `products` belum memiliki kolom `raw_material`
ALTER TABLE `products`
    ADD COLUMN `raw_material` VARCHAR(255) NULL AFTER `description`;

-- 2. HANYA jika tabel `quality_inspections` belum memiliki kolom periode Bulan/Minggu
ALTER TABLE `quality_inspections`
    ADD COLUMN `inspection_year` SMALLINT UNSIGNED NULL AFTER `inspector_id`,
    ADD COLUMN `inspection_month` TINYINT UNSIGNED NULL AFTER `inspection_year`,
    ADD COLUMN `inspection_week` TINYINT UNSIGNED NULL AFTER `inspection_month`;
```

</details>

---

## 6. Tahap 4 — Proses Upload & Ekstrak File di cPanel File Manager

Unggah dan ekstrak paket secara berurutan ke **2 lokasi folder terpisah** di **cPanel File Manager**.

### Langkah 4.1 — Update Folder Core Laravel (`1_update_core.zip`)
1. Masuk ke **Folder Core Laravel** di File Manager (misal `/home/username/newwebapps`).
2. Pastikan terlihat file `.env`, folder `storage/`, dan folder `vendor/`.
3. Klik **Upload** → unggah **`dist-hosting/1_update_core.zip`** hingga selesai **100%** (bar hijau) → klik **Go Back to ...**.
4. Klik kanan **`1_update_core.zip`** → pilih **Extract** → pastikan *Extract Path* mengarah ke Folder Core Laravel saat ini → klik **Extract Files** → klik **Close**.
5. Verifikasi cepat:
   - Buka folder `resources/views/partials/` → pastikan sudah terdapat `spc-badges.blade.php` dan `spc-chart-script.blade.php`.
   - Pastikan file **`.env`** dan folder **`storage/`** masih ada dan utuh.
6. Klik kanan **`1_update_core.zip`** → **Delete** (centang *Skip the trash*) agar tidak memenuhi kuota disk.

### Langkah 4.2 — Update Folder Publik (`2_update_public_html.zip`)
1. Pindah ke **Folder Publik** tempat `index.php` berada (misal `/home/username/public_html/` atau `/home/username/public_html/sixsigma/`).
2. **Bersihkan folder `build/` lama dan file dev**:
   - Pilih folder **`build`** yang lama → klik **Delete** (centang *Skip the trash*) agar file CSS/JS hash versi lama tidak menumpuk. *(Jangan pernah menghapus `index.php`, `.htaccess`, maupun `storage`!)*.
   - Jika terlihat file bernama **`hot`** atau **`fonts-manifest.dev.json`**, hapus segera.
3. Klik **Upload** → unggah **`dist-hosting/2_update_public_html.zip`** hingga **100%** → klik **Go Back**.
4. Klik kanan **`2_update_public_html.zip`** → pilih **Extract** → pastikan target ekstraksi adalah Folder Publik saat ini → klik **Extract Files**.
5. Verifikasi isi Folder Publik sekarang memiliki:
   - Folder **`build/`** (di dalamnya ada `manifest.json`, `fonts-manifest.json`, dan folder `assets/`).
   - Folder **`images/`** (di dalamnya ada `logo TMU.png`).
   - File **`index.php`** dan **`.htaccess`** lama Anda **masih ada dan tidak berubah**.
6. Hapus file **`2_update_public_html.zip`** setelah ekstraksi selesai.

### Langkah 4.3 — Catatan Tambahan (`storage/` & `vendor/` Opsional)
- Jika aplikasi memakai upload foto item (`storage/`), biarkan *symlink* `public_html/storage` yang sudah ada sebelumnya agar tetap mengarah ke `<folder-core>/storage/app/public`.
- *(Hanya jika Anda membuat `3_update_vendor.zip` dengan `-IncludeVendor`)*: rename `vendor` lama menjadi `vendor_backup`, upload & extract `3_update_vendor.zip`, pastikan website normal, lalu hapus `vendor_backup`.

---

## 7. Tahap 5 — Pembersihan Cache Laravel Tanpa Terminal (Wajib)

Karena tidak memakai SSH/Terminal untuk `php artisan optimize:clear`, Anda **wajib** menghapus file cache secara manual melalui **cPanel File Manager** agar file Blade baru (`spc-badges.blade.php`, `spc-chart-script.blade.php`, label `'P'`) serta rute dan konfigurasi segera dimuat ulang:

1. **Hapus Compiled Blade Views Lama (Sangat Wajib)**:
   - Masuk ke `<folder-core>/storage/framework/views/`.
   - Klik **Select All** di toolbar atas → tahan `Ctrl` lalu klik **`.gitignore`** untuk membatalkan pilihan pada `.gitignore` → klik **Delete** (centang *Skip the trash*).
   - *(Langkah ini wajib karena `dashboard.blade.php` & `analytics/index.blade.php` berubah dan ada 2 partial Blade baru)*.

2. **Hapus Bootstrap Cache Lama**:
   - Masuk ke `<folder-core>/bootstrap/cache/`.
   - Hapus semua file `.php` yang ada di sana (seperti `packages.php`, `services.php`, `config.php`, `routes-v7.php`, `events.php`).
   - **Penting**: **JANGAN hapus file `.gitignore`**.

3. **Hapus Cache Data File (Jika Ada)**:
   - Masuk ke `<folder-core>/storage/framework/cache/data/`.
   - Jika ada subfolder/file acak, hapus semuanya **kecuali `.gitignore`**.

4. **Periksa Izin Folder (Permissions) & `.env` Production**:
   - Pastikan folder `storage/`, `storage/framework/`, `storage/logs/`, dan `bootstrap/cache/` memiliki permission **`0755`** (klik kanan → *Change Permissions*).
   - Pastikan `<folder-core>/.env` di cPanel tetap menggunakan pengaturan produksi:
     ```dotenv
     APP_NAME="PT. Trimitra Marganda Unggul"
     APP_ENV=production
     APP_DEBUG=false
     APP_URL=https://domain-atau-subdomain-anda.id
     ```
     *(Jangan pernah mengganti `APP_KEY` yang sudah ada di cPanel).*

---

## 8. Tahap 6 — Verifikasi Hasil Update, SPC p-Chart, & Uji Cetak

Buka situs di browser lalu lakukan *Hard Refresh* (**`Ctrl + Shift + R`** atau buka tab **Incognito/Private**):

- [ ] **Aset Vite & Tidak Mengarah ke Localhost**: Tekan `F12` → tab **Network** → reload halaman → pastikan `app-*.css` & `app-*.js` berstatus `200 OK` dan **tidak ada** request gagal ke `localhost:5173` atau `[::1]:5173`.
- [ ] **Verifikasi SPC p-Chart pada Dashboard (`/dashboard`) & Analitik Mutu (`/admin/analytics`)**:
  - Header kartu grafik menampilkan **4 badge**: **`P`**, **`CL`**, **`UCL`**, **`LCL`** (dengan warna biru langit pada badge `P`).
  - Legenda grafik Chart.js menampilkan **4 seri**: **`P`**, **`UCL (...)`**, **`CL (...)`**, **`LCL (...)`** — **tidak ada lagi** tulisan `'Defect Rate (%)'`.
  - Garis **`UCL`** dan **`LCL`** berbentuk **bertangga (*stepped*) ala Minitab** mengikuti nilai $n_i$ tiap minggu, bukan garis lurus datar.
  - Sumbu-X grafik menampilkan label periode mingguan (contoh: `Apr 2026 (M1)` .. `Jun 2026 (M4)`).
  - Arahkan kursor (hover) ke titik Minggu ke-1 (`Apr 2026 (M1)`, $n=2.430$, cacat $=15$) dan pastikan tooltip menampilkan:
    - `P: 0.006173 (0.62%)`
    - `UCL (...): 0.008144 (0.81%)`
    - `CL (...): 0.004206 (0.42%)`
    - `LCL (...): 0.000267 (0.03%)`
- [ ] **Uji Cetak Analitik (`Ctrl + P` / Tombol Cetak)**: Pastikan menu website hilang, Kop Surat **PT. Trimitra Marganda Unggul + Logo TMU** muncul, dan grafik Pareto serta SPC p-Chart bertangga ikut tercetak sebagai gambar.
- [ ] **Uji Fitur QC & RBAC** *(bila baru naik dari versi Oktober)*:
  - Login **Admin**: tombol Edit, Cetak Rekap QC, Hapus Terpilih, Hapus Semua, dan Hapus satuan tersedia di `/inspections`.
  - Login **QC Inspector**: tombol Edit dan Cetak Rekap QC tersedia, tombol hapus tidak tampil.

---

## 9. Tahap 7 — Troubleshooting Error Umum cPanel

| Gejala / Pesan Error | Penyebab Utama | Cara Mengatasi Tanpa Terminal |
|---|---|---|
| **Grafik p-Chart masih menampilkan `'Defect Rate (%)'` atau garis `UCL`/`LCL` masih lurus datar** | Cache compiled Blade lama di server masih aktif, atau browser masih menyimpan cache halaman | 1) Buka File Manager → `<folder-core>/storage/framework/views/` → **hapus semua file `.php`** (sisakan `.gitignore`).<br>2) Di browser tekan **`Ctrl + Shift + R`** (atau coba lewat mode Incognito). |
| **Badge `P:` muncul tapi warna latar biru (`bg-sky-50`) tidak tampil / layout berantakan** | Folder `build/` di `public_html/` masih versi lama atau belum ter-ekstrak | Buka File Manager → masuk ke `public_html/` → hapus folder `build/` lama → upload & extract ulang `2_update_public_html.zip` tepat di folder tempat `index.php` berada. |
| **Halaman tampil polosan tanpa CSS** atau Inspect Console muncul gagal ke `http://[::1]:5173` | File `hot` ikut terbawa ke folder publik (`public_html/`) | Masuk ke `public_html/` (folder `index.php`) → **hapus file `hot`** (dan `fonts-manifest.dev.json` jika ada) → pastikan `build/manifest.json` ada di sana. |
| **`View [partials.spc-badges] not found`** | Folder `resources/views/partials/` belum ter-upload/ter-ekstrak lengkap | Upload & extract ulang `1_update_core.zip` ke Folder Core, lalu pastikan `resources/views/partials/spc-badges.blade.php` dan `spc-chart-script.blade.php` sudah ada. |
| **`ViteException: Unable to locate file in Vite manifest`** | Folder `public_html/build/` terhapus atau salah lokasi ekstraksi | Pastikan folder `build/` (yang berisi `manifest.json`) sejajar langsung dengan file `index.php` di folder publik. |
| **`Class "Laravel\Boost\BoostServiceProvider" not found`** (atau `CollisionServiceProvider` / `PestServiceProvider`) | File `bootstrap/cache/packages.php` dari komputer lokal ikut ter-upload | Masuk ke `<folder-core>/bootstrap/cache/` → **hapus semua file `.php`** (`packages.php`, `services.php`, dll) dan sisakan `.gitignore`. Muat ulang browser. |
| **`500 Server Error`** (tanpa detail pesan) | Error PHP/Laravel di balik layar saat `APP_DEBUG=false` | Buka File Manager → `<folder-core>/storage/logs/` → klik kanan **`laravel.log`** → **View** dan cek baris paling bawah untuk detail errornya. |
| **Syntax Error / Error Versi PHP** | Versi PHP di cPanel masih di bawah PHP 8.3 (misal PHP 8.1/8.2) | Buka cPanel → **MultiPHP Manager / Select PHP Version** → ubah versi PHP domain/subdomain menjadi **PHP 8.3** atau **8.4**. |
| **`419 Page Expired` saat login / submit form** | `APP_URL` di `.env` tidak cocok (`http://` vs `https://`), atau cookie sesi bentrok | Cek `.env` pastikan `APP_URL=https://domainanda` (tanpa `/` di akhir), lalu hapus cookie browser untuk domain tersebut. |
| **`Permission denied` saat menulis ke `storage/logs` atau `bootstrap/cache`** | Izin folder di Linux belum tepat | Klik kanan folder `storage` dan `bootstrap/cache` → *Change Permissions* ke **`0755`** (jika masih ditolak pada konfigurasi hosting tertentu, coba `0775` pada `storage/framework` dan `storage/logs`). |
