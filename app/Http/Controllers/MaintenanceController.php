<?php

namespace App\Http\Controllers;

use App\Models\AlertRule;
use App\Models\Asset;
use App\Models\AssetEvent;
use App\Models\AssetStatus;
use App\Models\MaintenanceTicket;
use App\Models\Vendor;
use App\Services\AssetScopeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MaintenanceController extends Controller
{
    private function ensureEnabled(): void
    {
        abort_unless(feature_enabled('maintenance', true), 403, __('app.messages.module_disabled'));
    }

    public function index(Request $request)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('maintenance.view'), 403);

        $ticketsQuery = MaintenanceTicket::with(['asset.branch', 'vendor', 'creator', 'approver'])
            ->whereHas('asset', fn ($q) => app(AssetScopeService::class)->apply($q));

        if ($request->filled('type')) {
            $ticketsQuery->where('type', $request->string('type'));
        }
        if ($request->filled('status')) {
            $ticketsQuery->where('status', $request->string('status'));
        }

        $warrantyDays = (int) (AlertRule::where('event_key', 'warranty')->value('days_before') ?? 30);
        $scopedAssets = app(AssetScopeService::class)->apply(Asset::query()->with(['branch', 'status', 'category']));
        $warrantyActive = (clone $scopedAssets)->whereDate('warranty_until', '>', now()->addDays($warrantyDays)->toDateString())->count();
        $warrantyExpiring = (clone $scopedAssets)->whereBetween('warranty_until', [now()->toDateString(), now()->addDays($warrantyDays)->toDateString()])->orderBy('warranty_until')->get();
        $warrantyExpired = (clone $scopedAssets)->whereDate('warranty_until', '<', now()->toDateString())->count();

        return view('operations.maintenance', [
            'tickets' => $ticketsQuery->latest()->limit(250)->get(),
            'vendors' => Vendor::orderBy('name')->get(),
            'threshold' => (float) app_setting('maintenance_approval_threshold', 2500000),
            'approvalEnabled' => feature_enabled('approval_maintenance', true),
            'warrantyActive' => $warrantyActive,
            'warrantyExpiring' => $warrantyExpiring,
            'warrantyExpired' => $warrantyExpired,
            'warrantyDays' => $warrantyDays,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('maintenance.create'), 403);

        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'type' => ['required', 'in:preventive,corrective'],
            'recurrence' => ['nullable', 'in:none,monthly,quarterly,semiannual,yearly'],
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'scheduled_at' => ['nullable', 'date'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);

        abort_unless(app(AssetScopeService::class)->apply(Asset::whereKey($data['asset_id']))->exists(), 403);

        $cost = (float) ($data['cost'] ?? 0);
        $threshold = (float) app_setting('maintenance_approval_threshold', 2500000);
        $needsApproval = feature_enabled('approval_maintenance', true) && $threshold > 0 && $cost >= $threshold;

        $payload = [
            'number' => 'MNT-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
            'asset_id' => $data['asset_id'],
            'vendor_id' => $data['vendor_id'] ?? null,
            'type' => $data['type'],
            'recurrence' => $data['type'] === 'preventive' ? ($data['recurrence'] ?? 'none') : 'none',
            'status' => $needsApproval ? 'pending_approval' : 'open',
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'scheduled_at' => $data['scheduled_at'] ?? now(),
            'cost' => $cost,
            'requires_approval' => $needsApproval,
            'created_by' => auth()->id(),
        ];

        if ($request->hasFile('receipt')) {
            $payload['receipt_path'] = $request->file('receipt')->store('maintenance', 'public');
        }

        $ticket = MaintenanceTicket::create($payload);
        $asset = Asset::findOrFail($data['asset_id']);

        if (! $needsApproval && $data['type'] === 'corrective') {
            $status = AssetStatus::where('behavior', 'maintenance')->first();
            if ($status) {
                $asset->update(['status_id' => $status->id]);
            }
        }

        AssetEvent::create([
            'asset_id' => $asset->id,
            'user_id' => auth()->id(),
            'event_type' => 'maintenance',
            'summary' => 'Tiket maintenance '.$ticket->number.' dibuat'.($needsApproval ? ' (menunggu approval biaya)' : ''),
            'payload' => ['cost' => $cost, 'type' => $ticket->type],
        ]);

        return back()->with(
            'success',
            $needsApproval
                ? 'Tiket '.$ticket->number.' dibuat dan menunggu approval karena biaya >= '.business_money($threshold).'.'
                : 'Tiket maintenance '.$ticket->number.' berhasil dibuat.'
        );
    }

    public function approve(MaintenanceTicket $ticket)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('maintenance.approve'), 403);
        abort_unless(app(AssetScopeService::class)->apply(Asset::whereKey($ticket->asset_id))->exists(), 403);
        abort_unless($ticket->status === 'pending_approval', 409);

        $ticket->update([
            'status' => 'open',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        if ($ticket->type === 'corrective') {
            $status = AssetStatus::where('behavior', 'maintenance')->first();
            if ($status) {
                $ticket->asset->update(['status_id' => $status->id]);
            }
        }

        AssetEvent::create([
            'asset_id' => $ticket->asset_id,
            'user_id' => auth()->id(),
            'event_type' => 'maintenance',
            'summary' => 'Biaya tiket '.$ticket->number.' ('.business_money($ticket->cost).') disetujui',
        ]);

        return back()->with('success', 'Tiket maintenance '.$ticket->number.' disetujui.');
    }

    public function reject(Request $request, MaintenanceTicket $ticket)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('maintenance.approve'), 403);
        abort_unless(app(AssetScopeService::class)->apply(Asset::whereKey($ticket->asset_id))->exists(), 403);
        abort_unless($ticket->status === 'pending_approval', 409);

        $reason = $request->validate(['rejection_reason' => ['nullable', 'string', 'max:500']])['rejection_reason'] ?? 'Ditolak approver';
        $ticket->update([
            'status' => 'rejected',
            'rejected_by' => auth()->id(),
            'rejection_reason' => $reason,
        ]);

        return back()->with('success', 'Tiket maintenance '.$ticket->number.' ditolak.');
    }

    public function update(Request $request, MaintenanceTicket $ticket)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('maintenance.edit'), 403);
        abort_unless(app(AssetScopeService::class)->apply(Asset::whereKey($ticket->asset_id))->exists(), 403);

        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,completed,cancelled'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'completed_at' => ['nullable', 'date'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);

        if ($ticket->status === 'pending_approval') {
            return back()->withErrors(['status' => 'Tiket masih menunggu approval biaya terlebih dahulu.']);
        }

        $updates = [
            'status' => $data['status'],
            'cost' => $data['cost'] ?? $ticket->cost,
        ];

        if ($request->hasFile('receipt')) {
            $updates['receipt_path'] = $request->file('receipt')->store('maintenance', 'public');
        }
        if ($data['status'] === 'in_progress' && ! $ticket->started_at) {
            $updates['started_at'] = now();
            $status = AssetStatus::where('behavior', 'maintenance')->first();
            if ($status) {
                $ticket->asset->update(['status_id' => $status->id]);
            }
        }
        if ($data['status'] === 'completed') {
            $completedAt = ! empty($data['completed_at']) ? Carbon::parse($data['completed_at']) : now();
            $updates['completed_at'] = $completedAt;

            // Compute next scheduled date for preventive recurring maintenance
            if ($ticket->type === 'preventive' && $ticket->recurrence && $ticket->recurrence !== 'none' && ! $ticket->next_scheduled_at) {
                $nextDate = match ($ticket->recurrence) {
                    'monthly' => $completedAt->copy()->addMonth(),
                    'quarterly' => $completedAt->copy()->addMonths(3),
                    'semiannual' => $completedAt->copy()->addMonths(6),
                    'yearly' => $completedAt->copy()->addYear(),
                    default => null,
                };
                if ($nextDate) {
                    $updates['next_scheduled_at'] = $nextDate;
                    MaintenanceTicket::create([
                        'number' => 'MNT-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                        'asset_id' => $ticket->asset_id,
                        'vendor_id' => $ticket->vendor_id,
                        'type' => 'preventive',
                        'recurrence' => $ticket->recurrence,
                        'status' => 'open',
                        'title' => $ticket->title.' (Jadwal Berikutnya)',
                        'description' => $ticket->description,
                        'scheduled_at' => $nextDate,
                        'cost' => 0,
                        'created_by' => auth()->id(),
                    ]);
                }
            }

            // Restore asset status cleanly
            $targetBehavior = $ticket->asset->employee_id ? 'in_use' : 'available';
            $restoreStatus = AssetStatus::where('behavior', $targetBehavior)->first();
            if ($restoreStatus) {
                $ticket->asset->update(['status_id' => $restoreStatus->id]);
            }
        }

        $ticket->update($updates);

        AssetEvent::create([
            'asset_id' => $ticket->asset_id,
            'user_id' => auth()->id(),
            'event_type' => 'maintenance',
            'summary' => 'Tiket '.$ticket->number.' diperbarui ke '.$data['status'].' (Biaya: '.business_money($updates['cost']).')',
        ]);

        return back()->with('success', 'Tiket '.$ticket->number.' berhasil diperbarui.');
    }
}
