<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #182433; line-height: 1.45; }
        .header { border-bottom: 2px solid #206bc4; padding-bottom: 12px; margin-bottom: 18px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { border: none; padding: 0; vertical-align: middle; }
        .logo { max-height: 54px; max-width: 170px; }
        h1 { font-size: 18px; margin: 0 0 3px; color: #0f172a; }
        h2 { font-size: 14px; text-transform: uppercase; letter-spacing: .5px; text-align: center; margin: 16px 0 12px; color: #1e293b; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta td { border: none; padding: 3px 4px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.items th, table.items td { border: 1px solid #cbd5e1; padding: 7px 8px; text-align: left; }
        table.items th { background: #eef2f7; font-weight: bold; }
        .signatures { width: 100%; border-collapse: collapse; margin-top: 32px; }
        .signatures td { border: 1px solid #cbd5e1; width: 50%; padding: 10px; vertical-align: top; text-align: center; height: 115px; }
        .sig-img { max-height: 62px; max-width: 170px; margin: 6px auto; display: block; }
        .evidence { margin-top: 14px; }
        .evidence img { max-height: 140px; border: 1px solid #cbd5e1; padding: 3px; }
        .footer { position: fixed; bottom: -10px; left: 0; right: 0; color: #64748b; font-size: 9px; border-top: 1px solid #e2e8f0; padding-top: 4px; }
    </style>
</head>
<body>
@php
    $logoPath = ! empty($business['logo_light']) ? public_path('storage/'.$business['logo_light']) : null;
    $stampPath = ! empty($business['signature']) ? public_path('storage/'.$business['signature']) : null;
    $recipientSig = ! empty($handover->signature_path) ? public_path('storage/'.$handover->signature_path) : null;
    $evidencePath = ! empty($handover->evidence_path) ? public_path('storage/'.$handover->evidence_path) : null;
@endphp
<div class="header">
    <table class="header-table">
        <tr>
            <td>
                <h1>{{ $business['name'] }}</h1>
                @if(!empty($business['address']))<div>{{ $business['address'] }}</div>@endif
                <div>
                    {{ implode(' · ', array_filter([
                        $business['phone'] ?? '',
                        $business['email'] ?? '',
                        $business['website'] ?? '',
                        !empty($business['tax_id']) ? 'NPWP: '.$business['tax_id'] : '',
                    ])) }}
                </div>
            </td>
            <td style="text-align:right;width:180px;">
                @if($logoPath && file_exists($logoPath))
                    <img class="logo" src="{{ $logoPath }}" alt="Logo">
                @endif
            </td>
        </tr>
    </table>
</div>

<h2>Berita Acara {{ $handover->type === 'checkout' ? 'Serah Terima Aset (Check-Out)' : 'Pengembalian Aset (Check-In)' }}</h2>

<table class="meta">
    <tr>
        <td style="width:18%;"><strong>Nomor Dokumen</strong></td>
        <td style="width:32%;">: {{ $handover->number }}</td>
        <td style="width:18%;"><strong>Tanggal</strong></td>
        <td style="width:32%;">: {{ format_app_date($handover->created_at, true) }}</td>
    </tr>
    <tr>
        <td><strong>Karyawan</strong></td>
        <td>: {{ $handover->employee?->name ?? '—' }} {{ $handover->employee?->employee_no ? '('.$handover->employee->employee_no.')' : '' }}</td>
        <td><strong>Lokasi / Ruangan</strong></td>
        <td>: {{ $handover->room ? implode(' · ', array_filter([$handover->room->branch?->name, $handover->room->name])) : '—' }}</td>
    </tr>
    <tr>
        <td><strong>Status Dokumen</strong></td>
        <td>: {{ strtoupper($handover->status) }}</td>
        <td><strong>Batas Pengembalian</strong></td>
        <td>: {{ $handover->due_back_at ? format_app_date($handover->due_back_at) : 'Permanen / Operasional' }}</td>
    </tr>
</table>

<p>Dengan ini dinyatakan bahwa aset perusahaan di bawah ini telah {{ $handover->type === 'checkout' ? 'diserahterimakan kepada pihak penerima' : 'dikembalikan kepada pengelola aset perusahaan' }} dalam kondisi tercatat sebagai berikut:</p>

<table class="items">
    <thead>
        <tr>
            <th style="width:32px;">No.</th>
            <th>Kode Aset</th>
            <th>Nama Aset</th>
            <th>Kategori</th>
            <th>Serial Number</th>
            <th>Kondisi</th>
        </tr>
    </thead>
    <tbody>
        @foreach($handover->assets as $i => $asset)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $asset->asset_tag }}</strong></td>
                <td>{{ $asset->name }}</td>
                <td>{{ $asset->category?->name ?? '—' }}</td>
                <td>{{ $asset->serial_number ?? '—' }}</td>
                <td>{{ $handover->type === 'checkout' ? ($handover->condition_before ?? 'Baik') : ($handover->condition_after ?? 'Baik') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

@if($handover->notes)
    <p><strong>Catatan:</strong> {{ $handover->notes }}</p>
@endif

@if($evidencePath && file_exists($evidencePath))
    <div class="evidence">
        <strong>Foto Bukti Kondisi:</strong><br>
        <img src="{{ $evidencePath }}" alt="Bukti Kondisi">
    </div>
@endif

<table class="signatures">
    <tr>
        <td>
            <div>{{ $handover->type === 'checkout' ? 'Diserahkan Oleh (Pengelola Aset),' : 'Diterima Kembali Oleh (Pengelola Aset),' }}</div>
            @if($stampPath && file_exists($stampPath))
                <img class="sig-img" src="{{ $stampPath }}" alt="Stempel">
            @else
                <div style="height:64px;"></div>
            @endif
            <strong>{{ $handover->creator?->name ?? 'Petugas Aset' }}</strong>
            @if($handover->approver)
                <div style="font-size:9px;color:#64748b;">Disetujui oleh: {{ $handover->approver->name }}</div>
            @endif
        </td>
        <td>
            <div>{{ $handover->type === 'checkout' ? 'Diterima Oleh (Pemegang Aset),' : 'Dikembalikan Oleh (Pemegang Aset),' }}</div>
            @if($recipientSig && file_exists($recipientSig))
                <img class="sig-img" src="{{ $recipientSig }}" alt="Tanda Tangan">
            @else
                <div style="height:64px;"></div>
            @endif
            <strong>{{ $handover->employee?->name ?? 'Penerima' }}</strong>
            @if($handover->employee?->department)
                <div style="font-size:9px;color:#64748b;">{{ $handover->employee->department->name }}</div>
            @endif
        </td>
    </tr>
</table>

<div class="footer">{{ $business['footer'] }} · {{ $business['name'] }} · Dokumen {{ $handover->number }}</div>
</body>
</html>
