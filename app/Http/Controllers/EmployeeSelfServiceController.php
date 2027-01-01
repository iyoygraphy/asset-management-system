<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetEvent;
use App\Models\Handover;
use App\Models\MaintenanceTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EmployeeSelfServiceController extends Controller
{
    public function index()
    {
        abort_unless(feature_enabled('self_service', true), 403, __('app.messages.module_disabled'));

        $user = auth()->user();
        $employee = $user->employee;

        $assets = $employee
            ? Asset::with(['category', 'status', 'branch', 'room', 'brand', 'assetModel'])
                ->where('employee_id', $employee->id)
                ->orderBy('asset_tag')
                ->get()
            : collect();

        $handovers = $employee
            ? Handover::with(['assets'])
                ->where('employee_id', $employee->id)
                ->latest()
                ->limit(20)
                ->get()
            : collect();

        return view('self-service.index', compact('employee', 'assets', 'handovers'));
    }

    public function reportIssue(Request $request)
    {
        abort_unless(feature_enabled('self_service', true) && feature_enabled('maintenance', true), 403);

        $employee = auth()->user()->employee;
        abort_unless($employee, 403, 'Akun Anda belum terhubung dengan data karyawan.');

        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $asset = Asset::whereKey($data['asset_id'])->where('employee_id', $employee->id)->firstOrFail();

        $ticket = MaintenanceTicket::create([
            'number' => 'MNT-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
            'asset_id' => $asset->id,
            'type' => 'corrective',
            'recurrence' => 'none',
            'status' => 'open',
            'title' => $data['title'],
            'description' => $data['description'] ?? 'Dilaporkan melalui Employee Self-Service oleh '.$employee->name,
            'scheduled_at' => now(),
            'cost' => 0,
            'created_by' => auth()->id(),
        ]);

        AssetEvent::create([
            'asset_id' => $asset->id,
            'user_id' => auth()->id(),
            'event_type' => 'maintenance',
            'summary' => 'Laporan kendala '.$ticket->number.' dari karyawan '.$employee->name,
        ]);

        return back()->with('success', 'Laporan kendala berhasil dikirim dengan nomor tiket '.$ticket->number.'.');
    }
}
