@extends('layouts.app')
@section('title', __('app.nav.settings'))
@section('content')
<div class="page-header mb-3">
    <div class="row align-items-center">
        <div class="col">
            <div class="page-pretitle">White-label & Rule Engine</div>
            <h2 class="page-title">{{ __('app.nav.settings') }}</h2>
        </div>
        <div class="col-auto">
            <a href="{{ route('masters.index') }}" class="btn btn-outline-primary">
                <i class="ti ti-building-skyscraper me-1"></i>{{ __('app.nav.masters') }}
            </a>
        </div>
    </div>
</div>

<div class="row row-cards">
    <div class="col-lg-8">
        <form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs" data-bs-toggle="tabs">
                        <li class="nav-item"><a href="#settings-brand" class="nav-link active" data-bs-toggle="tab"><i class="ti ti-palette me-1"></i>Branding & Lokalisasi</a></li>
                        <li class="nav-item"><a href="#settings-policy" class="nav-link" data-bs-toggle="tab"><i class="ti ti-adjustments me-1"></i>Rule Engine & Fitur</a></li>
                        <li class="nav-item"><a href="#settings-labels" class="nav-link" data-bs-toggle="tab"><i class="ti ti-qrcode me-1"></i>Stiker QR & Depresiasi</a></li>
                        <li class="nav-item"><a href="#settings-alert" class="nav-link" data-bs-toggle="tab"><i class="ti ti-bell me-1"></i>Pengingat & SMTP</a></li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        {{-- TAB 1: BRANDING --}}
                        <div class="tab-pane active show" id="settings-brand">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label required">Nama Perusahaan / Aplikasi</label>
                                    <input class="form-control" name="company_name" value="{{ old('company_name', app_setting('company_name', config('app.name'))) }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Teks Footer</label>
                                    <input class="form-control" name="footer_text" value="{{ old('footer_text', app_setting('footer_text')) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Alamat Kantor (Kop Dokumen)</label>
                                    <textarea class="form-control" name="company_address" rows="2">{{ old('company_address', app_setting('company_address')) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">NPWP / Tax ID</label>
                                    <input class="form-control" name="company_tax_id" value="{{ old('company_tax_id', app_setting('company_tax_id')) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Telepon</label>
                                    <input class="form-control" name="company_phone" value="{{ old('company_phone', app_setting('company_phone')) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Email Resmi</label>
                                    <input class="form-control" type="email" name="company_email" value="{{ old('company_email', app_setting('company_email')) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Website</label>
                                    <input class="form-control" name="company_website" value="{{ old('company_website', app_setting('company_website')) }}" placeholder="https://perusahaan.co.id">
                                </div>

                                <div class="col-12"><hr class="my-1"></div>

                                <div class="col-md-6">
                                    <label class="form-label">Logo Light Mode</label>
                                    <input class="form-control" type="file" name="logo_light" accept="image/*">
                                    @if(app_setting('logo_light_path'))
                                        <img class="brand-preview mt-2" src="{{ asset('storage/'.app_setting('logo_light_path')) }}" alt="Logo Light">
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Logo Dark Mode</label>
                                    <input class="form-control" type="file" name="logo_dark" accept="image/*">
                                    @if(app_setting('logo_dark_path'))
                                        <img class="brand-preview brand-preview-dark mt-2" src="{{ asset('storage/'.app_setting('logo_dark_path')) }}" alt="Logo Dark">
                                    @endif
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Logo Mini / Sidebar</label>
                                    <input class="form-control" type="file" name="logo_mini" accept="image/*">
                                    @if(app_setting('logo_mini_path'))
                                        <img class="brand-preview mt-2" src="{{ asset('storage/'.app_setting('logo_mini_path')) }}" alt="Logo Mini">
                                    @endif
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Favicon (.png / .ico)</label>
                                    <input class="form-control" type="file" name="favicon" accept=".png,.ico">
                                    @if(app_setting('favicon_path'))
                                        <img class="brand-preview mt-2" style="max-height:32px;" src="{{ asset('storage/'.app_setting('favicon_path')) }}" alt="Favicon">
                                    @endif
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Stempel / TTD Digital Resmi</label>
                                    <input class="form-control" type="file" name="signature" accept="image/*">
                                    @if(app_setting('signature_path'))
                                        <img class="brand-preview mt-2" src="{{ asset('storage/'.app_setting('signature_path')) }}" alt="Stempel">
                                    @endif
                                </div>

                                <div class="col-12"><hr class="my-1"></div>

                                <div class="col-md-3">
                                    <label class="form-label">Bahasa Default</label>
                                    <select class="form-select" name="locale">
                                        <option value="id" @selected(app_setting('locale', 'id') === 'id')>Bahasa Indonesia</option>
                                        <option value="en" @selected(app_setting('locale', 'id') === 'en')>English</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Mata Uang</label>
                                    <select class="form-select" name="currency">
                                        <option value="IDR" @selected(app_setting('currency', 'IDR') === 'IDR')>IDR</option>
                                        <option value="USD" @selected(app_setting('currency') === 'USD')>USD</option>
                                        <option value="CUSTOM" @selected(app_setting('currency') === 'CUSTOM')>Custom</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Simbol</label>
                                    <input class="form-control" name="currency_symbol" value="{{ app_setting('currency_symbol', 'Rp') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Zona Waktu</label>
                                    <select class="form-select select2" name="timezone">
                                        @foreach(timezone_identifiers_list() as $zone)
                                            <option value="{{ $zone }}" @selected(app_setting('timezone', 'Asia/Jakarta') === $zone)>{{ $zone }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Format Tanggal</label>
                                    <select class="form-select" name="date_format">
                                        <option value="d/m/Y" @selected(app_setting('date_format', 'd/m/Y') === 'd/m/Y')>31/12/2026 (d/m/Y)</option>
                                        <option value="Y-m-d" @selected(app_setting('date_format') === 'Y-m-d')>2026-12-31 (Y-m-d)</option>
                                        <option value="d M Y" @selected(app_setting('date_format') === 'd M Y')>31 Dec 2026 (d M Y)</option>
                                        <option value="m/d/Y" @selected(app_setting('date_format') === 'm/d/Y')>12/31/2026 (m/d/Y)</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Mode Tema Default</label>
                                    <select name="theme_mode" class="form-select">
                                        <option value="light" @selected(app_setting('theme_mode', 'light') === 'light')>Light Mode</option>
                                        <option value="dark" @selected(app_setting('theme_mode') === 'dark')>Dark Mode</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Warna Aksen Tema</label>
                                    <input name="theme_color" type="color" class="form-control form-control-color w-100" value="{{ app_setting('theme_color', '#206bc4') }}">
                                </div>
                            </div>
                        </div>

                        {{-- TAB 2: RULE ENGINE & FEATURE TOGGLES --}}
                        <div class="tab-pane" id="settings-policy">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label required">Pola Kode Aset Dinamis</label>
                                    <input id="tagFormatInput" class="form-control font-monospace" name="asset_tag_format" value="{{ app_setting('asset_tag_format', '{PREFIX}-{CABANG}-{KATEGORI}-{YYYY}-{SEQ:4}') }}" required>
                                    <div class="form-hint">Token: <code>{PREFIX}</code>, <code>{CABANG}</code>/<code>{BRANCH}</code>, <code>{KATEGORI}</code>/<code>{CATEGORY}</code>, <code>{YYYY}</code>, <code>{YY}</code>, <code>{MM}</code>, <code>{SEQ:4}</code>.</div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label required">Prefix Default</label>
                                    <input id="tagPrefixInput" class="form-control font-monospace" name="asset_prefix" value="{{ app_setting('asset_prefix', 'AST') }}" required>
                                    <div class="form-hint">Preview: <strong id="tagPreviewBadge" class="text-primary">{{ $tagPreview }}</strong></div>
                                </div>

                                <div class="col-12"><hr class="my-1"><h4 class="mb-2">Feature Toggles (On / Off Modul)</h4></div>
                                @foreach([
                                    'depreciation' => 'Modul Penyusutan & Nilai Buku',
                                    'maintenance' => 'Modul Maintenance & Garansi',
                                    'transfers' => 'Modul Mutasi / Transfer Aset',
                                    'audits' => 'Modul Audit Fisik & Opname',
                                    'disposals' => 'Modul Penghapusan / Disposal',
                                    'self_service' => 'Portal Employee Self-Service (Aset Saya)',
                                ] as $key => $label)
                                    <div class="col-md-6">
                                        <label class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="{{ $key }}" value="1" @checked(feature_enabled($key, true))>
                                            <span class="form-check-label">{{ $label }}</span>
                                        </label>
                                    </div>
                                @endforeach

                                <div class="col-12"><hr class="my-1"><h4 class="mb-2">Alur Approval & Kebijakan Handover</h4></div>
                                @foreach([
                                    'approval_handover' => 'Wajib Approval Handover (Check-Out)',
                                    'approval_transfer' => 'Wajib Approval Mutasi Lokasi',
                                    'approval_maintenance' => 'Wajib Approval Maintenance di Atas Nominal',
                                    'approval_disposal' => 'Wajib Approval Disposal / Penghapusan',
                                    'require_signature' => 'Wajib Tanda Tangan Digital (Canvas)',
                                    'require_photo' => 'Wajib Foto Bukti Kondisi Serah Terima',
                                ] as $key => $label)
                                    <div class="col-md-6">
                                        <label class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="{{ $key }}" value="1" @checked(feature_enabled($key, in_array($key, ['approval_handover','approval_transfer','approval_maintenance','approval_disposal'], true)))>
                                            <span class="form-check-label">{{ $label }}</span>
                                        </label>
                                    </div>
                                @endforeach

                                <div class="col-md-6">
                                    <label class="form-label required">Batas Nominal Approval Maintenance</label>
                                    <input type="number" min="0" step="1000" name="maintenance_approval_threshold" class="form-control" value="{{ app_setting('maintenance_approval_threshold', 2500000) }}">
                                    <div class="form-hint">Tiket perbaikan dengan biaya >= nominal ini otomatis memerlukan approval.</div>
                                </div>
                            </div>
                        </div>

                        {{-- TAB 3: LABELS & GLOBAL DEPRECIATION --}}
                        <div class="tab-pane" id="settings-labels">
                            <h4 class="mb-2">Aturan Penyusutan Global (Default)</h4>
                            <p class="text-secondary small">Digunakan untuk kategori yang memilih opsi "Ikuti Aturan Global". Tiap kategori juga dapat memiliki aturan sendiri di Master Organisasi.</p>
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label">Metode Penyusutan</label>
                                    <select name="depreciation_method" class="form-select">
                                        <option value="none" @selected(app_setting('depreciation_method') === 'none')>Tanpa Penyusutan</option>
                                        <option value="straight_line" @selected(app_setting('depreciation_method', 'straight_line') === 'straight_line')>Straight Line (Garis Lurus)</option>
                                        <option value="declining_balance" @selected(app_setting('depreciation_method') === 'declining_balance')>Declining Balance (Saldo Menurun)</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Umur Ekonomis (Bulan)</label>
                                    <input type="number" name="depreciation_useful_life_months" min="1" max="1200" class="form-control" value="{{ app_setting('depreciation_useful_life_months', 60) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Nilai Residu Default (%)</label>
                                    <input type="number" name="depreciation_salvage_percent" min="0" max="100" step="0.5" class="form-control" value="{{ app_setting('depreciation_salvage_percent', 10) }}">
                                </div>
                            </div>

                            <hr>
                            <h4 class="mb-2">Pengaturan Cetak Stiker QR / Barcode</h4>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Ukuran Kertas / Layout Stiker</label>
                                    <select name="label_paper" class="form-select">
                                        <option value="a4_3col" @selected(app_setting('label_paper', 'a4_3col') === 'a4_3col')>A4 Standard (3 Kolom)</option>
                                        <option value="a4_2col" @selected(app_setting('label_paper') === 'a4_2col')>A4 Besar (2 Kolom)</option>
                                        <option value="thermal_50x30" @selected(app_setting('label_paper') === 'thermal_50x30')>Label Thermal 50 × 30 mm</option>
                                        <option value="thermal_70x40" @selected(app_setting('label_paper') === 'thermal_70x40')>Label Thermal 70 × 40 mm</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <div class="row g-2">
                                        @foreach([
                                            'label_show_logo' => 'Tampilkan Logo / Nama Perusahaan',
                                            'label_show_tag' => 'Tampilkan Kode Aset',
                                            'label_show_name' => 'Tampilkan Nama Aset',
                                            'label_show_category' => 'Tampilkan Kategori',
                                            'label_show_serial' => 'Tampilkan Serial Number',
                                            'label_show_qr' => 'Tampilkan QR Code',
                                            'label_show_barcode' => 'Tampilkan Barcode 1D (Code128)',
                                        ] as $field => $text)
                                            <div class="col-md-6">
                                                <label class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1" @checked(app_setting($field, $field !== 'label_show_serial'))>
                                                    <span class="form-check-label">{{ $text }}</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- TAB 4: ALERTS & SMTP --}}
                        <div class="tab-pane" id="settings-alert">
                            <h4 class="mb-2">Aturan Pengingat Otomatis (Alert Rules)</h4>
                            <div class="table-responsive mb-4">
                                <table class="table table-vcenter">
                                    <thead>
                                        <tr><th>Jenis Pengingat</th><th style="width:110px;">H-Hari</th><th>Dashboard</th><th>Email</th><th>Aktif</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach($alerts as $alert)
                                            <tr>
                                                <td>
                                                    <div class="fw-medium">{{ $alert->label }}</div>
                                                    <div class="text-secondary small"><code>{{ $alert->event_key }}</code></div>
                                                </td>
                                                <td><input class="form-control form-control-sm" name="alerts[{{ $alert->id }}][days_before]" type="number" min="0" max="365" value="{{ $alert->days_before }}"></td>
                                                <td><input type="checkbox" class="form-check-input" name="alerts[{{ $alert->id }}][dashboard_enabled]" @checked($alert->dashboard_enabled)></td>
                                                <td><input type="checkbox" class="form-check-input" name="alerts[{{ $alert->id }}][email_enabled]" @checked($alert->email_enabled)></td>
                                                <td><input type="checkbox" class="form-check-input" name="alerts[{{ $alert->id }}][is_active]" @checked($alert->is_active)></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <h4 class="mb-2">Konfigurasi Email SMTP</h4>
                            <div class="row g-3">
                                <div class="col-md-8"><label class="form-label">SMTP Host</label><input name="smtp_host" class="form-control" value="{{ app_setting('smtp_host') }}" placeholder="smtp.gmail.com"></div>
                                <div class="col-md-4"><label class="form-label">Port</label><input name="smtp_port" type="number" class="form-control" value="{{ app_setting('smtp_port', 587) }}"></div>
                                <div class="col-md-6"><label class="form-label">Username</label><input name="smtp_username" class="form-control" value="{{ app_setting('smtp_username') }}"></div>
                                <div class="col-md-6"><label class="form-label">Password SMTP</label><input name="smtp_password" type="password" class="form-control" placeholder="Kosongkan jika tidak diubah"></div>
                                <div class="col-md-4">
                                    <label class="form-label">Enkripsi</label>
                                    <select name="smtp_encryption" class="form-select">
                                        <option value="tls" @selected(app_setting('smtp_encryption', 'tls') === 'tls')>TLS</option>
                                        <option value="ssl" @selected(app_setting('smtp_encryption') === 'ssl')>SSL</option>
                                        <option value="none" @selected(app_setting('smtp_encryption') === 'none')>None</option>
                                    </select>
                                </div>
                                <div class="col-md-4"><label class="form-label">From Email</label><input name="mail_from_address" type="email" class="form-control" value="{{ app_setting('mail_from_address') }}"></div>
                                <div class="col-md-4"><label class="form-label">From Name</label><input name="mail_from_name" class="form-control" value="{{ app_setting('mail_from_name', app_setting('company_name')) }}"></div>
                            </div>
                            <div class="alert alert-info mt-3 mb-0 small">
                                <i class="ti ti-terminal-2 me-1"></i>Jalankan cron <code>php artisan schedule:run</code> atau perintah manual <code>php artisan assets:send-alerts</code> untuk mengirim email pengingat otomatis.
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button class="btn btn-primary" type="submit">
                        <i class="ti ti-device-floppy me-1"></i>Simpan Semua Pengaturan
                    </button>
                </div>
            </div>
        </form>

        {{-- STATUS LIST & CUSTOM FIELDS MANAGEMENT (OUTSIDE MAIN FORM!) --}}
        <div class="card mt-3">
            <div class="card-header">
                <h3 class="card-title">Daftar Custom Status Aset ({{ $statuses->count() }})</h3>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr><th>Nama Status</th><th>Key</th><th>Perilaku Siklus</th><th>Aset</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($statuses as $st)
                            <tr>
                                <td><span class="badge bg-{{ $st->color }}-lt">{{ $st->name }}</span></td>
                                <td><code>{{ $st->key }}</code></td>
                                <td>{{ str($st->behavior)->replace('_', ' ')->title() }} @if($st->is_terminal)<span class="badge bg-secondary-lt ms-1">Terminal</span>@endif</td>
                                <td>{{ $st->assets_count }}</td>
                                <td class="text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editStatusModal-{{ $st->id }}">Edit</button>
                                    @if(! in_array($st->key, ['available', 'in_use', 'maintenance', 'disposed'], true) && $st->assets_count === 0)
                                        <form method="post" action="{{ route('settings.statuses.destroy', $st) }}" class="d-inline" onsubmit="return confirm('Hapus status ini?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <h3 class="card-title">Dynamic Custom Fields per Kategori</h3>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr><th>Kategori</th><th>Nama Field</th><th>Key</th><th>Tipe</th><th>Wajib</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($categories as $category)
                            @foreach($category->fields as $field)
                                <tr>
                                    <td><span class="badge bg-azure-lt">{{ $category->name }}</span></td>
                                    <td class="fw-medium">{{ $field->name }}</td>
                                    <td><code>{{ $field->key }}</code></td>
                                    <td>{{ strtoupper($field->type) }} @if($field->options)<div class="small text-secondary">{{ implode(', ', $field->options) }}</div>@endif</td>
                                    <td>{!! $field->is_required ? '<span class="badge bg-red-lt">Ya</span>' : '<span class="text-secondary">Tidak</span>' !!}</td>
                                    <td class="text-nowrap">
                                        <form method="post" action="{{ route('settings.fields.destroy', $field) }}" class="d-inline" onsubmit="return confirm('Hapus custom field ini?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- RIGHT SIDEBAR FORMS (INDEPENDENT FORMS - NOT NESTED!) --}}
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-tag-plus me-1"></i>Tambah Status Custom</h3></div>
            <div class="card-body">
                <form method="post" action="{{ route('settings.statuses.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label required">Nama Status</label>
                        <input name="name" class="form-control" placeholder="Contoh: Menunggu Lelang" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label required">Key Unik</label>
                        <input name="key" class="form-control font-monospace" placeholder="menunggu_lelang" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Perilaku Siklus Hidup</label>
                        <select name="behavior" class="form-select">
                            <option value="available">Tersedia (Available)</option>
                            <option value="in_use">Dipakai (In Use)</option>
                            <option value="maintenance">Maintenance / Karantina</option>
                            <option value="disposed">Diarsipkan / Disposed</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Warna Badge</label>
                        <select name="color" class="form-select">
                            @foreach(['primary','success','warning','danger','info','purple','orange','teal','secondary'] as $col)
                                <option value="{{ $col }}">{{ ucfirst($col) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-outline-primary w-100" type="submit"><i class="ti ti-plus me-1"></i>Tambah Status</button>
                </form>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-forms me-1"></i>Tambah Dynamic Custom Field</h3></div>
            <div class="card-body">
                <form method="post" action="{{ route('settings.fields.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label required">Kategori Aset</label>
                        <select name="category_id" class="form-select select2" required>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label required">Label Field</label>
                        <input name="name" class="form-control" placeholder="Contoh: Masa Berlaku STNK" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label required">Key Field</label>
                        <input name="key" class="form-control font-monospace" placeholder="stnk_expiry" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Tipe Input</label>
                        <select name="type" class="form-select" id="customFieldType">
                            <option value="text">Text</option>
                            <option value="number">Number</option>
                            <option value="date">Date (juga memicu pengingat jatuh tempo)</option>
                            <option value="select">Select2 Dropdown</option>
                            <option value="checkbox">Checkbox</option>
                            <option value="file">File Attachment</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Opsi Dropdown (pisahkan dengan koma)</label>
                        <input name="options" class="form-control" placeholder="8 GB, 16 GB, 32 GB">
                    </div>
                    <label class="form-check mb-3">
                        <input name="is_required" type="checkbox" value="1" class="form-check-input">
                        <span class="form-check-label">Wajib diisi saat registrasi aset</span>
                    </label>
                    <button class="btn btn-outline-primary w-100" type="submit"><i class="ti ti-plus me-1"></i>Tambah Custom Field</button>
                </form>
            </div>
        </div>
    </div>
</div>

@foreach($statuses as $st)
<div class="modal fade" id="editStatusModal-{{ $st->id }}" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="{{ route('settings.statuses.update', $st) }}" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title">Edit Status: {{ $st->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label required">Nama</label><input name="name" class="form-control" value="{{ $st->name }}" required></div>
                <div class="mb-3">
                    <label class="form-label">Perilaku Siklus</label>
                    <select name="behavior" class="form-select">
                        @foreach(['available' => 'Tersedia', 'in_use' => 'Dipakai', 'maintenance' => 'Maintenance', 'disposed' => 'Disposed / Terminal'] as $bk => $bl)
                            <option value="{{ $bk }}" @selected($st->behavior === $bk)>{{ $bl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label">Warna Badge</label>
                    <select name="color" class="form-select">
                        @foreach(['primary','success','warning','danger','info','purple','orange','teal','secondary'] as $col)
                            <option value="{{ $col }}" @selected($st->color === $col)>{{ ucfirst($col) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endforeach
@endsection

@push('scripts')
<script>
(() => {
    const fmt = document.getElementById('tagFormatInput');
    const pre = document.getElementById('tagPrefixInput');
    const badge = document.getElementById('tagPreviewBadge');
    function refreshPreview() {
        if (!fmt || !pre || !badge) return;
        const year = String(new Date().getFullYear());
        const month = String(new Date().getMonth() + 1).padStart(2, '0');
        let out = (fmt.value || '')
            .replaceAll('{PREFIX}', (pre.value || 'AST').toUpperCase())
            .replaceAll('{BRANCH}', 'JKT').replaceAll('{CABANG}', 'JKT')
            .replaceAll('{CATEGORY}', 'IT').replaceAll('{KATEGORI}', 'IT')
            .replaceAll('{YYYY}', year).replaceAll('{YY}', year.slice(-2)).replaceAll('{MM}', month)
            .replace(/\{SEQ(?::(\d+))?\}/g, (_, n) => '1'.padStart(Math.min(12, parseInt(n || '4', 10)), '0'));
        badge.textContent = out.toUpperCase();
    }
    fmt?.addEventListener('input', refreshPreview);
    pre?.addEventListener('input', refreshPreview);
})();
</script>
@endpush
