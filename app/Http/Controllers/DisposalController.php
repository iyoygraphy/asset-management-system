<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetEvent;
use App\Models\AssetStatus;
use App\Models\Disposal;
use App\Services\AssetScopeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DisposalController extends Controller
{
    private function ensureEnabled(): void
    {
        abort_unless(feature_enabled('disposals', true), 403, __('app.messages.module_disabled'));
    }

    public function index()
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('disposals.view'), 403);

        $disposals = Disposal::with(['asset.category', 'asset.branch', 'requester', 'approver'])
            ->whereHas('asset', fn ($q) => app(AssetScopeService::class)->apply($q))
            ->latest()
            ->limit(250)
            ->get();

        return view('operations.disposals', compact('disposals'));
    }

    public function store(Request $request)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('disposals.create'), 403);

        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'reason' => ['required', 'string', 'max:190'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'sale_value' => ['nullable', 'numeric', 'min:0'],
            'disposed_at' => ['nullable', 'date'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);

        $asset = app(AssetScopeService::class)->apply(Asset::with('status')->whereKey($data['asset_id']))->firstOrFail();
        if ($asset->status?->is_terminal) {
            return back()->withErrors(['asset_id' => 'Aset ini sudah dalam status terminal / disposed.'])->withInput();
        }
        if (Disposal::where('asset_id', $asset->id)->where('status', 'pending')->exists()) {
            return back()->withErrors(['asset_id' => 'Aset ini sudah memiliki pengajuan disposal yang menunggu approval.'])->withInput();
        }

        $needsApproval = feature_enabled('approval_disposal', true);
        $payload = [
            'number' => 'DSP-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
            'asset_id' => $asset->id,
            'reason' => $data['reason'],
            'notes' => $data['notes'] ?? null,
            'sale_value' => $data['sale_value'] ?? 0,
            'disposed_at' => $data['disposed_at'] ?? now(),
            'status' => $needsApproval ? 'pending' : 'approved',
            'requested_by' => auth()->id(),
            'approved_by' => $needsApproval ? null : auth()->id(),
        ];

        if ($request->hasFile('document')) {
            $payload['document_path'] = $request->file('document')->store('disposals', 'public');
        }

        $disposal = DB::transaction(function () use ($payload) {
            $disposal = Disposal::create($payload);
            if ($disposal->status === 'approved') {
                $this->finalizeDisposal($disposal);
            }

            return $disposal;
        });

        return back()->with(
            'success',
            $needsApproval
                ? 'Pengajuan disposal '.$disposal->number.' dicatat dan menunggu approval.'
                : 'Penghapusan aset '.$disposal->number.' telah diproses dan status aset dikunci.'
        );
    }

    public function approve(Disposal $disposal)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('disposals.approve'), 403);
        abort_unless(app(AssetScopeService::class)->apply(Asset::whereKey($disposal->asset_id))->exists(), 403);
        abort_unless($disposal->status === 'pending', 409);

        DB::transaction(function () use ($disposal) {
            $disposal->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'disposed_at' => $disposal->disposed_at ?? now(),
            ]);
            $this->finalizeDisposal($disposal);
        });

        return back()->with('success', 'Disposal '.$disposal->number.' disetujui. Status aset dikunci menjadi Disposed.');
    }

    public function reject(Request $request, Disposal $disposal)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('disposals.approve'), 403);
        abort_unless(app(AssetScopeService::class)->apply(Asset::whereKey($disposal->asset_id))->exists(), 403);
        abort_unless($disposal->status === 'pending', 409);

        $reason = $request->validate(['rejection_reason' => ['nullable', 'string', 'max:500']])['rejection_reason'] ?? 'Ditolak approver';
        $disposal->update([
            'status' => 'rejected',
            'rejected_by' => auth()->id(),
            'rejection_reason' => $reason,
        ]);

        return back()->with('success', 'Pengajuan disposal '.$disposal->number.' ditolak.');
    }

    public function pdf(Disposal $disposal)
    {
        $this->ensureEnabled();
        abort_unless(auth()->user()->hasRole('Super Admin') || auth()->user()->can('disposals.view'), 403);
        abort_unless(app(AssetScopeService::class)->apply(Asset::whereKey($disposal->asset_id))->exists(), 403);

        $disposal->load(['asset.category', 'asset.branch', 'requester', 'approver']);

        return Pdf::loadView('operations.disposal-pdf', [
            'disposal' => $disposal,
            'business' => business_profile(),
        ])->setPaper('a4')->download($disposal->number.'.pdf');
    }

    private function finalizeDisposal(Disposal $disposal): void
    {
        $status = AssetStatus::where('behavior', 'disposed')->first();
        $disposal->asset->update([
            'status_id' => $status?->id ?? $disposal->asset->status_id,
            'employee_id' => null,
        ]);
        AssetEvent::create([
            'asset_id' => $disposal->asset_id,
            'user_id' => auth()->id(),
            'event_type' => 'disposal',
            'summary' => 'Aset dihapus/disposed ('.$disposal->number.') — alasan: '.$disposal->reason,
            'payload' => ['number' => $disposal->number, 'reason' => $disposal->reason, 'sale_value' => $disposal->sale_value],
        ]);
    }
}
