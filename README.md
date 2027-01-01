# Company Asset Management & Audit Tracking System

[![CI](https://github.com/iyoygraphy/asset-demo/actions/workflows/ci.yml/badge.svg)](https://github.com/iyoygraphy/asset-demo/actions/workflows/ci.yml)
[![Live Demo](https://img.shields.io/badge/Live_Demo-asset--demo.iyoygraphy.com-111827?style=flat-square&logo=googlechrome&logoColor=white)](https://asset-demo.iyoygraphy.com)
[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg?style=flat-square)](composer.json)

Sistem Manajemen Aset Perusahaan & Pelacakan Audit Fisik berbasis **Laravel 13** (kompatibel **PHP 8.3 – PHP 8.6**), **MySQL 8 / MariaDB**, **Tabler UI (Bootstrap 5 + Light/Dark Mode)**, **DataTables 2 + Yajra Server-Side**, dan **Select2 AJAX (Bootstrap 5 Theme)**.

## Stack Teknis

- **Framework:** Laravel 13 (`^13.0`), `php: ^8.3` di `composer.json` (siap untuk PHP 8.6 sekaligus kompatibel shared hosting cPanel PHP 8.3–8.5)
- **Database:** MySQL 8 / MariaDB
- **UI/UX:** Tabler 1.4 + Tabler Icons + Light/Dark Mode + Custom Accent Color
- **Tabel:** DataTables 2 (`datatables.net-bs5`) + `yajra/laravel-datatables-oracle` (Server-Side Processing)
- **Dropdown:** Select2 + `select2-bootstrap-5-theme` (AJAX Remote Search + `dropdownParent` pada modal)
- **Package MIT:** `spatie/laravel-permission`, `spatie/laravel-activitylog`, `barryvdh/laravel-dompdf`, `maatwebsite/excel`, QR/Barcode Generator, `html5-qrcode`, `signature_pad`

## Fitur Utama

### Kelompok A — White-Label & Admin Control Center
1. **White-Label & Identitas Perusahaan:** Ganti nama perusahaan/aplikasi, Logo Light, Logo Dark, Logo Mini, Favicon, footer, kop dokumen resmi (alamat, telepon, email, website, NPWP), dan Stempel/Tanda Tangan Digital yang otomatis muncul di BAST PDF, Surat Mutasi PDF, Berita Acara Disposal PDF, dan Laporan Audit PDF.
2. **Lokalisasi & Tema:** Bahasa Indonesia & English (`ID` / `EN`), mata uang (`IDR`, `USD`, atau custom symbol), zona waktu, format tanggal, warna aksen CSS variable, dan mode Light/Dark.
3. **Rule Engine & Kebijakan:**
   - **Feature Toggles (On/Off Modul):** Depresiasi, Maintenance, Mutasi, Audit, Disposal, Employee Self-Service.
   - **Pola Kode Aset Dinamis:** `{PREFIX}-{CABANG}-{KATEGORI}-{YYYY}-{SEQ:4}` lengkap dengan live preview.
   - **Custom Status Aset:** Tambah/edit/hapus status beserta warna badge & perilaku siklus hidup (`available`, `in_use`, `maintenance`, `disposed`).
   - **Dynamic Custom Fields per Kategori:** Text, Number, Date, Select2 Dropdown, Checkbox, File Attachment.
   - **Konfigurasi Approval & Handover:** Toggle approval Handover, Mutasi, Maintenance di atas nominal batas, Disposal, wajib Tanda Tangan Digital, dan wajib Foto Bukti Kondisi.
   - **Aturan Penyusutan (Global & Per Kategori):** Tanpa Penyusutan, Straight Line, atau Declining Balance lengkap dengan umur ekonomis, nilai residu, dan tabel proyeksi.
   - **Aturan Pengingat Otomatis:** H-berapa hari pengingat Dashboard + Email SMTP (`php artisan assets:send-alerts`) untuk Garansi, Servis Rutin, Dokumen/STNK/Kalibrasi, dan Jadwal Audit.
4. **Web Installer Wizard, RBAC & Data Scoping:** Pengecekan server, setup MySQL, auto-migrasi + Demo Data, auto-lock installer, Role & Permission Matrix Builder, pembatasan data scope (Cabang, Departemen, Ruangan, Kategori Aset), dan **Employee Self-Service (Aset Saya)**.

### Kelompok B — Modul Operasional Aset
5. **Dashboard Eksekutif Real-Time:** Filter Select2 (Cabang, Departemen, Kategori), Kartu KPI, grafik komposisi, perbandingan Harga Perolehan vs Nilai Buku, tren biaya maintenance 6 bulan, panel Approval Tertunda, dan Peringatan Jatuh Tempo.
6. **Master Organisasi:** CRUD penuh untuk Cabang, Gedung/Area, Ruangan, Departemen, Karyawan (opsional akun Self-Service), Kategori Aset, Vendor, Merk, dan Model.
7. **Core Asset Registry:** DataTables Server-Side, filter multi-kolom Select2, Show/Hide Columns, Bulk Actions (Cetak Stiker QR Massal, Pindah Lokasi Massal, Ubah Status Massal), Profil Aset 360°, Cetak Stiker QR/Barcode (A4 & Thermal), serta Import Massal Excel/CSV.
8. **Handover (Check-Out / Check-In) & Mutasi:** BAST PDF + tanda tangan canvas, Check-In dengan pemicu tiket Maintenance otomatis jika barang kembali rusak, serta Mutasi antar cabang/departemen/ruangan lengkap dengan Surat Mutasi PDF.
9. **Maintenance, Perbaikan & Garansi:** Preventive berkala (otomatis jadwalkan periode berikutnya), Corrective + batas nominal approval, perhitungan TCO, dan pelacakan status garansi.
10. **Audit Fisik & Opname:** Camera QR/Barcode Scanner (`html5-qrcode`) + scanner fisik, progres real-time, tab Verified / Damaged / Misplaced / Missing & Unscanned, dan Laporan Audit PDF.
11. **Disposal / Penghapusan Aset:** Alur pengajuan + approval + penguncian status Disposed + Berita Acara Disposal PDF.
12. **Laporan Komprehensif & Audit Trail:** Laporan Valuasi & Depresiasi, Distribusi Aset, Handover/Mutasi/TCO, Audit & Jatuh Tempo (semua mendukung Excel `.xlsx` & PDF berlogo), Activity Log Server-Side, dan 1-Click Database Backup (`.sql`).

## Instalasi

1. Pastikan server menjalankan **PHP 8.3+** (disarankan PHP 8.5/8.6) dan **MySQL 8 / MariaDB**.
2. Jalankan `composer install`.
3. Pastikan folder `storage/` dan `bootstrap/cache/` dapat ditulis oleh PHP.
4. Arahkan document root ke folder `public/` (atau jalankan `php artisan serve` untuk lokal).
5. Buka `http://domain-anda/install` untuk menjalankan Web Installer Wizard.
6. Opsional cron harian untuk email pengingat otomatis:
   ```bash
   * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
   ```

## Fitur Roadmap Upsell B2B
- Integrasi RFID Reader untuk pemindaian massal gudang/kantor.
- Sinkronisasi karyawan otomatis via LDAP / Active Directory / Microsoft Entra ID (SSO).
- Integrasi posting jurnal penyusutan otomatis ke Accurate / Jurnal.id / Xero.
- Notifikasi otomatis ke WhatsApp Gateway / Slack / Microsoft Teams.
