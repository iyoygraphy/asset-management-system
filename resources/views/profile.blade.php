@extends('layouts.app')
@section('title', __('app.nav.profile'))
@section('content')
<div class="page-header mb-3">
    <div class="col">
        <div class="page-pretitle">Akun Pengguna</div>
        <h2 class="page-title">{{ __('app.nav.profile') }}</h2>
    </div>
</div>
<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Perbarui Profil & Kata Sandi</h3></div>
            <div class="card-body">
                <form method="post" action="{{ route('profile.update') }}">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label required">Nama Lengkap</label>
                        <input name="name" class="form-control" value="{{ old('name', auth()->user()->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Email</label>
                        <input name="email" type="email" class="form-control" value="{{ old('email', auth()->user()->email) }}" required>
                    </div>
                    <hr>
                    <h4 class="mb-2">Ganti Kata Sandi (Opsional)</h4>
                    <div class="mb-3">
                        <label class="form-label">Kata Sandi Saat Ini</label>
                        <input type="password" name="current_password" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kata Sandi Baru (min. 10 karakter)</label>
                        <input type="password" name="password" class="form-control" minlength="10">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="password_confirmation" class="form-control">
                    </div>
                    <button class="btn btn-primary" type="submit"><i class="ti ti-device-floppy me-1"></i>Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
