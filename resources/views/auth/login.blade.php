<!doctype html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="{{ app_setting('theme_mode', 'light') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk · {{ app_setting('company_name', config('app.name', 'Asset Manager')) }}</title>
    @if(app_setting('favicon_path'))
        <link rel="icon" href="{{ asset('storage/'.app_setting('favicon_path')) }}">
    @endif
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.31.0/dist/tabler-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>:root{--tblr-primary:{{ app_setting('theme_color','#206bc4') }};--tblr-primary-rgb:{{ theme_rgb() }};}</style>
</head>
<body class="auth-page d-flex flex-column">
<div class="page page-center">
    <div class="container container-tight py-4">
        <div class="text-center mb-4">
            <a href="/" class="auth-brand">
                @if(app_setting('logo_light_path'))
                    <img src="{{ asset('storage/'.app_setting('logo_light_path')) }}" alt="Logo" style="max-height:46px;">
                @else
                    <span class="brand-mark">{{ strtoupper(substr(app_setting('company_name', 'A'), 0, 1)) }}</span>
                    <span>{{ app_setting('company_name', config('app.name', 'Asset Manager')) }}</span>
                @endif
            </a>
        </div>
        <div class="card card-md shadow-sm">
            <div class="card-body">
                <h2 class="h2 text-center mb-4">Masuk ke Workspace</h2>
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif
                <form method="post" action="{{ route('login.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input name="email" type="email" class="form-control" value="{{ old('email') }}" placeholder="nama@perusahaan.com" autocomplete="username" required autofocus>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Kata sandi</label>
                        <input name="password" type="password" class="form-control" autocomplete="current-password" required>
                    </div>
                    <div class="mb-3 d-flex justify-content-between align-items-center">
                        <label class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="remember">
                            <span class="form-check-label">Ingat saya</span>
                        </label>
                        <a href="{{ route('password.request') }}" class="small">Lupa kata sandi?</a>
                    </div>
                    <div class="form-footer mt-3">
                        <button class="btn btn-primary w-100" type="submit">
                            <i class="ti ti-login me-1"></i>Masuk
                        </button>
                    </div>
                </form>
                <div class="hr-text my-3">Akun Demo Interaktif</div>
                <div class="p-3 rounded border bg-body-tertiary small">
                    <div class="mb-2"><strong>Super Admin:</strong> <code>demo@iyoygraphy.com</code> / <code>DemoIyoy#2026!</code></div>
                    <div class="mb-3"><strong>Karyawan (Self-Service):</strong> <code>karyawan@demo.local</code> / <code>Password123!</code></div>
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-dark btn-sm" onclick="fillDemoLogin('demo@iyoygraphy.com','DemoIyoy#2026!')">
                            <i class="ti ti-bolt me-1"></i>Masuk 1-Klik (Super Admin)
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="fillDemoLogin('karyawan@demo.local','Password123!')">
                            <i class="ti ti-user me-1"></i>Masuk 1-Klik (Karyawan / Aset Saya)
                        </button>
                    </div>
                </div>
                <div class="text-center mt-3">
                    <a href="https://iyoygraphy.com/product/#asset-management-audit-tracking" class="small text-secondary text-decoration-underline">← Kembali ke Iyoygraphy &amp; Beli Aplikasi Ini</a>
                </div>
                <script>
                function fillDemoLogin(email, pass) {
                    const form = document.querySelector('form');
                    form.querySelector('input[name="email"]').value = email;
                    form.querySelector('input[name="password"]').value = pass;
                    form.submit();
                }
                </script>
            </div>
        </div>
        <div class="text-center text-secondary small mt-3">
            {{ app_setting('footer_text', 'Company Asset Management & Audit Tracking System') }}
        </div>
    </div>
</div>
</body>
</html>
