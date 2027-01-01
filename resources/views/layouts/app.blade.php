<!doctype html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="{{ app_setting('theme_mode', 'light') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ app_setting('theme_color', '#206bc4') }}">
    <title>@yield('title', __('app.nav.dashboard')) · {{ app_setting('company_name', config('app.name', 'Asset Manager')) }}</title>
    @if(app_setting('favicon_path'))
        <link rel="icon" href="{{ asset('storage/'.app_setting('favicon_path')) }}">
    @endif
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.31.0/dist/tabler-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.3.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        :root {
            --tblr-primary: {{ app_setting('theme_color', '#206bc4') }};
            --tblr-primary-rgb: {{ theme_rgb() }};
        }
    </style>
    @stack('head')
</head>
<body>
@php
    $user = auth()->user();
    $isSuperAdmin = $user->hasRole('Super Admin');
    $logoLight = app_setting('logo_light_path') ? asset('storage/'.app_setting('logo_light_path')) : null;
    $logoDark = app_setting('logo_dark_path') ? asset('storage/'.app_setting('logo_dark_path')) : $logoLight;
    $logoMini = app_setting('logo_mini_path') ? asset('storage/'.app_setting('logo_mini_path')) : null;
    $companyName = app_setting('company_name', config('app.name', 'Asset Manager'));
    $isEmployeeOnly = app(\App\Services\AssetScopeService::class)->isEmployeeSelfServiceOnly($user);
