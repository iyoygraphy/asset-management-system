@extends('layouts.app')
@section('title', __('app.nav.activity'))
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">Global Audit Trail (spatie/laravel-activitylog)</div>
            <h2 class="page-title">{{ __('app.nav.activity') }}</h2>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header border-bottom-0 pb-0">
        <div class="row g-2 w-100">
            <div class="col-md-3">
                <select id="log-user" class="form-select select2" data-placeholder="Semua pengguna">
                    <option value="">Semua pengguna</option>
                    @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select id="log-channel" class="form-select select2" data-placeholder="Semua channel log">
                    <option value="">Semua channel</option>
                    @foreach($logNames as $ln)<option value="{{ $ln }}">{{ $ln }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3"><input type="date" id="log-from" class="form-control" title="Dari tanggal"></div>
            <div class="col-md-3"><input type="date" id="log-to" class="form-control" title="Sampai tanggal"></div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="activityTable" class="table table-vcenter card-table table-striped">
                <thead>
                    <tr><th>Waktu</th><th>Pengguna</th><th>Channel</th><th>Aktivitas</th><th>Objek</th><th>IP</th><th>Detail Perubahan</th></tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const table = new DataTable('#activityTable', {
        processing: true,
        serverSide: true,
        searchDelay: 350,
        ajax: {
            url: @json(route('activity.index')),
            data: (d) => {
                d.causer_id = $('#log-user').val();
                d.log_name = $('#log-channel').val();
                d.date_from = $('#log-from').val();
                d.date_to = $('#log-to').val();
            }
        },
        columns: [
            { data: 'created_at', name: 'created_at' },
            { data: 'user_name', name: 'causer_id', orderable: false, searchable: false },
            { data: 'log_name', name: 'log_name' },
            { data: 'description', name: 'description' },
            { data: 'subject_label', name: 'subject_type', orderable: false, searchable: false },
            { data: 'ip_address', orderable: false, searchable: false },
            { data: 'details', orderable: false, searchable: false },
        ],
        order: [[0, 'desc']],
        pageLength: 25,
        language: window.dtLanguage,
    });
    $('#log-user, #log-channel, #log-from, #log-to').on('change', () => table.ajax.reload());
})();
</script>
@endpush
