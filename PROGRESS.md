# MONITORING & PROGRESS PELAKSANAAN PROYEK
## Sistem Pemantauan Produksi & Pengendalian Cacat Produk (Six Sigma DMAIC)
### Khusus: Manufaktur Bracket Seat Leg Mobil & Analisa Resiko Mesin Stamping Press

Dokumen ini mencatat seluruh kemajuan pengerjaan proyek secara berkala, rinci, dan terstruktur. Dokumen ini menjadi acuan status saat ini, histori perubahan, serta panduan verifikasi/rollback jika terjadi kendala.

**Terakhir Diperbarui:** 2026-12-15 21:15  
**Status Keseluruhan:** ✅ Selesai 100% (Seluruh Modul Manufaktur, Six Sigma DMAIC, K3 Mesin Press, serta RBAC & Manajemen Pengguna Aktif & Teruji)

---

## 📊 Ringkasan Status Proyek (Roadmap Terintegrasi)

| Bagian | Fase | Deskripsi | Status | Target / Selesai |
|---|---|---|---|---|
| **DOCS**| **Fase 1** | Pembaruan Spesifikasi Proyek & Aturan Domain Six Sigma | ✅ Selesai | 2026-09-12 21:25 |
| **BE**  | **Fase 2** | Skema Database, Enums, & Migrasi Manufaktur | ✅ Selesai | 2026-09-12 21:28 |
| **BE**  | **Fase 3** | Eloquent Models, Relasi & Seeder Data Manufaktur | ✅ Selesai | 2026-09-12 21:30 |
| **BE**  | **Fase 4** | SixSigmaCalculatorService & Logika Perhitungan Matematis | ✅ Selesai | 2026-09-12 21:30 |
| **BE**  | **Fase 5** | Form Requests, Controllers, Routing, & Pest Testing | ✅ Selesai | 2026-09-12 21:33 |
| **FE**  | **Fase 6** | Navigasi Layout Manufaktur & Dashboard Eksekutif Six Sigma | ✅ Selesai | 2026-09-12 21:35 |
| **FE**  | **Fase 7** | Master Data Produk (CTQ), Lini Produksi, & Taksonomi Cacat | ✅ Selesai | 2026-09-12 21:36 |
| **FE**  | **Fase 8** | Modul Batch Produksi & Formulir Inspeksi QC Real-Time | ✅ Selesai | 2026-09-12 21:37 |
| **FE**  | **Fase 9** | Analitik Mutu: Diagram Pareto 80/20, Fishbone 5M+1E, SPC p-Chart | ✅ Selesai | 2026-09-12 21:38 |
| **FE**  | **Fase 10**| Modul Tindakan Perbaikan (CAPA), Laporan Mutu & Finalisasi | ✅ Selesai | 2026-09-12 21:40 |
| **FE/BE**| **Fase 11**| Konteks Bracket Seat Leg Mobil, 5 CTQ, Skema DB & Kesimpulan Flowchart | ✅ Selesai | 2026-09-27 15:44 |
| **FE/BE**| **Fase 12**| Modul Analisa Resiko Kerja Mesin Stamping Press (Poin 4-6 Skripsi) | ✅ Selesai | 2026-09-27 15:46 |
| **FE/BE**| **Fase 13**| Pengetatan Hak Akses Peran (RBAC) & Modul Manajemen Pengguna Super Admin | ✅ Selesai | 2026-09-27 16:25 |
| **FE/BE**| **Fase 14**| Input Pemeriksaan QC Berbasis Dropdown Bulan & Pilihan Minggu (1-4) | ✅ Selesai | 2026-10-04 23:45 |
| **FE/BE**| **Fase 15**| Identitas Resmi PT. Trimitra Marganda Unggul & Logo TMU | ✅ Selesai | 2026-10-11 21:09 |
| **FE/BE**| **Fase 16**| Fitur Ubah & Hapus Data Hasil Inspeksi QC (Satuan, Selected, & Hapus Semua) | ✅ Selesai | 2026-11-29 20:45 |
| **FE/BE**| **Fase 17**| Standardisasi Cetak Resmi (Bebas Menu Website, Kop Surat TMU, 5 Modul Cetak) | ✅ Selesai | 2026-11-29 22:22 |
| **FE/BE**| **Fase 18**| Perbaikan Kalkulasi Dinamis ($n_i$) & Label `P`, `CL`, `UCL`, `LCL` Diagram SPC p-Chart | ✅ Selesai | 2026-12-15 21:15 |

