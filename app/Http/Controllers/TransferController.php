<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetEvent;
use App\Models\AssetTransfer;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Room;
use App\Services\AssetScopeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransferController extends Controller
{
    private function ensureEnabled(): void
    {
        abort_unless(feature_enabled('transfers', true), 403, __('app.messages.module_disabled'));
    }

    public function index(Request $request)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('transfers.view'), 403);

        $query = AssetTransfer::with(['assets', 'source', 'destination', 'fromDepartment', 'toDepartment', 'fromRoom', 'toRoom', 'creator'])->latest();
        if (! auth()->user()->hasRole('Super Admin') && auth()->user()->branch_id) {
            $query->where(fn ($q) => $q->where('from_branch_id', auth()->user()->branch_id)->orWhere('to_branch_id', auth()->user()->branch_id));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return view('operations.transfers', [
            'transfers' => $query->limit(250)->get(),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::with('branch')->where('is_active', true)->orderBy('name')->get(),
            'rooms' => Room::with(['branch', 'building'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('transfers.create'), 403);

        $data = $request->validate([
            'from_branch_id' => ['required', 'exists:branches,id'],
            'to_branch_id' => ['required', 'exists:branches,id'],
            'to_department_id' => ['nullable', 'exists:departments,id'],
            'to_room_id' => ['nullable', 'exists:rooms,id'],
            'asset_ids' => ['required', 'array', 'min:1'],
            'asset_ids.*' => ['exists:assets,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ((int) $data['from_branch_id'] === (int) $data['to_branch_id'] && empty($data['to_department_id']) && empty($data['to_room_id'])) {
            return back()->withErrors(['to_branch_id' => 'Jika cabang tujuan sama, pilih departemen atau ruangan tujuan mutasi.'])->withInput();
        }

        if (! auth()->user()->hasRole('Super Admin') && auth()->user()->branch_id && (int) $data['from_branch_id'] !== (int) auth()->user()->branch_id) {
            abort(403, 'Anda hanya dapat mengajukan mutasi dari cabang scope Anda.');
        }

        return DB::transaction(function () use ($data) {
            $assets = app(AssetScopeService::class)->apply(Asset::with('status')->whereIn('id', $data['asset_ids']))->lockForUpdate()->get();
            if ($assets->count() !== count($data['asset_ids'])) {
                abort(403);
            }
            if ($assets->contains(fn (Asset $a) => (bool) $a->status?->is_terminal)) {
                return back()->withErrors(['asset_ids' => 'Aset berstatus terminal / disposed tidak dapat dimutasi.'])->withInput();
            }
            if ($assets->contains(fn ($a) => (int) $a->branch_id !== (int) $data['from_branch_id'])) {
                return back()->withErrors(['asset_ids' => 'Semua aset harus berada di cabang asal yang dipilih.'])->withInput();
            }

            $approval = feature_enabled('approval_transfer', true);
            $first = $assets->first();
            $transfer = AssetTransfer::create([
                'number' => 'TRF-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'from_branch_id' => $data['from_branch_id'],
                'from_department_id' => $first?->department_id,
                'from_room_id' => $first?->room_id,
                'to_branch_id' => $data['to_branch_id'],
                'to_department_id' => $data['to_department_id'] ?? null,
                'to_room_id' => $data['to_room_id'] ?? null,
                'status' => $approval ? 'pending_approval' : 'in_transit',
                'created_by' => auth()->id(),
                'dispatched_at' => $approval ? null : now(),
                'notes' => $data['notes'] ?? null,
            ]);
            $transfer->assets()->sync($assets->pluck('id'));

            if (! $approval) {
                $this->logEvents($transfer, $assets, 'in_transit');
            }

            return redirect()->route('transfers.index')->with(
                'success',
                $approval ? 'Mutasi '.$transfer->number.' diajukan dan menunggu approval.' : 'Mutasi '.$transfer->number.' berstatus in transit.'
            );
        });
    }

    public function approve(AssetTransfer $transfer)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('transfers.approve'), 403);
        abort_unless($transfer->status === 'pending_approval', 409);
        $this->authorizeTransferScope($transfer);

        $transfer->update([
            'status' => 'in_transit',
            'approved_by' => auth()->id(),
            'dispatched_at' => now(),
        ]);
        $this->logEvents($transfer, $transfer->assets, 'in_transit');

        return back()->with('success', 'Mutasi '.$transfer->number.' disetujui dan berstatus in transit.');
    }

    public function reject(Request $request, AssetTransfer $transfer)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('transfers.approve'), 403);
        abort_unless($transfer->status === 'pending_approval', 409);
        $this->authorizeTransferScope($transfer);

        $reason = $request->validate(['rejection_reason' => ['nullable', 'string', 'max:500']])['rejection_reason'] ?? 'Ditolak approver';
        $transfer->update([
            'status' => 'rejected',
            'rejected_by' => auth()->id(),
            'rejection_reason' => $reason,
        ]);

        return back()->with('success', 'Pengajuan mutasi '.$transfer->number.' ditolak.');
    }

    public function receive(AssetTransfer $transfer)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('transfers.approve') || auth()->user()->can('transfers.edit'), 403);
        abort_unless($transfer->status === 'in_transit', 409);
        $this->authorizeTransferScope($transfer);

        DB::transaction(function () use ($transfer) {
            $transfer->load(['assets', 'destination', 'toDepartment', 'toRoom']);
            foreach ($transfer->assets as $asset) {
                $asset->update([
                    'branch_id' => $transfer->to_branch_id,
                    'department_id' => $transfer->to_department_id ?? $asset->department_id,
                    'room_id' => $transfer->to_room_id ?? $asset->room_id,
                ]);
                AssetEvent::create([
                    'asset_id' => $asset->id,
                    'user_id' => auth()->id(),
                    'event_type' => 'transfer_received',
                    'summary' => 'Mutasi '.$transfer->number.' diterima di '.implode(' · ', array_filter([$transfer->destination?->name, $transfer->toDepartment?->name, $transfer->toRoom?->name])),
                    'payload' => ['from_branch' => $transfer->from_branch_id, 'to_branch' => $transfer->to_branch_id],
                ]);
            }
            $transfer->update([
                'status' => 'received',
                'received_by' => auth()->id(),
                'received_at' => now(),
            ]);
        });

        return back()->with('success', 'Mutasi '.$transfer->number.' diterima. Lokasi aset telah diperbarui.');
    }

    public function pdf(AssetTransfer $transfer)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('transfers.view'), 403);
        $transfer->load(['assets.category', 'source', 'destination', 'fromDepartment', 'toDepartment', 'fromRoom', 'toRoom', 'creator', 'approver', 'receiver']);
        $this->authorizeTransferScope($transfer);

        return Pdf::loadView('operations.transfer-pdf', [
            'transfer' => $transfer,
            'business' => business_profile(),
        ])->setPaper('a4')->download($transfer->number.'.pdf');
    }

    private function logEvents(AssetTransfer $transfer, $assets, string $status): void
    {
        foreach ($assets as $asset) {
            AssetEvent::create([
                'asset_id' => $asset->id,
                'user_id' => auth()->id(),
                'event_type' => 'transfer',
                'summary' => 'Mutasi '.$transfer->number.' berstatus '.$status,
                'payload' => ['from' => $transfer->from_branch_id, 'to' => $transfer->to_branch_id],
            ]);
        }
    }

    private function authorizeTransferScope(AssetTransfer $transfer): void
    {
        $user = auth()->user();
        if (! $user->hasRole('Super Admin') && $user->branch_id && ! in_array((int) $user->branch_id, [(int) $transfer->from_branch_id, (int) $transfer->to_branch_id], true)) {
            abort(403);
        }
    }
}