@endphp
<div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
        <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <h1 class="navbar-brand navbar-brand-autodark">
                <a href="{{ route('dashboard') }}" class="brand-link">
                    @if($logoDark)
                        <img src="{{ $logoDark }}" alt="Logo" class="navbar-brand-image">
                    @elseif($logoMini)
                        <img src="{{ $logoMini }}" alt="Logo" class="brand-mini-img">
                        <span class="brand-name">{{ $companyName }}</span>
                    @else
                        <span class="brand-mark">{{ strtoupper(substr($companyName, 0, 1)) }}</span>
                        <span class="brand-name">{{ $companyName }}</span>
                    @endif
                </a>
            </h1>
            <div class="collapse navbar-collapse" id="sidebar-menu">
                <ul class="navbar-nav pt-lg-3">
                    @if(! $isEmployeeOnly)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                                <span class="nav-link-icon"><i class="ti ti-layout-dashboard"></i></span>
                                <span class="nav-link-title">{{ __('app.nav.dashboard') }}</span>
                            </a>
                        </li>
                    @endif

                    @if(feature_enabled('self_service', true) && ($user->employee || $isEmployeeOnly))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('self-service.*') ? 'active' : '' }}" href="{{ route('self-service.index') }}">
                                <span class="nav-link-icon"><i class="ti ti-user-check"></i></span>
                                <span class="nav-link-title">{{ __('app.nav.my_assets') }}</span>
                            </a>
                        </li>
                    @endif

                    @if(! $isEmployeeOnly && ($isSuperAdmin || $user->can('assets.view')))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('assets.*') ? 'active' : '' }}" href="{{ route('assets.index') }}">
                                <span class="nav-link-icon"><i class="ti ti-packages"></i></span>
                                <span class="nav-link-title">{{ __('app.nav.assets') }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('scanner') ? 'active' : '' }}" href="{{ route('scanner') }}">
                                <span class="nav-link-icon"><i class="ti ti-qrcode"></i></span>
                                <span class="nav-link-title">{{ __('app.nav.scanner') }}</span>
                            </a>
                        </li>
                    @endif

                    @if(! $isEmployeeOnly && ($isSuperAdmin || $user->can('handover.view')))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('handovers.*') ? 'active' : '' }}" href="{{ route('handovers.index') }}">
                                <span class="nav-link-icon"><i class="ti ti-arrows-exchange"></i></span>
                                <span class="nav-link-title">{{ __('app.nav.handovers') }}</span>
                            </a>
                        </li>
                    @endif

                    @if(! $isEmployeeOnly && feature_enabled('transfers', true) && ($isSuperAdmin || $user->can('transfers.view')))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('transfers.*') ? 'active' : '' }}" href="{{ route('transfers.index') }}">
                                <span class="nav-link-icon"><i class="ti ti-truck-delivery"></i></span>
                                <span class="nav-link-title">{{ __('app.nav.transfers') }}</span>
                            </a>
                        </li>
                    @endif

                    @if(! $isEmployeeOnly && feature_enabled('maintenance', true) && ($isSuperAdmin || $user->can('maintenance.view')))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('maintenance.*') ? 'active' : '' }}" href="{{ route('maintenance.index') }}">
                                <span class="nav-link-icon"><i class="ti ti-tool"></i></span>
                                <span class="nav-link-title">{{ __('app.nav.maintenance') }}</span>
                            </a>
                        </li>
                    @endif

                    @if(! $isEmployeeOnly && feature_enabled('audits', true) && ($isSuperAdmin || $user->can('audits.view')))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('audits.*') ? 'active' : '' }}" href="{{ route('audits.index') }}">
                                <span class="nav-link-icon"><i class="ti ti-checklist"></i></span>
                                <span class="nav-link-title">{{ __('app.nav.audits') }}</span>
                            </a>
                        </li>
                    @endif

                    @if(! $isEmployeeOnly && feature_enabled('disposals', true) && ($isSuperAdmin || $user->can('disposals.view')))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('disposals.*') ? 'active' : '' }}" href="{{ route('disposals.index') }}">
                                <span class="nav-link-icon"><i class="ti ti-archive"></i></span>
                                <span class="nav-link-title">{{ __('app.nav.disposals') }}</span>
                            </a>
                        </li>
                    @endif

                    @if(! $isEmployeeOnly && ($isSuperAdmin || $user->can('reports.view')))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                                <span class="nav-link-icon"><i class="ti ti-report-analytics"></i></span>
                                <span class="nav-link-title">{{ __('app.nav.reports') }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('activity.*') ? 'active' : '' }}" href="{{ route('activity.index') }}">
                                <span class="nav-link-icon"><i class="ti ti-history"></i></span>
                                <span class="nav-link-title">{{ __('app.nav.activity') }}</span>
                            </a>
                        </li>
                    @endif

                    @if($isSuperAdmin || $user->can('settings.view') || $user->can('masters.view') || $user->can('roles.view') || $user->can('users.view'))
                        <li class="nav-item nav-section">{{ __('app.nav.admin_section') }}</li>
                        @if($isSuperAdmin || $user->can('masters.view'))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('masters.*') ? 'active' : '' }}" href="{{ route('masters.index') }}">
                                    <span class="nav-link-icon"><i class="ti ti-building-skyscraper"></i></span>
                                    <span class="nav-link-title">{{ __('app.nav.masters') }}</span>
                                </a>
                            </li>
                        @endif
                        @if($isSuperAdmin || $user->can('settings.view'))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
                                    <span class="nav-link-icon"><i class="ti ti-adjustments-horizontal"></i></span>
                                    <span class="nav-link-title">{{ __('app.nav.settings') }}</span>
                                </a>
                            </li>
                        @endif
                        @if($isSuperAdmin || $user->can('roles.view'))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('roles.*') ? 'active' : '' }}" href="{{ route('roles.index') }}">
                                    <span class="nav-link-icon"><i class="ti ti-shield-lock"></i></span>
                                    <span class="nav-link-title">{{ __('app.nav.roles') }}</span>
                                </a>
                            </li>
                        @endif
                        @if($isSuperAdmin || $user->can('users.view'))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                                    <span class="nav-link-icon"><i class="ti ti-users-group"></i></span>
                                    <span class="nav-link-title">{{ __('app.nav.users') }}</span>
                                </a>
                            </li>
                        @endif
                    @endif
                </ul>
            </div>
        </div>
    </aside>

    <div class="page-wrapper">
        <header class="navbar navbar-expand-md d-print-none topbar border-bottom">
            <div class="container-xl">
                <div class="navbar-nav">
                    <div class="nav-item d-flex align-items-center gap-2">
                        @if($logoLight && $logoDark)
                            <img src="{{ $logoLight }}" data-logo-light="{{ $logoLight }}" data-logo-dark="{{ $logoDark }}" alt="Logo" class="d-none d-md-inline-block" style="max-height:26px;">
                        @endif
                        <span class="text-secondary small">{{ now()->translatedFormat('l, d F Y') }}</span>
                    </div>
                </div>
                <div class="navbar-nav flex-row order-md-last align-items-center gap-2">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Language">
                        <form method="post" action="{{ route('locale.switch', 'id') }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm {{ app()->getLocale() === 'id' ? 'btn-primary' : 'btn-ghost-secondary' }}" type="submit">ID</button>
                        </form>
                        <form method="post" action="{{ route('locale.switch', 'en') }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-ghost-secondary' }}" type="submit">EN</button>
                        </form>
                    </div>
                    <button class="btn btn-icon btn-ghost-secondary" id="themeToggle" type="button" title="{{ __('app.actions.toggle_theme') }}">
                        <i id="themeToggleIcon" class="ti ti-moon"></i>
                    </button>
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" aria-label="Open user menu">
                            <span class="avatar avatar-sm bg-primary-lt text-primary fw-bold">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                            <div class="d-none d-xl-block ps-2">
                                <div class="fw-medium">{{ $user->name }}</div>
                                <div class="mt-1 small text-secondary">{{ $user->getRoleNames()->first() ?? 'User' }}</div>
                            </div>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                            <a href="{{ route('profile.edit') }}" class="dropdown-item">
                                <i class="ti ti-user-cog me-2"></i>{{ __('app.nav.profile') }}
                            </a>
                            <div class="dropdown-divider"></div>
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item text-danger" type="submit">
                                    <i class="ti ti-logout me-2"></i>{{ __('app.nav.logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="page-body">
            <div class="container-xl">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible d-flex align-items-center" role="alert">
                        <i class="ti ti-circle-check me-2 fs-3"></i>
                        <div>{{ session('success') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible d-flex align-items-center" role="alert">
                        <i class="ti ti-alert-circle me-2 fs-3"></i>
                        <div>{{ session('error') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible" role="alert">
                        <div class="fw-bold mb-1"><i class="ti ti-alert-triangle me-1"></i>{{ __('app.messages.check_input') }}</div>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>

        <footer class="footer footer-transparent d-print-none">
            <div class="container-xl">
                <div class="row align-items-center">
                    <div class="col text-secondary small">
                        {{ app_setting('footer_text', 'Company Asset Management') }} · <strong>{{ $companyName }}</strong>
                    </div>
                    <div class="col-auto text-secondary small">
                        Laravel {{ app()->version() }} · PHP {{ PHP_MAJOR_VERSION }}.{{ PHP_MINOR_VERSION }}
                    </div>
                </div>
            </div>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/js/tabler.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net@2.3.4/js/dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.3.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
