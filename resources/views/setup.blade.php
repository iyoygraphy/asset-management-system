<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Web Installer Wizard · Company Asset Management</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.31.0/dist/tabler-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="setup-page">
<div class="container-xl py-5">
    <div class="setup-wrap">
        <div class="setup-brand">
            <span class="brand-mark">A</span>
            <div>
                <div class="h2 mb-0">Company Asset Management & Audit Tracking</div>
                <div class="text-secondary">Web-Based Installer Wizard · Laravel {{ app()->version() }}</div>
            </div>
        </div>

        <div class="card mt-4 shadow-sm">
            <div class="card-header">
                <div>
                    <h2 class="card-title mb-0">Instalasi & Konfigurasi Awal</h2>
                    <div class="text-secondary small">Periksa kompatibilitas server, hubungkan MySQL/MariaDB, migrasi tabel, dan buat akun Super Admin.</div>
                </div>
            </div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif

                <h3 class="h4 mb-2">1. Pemeriksaan Lingkungan Server</h3>
                <div class="row g-2 mb-4">
                    @foreach($checks as $label => $ok)
                        <div class="col-md-6">
                            <div class="check-row">
                                <span class="small">{{ $label }}</span>
                                <span class="badge bg-{{ $ok ? 'success' : 'danger' }}-lt">{{ $ok ? 'Lulus' : 'Perlu Diperbaiki' }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <form method="post" action="{{ route('setup.install') }}">
                    @csrf
                    <h3 class="h4 mt-4 mb-2">2. Koneksi Database MySQL / MariaDB</h3>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label required">Host</label><input name="db_host" class="form-control" value="{{ old('db_host', '127.0.0.1') }}" required></div>
                        <div class="col-md-6"><label class="form-label required">Port</label><input name="db_port" type="number" class="form-control" value="{{ old('db_port', 3306) }}" required></div>
                        <div class="col-md-6"><label class="form-label required">Nama Database</label><input name="db_database" class="form-control" value="{{ old('db_database') }}" placeholder="asset_management" required></div>
                        <div class="col-md-6"><label class="form-label required">Username</label><input name="db_username" class="form-control" value="{{ old('db_username', 'root') }}" required></div>
                        <div class="col-md-12"><label class="form-label">Password Database</label><input name="db_password" type="password" class="form-control"></div>
                    </div>

                    <h3 class="h4 mt-4 mb-2">3. Identitas Perusahaan & Akun Super Admin</h3>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label required">Nama Perusahaan / Aplikasi</label><input name="company_name" class="form-control" value="{{ old('company_name', 'PT Nusantara Asset Prima') }}" required></div>
                        <div class="col-md-6"><label class="form-label required">Nama Super Admin</label><input name="admin_name" class="form-control" value="{{ old('admin_name', 'Administrator') }}" required></div>
                        <div class="col-md-6"><label class="form-label required">Email Administrator</label><input type="email" name="admin_email" class="form-control" value="{{ old('admin_email') }}" placeholder="admin@perusahaan.co.id" required></div>
                        <div class="col-md-6"><label class="form-label required">Kata Sandi (min. 10 karakter)</label><input type="password" name="admin_password" class="form-control" minlength="10" required></div>
                        <div class="col-md-6"><label class="form-label required">Konfirmasi Kata Sandi</label><input type="password" name="admin_password_confirmation" class="form-control" minlength="10" required></div>
                        <div class="col-12">
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="demo_data" value="1" checked>
                                <span class="form-check-label">Muat <strong>Demo Data</strong> lengkap (Cabang, Gedung, Ruangan, Karyawan, Kategori IT/Kendaraan/Mesin + Dynamic Custom Fields, Sample Aset, BAST, Maintenance & Sesi Audit)</span>
                            </label>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button class="btn btn-primary btn-lg" type="submit">
                            <i class="ti ti-rocket me-1"></i>Jalankan Instalasi & Auto-Lock
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <p class="text-center text-secondary small mt-3">Memerlukan PHP 8.3+ (mendukung hingga PHP 8.6), MySQL 8 / MariaDB, dan ekstensi standar Laravel.</p>
    </div>
</div>
</body>
</html>
