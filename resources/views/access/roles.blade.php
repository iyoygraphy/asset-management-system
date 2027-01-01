@extends('layouts.app')
@section('title', __('app.nav.roles'))
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">RBAC Builder</div>
            <h2 class="page-title">{{ __('app.nav.roles') }}</h2>
        </div>
        <div class="col-auto">
            <a href="{{ route('users.index') }}" class="btn btn-outline-primary">
                <i class="ti ti-users-group me-1"></i>{{ __('app.nav.users') }}
            </a>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-shield-plus me-1"></i>Buat Role Baru</h3></div>
            <div class="card-body">
                <form method="post" action="{{ route('roles.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label required">Nama Role</label>
                        <input name="name" class="form-control" placeholder="Contoh: IT Staff Cabang" required>
                    </div>
                    <label class="form-label">Matriks Hak Akses per Modul</label>
                    <div class="table-responsive border rounded">
                        <table class="table table-sm table-vcenter mb-0">
                            <thead>
                                <tr><th>Modul</th><th class="text-center">V</th><th class="text-center">C</th><th class="text-center">E</th><th class="text-center">D</th><th class="text-center">A</th><th class="text-center">X</th></tr>
                            </thead>
                            <tbody>
                                @foreach($groupedPermissions as $module => $perms)
                                    @php($byAction = $perms->keyBy(fn($p) => explode('.', $p->name)[1] ?? ''))
                                    <tr>
                                        <td class="fw-medium text-capitalize">{{ $module }}</td>
                                        @foreach(['view','create','edit','delete','approve','export'] as $act)
                                            <td class="text-center">
                                                @if($byAction->has($act))
                                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $byAction[$act]->id }}" title="{{ $module }}.{{ $act }}">
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="form-hint mt-1">V=View, C=Create, E=Edit, D=Delete, A=Approve, X=Export</div>
                    <button class="btn btn-primary w-100 mt-3" type="submit">Buat Role</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Role Terdaftar ({{ $roles->count() }})</h3></div>
            <div class="accordion accordion-flush" id="rolesAccordion">
                @foreach($roles as $role)
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#role-{{ $role->id }}">
                                <strong>{{ $role->name }}</strong>
                                <span class="badge bg-primary-lt ms-2">{{ $role->permissions->count() }} permissions</span>
                                <span class="badge bg-secondary-lt ms-2">{{ $role->users_count }} users</span>
                            </button>
                        </h2>
                        <div id="role-{{ $role->id }}" class="accordion-collapse collapse" data-bs-parent="#rolesAccordion">
                            <div class="accordion-body">
                                <form method="post" action="{{ route('roles.update', $role) }}">
                                    @csrf @method('PUT')
                                    <div class="mb-3">
                                        <label class="form-label">Nama Role</label>
                                        <input name="name" class="form-control" value="{{ $role->name }}" @disabled($role->name === 'Super Admin') required>
                                    </div>
                                    <div class="table-responsive border rounded">
                                        <table class="table table-sm table-vcenter mb-0">
                                            <thead>
                                                <tr><th>Modul</th><th class="text-center">View</th><th class="text-center">Create</th><th class="text-center">Edit</th><th class="text-center">Delete</th><th class="text-center">Approve</th><th class="text-center">Export</th></tr>
                                            </thead>
                                            <tbody>
                                                @foreach($groupedPermissions as $module => $perms)
                                                    @php($byAction = $perms->keyBy(fn($p) => explode('.', $p->name)[1] ?? ''))
                                                    <tr>
                                                        <td class="fw-medium text-capitalize">{{ $module }}</td>
                                                        @foreach(['view','create','edit','delete','approve','export'] as $act)
                                                            <td class="text-center">
                                                                @if($byAction->has($act))
                                                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $byAction[$act]->id }}" @checked($role->hasPermissionTo($byAction[$act])) @disabled($role->name === 'Super Admin')>
                                                                @endif
                                                            </td>
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        @if($role->name !== 'Super Admin')
                                            <button class="btn btn-primary" type="submit">Simpan Hak Akses</button>
                                        @else
                                            <span class="text-secondary small">Role utama sistem dengan akses penuh.</span>
                                        @endif
                                    </div>
                                </form>
                                @if($role->name !== 'Super Admin' && $role->users_count === 0)
                                    <form method="post" action="{{ route('roles.destroy', $role) }}" class="mt-2" onsubmit="return confirm('Hapus role {{ $role->name }}?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus Role</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