*Keterangan Status: ⏳ Menunggu | 🔄 In Progress | ✅ Selesai | ⚠️ Perlu Review*

---

## 📝 Detail Item Pekerjaan Per Fase

### [Fase 1 s/d 10] Fondasi Manufaktur Six Sigma (DMAIC) — ✅ Selesai
- Telah terbangun arsitektur inti Laravel 12 + Tailwind CSS v4 + Alpine.js + Chart.js dengan logika DPU, DPO, DPMO, Yield %, Sigma Level, Pareto 80/20, Fishbone 5M+1E, dan SPC p-Chart.

### [Fase 11] Penyesuaian Bracket Seat Leg Mobil, 5 CTQ & Kesimpulan Flowchart — ✅ Selesai
- [x] **Step 11.1**: Analisis skema `databse.txt`: Menemukan kekurangan kritis ketiadaan tabel penghubung transaksi cacat per produksi (`inspection_defects`), duplikasi kata `tanggal`, dan ketiadaan kolom bahan baku.
- [x] **Step 11.2**: Migrasi penambahan kolom `raw_material` (bahan baku) pada tabel `products`.
- [x] **Step 11.3**: Konfigurasi katalog produk khusus **Bracket Seat Leg Mobil**:
  - `BSL-7110-RH`: Bracket Seat Leg Front RH (Bahan: Plat Baja SPCC 2.0 mm, CTQ: 5, Cycle Time: 18s).
  - `BSL-7120-LH`: Bracket Seat Leg Front LH (Bahan: Plat Baja SPCC 2.0 mm, CTQ: 5, Cycle Time: 18s).
  - `BSL-8210-RR`: Bracket Seat Leg Rear Inner (Bahan: Plat Baja SPHC 2.3 mm, CTQ: 5, Cycle Time: 22s).
- [x] **Step 11.4**: Konfigurasi **5 Jenis Cacat CTQ (Critical to Quality)**:
  - `DEF-EXC`: `excrap` (Scrap terikut / slug mark stamping) — Major, Machine.
  - `DEF-BLM`: `blank minus` (Potongan blank tekor / dimensi kurang) — Major, Material.
  - `DEF-TRM`: `trim minus` (Garis pemotongan trimming tekor) — Major, Method.
  - `DEF-DEF`: `deformasi` (Bengkok / geometri melintir) — Critical, Machine.
  - `DEF-RST`: `karat` (Korosi permukaan plat besi) — Critical, Environment.
