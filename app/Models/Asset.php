<?php

namespace App\Models;

use App\Services\DepreciationService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[Fillable([
    'asset_tag', 'name', 'serial_number', 'barcode', 'category_id', 'status_id',
    'branch_id', 'department_id', 'room_id', 'employee_id', 'vendor_id', 'brand_id',
    'model_id', 'invoice_number', 'purchase_date', 'purchase_cost', 'warranty_until',
    'photo_path', 'specifications', 'notes', 'created_by',
])]
class Asset extends Model
{
    use SoftDeletes, LogsActivity;

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'warranty_until' => 'date',
            'purchase_cost' => 'decimal:2',
            'specifications' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function category()
    {
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    public function status()
    {
        return $this->belongsTo(AssetStatus::class, 'status_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function assetModel()
    {
        return $this->belongsTo(AssetModel::class, 'model_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function events()
    {
        return $this->hasMany(AssetEvent::class)->latest();
    }

    public function attachments()
    {
        return $this->hasMany(AssetAttachment::class)->latest();
    }

    public function maintenanceTickets()
    {
        return $this->hasMany(MaintenanceTicket::class)->latest();
    }

    public function handovers()
    {
        return $this->belongsToMany(Handover::class, 'handover_assets')->latest();
    }

    public function transfers()
    {
        return $this->belongsToMany(AssetTransfer::class, 'asset_transfer_items')->latest();
    }

    public function disposals()
    {
        return $this->hasMany(Disposal::class)->latest();
    }

    public function auditResults()
    {
        return $this->hasMany(AuditResult::class)->latest();
    }

    public function bookValue(?\DateTimeInterface $asOf = null): float
    {
        return app(DepreciationService::class)->bookValue($this, $asOf);
    }

    public function accumulatedDepreciation(?\DateTimeInterface $asOf = null): float
    {
        return app(DepreciationService::class)->accumulatedDepreciation($this, $asOf);
    }

    public function depreciationSchedule(): array
    {
        return app(DepreciationService::class)->schedule($this);
    }

    public function totalMaintenanceCost(): float
    {
        if ($this->relationLoaded('maintenanceTickets')) {
            return round((float) $this->maintenanceTickets->whereNotIn('status', ['cancelled', 'rejected'])->sum('cost'), 2);
        }

        return round((float) $this->maintenanceTickets()->whereNotIn('status', ['cancelled', 'rejected'])->sum('cost'), 2);
    }

    public function totalCostOfOwnership(): float
    {
        return round((float) $this->purchase_cost + $this->totalMaintenanceCost(), 2);
    }

    public function warrantyStatus(): array
    {
        if (! $this->warranty_until) {
            return ['key' => 'none', 'label' => 'Tidak Ada', 'color' => 'secondary'];
        }
        $days = (int) now()->startOfDay()->diffInDays($this->warranty_until->startOfDay(), false);
        if ($days < 0) {
            return ['key' => 'expired', 'label' => 'Habis', 'color' => 'danger', 'days' => $days];
        }
        $threshold = (int) (AlertRule::where('event_key', 'warranty')->value('days_before') ?? 30);
        if ($days <= $threshold) {
            return ['key' => 'expiring', 'label' => 'Segera Berakhir ('.$days.' hari)', 'color' => 'warning', 'days' => $days];
        }

        return ['key' => 'active', 'label' => 'Aktif', 'color' => 'success', 'days' => $days];
    }
}
