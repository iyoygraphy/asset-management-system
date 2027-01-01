@extends('layouts.app')
@section('title', __('app.nav.users'))
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">RBAC & Data Scoping</div>
            <h2 class="page-title">{{ __('app.nav.users') }}</h2>
        </div>
        <div class="col-auto">
            <a href="{{ route('roles.index') }}" class="btn btn-outline-primary">
                <i class="ti ti-shield-lock me-1"></i>{{ __('app.nav.roles') }}
            </a>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-user-plus me-1"></i>Tambah Akun Pengguna</h3></div>
            <div class="card-body">
                <form method="post" action="{{ route('users.store') }}">
                    @csrf
                    <div class="mb-2"><label class="form-label required">Nama Lengkap</label><input name="name" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label required">Email</label><input type="email" name="email" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label">Kata Sandi Awal (opsional)</label><input type="password" name="password" class="form-control" minlength="8" placeholder="Kosongkan untuk generate otomatis"></div>
                    <div class="mb-2">
                        <label class="form-label required">Role</label>
                        <select name="role_id" class="form-select select2" required>
                            @foreach($roles as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Tautkan Profil Karyawan (Self-Service)</label>
                        <select name="employee_id" class="form-select select2" data-placeholder="Opsional — untuk Employee Self-Service">
                            <option value="">Tidak ditautkan</option>
                            @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->employee_no ? $emp->employee_no.' · ' : '' }}{{ $emp->name }}</option>@endforeach
                        </select>
                    </div>
                    <hr class="my-2">
                    <div class="small fw-bold text-secondary mb-2">Pembatasan Data Scope (Kosong = Semua)</div>
                    <div class="mb-2">
                        <label class="form-label">Cabang Scope</label>
                        <select name="branch_id" class="form-select select2"><option value="">Semua Cabang</option>@foreach($branches as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Departemen Scope</label>
                        <select name="department_id" class="form-select select2"><option value="">Semua Departemen</option>@foreach($departments as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Ruangan Scope</label>
                        <select name="room_id" class="form-select select2"><option value="">Semua Ruangan</option>@foreach($rooms as $item)<option value="{{ $item->id }}">{{ $item->branch?->name }} · {{ $item->name }}</option>@endforeach</select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori Aset yang Diizinkan</label>
                        <select name="category_ids[]" multiple class="form-select select2" data-placeholder="Semua kategori">
                            @foreach($categories as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                        </select>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Buat Akun</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Daftar Akun & Data Scope</h3></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table js-datatable">
                    <thead>
                        <tr><th>Pengguna</th><th>Role</th><th>Data Scope</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($users as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->name }}</div>
                                    <div class="text-secondary small">{{ $item->email }}</div>
                                    @if($item->employee)
                                        <span class="badge bg-teal-lt mt-1">Self-Service: {{ $item->employee->employee_no ?? $item->employee->name }}</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-primary-lt">{{ $item->roles->pluck('name')->join(', ') ?: '—' }}</span></td>
                                <td class="small">
                                    <div>Cabang: <strong>{{ $item->branch?->name ?? 'Semua' }}</strong></div>
                                    <div class="text-secondary">Dept: {{ $item->department?->name ?? 'Semua' }} · Ruang: {{ $item->room?->name ?? 'Semua' }}</div>
                                    <div class="text-secondary">Kategori: {{ $item->assetCategoryScopes->pluck('name')->join(', ') ?: 'Semua' }}</div>
                                </td>
                                <td class="text-nowrap">
                                    @if($item->id !== auth()->id())
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#scopeModal-{{ $item->id }}">Atur Scope</button>
                                        <form method="post" action="{{ route('users.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Hapus akun {{ $item->name }}?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="ti ti-trash"></i></button>
                                        </form>
                                    @else
                                        <span class="badge bg-green-lt">Akun Anda</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@foreach($users as $item)
    @if($item->id !== auth()->id())
        <div class="modal fade" id="scopeModal-{{ $item->id }}" tabindex="-1">
            <div class="modal-dialog">
                <form method="post" action="{{ route('users.scope', $item) }}" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">Atur Role & Scope: {{ $item->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-2">
                            <label class="form-label required">Role</label>
                            <select name="role_id" class="form-select select2" required>
                                @foreach($roles as $role)<option value="{{ $role->id }}" @selected($item->roles->contains('id', $role->id))>{{ $role->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Cabang</label>
                            <select name="branch_id" class="form-select select2"><option value="">Semua Cabang</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected($item->branch_id == $branch->id)>{{ $branch->name }}</option>@endforeach</select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Departemen</label>
                            <select name="department_id" class="form-select select2"><option value="">Semua Departemen</option>@foreach($departments as $dept)<option value="{{ $dept->id }}" @selected($item->department_id == $dept->id)>{{ $dept->name }}</option>@endforeach</select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Ruangan</label>
                            <select name="room_id" class="form-select select2"><option value="">Semua Ruangan</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected($item->room_id == $room->id)>{{ $room->branch?->name }} · {{ $room->name }}</option>@endforeach</select>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Kategori Aset Diizinkan</label>
                            <select name="category_ids[]" multiple class="form-select select2">
                                @foreach($categories as $cat)<option value="{{ $cat->id }}" @selected($item->assetCategoryScopes->contains('id', $cat->id))>{{ $cat->name }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Scope</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach
@endsection
