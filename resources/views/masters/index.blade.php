@extends('layouts.app')
@section('title', __('app.nav.masters'))
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">Organization & Reference Data</div>
            <h2 class="page-title">{{ __('app.nav.masters') }}</h2>
        </div>
        <div class="col-auto">
            <a href="{{ route('users.index') }}" class="btn btn-outline-primary">
                <i class="ti ti-users-group me-1"></i>{{ __('app.nav.users') }}
            </a>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-plus me-1"></i>Tambah Referensi</h3></div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Jenis Master Data</label>
                    <select class="form-select select2" id="masterType">
                        <option value="branch">Cabang (Branch)</option>
                        <option value="building">Gedung / Area (Building)</option>
                        <option value="room">Ruangan (Room)</option>
                        <option value="department">Departemen</option>
                        <option value="employee">Karyawan (Pemegang Aset)</option>
                        <option value="category">Kategori Aset & Depresiasi</option>
                        <option value="vendor">Vendor / Supplier</option>
                        <option value="brand">Merk (Brand)</option>
                        <option value="model">Model Aset</option>
                    </select>
                </div>
                <form method="post" action="{{ route('masters.store') }}" id="masterForm">
                    @csrf
                    <input type="hidden" name="type" id="masterTypeInput" value="branch">
                    <div id="masterFields"></div>
                    <button class="btn btn-primary w-100 mt-3" type="submit">Simpan Master Data</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs flex-wrap" data-bs-toggle="tabs">
                    <li class="nav-item"><a href="#m-branches" class="nav-link active" data-bs-toggle="tab">Cabang ({{ $branches->count() }})</a></li>
                    <li class="nav-item"><a href="#m-buildings" class="nav-link" data-bs-toggle="tab">Gedung ({{ $buildings->count() }})</a></li>
                    <li class="nav-item"><a href="#m-rooms" class="nav-link" data-bs-toggle="tab">Ruangan ({{ $rooms->count() }})</a></li>
                    <li class="nav-item"><a href="#m-departments" class="nav-link" data-bs-toggle="tab">Departemen ({{ $departments->count() }})</a></li>
                    <li class="nav-item"><a href="#m-employees" class="nav-link" data-bs-toggle="tab">Karyawan ({{ $employees->count() }})</a></li>
                    <li class="nav-item"><a href="#m-categories" class="nav-link" data-bs-toggle="tab">Kategori ({{ $categories->count() }})</a></li>
                    <li class="nav-item"><a href="#m-vendors" class="nav-link" data-bs-toggle="tab">Vendor ({{ $vendors->count() }})</a></li>
                    <li class="nav-item"><a href="#m-brands" class="nav-link" data-bs-toggle="tab">Merk & Model</a></li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">
                    {{-- BRANCHES --}}
                    <div class="tab-pane active show" id="m-branches">
                        <div class="table-responsive">
                            <table class="table table-vcenter js-datatable">
                                <thead><tr><th>Kode</th><th>Nama Cabang</th><th>PIC / Telepon</th><th>Aset</th><th>Aksi</th></tr></thead>
                                <tbody>
                                    @foreach($branches as $item)
                                        <tr>
                                            <td><code>{{ $item->code }}</code></td>
                                            <td><div class="fw-medium">{{ $item->name }}</div><div class="text-secondary small">{{ $item->address ?? '—' }}</div></td>
                                            <td class="small">{{ $item->pic_name ?? '—' }}<div class="text-secondary">{{ $item->phone ?? '' }}</div></td>
                                            <td>{{ $item->assets_count }}</td>
                                            <td class="text-nowrap">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-master" data-type="branch" data-id="{{ $item->id }}" data-record='@json($item)'>Edit</button>
                                                <form method="post" action="{{ route('masters.destroy', ['branch', $item->id]) }}" class="d-inline" onsubmit="return confirm('Hapus cabang ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- BUILDINGS --}}
                    <div class="tab-pane" id="m-buildings">
                        <div class="table-responsive">
                            <table class="table table-vcenter js-datatable">
                                <thead><tr><th>Gedung / Area</th><th>Cabang</th><th>Ruangan</th><th>Aksi</th></tr></thead>
                                <tbody>
                                    @foreach($buildings as $item)
                                        <tr>
                                            <td class="fw-medium">{{ $item->name }}</td>
                                            <td>{{ $item->branch?->name ?? '—' }}</td>
                                            <td>{{ $item->rooms_count }}</td>
                                            <td class="text-nowrap">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-master" data-type="building" data-id="{{ $item->id }}" data-record='@json($item)'>Edit</button>
                                                <form method="post" action="{{ route('masters.destroy', ['building', $item->id]) }}" class="d-inline" onsubmit="return confirm('Hapus gedung ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- ROOMS --}}
                    <div class="tab-pane" id="m-rooms">
                        <div class="table-responsive">
                            <table class="table table-vcenter js-datatable">
                                <thead><tr><th>Ruangan</th><th>Kode</th><th>Gedung · Cabang</th><th>Aset</th><th>Aksi</th></tr></thead>
                                <tbody>
                                    @foreach($rooms as $item)
                                        <tr>
                                            <td class="fw-medium">{{ $item->name }}</td>
                                            <td>{{ $item->code ?? '—' }}</td>
                                            <td>{{ implode(' · ', array_filter([$item->building?->name, $item->branch?->name])) ?: '—' }}</td>
                                            <td>{{ $item->assets_count }}</td>
                                            <td class="text-nowrap">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-master" data-type="room" data-id="{{ $item->id }}" data-record='@json($item)'>Edit</button>
                                                <form method="post" action="{{ route('masters.destroy', ['room', $item->id]) }}" class="d-inline" onsubmit="return confirm('Hapus ruangan ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- DEPARTMENTS --}}
                    <div class="tab-pane" id="m-departments">
                        <div class="table-responsive">
                            <table class="table table-vcenter js-datatable">
                                <thead><tr><th>Departemen</th><th>Kode</th><th>Cabang</th><th>Aset</th><th>Aksi</th></tr></thead>
                                <tbody>
                                    @foreach($departments as $item)
                                        <tr>
                                            <td class="fw-medium">{{ $item->name }}</td>
                                            <td>{{ $item->code ?? '—' }}</td>
                                            <td>{{ $item->branch?->name ?? 'Global' }}</td>
                                            <td>{{ $item->assets_count }}</td>
                                            <td class="text-nowrap">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-master" data-type="department" data-id="{{ $item->id }}" data-record='@json($item)'>Edit</button>
                                                <form method="post" action="{{ route('masters.destroy', ['department', $item->id]) }}" class="d-inline" onsubmit="return confirm('Hapus departemen ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- EMPLOYEES --}}
                    <div class="tab-pane" id="m-employees">
                        <div class="table-responsive">
                            <table class="table table-vcenter js-datatable">
                                <thead><tr><th>Karyawan</th><th>Departemen · Cabang</th><th>Self-Service</th><th>Aset</th><th>Aksi</th></tr></thead>
                                <tbody>
                                    @foreach($employees as $item)
                                        <tr>
                                            <td>
                                                <div class="fw-medium">{{ $item->name }}</div>
                                                <div class="text-secondary small">{{ $item->employee_no ?? '—' }} {{ $item->position ? '· '.$item->position : '' }}</div>
                                            </td>
                                            <td class="small">{{ $item->department?->name ?? '—' }}<div class="text-secondary">{{ $item->branch?->name ?? '—' }}</div></td>
                                            <td>{!! $item->user ? '<span class="badge bg-green-lt">Aktif ('.$item->user->email.')</span>' : '<span class="badge bg-secondary-lt">Tanpa Login</span>' !!}</td>
                                            <td>{{ $item->assets_count }}</td>
                                            <td class="text-nowrap">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-master" data-type="employee" data-id="{{ $item->id }}" data-record='@json($item)'>Edit</button>
                                                <form method="post" action="{{ route('masters.destroy', ['employee', $item->id]) }}" class="d-inline" onsubmit="return confirm('Hapus karyawan ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- CATEGORIES --}}
                    <div class="tab-pane" id="m-categories">
                        <div class="table-responsive">
                            <table class="table table-vcenter js-datatable">
                                <thead><tr><th>Kode & Kategori</th><th>Depresiasi</th><th>Custom Fields</th><th>Aset</th><th>Aksi</th></tr></thead>
                                <tbody>
                                    @foreach($categories as $item)
                                        <tr>
                                            <td><code>{{ $item->code }}</code> <strong>{{ $item->name }}</strong></td>
                                            <td class="small">
                                                @if($item->use_global_depreciation)
                                                    <span class="badge bg-blue-lt">Aturan Global</span>
                                                @else
                                                    {{ str($item->depreciation_method)->replace('_', ' ')->title() }} ({{ $item->useful_life_months }} bln)
                                                @endif
                                            </td>
                                            <td>{{ $item->fields->count() }} field</td>
                                            <td>{{ $item->assets_count }}</td>
                                            <td class="text-nowrap">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-master" data-type="category" data-id="{{ $item->id }}" data-record='@json($item)'>Edit</button>
                                                <form method="post" action="{{ route('masters.destroy', ['category', $item->id]) }}" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- VENDORS --}}
                    <div class="tab-pane" id="m-vendors">
                        <div class="table-responsive">
                            <table class="table table-vcenter js-datatable">
                                <thead><tr><th>Vendor</th><th>Kontak</th><th>Email / Telepon</th><th>Aksi</th></tr></thead>
                                <tbody>
                                    @foreach($vendors as $item)
                                        <tr>
                                            <td class="fw-medium">{{ $item->name }}</td>
                                            <td>{{ $item->contact_name ?? '—' }}</td>
                                            <td class="small">{{ $item->email ?? '—' }}<div class="text-secondary">{{ $item->phone ?? '' }}</div></td>
                                            <td class="text-nowrap">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-master" data-type="vendor" data-id="{{ $item->id }}" data-record='@json($item)'>Edit</button>
                                                <form method="post" action="{{ route('masters.destroy', ['vendor', $item->id]) }}" class="d-inline" onsubmit="return confirm('Hapus vendor ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- BRANDS & MODELS --}}
                    <div class="tab-pane" id="m-brands">
                        <h4 class="mb-2">Daftar Merk ({{ $brands->count() }})</h4>
                        <div class="table-responsive mb-4">
                            <table class="table table-sm table-vcenter js-datatable">
                                <thead><tr><th>Merk</th><th>Model</th><th>Aset</th><th>Aksi</th></tr></thead>
                                <tbody>
                                    @foreach($brands as $item)
                                        <tr>
                                            <td class="fw-medium">{{ $item->name }}</td>
                                            <td>{{ $item->models_count }}</td>
                                            <td>{{ $item->assets_count }}</td>
                                            <td class="text-nowrap">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-master" data-type="brand" data-id="{{ $item->id }}" data-record='@json($item)'>Edit</button>
                                                <form method="post" action="{{ route('masters.destroy', ['brand', $item->id]) }}" class="d-inline" onsubmit="return confirm('Hapus merk?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <h4 class="mb-2">Daftar Model Aset ({{ $models->count() }})</h4>
                        <div class="table-responsive">
                            <table class="table table-sm table-vcenter js-datatable">
                                <thead><tr><th>Model</th><th>Merk</th><th>Aksi</th></tr></thead>
                                <tbody>
                                    @foreach($models as $item)
                                        <tr>
                                            <td class="fw-medium">{{ $item->name }}</td>
                                            <td>{{ $item->brand?->name ?? '—' }}</td>
                                            <td class="text-nowrap">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-master" data-type="model" data-id="{{ $item->id }}" data-record='@json($item)'>Edit</button>
                                                <form method="post" action="{{ route('masters.destroy', ['model', $item->id]) }}" class="d-inline" onsubmit="return confirm('Hapus model?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- UNIVERSAL EDIT MASTER MODAL (with Select2 dropdownParent support) --}}
<div class="modal fade" id="editMasterModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" id="editMasterForm" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title" id="editMasterTitle">Edit Master Data</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="editMasterBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.masterLookupData = {
    branches: @json($branches->map(fn ($x) => ['id' => $x->id, 'name' => $x->name])->values()),
    buildings: @json($buildings->map(fn ($x) => ['id' => $x->id, 'name' => ($x->branch?->name ? $x->branch->name.' · ' : '').$x->name])->values()),
    departments: @json($departments->map(fn ($x) => ['id' => $x->id, 'name' => $x->name])->values()),
    brands: @json($brands->map(fn ($x) => ['id' => $x->id, 'name' => $x->name])->values()),
    users: @json($availableUsers->map(fn ($x) => ['id' => $x->id, 'name' => $x->name.' ('.$x->email.')'])->values()),
    updateBaseUrl: @json(url('/masters')),
};
</script>
<script src="{{ asset('js/masters.js') }}"></script>
@endpush
