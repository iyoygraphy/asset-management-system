<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Cetak Stiker QR/Barcode · {{ app_setting('company_name', config('app.name')) }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler.min.css">
    <style>
        body { background: #f8fafc; color: #0f172a; }
        .label-grid { display: grid; gap: 6mm; }
        .paper-a4_3col { grid-template-columns: repeat(3, 1fr); }
        .paper-a4_2col { grid-template-columns: repeat(2, 1fr); }
        .paper-thermal_50x30 { grid-template-columns: repeat(auto-fill, 50mm); }
        .paper-thermal_70x40 { grid-template-columns: repeat(auto-fill, 70mm); }
        .asset-label { background: #fff; border: 1px solid #94a3b8; border-radius: 6px; padding: 4mm; text-align: center; break-inside: avoid; page-break-inside: avoid; }
        .paper-thermal_50x30 .asset-label { width: 50mm; min-height: 30mm; padding: 2mm; font-size: 9px; }
        .paper-thermal_70x40 .asset-label { width: 70mm; min-height: 40mm; padding: 3mm; font-size: 10px; }
        .label-logo { max-height: 18px; max-width: 90px; object-fit: contain; margin-bottom: 2px; }
        .asset-label .qr { display: flex; justify-content: center; margin: 4px 0; }
        .asset-label .barcode { max-width: 92%; height: 28px; }
        .asset-label .tag { font-weight: 800; font-size: 12px; font-family: monospace; }
        .asset-label .name { font-size: 10px; color: #334155; }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .container-xl { max-width: 100%; padding: 0; }
        }
    </style>
</head>
<body>
@php
    $paper = $config['paper'] ?? 'a4_3col';
    $isThermal = str_starts_with($paper, 'thermal_');
    $qrSize = $paper === 'thermal_50x30' ? 54 : ($paper === 'thermal_70x40' ? 68 : 80);
@endphp
<div class="container-xl py-4">
    <div class="card mb-4 no-print">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="mb-0">Cetak Stiker QR / Barcode ({{ $assets->count() }} aset)</h2>
                <div class="text-secondary small">Layout default dapat diatur di Admin Control Center → Stiker QR.</div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <form method="get" class="d-flex gap-2">
                    @foreach($assets as $a)<input type="hidden" name="ids[]" value="{{ $a->id }}">@endforeach
                    <select name="paper" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="a4_3col" @selected($paper === 'a4_3col')>A4 (3 Kolom)</option>
                        <option value="a4_2col" @selected($paper === 'a4_2col')>A4 Besar (2 Kolom)</option>
                        <option value="thermal_50x30" @selected($paper === 'thermal_50x30')>Thermal 50 × 30 mm</option>
                        <option value="thermal_70x40" @selected($paper === 'thermal_70x40')>Thermal 70 × 40 mm</option>
                    </select>
                </form>
                <button class="btn btn-primary btn-sm" onclick="window.print()">Cetak Sekarang</button>
            </div>
        </div>
    </div>

    <div class="label-grid paper-{{ $paper }}">
        @foreach($assets as $asset)
            @php($code = $asset->barcode ?: $asset->asset_tag)
            <div class="asset-label">
                @if($config['show_logo'])
                    @if(app_setting('logo_light_path'))
                        <img class="label-logo" src="{{ asset('storage/'.app_setting('logo_light_path')) }}" alt="Logo"><br>
                    @else
                        <div class="small fw-semibold text-secondary">{{ app_setting('company_name', config('app.name')) }}</div>
                    @endif
                @endif
                @if($config['show_tag'])<div class="tag">{{ $asset->asset_tag }}</div>@endif
                @if($config['show_name'])<div class="name">{{ $asset->name }}</div>@endif
                @if($config['show_qr'])<div class="qr" id="qr-{{ $asset->id }}" data-value="{{ $code }}"></div>@endif
                @if($config['show_barcode'])<svg class="barcode" data-value="{{ $code }}"></svg>@endif
                @if($config['show_category'] || $config['show_serial'])
                    <div class="small text-secondary mt-1">
                        {{ implode(' · ', array_filter([
                            $config['show_category'] ? $asset->category?->name : null,
                            $config['show_serial'] ? ($asset->serial_number ? 'SN: '.$asset->serial_number : null) : null,
                        ])) }}
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.12.1/dist/JsBarcode.all.min.js"></script>
<script>
const qrSize = @json($qrSize);
document.querySelectorAll('.qr').forEach((el) => {
    new QRCode(el, { text: el.dataset.value, width: qrSize, height: qrSize });
});
document.querySelectorAll('svg.barcode').forEach((el) => {
    JsBarcode(el, el.dataset.value, { format: 'CODE128', height: 24, margin: 0, fontSize: 9 });
});
</script>
</body>
</html>
