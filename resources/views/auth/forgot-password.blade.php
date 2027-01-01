<!doctype html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="{{ app_setting('theme_mode', 'light') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Reset Kata Sandi · {{ app_setting('company_name', config('app.name')) }}</title>
    @if(app_setting('favicon_path'))<link rel="icon" href="{{ asset('storage/'.app_setting('favicon_path')) }}">@endif
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>:root{--tblr-primary:{{ app_setting('theme_color','#206bc4') }};--tblr-primary-rgb:{{ theme_rgb() }};}</style>
</head>
<body class="auth-page d-flex flex-column">
<div class="page page-center">
    <div class="container container-tight py-4">
        <div class="text-center mb-4">
            <a href="/" class="auth-brand">
                @if(app_setting('logo_light_path'))
                    <img src="{{ asset('storage/'.app_setting('logo_light_path')) }}" alt="Logo" style="max-height:44px;">
                @else
                    <span class="brand-mark">{{ strtoupper(substr(app_setting('company_name', 'A'), 0, 1)) }}</span>
                    <span>{{ app_setting('company_name', config('app.name', 'Asset Manager')) }}</span>
                @endif
            </a>
        </div>
        <div class="card card-md shadow-sm">
            <div class="card-body">
                <h2 class="h2 mb-2">Reset Kata Sandi</h2>
                <p class="text-secondary small">Masukkan email akun Anda untuk menerima tautan pemulihan kata sandi.</p>
                @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
                @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                <form method="post" action="{{ route('password.email') }}">
                    @csrf
                    <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus></div>
                    <button class="btn btn-primary w-100" type="submit">Kirim Tautan Pemulihan</button>
                </form>
                <div class="text-center mt-3"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
