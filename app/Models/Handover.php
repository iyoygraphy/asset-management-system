<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Handover extends Model
{
    protected $fillable = [
        'number', 'employee_id', 'room_id', 'created_by', 'approved_by', 'approved_at',
        'rejected_by', 'rejection_reason', 'type', 'status', 'due_back_at',
        'condition_before', 'condition_after', 'signature_path', 'evidence_path',
        'auto_maintenance_ticket_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'due_back_at' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function assets()
    {
        return $this->belongsToMany(Asset::class, 'handover_assets');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function maintenanceTicket()
    {
        return $this->belongsTo(MaintenanceTicket::class, 'auto_maintenance_ticket_id');
    }
}
