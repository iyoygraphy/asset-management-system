<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #182433; line-height: 1.45; }
        .header { border-bottom: 2px solid #206bc4; padding-bottom: 10px; margin-bottom: 16px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { border: none; padding: 0; vertical-align: middle; }
        .logo { max-height: 52px; max-width: 170px; }
        h1 { font-size: 18px; margin: 0 0 3px; }
        h2 { font-size: 14px; text-transform: uppercase; text-align: center; margin: 14px 0; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th, table.items td { border: 1px solid #cbd5e1; padding: 7px; text-align: left; }
        table.items th { background: #eef2f7; }
        .sigs { width: 100%; border-collapse: collapse; margin-top: 32px; }
        .sigs td { border: 1px solid #cbd5e1; width: 33.3%; text-align: center; vertical-align: top; padding: 10px; height: 105px; }
        .sig-img { max-height: 55px; margin: 6px auto; display: block; }
        .footer { position: fixed; bottom: -10px; left: 0; right: 0; font-size: 9px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 4px; }
    </style>
</head>
<body>
@php
    $logoPath = ! empty($business['logo_light']) ? public_path('storage/'.$business['logo_light']) : null;
    $stampPath = ! empty($business['signature']) ? public_path('storage/'.$business['signature']) : null;
@endphp
<div class="header">
    <table class="header-table">
        <tr>
            <td>
                <h1>{{ $business['name'] }}</h1>
                @if(!empty($business['address']))<div>{{ $business['address'] }}</div>@endif
                <div>{{ implode(' · ', array_filter([$business['phone'] ?? '', $business['email'] ?? '', !empty($business['tax_id']) ? 'NPWP: '.$business['tax_id'] : ''])) }}</div>
            </td>
            <td style="text-align:right;width:180px;">
                @if($logoPath && file_exists($logoPath))<img class="logo" src="{{ $logoPath }}" alt="Logo">@endif
            </td>
        </tr>
    </table>
</div>

<h2>Surat Perintah Mutasi / Transfer Aset</h2>
<p>
    <strong>Nomor Mutasi:</strong> {{ $transfer->number }}<br>
    <strong>Tanggal Pengajuan:</strong> {{ format_app_date($transfer->created_at, true) }}<br>
    <strong>Lokasi Asal:</strong> {{ implode(' · ', array_filter([$transfer->source?->name, $transfer->fromDepartment?->name, $transfer->fromRoom?->name])) }}<br>
    <strong>Lokasi Tujuan:</strong> {{ implode(' · ', array_filter([$transfer->destination?->name, $transfer->toDepartment?->name, $transfer->toRoom?->name])) }}<br>
    <strong>Status:</strong> {{ strtoupper(str_replace('_', ' ', $transfer->status)) }}
</p>

<table class="items">
    <thead>
        <tr>
            <th style="width:30px;">No.</th>
            <th>Kode Aset</th>
            <th>Nama Aset</th>
            <th>Kategori</th>
            <th>Serial Number</th>
        </tr>
    </thead>
    <tbody>
        @foreach($transfer->assets as $i => $asset)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $asset->asset_tag }}</strong></td>
                <td>{{ $asset->name }}</td>
                <td>{{ $asset->category?->name ?? '—' }}</td>
                <td>{{ $asset->serial_number ?? '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

@if($transfer->notes)
    <p><strong>Catatan Mutasi:</strong> {{ $transfer->notes }}</p>
@endif

<table class="sigs">
    <tr>
        <td>
            <div>Diajukan Oleh,</div>
            <div style="height:58px;"></div>
            <strong>{{ $transfer->creator?->name ?? '—' }}</strong>
        </td>
        <td>
            <div>Disetujui Oleh,</div>
            @if($stampPath && file_exists($stampPath))
                <img class="sig-img" src="{{ $stampPath }}" alt="Stempel">
            @else
                <div style="height:58px;"></div>
            @endif
            <strong>{{ $transfer->approver?->name ?? 'Menunggu Approval' }}</strong>
        </td>
        <td>
            <div>Diterima Oleh,</div>
            <div style="height:58px;"></div>
            <strong>{{ $transfer->receiver?->name ?? 'Penerima Lokasi Tujuan' }}</strong>
        </td>
    </tr>
</table>

<div class="footer">{{ $business['footer'] }} · {{ $business['name'] }} · {{ $transfer->number }}</div>
</body>
</html>
