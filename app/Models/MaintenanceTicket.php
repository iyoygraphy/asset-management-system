<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaintenanceTicket extends Model
{
    protected $fillable = [
        'number', 'asset_id', 'vendor_id', 'type', 'recurrence', 'status', 'title',
        'description', 'scheduled_at', 'started_at', 'completed_at', 'next_scheduled_at',
        'cost', 'requires_approval', 'receipt_path', 'created_by', 'approved_by',
        'approved_at', 'rejected_by', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'date',
            'started_at' => 'date',
            'completed_at' => 'date',
            'next_scheduled_at' => 'date',
            'approved_at' => 'datetime',
            'cost' => 'decimal:2',
            'requires_approval' => 'boolean',
        ];
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
