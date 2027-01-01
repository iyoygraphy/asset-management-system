<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetEvent;
use App\Models\AssetStatus;
use App\Models\Handover;
use App\Models\MaintenanceTicket;
use App\Services\AssetScopeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HandoverController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('handover.view'), 403);

        $query = Handover::with(['employee', 'room', 'assets', 'creator', 'approver', 'maintenanceTicket'])->latest();
        if (! auth()->user()->hasRole('Super Admin')) {
            $query->whereHas('assets', fn ($q) => app(AssetScopeService::class)->apply($q));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return view('operations.handovers', [
            'handovers' => $query->limit(250)->get(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('handover.create'), 403);

        $data = $request->validate([
            'type' => ['required', 'in:checkout,checkin'],
            'asset_ids' => ['required', 'array', 'min:1'],
            'asset_ids.*' => ['exists:assets,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'due_back_at' => ['nullable', 'date'],
            'condition_before' => ['nullable', 'string', 'max:80'],
            'condition_after' => ['nullable', 'string', 'max:80'],
            'create_maintenance' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'signature' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);

        if ($data['type'] === 'checkout' && empty($data['employee_id']) && empty($data['room_id'])) {
            return back()->withErrors(['employee_id' => 'Pilih karyawan penerima atau ruangan tujuan untuk Check-Out.'])->withInput();
        }
        if (feature_enabled('require_signature', false) && $data['type'] === 'checkout' && empty($data['signature'])) {
            return back()->withErrors(['signature' => 'Tanda tangan digital wajib diisi sesuai kebijakan perusahaan.'])->withInput();
        }
        if (feature_enabled('require_photo', false) && ! $request->hasFile('photo')) {
            return back()->withErrors(['photo' => 'Foto bukti kondisi wajib diunggah sesuai kebijakan perusahaan.'])->withInput();
        }

        $assets = app(AssetScopeService::class)->apply(Asset::with('status')->whereIn('id', $data['asset_ids']))->get();
        abort_if($assets->count() !== count($data['asset_ids']), 403, 'Sebagian aset berada di luar scope akses Anda.');

        if ($data['type'] === 'checkout' && $assets->contains(fn (Asset $asset) => (bool) $asset->status?->is_terminal)) {
            return back()->withErrors(['asset_ids' => 'Aset yang sudah berstatus terminal / disposed tidak dapat diserahkan.'])->withInput();
        }

        $signaturePath = null;
        if (! empty($data['signature']) && str_starts_with($data['signature'], 'data:image/')) {
            $raw = preg_replace('#^data:image/\w+;base64,#', '', $data['signature']);
            $signaturePath = 'signatures/'.Str::uuid().'.png';
            Storage::disk('public')->put($signaturePath, base64_decode($raw));
        }

        $photoPath = $request->file('photo')?->store('handover-evidence', 'public');
        $requiresApproval = $data['type'] === 'checkout' && feature_enabled('approval_handover', true);

        $handover = DB::transaction(function () use ($data, $assets, $signaturePath, $photoPath, $requiresApproval, $request) {
            $handover = Handover::create([
                'number' => 'BAST-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'employee_id' => $data['employee_id'] ?? ($data['type'] === 'checkin' ? $assets->first()?->employee_id : null),
                'room_id' => $data['room_id'] ?? null,
                'created_by' => auth()->id(),
                'type' => $data['type'],
                'status' => $requiresApproval ? 'pending' : 'completed',
                'due_back_at' => $data['due_back_at'] ?? null,
                'condition_before' => $data['type'] === 'checkout' ? ($data['condition_before'] ?? 'Baik') : null,
                'condition_after' => $data['type'] === 'checkin' ? ($data['condition_after'] ?? 'Baik') : null,
                'signature_path' => $signaturePath,
                'evidence_path' => $photoPath,
                'notes' => $data['notes'] ?? null,
            ]);

            $handover->assets()->sync($assets->pluck('id'));

            if (! $requiresApproval) {
                $this->applyHandover($handover, $assets, $request->boolean('create_maintenance'));
            }

            return $handover;
        });

        $msg = $requiresApproval
            ? 'BAST '.$handover->number.' berhasil diajukan dan menunggu approval.'
            : 'BAST '.$handover->number.' berhasil diproses.';
        if ($handover->auto_maintenance_ticket_id) {
            $msg .= ' Tiket Maintenance otomatis telah dibuat karena kondisi rusak.';
        }

        return back()->with('success', $msg);
    }

    public function approve(Handover $handover)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('handover.approve'), 403);
        abort_unless($handover->status === 'pending', 409);

        $handover->load('assets');
        abort_if($handover->assets->contains(fn ($asset) => ! app(AssetScopeService::class)->allows($asset)), 403);

        DB::transaction(function () use ($handover) {
            $handover->update([
                'status' => 'completed',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
            $this->applyHandover($handover, $handover->assets, false);
        });

        return back()->with('success', 'BAST '.$handover->number.' disetujui dan status aset diperbarui.');
    }

    public function reject(Request $request, Handover $handover)
    {
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('handover.approve'), 403);
        abort_unless($handover->status === 'pending', 409);

        $handover->load('assets');
        abort_if($handover->assets->contains(fn ($asset) => ! app(AssetScopeService::class)->allows($asset)), 403);

        $reason = $request->validate(['rejection_reason' => ['nullable', 'string', 'max:500']])['rejection_reason'] ?? 'Ditolak oleh approver';
        $handover->update([
            'status' => 'rejected',
            'rejected_by' => auth()->id(),
            'rejection_reason' => $reason,
        ]);

        return back()->with('success', 'Pengajuan BAST '.$handover->number.' ditolak.');
    }

    public function pdf(Handover $handover)
    {
        $user = auth()->user();
        $handover->load(['assets.category', 'employee.department', 'room.branch', 'creator', 'approver']);
        $isOwnEmployee = $user->employee && (int) $user->employee->id === (int) $handover->employee_id;

        abort_unless($user->hasRole('Super Admin') || $user->can('handover.view') || $isOwnEmployee, 403);
        if (! $isOwnEmployee) {
            abort_if($handover->assets->contains(fn ($asset) => ! app(AssetScopeService::class)->allows($asset)), 403);
        }

        return Pdf::loadView('operations.bast', [
            'handover' => $handover,
            'business' => business_profile(),
        ])->setPaper('a4')->download($handover->number.'.pdf');
    }

    private function applyHandover(Handover $handover, $assets, bool $triggerMaintenance): void
    {
        $isDamagedReturn = $handover->type === 'checkin'
            && in_array($handover->condition_after, ['Rusak ringan', 'Rusak berat'], true);

        $shouldCreateTicket = $isDamagedReturn && ($triggerMaintenance || $handover->condition_after === 'Rusak berat') && feature_enabled('maintenance', true);

        $targetBehavior = $handover->type === 'checkout'
            ? 'in_use'
            : ($shouldCreateTicket ? 'maintenance' : 'available');
        $status = AssetStatus::where('behavior', $targetBehavior)->first();

        $firstTicketId = null;
        foreach ($assets as $asset) {
            $asset->update([
                'employee_id' => $handover->type === 'checkout' ? $handover->employee_id : null,
                'room_id' => $handover->room_id ?? $asset->room_id,
                'status_id' => $status?->id ?? $asset->status_id,
            ]);

            AssetEvent::create([
                'asset_id' => $asset->id,
                'user_id' => auth()->id(),
                'event_type' => $handover->type,
                'summary' => $handover->type === 'checkout'
                    ? 'Aset diserahterimakan ('.$handover->number.') ke '.($handover->employee?->name ?? $handover->room?->name ?? 'Penerima')
                    : 'Aset dikembalikan ('.$handover->number.') — kondisi: '.($handover->condition_after ?? 'Baik'),
                'payload' => ['handover' => $handover->number],
            ]);

            if ($shouldCreateTicket) {
                $ticket = MaintenanceTicket::create([
                    'number' => 'MNT-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                    'asset_id' => $asset->id,
                    'type' => 'corrective',
                    'recurrence' => 'none',
                    'status' => 'open',
                    'title' => 'Perbaikan otomatis dari Check-In ('.$handover->condition_after.')',
                    'description' => 'Dipicu dari BAST Check-In '.$handover->number.'. Catatan: '.($handover->notes ?: '-'),
                    'scheduled_at' => now(),
                    'cost' => 0,
                    'created_by' => auth()->id(),
                ]);
                $firstTicketId ??= $ticket->id;

                AssetEvent::create([
                    'asset_id' => $asset->id,
                    'user_id' => auth()->id(),
                    'event_type' => 'maintenance',
                    'summary' => 'Tiket perbaikan otomatis '.$ticket->number.' dibuat dari Check-In rusak',
                ]);
            }
        }

        if ($firstTicketId) {
            $handover->update(['auto_maintenance_ticket_id' => $firstTicketId]);
        }
    }
}
