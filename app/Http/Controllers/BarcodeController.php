<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Services\AssetScopeService;
use Illuminate\Http\Request;

class BarcodeController extends Controller
{
    public function labels(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('assets.export') || auth()->user()->can('assets.view'), 403);

        $ids = collect($request->input('ids', []))->map(fn ($id) => (int) $id)->filter()->take(120);
        abort_if($ids->isEmpty(), 422, 'Pilih setidaknya satu aset untuk dicetak labelnya.');

        $assets = app(AssetScopeService::class)
            ->apply(Asset::with(['category', 'status', 'branch', 'room'])->whereIn('id', $ids))
            ->get();

        $config = [
            'paper' => $request->query('paper', (string) app_setting('label_paper', 'a4_3col')),
            'show_logo' => (bool) app_setting('label_show_logo', true),
            'show_tag' => (bool) app_setting('label_show_tag', true),
            'show_name' => (bool) app_setting('label_show_name', true),
            'show_category' => (bool) app_setting('label_show_category', true),
            'show_serial' => (bool) app_setting('label_show_serial', false),
            'show_qr' => (bool) app_setting('label_show_qr', true),
            'show_barcode' => (bool) app_setting('label_show_barcode', true),
        ];

        return view('assets.labels', compact('assets', 'config'));
    }
}
