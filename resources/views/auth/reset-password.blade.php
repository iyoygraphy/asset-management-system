<!doctype html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="{{ app_setting('theme_mode', 'light') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Atur Kata Sandi Baru · {{ app_setting('company_name', config('app.name')) }}</title>
    @if(app_setting('favicon_path'))<link rel="icon" href="{{ asset('storage/'.app_setting('favicon_path')) }}">@endif
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>:root{--tblr-primary:{{ app_setting('theme_color','#206bc4') }};--tblr-primary-rgb:{{ theme_rgb() }};}</style>
</head>
<body class="auth-page d-flex flex-column">
<div class="page page-center">
    <div class="container container-tight py-4">
        <div class="card card-md shadow-sm">
            <div class="card-body">
                <h2 class="h2 mb-3">Buat Kata Sandi Baru</h2>
                @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                <form method="post" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ old('email', $email) }}" required></div>
                    <div class="mb-3"><label class="form-label">Kata Sandi Baru (min. 10 karakter)</label><input class="form-control" type="password" name="password" minlength="10" required></div>
                    <div class="mb-3"><label class="form-label">Ulangi Kata Sandi Baru</label><input class="form-control" type="password" name="password_confirmation" minlength="10" required></div>
                    <button class="btn btn-primary w-100" type="submit">Simpan Kata Sandi</button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>