- [x] **Step 11.5**: Implementasi Langkah 9 & 10 Flowchart ([flowchart.jpeg](file:///c:/laragon/www/newwebapps/flowchart.jpeg)):
  - Menambahkan method `generateConclusion()` pada `SixSigmaCalculatorService`.
  - Merancang Card Kesimpulan Otomatis pada tampilan `admin.analytics.index`: Evaluasi Tingkat Sigma, Cacat Dominan dari Pareto Vital Few, dan Status Kendali Proses SPC ($In\ Control$ / $Out\ of\ Control$) beserta tombol penanganan korektif (CAPA).
  - Mengoptimalkan tata letak cetak dokumen (**Output Laporan Mutu**) dengan layout rapi.

### [Fase 12] Modul Analisa Resiko Kerja Mesin Stamping Press (Poin 4-6 [fitur.jpeg](file:///c:/laragon/www/newwebapps/fitur.jpeg)) — ✅ Selesai
- [x] **Step 12.1**: Buat migrasi tabel `machine_risk_assessments` (hazard_code, hazard_name, machine_area, risk_description, likelihood, severity, risk_score, risk_level, control_measures, pic, status).
- [x] **Step 12.2**: Buat Enum `RiskLevel` (Low, Medium, High, Extreme) dengan aturan konversi skor ($Risk = L \times S$):
  - 1–4: Rendah (Low) — Hijau
  - 5–9: Sedang (Medium) — Kuning
  - 10–15: Tinggi (High) — Oranye
  - 16–25: Ekstrem (Extreme) — Merah
- [x] **Step 12.3**: Buat Model `MachineRiskAssessment` dengan hook otomatis kalkulasi $Risk = L \times S$ dan penentuan kategori risiko saat simpan/update.
- [x] **Step 12.4**: Buat `RiskAssessmentService` untuk agregasi 3 KPI Dashboard K3 (Jumlah Bahaya, Jumlah Resiko, Tingkat Resiko) dan pembangunan matriks risiko 5x5.
- [x] **Step 12.5**: Buat Form Request `StoreMachineRiskRequest` & `UpdateMachineRiskRequest`.
- [x] **Step 12.6**: Buat `MachineRiskController` dan daftarkan rute `Route::resource('risks', MachineRiskController::class)->names('admin.risks')`.
- [x] **Step 12.7**: Buat antarmuka pengguna Blade:
  - `resources/views/admin/risks/index.blade.php`: Dashboard KPI (Jumlah Bahaya, Jumlah Resiko, Tingkat Resiko), Matriks 5x5, dan Tabel Analisa Bahaya & Resiko.
  - `resources/views/admin/risks/create.blade.php` & `edit.blade.php`: Formulir input bahaya dengan kalkulator interaktif live (Alpine.js) yang seketika menghitung $Risk = Likelihood \times Severity$ dan menampilkan lencana Kategori Resiko.
- [x] **Step 12.8**: Seeder data bahaya riil Mesin Stamping Press (titik jepit die press, scrap terpental, kebisingan tinggi, ceceran oli hidrolik, tepi plat tajam, sengatan listrik panel).
- [x] **Step 12.9**: Buat automated tests (`MachineRiskAssessmentTest.php` dan `BracketSeatLegQualityTest.php`). Seluruh 28 test lolos (115 assertions).
- [x] **Step 12.10**: Kompilasi aset Vite & Tailwind CSS v4 (`npm.cmd run build`) dan format rapi kode dengan Laravel Pint (`vendor/bin/pint --format agent`).

### [Fase 13] Pengetatan Hak Akses Peran (RBAC) & Manajemen Pengguna — ✅ Selesai
- [x] **Step 13.1**: Validasi Form Request `StoreUserRequest` & `UpdateUserRequest`: Memastikan integritas data, validasi peran Enums, password opsional pada mode edit, serta proteksi larangan degradasi peran mandiri (*self-demotion*).
- [x] **Step 13.2**: Pembuatan `UserController`: CRUD Akun Pengguna, filter pencarian & peran, KPI Ringkasan (Total Akun, Super Admin, QC Inspector, Supervisor), `toggleStatus`, serta pengaman mandiri (*self-deactivation* dan *self-deletion protection*).
- [x] **Step 13.3**: Rekonfigurasi Rute `routes/web.php` Berbasis Middleware Strict RBAC:
  - `role:admin`: Modul Manajemen Pengguna (`users.*`), mutasi master data (`products`, `lines`, `defects`), dan aksi hapus permanen (`batches.destroy`, `capa.destroy`, `risks.destroy`).
  - `role:admin,staff`: Otorisasi input inspeksi QC (`inspections.create`, `inspections.store`, `inspections.calculate-preview`).
  - `role:admin,employee`: Otorisasi pembuatan & pengeditan batch produksi (`batches.create`, `edit`) dan modul K3 bahaya mesin press (`risks.create`, `edit`).
  - Akses baca (*read-only*) & CAPA kolaboratif terbuka untuk seluruh akun terautentikasi.
  - Penyesuaian urutan rute (prioritas rute statis `/create` mendahului rute wildcard `/{parameter}`).
- [x] **Step 13.4**: Antarmuka Blade Khusus Otorisasi:
  - `resources/views/admin/users/index.blade.php`: KPI Scorecard Pengguna, Form Pencarian & Filter, Tabel Pengguna dengan avatar, badge role, tombol toggle status instan, dan aksi edit/hapus.
  - `resources/views/admin/users/create.blade.php` & `edit.blade.php`: Formulir input & update akun berstandar Tailwind CSS v4.
  - `resources/views/layouts/admin.blade.php`: Penambahan grup menu "Sistem & Otorisasi" (Manajemen Pengguna) khusus `isAdmin()`.
  - Pengetatan tombol aksi pada seluruh modul (`batches`, `inspections`, `products`, `lines`, `defects`, `risks`) agar tombol aksi hanya tampil sesuai wewenang peran aktif.
- [x] **Step 13.5**: Halaman Kesalahan Khusus HTTP 403 (`resources/views/errors/403.blade.php`) dengan desain profesional dan tombol pengarah kembali ke Dashboard.
- [x] **Step 13.6**: Pembuatan Automated Test `tests/Feature/RolePermissionTest.php`: 5 uji fitur skenario batas otorisasi & keamanan user management lulus 100%. Total test suite: 33 tests lulus 100% (142 assertions).
- [x] **Step 13.7**: Pembaruan Manual Pengguna (`PANDUAN_PENGGUNAAN.md` Bagian 1 Matriks RBAC & Bagian 10 Panduan Manajemen Pengguna).
- [x] **Step 13.8**: Peningkatan Kontras Warna & Tipografi Gelap pada Kolom Status, Keparahan (Severity), dan Kategori 5M+1E:
  - Pembaruan Enums (`DefectSeverity`, `IshikawaCategory`, `InspectionResult`, `BatchStatus`, `CapaStatus`, `RiskLevel`, `UserRole`) menggunakan teks berkontras tinggi (`text-*-950` / `text-slate-900`), border tajam (`border-*-300` / `border-*-400`), dan `font-bold`.
  - Pembaruan tampilan badge di seluruh tabel modul (`defects`, `inspections`, `batches`, `capa`, `risks`, `products`, `lines`, `users`, `dashboard`, `analytics`).
  - Kompilasi ulang aset Vite & Tailwind CSS v4 (`npm.cmd run build`) dan verifikasi 33 tests lolos 100%.

### [Fase 14] Input Pemeriksaan QC Berbasis Dropdown Bulan & Pilihan Minggu (1-4) — ✅ Selesai
- [x] **Step 14.1**: Migrasi database `add_period_columns_to_quality_inspections_table` untuk menambahkan kolom `inspection_year`, `inspection_month`, dan `inspection_week`.
- [x] **Step 14.2**: Model `QualityInspection`: update `$fillable`, `$casts`, serta penambahan accessor `period_label` dan `period_short_label`.
- [x] **Step 14.3**: Form Request `StoreQualityInspectionRequest`: implementasi `prepareForValidation()` untuk konversi otomatis bulan & minggu ke tanggal Carbon `inspection_time`, serta validasi rentang bulan 1-12 dan minggu 1-4.
- [x] **Step 14.4**: `ProductionService::recordInspection`: penyimpanan otomatis atribut periode `inspection_year`, `inspection_month`, dan `inspection_week` ke database.
- [x] **Step 14.5**: Antarmuka Blade `resources/views/admin/inspections/create.blade.php`: mengganti input `datetime-local` dengan Dropdown Bulan (Januari-Desember), Pilihan Minggu (Minggu ke-1 s/d ke-4), dan Dropdown Tahun.
- [x] **Step 14.6**: Antarmuka Blade `resources/views/admin/inspections/show.blade.php`, `index.blade.php`, dan `batches/show.blade.php`: menyajikan label periode ramah pengguna (*user-friendly period badge*).
- [x] **Step 14.7**: Pembuatan Automated Test `tests/Feature/QualityInspectionPeriodTest.php`: 4 uji fitur periode lulus 100%. Seluruh test suite (37 tests, 168 assertions) lulus 100%.

### [Fase 15] Identitas Resmi PT. Trimitra Marganda Unggul & Logo TMU — ✅ Selesai
- [x] **Step 15.1**: Integrasi aset logo `public/images/logo TMU.png` sebagai logo utama dan favicon tab peramban.
- [x] **Step 15.2**: Pembaruan tata letak aplikasi (`resources/views/layouts/admin.blade.php`): Sidebar brand dengan wadah kontras putih, Topbar breadcrumb `PT. Trimitra Marganda Unggul`, serta meta title.
- [x] **Step 15.3**: Pembaruan halaman masuk (`resources/views/auth/login.blade.php`): Logo TMU berlatar kontras, nama resmi perusahaan, dan catatan hak cipta footer.
- [x] **Step 15.4**: Pembaruan sertifikat inspeksi mutu QC (`resources/views/admin/inspections/show.blade.php`), tag stiker barcode aset (`resources/views/admin/items/barcode.blade.php`), dan halaman 403.
- [x] **Step 15.5**: Penyelarasan konfigurasi lingkungan: `.env`, `.env.example`, dan `config/app.php` dengan `APP_NAME="PT. Trimitra Marganda Unggul"`.
- [x] **Step 15.6**: Verifikasi pengujian Pest (41 tests, 198 assertions lulus 100%) dan formatting Laravel Pint.

### [Fase 16] Fitur Ubah & Hapus Data Hasil Inspeksi QC (Satuan, Selected, & Hapus Semua) — ✅ Selesai
- [x] **Step 16.1**: Form Request `UpdateQualityInspectionRequest` & `BulkDestroyQualityInspectionRequest` lengkap dengan normalisasi periode bulan/minggu, validasi array IDs aktif, dan proteksi otorisasi.
- [x] **Step 16.2**: Pembaruan `ProductionService`: perbaikan `generateInspectionNumber()` dengan `withTrashed()` agar nomor `QC-YYYYMM-XXXX` tidak bentrok setelah soft delete, ekstraksi helper metrik Six Sigma, serta penambahan `updateInspection()`, `deleteInspection()`, `bulkDeleteInspections()`, dan `deleteAllInspections()`.
- [x] **Step 16.3**: Pembaruan `QualityInspectionController`, `ManufacturingDashboardController`, `DefectTypeController`, serta rute RBAC di `routes/web.php` (`edit`/`update` untuk Admin & QC; `destroy`/`bulk-destroy`/`destroy-all` khusus Admin).
- [x] **Step 16.4**: Ekstraksi partial `resources/views/admin/inspections/_form.blade.php`, pembuatan `edit.blade.php`, pembaruan `create.blade.php`, `show.blade.php`, `layouts/admin.blade.php`, serta penambahan checkbox, toolbar bulk delete, tombol Hapus Semua, dan modal konfirmasi terpadu di `index.blade.php`.
- [x] **Step 16.5**: Pembaruan dokumentasi `PANDUAN_PENGGUNAAN.md` & `PROGRESS.md`, formatting Laravel Pint, build Vite, serta eksekusi `tests/Feature/QualityInspectionCrudTest.php` (seluruh 50 Pest tests, 283 assertions lulus 100%).

### [Fase 17] Perbaikan & Standardisasi Tampilan Cetak (Print Layout) + Kop Surat Resmi — ✅ Selesai
- [x] **Step 17.1**: Penambahan aturan `@media print` A4 (`resources/css/app.css`), penyembunyian sidebar/backdrop/flash (`print:hidden`) dan overflow multi-halaman (`print:overflow-visible`) di `resources/views/layouts/admin.blade.php`, serta pembuatan partial Kop Surat resmi `resources/views/partials/print-header.blade.php` dengan logo TMU dan nama perusahaan `PT. Trimitra Marganda Unggul`.
- [x] **Step 17.2**: Pembaruan `QualityInspectionController@index` dan `MachineRiskController@index` untuk menyertakan query penuh tanpa paginasi bagi mode cetak (`$printableInspections`, `$printSummary`, `$printableRisks`), serta perbaikan kontras, catatan QC, dan tabel cetak utuh di `inspections/show.blade.php`, `inspections/index.blade.php`, dan `risks/index.blade.php`.
- [x] **Step 17.3**: Pembaruan `analytics/index.blade.php` (snapshot PNG `Chart.js` via `toBase64Image()`, Kop Surat beserta filter aktif, penyembunyian kolom aksi) dan `capa/show.blade.php` (tombol `Cetak Laporan CAPA`, Kop Surat resmi, border & page-break rapi), serta penghapusan string LaTeX/markdown mentah pada `risks/index.blade.php`.
- [x] **Step 17.4**: Pembuatan pengujian otomatis `tests/Feature/PrintReportViewsTest.php` (6 Pest tests) serta verifikasi `Laravel Pint`, `view:cache`, `npm.cmd run build`, dan seluruh `56 tests` (`336 assertions`) Pest lulus 100%.

### [Fase 18] Perbaikan Kalkulasi & Visualisasi SPC p-Chart (`P`, `CL`, `UCL`, `LCL`) — ✅ Selesai
- [x] **Step 18.1**: Pembaruan `SixSigmaCalculatorService::calculateSpcControlChart` untuk menghitung `p`, `cl`, `ucl`, dan `lcl` berpresisi 6 desimal dengan batas kendali dinamis per ukuran sampel ($n_i$) tiap titik inspeksi/minggu, lengkap dengan ringkasan min–maks dan `period_label`.
- [x] **Step 18.2**: Pembaruan `ManufacturingDashboardController` agar mengambil 20 inspeksi terbaru secara kronologis (dengan tie-breaker `id`) serta `SixSigmaAnalyticsController` agar pengurutan kronologis deterministik.
- [x] **Step 18.3**: Ekstraksi partial `resources/views/partials/spc-badges.blade.php` dan `resources/views/partials/spc-chart-script.blade.php` untuk Dashboard & Analitik: mengganti label `'Defect Rate (%)'` menjadi `'P'`, menampilkan ke-4 indikator (`P`, `CL`, `UCL`, `LCL`), garis `UCL`/`LCL` bertangga (`stepped: 'middle'`) ala Minitab, label sumbu-X periode mingguan, penyorotan titik *out-of-control*, dan tooltip detail 6 desimal + persen.
- [x] **Step 18.4**: Penyelarasan `PROJECT_SPEC.md` (Bagian 3.5) dan `PANDUAN_PENGGUNAAN.md` (Bagian 6.3), penambahan pengujian pada `SixSigmaCalculatorTest.php` dan `PrintReportViewsTest.php`, formatting Pint, build Vite, dan verifikasi test suite Pest.

---

## 📌 Log Riwayat Aktivitas & Perubahan

| Tanggal & Waktu | Fase / Step | Tindakan yang Dilakukan | Hasil / Verifikasi |
|---|---|---|---|
| 2026-09-12 21:24 | Persiapan | Penyesuaian lingkup proyek sesuai revisi user ke domain Manufaktur & Six Sigma. | Disetujui melalui `implementation_plan.md`. |
| 2026-09-12 21:25 | Fase 1 / Step 1.1–1.4 | Pembaruan menyeluruh file `PROJECT_SPEC.md`, `AGENTS.md`, `CLAUDE.md`, `README.md`, dan `PROGRESS.md`. | Seluruh dokumentasi tersinkronisasi 100%. |
| 2026-09-27 15:31 | Fase 11 / Persiapan | Pembuatan artifact rencana implementasi `bracket_seat_leg_six_sigma_plan.md` berdasarkan analisis `databse.txt`, `flowchart.jpeg`, dan `fitur.jpeg`. | Disetujui oleh pengguna via `[Approved]`. |
| 2026-09-27 15:39 | Fase 11 / Step 11.2 & 12.1 | Migrasi database `add_raw_material_to_products_table` dan `create_machine_risk_assessments_table`. | Migrasi sukses di MySQL (Laragon). |
| 2026-09-27 15:40 | Fase 11 & 12 / Models | Pembuatan `RiskLevel.php`, update `Product.php`, dan pembuatan `MachineRiskAssessment.php` & `RiskAssessmentService.php`. | Model & hook kalkulasi otomatis aktif. |
| 2026-09-27 15:41 | Fase 11 / Seeder | Update `ManufacturingSeeder.php` dengan produk Bracket Seat Leg mobil, 5 jenis CTQ (excrap, blank minus, trim minus, deformasi, karat), 10 batch lot inspeksi, serta data bahaya mesin stamping press. | `php artisan db:seed` selesai 100%. |
| 2026-09-27 15:42 | Fase 12 / Controller & View | Pembuatan `MachineRiskController`, update `web.php`, penambahan menu K3 di sidebar, pembuatan view index, create, edit Analisa Resiko, dan penambahan Card Kesimpulan Six Sigma. | Tampilan dashboard K3 & kesimpulan Six Sigma terintegrasi. |
| 2026-09-27 15:45 | Fase 11 & 12 / Verification | Penulisan Feature Tests (`MachineRiskAssessmentTest`, `BracketSeatLegQualityTest`), perapian format kode dengan Pint (`vendor/bin/pint --format agent`), dan build asset frontend (`npm.cmd run build`). | 28 Pest feature tests lulus 100% (115 assertions). Aset Vite terkompilasi optimal. |
| 2026-09-27 16:15 | Fase 13 / Persiapan | Perancangan rencana arsitektur pengetatan RBAC & modul Manajemen Pengguna via `rbac_and_user_management_plan.md`. | Disetujui oleh pengguna via `[Approved]`. |
| 2026-09-27 16:25 | Fase 13 / Implementasi | Pembuatan `StoreUserRequest`, `UpdateUserRequest`, `UserController`, view `users/index, create, edit`, pembaruan sidebar dan tombol aksi per halaman, pembuatan `403.blade.php`, dan rute RBAC strict. | RBAC aktif pada layer UI & middleware. |
| 2026-09-27 16:30 | Fase 13 / Verifikasi | Pembuatan `RolePermissionTest.php`, eksekusi seluruh test suite, formatting Pint, Vite build, dan update `PANDUAN_PENGGUNAAN.md`. | 33 Pest feature tests lulus 100% (142 assertions). Aset terkompilasi tanpa error. |
| 2026-09-27 16:41 | Fase 13 / UI Contrast Polish | Peningkatan kontras warna lencana (badge) dan penggelapan warna teks (`text-*-950`) pada kolom Status, Keparahan, dan Kategori 5M+1E di seluruh tabel. | Teks badge jauh lebih kontras, tajam, dan mudah dibaca (WCAG AAA). 33 tests lulus 100%. |
| 2026-10-04 23:45 | Fase 14 / QC Inspection Period | Implementasi input Waktu Pemeriksaan berbasis Dropdown Bulan dan Pilihan Minggu (1-4), migrasi tabel `quality_inspections`, accessor period, view updates, and Pest feature tests. | 37 Pest feature tests lulus 100% (168 assertions). Pint passed. |
| 2026-10-11 21:09 | Fase 15 / Branding PT & Logo | Integrasi logo TMU (`logo TMU.png`) dan standardisasi nama perusahaan "PT. Trimitra Marganda Unggul" pada layout admin, login, topbar, barcode, sertifikat QC, serta .env & app.php. | 41 Pest feature tests lulus 100% (198 assertions). Pint passed. |
| 2026-11-29 20:45 | Fase 16 / QC Inspection Edit & Delete | Implementasi fitur ubah (Admin & QC) dan hapus soft delete satuan, selected, & hapus semua (Admin) beserta modal konfirmasi, perbaikan soft-delete dashboard/nomor QC, update `PANDUAN_PENGGUNAAN.md`, dan `QualityInspectionCrudTest`. | 50 Pest tests (283 assertions) lulus 100%, Pint passed, Vite build sukses. |
| 2026-11-29 22:21 | Fase 17 / Print Layout & Kop Surat | Standardisasi `@media print` A4 & penyembunyian menu website di `layouts/admin.blade.php`, Kop Surat resmi (`partials/print-header.blade.php` dengan logo TMU & `PT. Trimitra Marganda Unggul`), data cetak utuh tanpa terpotong paginasi pada rekap QC & K3, konversi gambar grafik Chart.js pada laporan analitik, tombol cetak CAPA, serta `PrintReportViewsTest`. | 56 Pest tests (336 assertions) lulus 100%, Pint passed, Vite build sukses (`694ms`). |
| 2026-12-15 21:15 | Fase 18 / Perbaikan SPC p-Chart | Kalkulasi batas kendali dinamis per $n_i$ (6 desimal), penggantian label `'Defect Rate (%)'` menjadi `'P'`, tampilan 4 indikator (`P`, `CL`, `UCL`, `LCL`), garis bertangga `stepped: 'middle'` ala Minitab, label sumbu-X periode mingguan, dan 20 inspeksi terbaru pada Dashboard. | Seluruh Pest tests lulus 100%, Pint passed, Vite build sukses. |
