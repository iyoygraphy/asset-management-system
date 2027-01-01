@extends('layouts.app')
@section('title', __('app.nav.dashboard'))
@section('content')
<div class="page-header d-print-none mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">{{ __('app.dashboard.pretitle') }}</div>
            <h2 class="page-title">{{ __('app.dashboard.title') }}</h2>
        </div>
        <div class="col-auto ms-auto d-print-none">
            <div class="btn-list">
                <a href="{{ route('scanner') }}" class="btn btn-outline-primary">
                    <i class="ti ti-qrcode me-1"></i>{{ __('app.actions.scan_audit') }}
                </a>
                @if(auth()->user()->hasRole('Super Admin') || auth()->user()->can('handover.create'))
                    <a href="{{ route('handovers.index') }}" class="btn btn-outline-secondary">
                        <i class="ti ti-arrows-exchange me-1"></i>{{ __('app.actions.handover') }}
                    </a>
                @endif
                @if(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.create'))
                    <a href="{{ route('assets.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-1"></i>{{ __('app.actions.add_asset') }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

<form class="card card-body mb-3 py-2" method="get">
    <div class="row g-2 align-items-center">
        <div class="col-md-3">
            <select class="form-select select2" name="branch_id" data-placeholder="{{ __('app.filters.all_branches') }}">
                <option value="">{{ __('app.filters.all_branches') }}</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select select2" name="department_id" data-placeholder="{{ __('app.filters.all_departments') }}">
                <option value="">{{ __('app.filters.all_departments') }}</option>
                @foreach($departments as $department)
                    <option value="{{ $department->id }}" @selected(request('department_id') == $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select select2" name="category_id" data-placeholder="{{ __('app.filters.all_categories') }}">
                <option value="">{{ __('app.filters.all_categories') }}</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary flex-fill" type="submit"><i class="ti ti-filter me-1"></i>{{ __('app.actions.apply_filter') }}</button>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">{{ __('app.actions.reset') }}</a>
        </div>
    </div>
</form>

<div class="row row-cards mb-3">
    <div class="col-sm-6 col-lg">
        <div class="card card-sm kpi-card">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="subheader">{{ __('app.dashboard.total_units') }}</div>
                    <div class="h1 mb-0 mt-1">{{ number_format($assetCount) }}</div>
                </div>
                <span class="kpi-icon bg-primary-lt text-primary"><i class="ti ti-packages"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg">
        <div class="card card-sm kpi-card">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="subheader">{{ __('app.dashboard.purchase_cost') }}</div>
                    <div class="h3 mb-0 mt-1">{{ business_money($unitValue) }}</div>
                </div>
                <span class="kpi-icon bg-azure-lt text-azure"><i class="ti ti-coins"></i></span>
            </div>
        </div>
    </div>
    @if(feature_enabled('depreciation', true))
        <div class="col-sm-6 col-lg">
            <div class="card card-sm kpi-card">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="subheader">{{ __('app.dashboard.book_value') }}</div>
                        <div class="h3 mb-0 mt-1 text-success">{{ business_money($bookValue) }}</div>
                    </div>
                    <span class="kpi-icon bg-green-lt text-green"><i class="ti ti-chart-line"></i></span>
                </div>
            </div>
        </div>
    @endif
    <div class="col-sm-6 col-lg">
        <div class="card card-sm kpi-card">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="subheader">{{ __('app.dashboard.in_maintenance') }}</div>
                    <div class="h1 mb-0 mt-1">{{ number_format($maintenanceCount) }}</div>
                </div>
                <span class="kpi-icon bg-warning-lt text-warning"><i class="ti ti-tool"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg">
        <div class="card card-sm kpi-card">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="subheader">{{ __('app.dashboard.upcoming_alerts') }}</div>
                    <div class="h1 mb-0 mt-1 {{ $alertCount > 0 ? 'text-danger' : '' }}">{{ number_format($alertCount) }}</div>
                </div>
                <span class="kpi-icon bg-red-lt text-red"><i class="ti ti-bell-ringing"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">{{ __('app.dashboard.composition') }}</h3>
                <div class="card-actions text-secondary small">{{ number_format($assetCount) }} unit</div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6 chart-box"><canvas id="statusChart"></canvas></div>
                    <div class="col-md-6 chart-box"><canvas id="categoryChart"></canvas></div>
                </div>
            </div>
        </div>

        @if(feature_enabled('depreciation', true))
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.dashboard.cost_vs_book') }}</h3>
                </div>
                <div class="card-body chart-box-lg">
                    <canvas id="valuationChart"></canvas>
                </div>
            </div>
        @endif

        @if(feature_enabled('maintenance', true))
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.dashboard.maintenance_trend') }}</h3>
                </div>
                <div class="card-body chart-box">
                    <canvas id="maintenanceChart"></canvas>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title"><i class="ti ti-checks me-1 text-primary"></i>{{ __('app.dashboard.pending_approvals') }}</h3>
                <span class="badge bg-warning-lt ms-auto">{{ $pendingApprovals->count() }}</span>
            </div>
            <div class="list-group list-group-flush">
                @forelse($pendingApprovals as $item)
                    <a href="{{ $item['url'] }}" class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="badge bg-{{ $item['badge'] }}-lt">{{ $item['type'] }}</span>
                            <span class="text-secondary small">{{ $item['date']->diffForHumans() }}</span>
                        </div>
                        <div class="fw-semibold mt-1">{{ $item['number'] }}</div>
                        <div class="text-secondary small">{{ $item['summary'] }}</div>
                    </a>
                @empty
                    <div class="p-3 text-secondary small">{{ __('app.dashboard.no_pending') }}</div>
                @endforelse
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title"><i class="ti ti-bell-exclamation me-1 text-danger"></i>{{ __('app.dashboard.alerts_panel') }}</h3>
                <span class="badge bg-red-lt ms-auto">{{ $alertCount }}</span>
            </div>
            <div class="list-group list-group-flush">
                @forelse($alerts as $al)
                    <a href="{{ $al['url'] }}" class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="badge bg-{{ $al['badge'] }}-lt">{{ $al['type_label'] }}</span>
                            <span class="small fw-medium {{ $al['days_left'] < 0 ? 'text-danger' : 'text-warning' }}">
                                {{ $al['days_left'] < 0 ? 'Lewat '.abs($al['days_left']).' hr' : 'H-'.$al['days_left'] }}
                            </span>
                        </div>
                        <div class="fw-semibold mt-1">{{ $al['title'] }}</div>
                        <div class="text-secondary small">{{ $al['subtitle'] }} · {{ format_app_date($al['due_date']) }}</div>
                    </a>
                @empty
                    <div class="p-3 text-secondary small">{{ __('app.dashboard.no_alerts') }}</div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="ti ti-clock-hour-4 me-1"></i>{{ __('app.dashboard.recent_activity') }}</h3>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentEvents as $event)
                    <div class="list-group-item">
                        <div class="fw-medium">{{ $event->summary }}</div>
                        <div class="text-secondary small">
                            {{ $event->asset?->asset_tag }} · {{ $event->user?->name ?? 'System' }} · {{ $event->created_at->diffForHumans() }}
                        </div>
                    </div>
                @empty
                    <div class="p-3 text-secondary small">Belum ada aktivitas tercatat.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const statusRows = @json($statusCounts->map(fn ($row) => [$row->status?->name ?? 'Unknown', (int) $row->total])->values());
    const categoryRows = @json($categoryCounts->map(fn ($row) => [$row->category?->name ?? 'Lainnya', (int) $row->total])->values());
    const costVsBook = @json($costVsBook);
    const trendRows = @json($maintenanceTrend);
    const palette = ['#206bc4', '#2fb344', '#f59f00', '#d63939', '#ae3ec9', '#0ca678', '#6c7a91'];

    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: { labels: statusRows.map(x => x[0]), datasets: [{ data: statusRows.map(x => x[1]), backgroundColor: palette, borderWidth: 0 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Berdasarkan Status' } } }
    });

    new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: { labels: categoryRows.map(x => x[0]), datasets: [{ data: categoryRows.map(x => x[1]), backgroundColor: palette.slice().reverse(), borderWidth: 0 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Berdasarkan Kategori' } } }
    });

    const valCanvas = document.getElementById('valuationChart');
    if (valCanvas) {
        new Chart(valCanvas, {
            type: 'bar',
            data: {
                labels: costVsBook.map(x => x.category),
                datasets: [
                    { label: 'Nilai Perolehan', data: costVsBook.map(x => x.purchase_cost), backgroundColor: '#206bc4', borderRadius: 4 },
                    { label: 'Nilai Buku Saat Ini', data: costVsBook.map(x => x.book_value), backgroundColor: '#2fb344', borderRadius: 4 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
        });
    }

    const maintCanvas = document.getElementById('maintenanceChart');
    if (maintCanvas) {
        new Chart(maintCanvas, {
            type: 'bar',
            data: {
                labels: trendRows.map(x => x.period),
                datasets: [{ label: 'Biaya Maintenance', data: trendRows.map(x => x.total), backgroundColor: '#f59f00', borderRadius: 5 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });
    }
})();
</script>
@endpush
