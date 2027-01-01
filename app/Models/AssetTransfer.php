<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetTransfer extends Model
{
    protected $fillable = [
        'number', 'from_branch_id', 'from_department_id', 'from_room_id',
        'to_branch_id', 'to_department_id', 'to_room_id', 'status',
        'created_by', 'approved_by', 'received_by', 'rejected_by',
        'rejection_reason', 'notes', 'dispatched_at', 'received_at',
    ];

    protected function casts(): array
    {
        return [
            'dispatched_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function assets()
    {
        return $this->belongsToMany(Asset::class, 'asset_transfer_items');
    }

    public function source()
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function destination()
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function fromDepartment()
    {
        return $this->belongsTo(Department::class, 'from_department_id');
    }

    public function toDepartment()
    {
        return $this->belongsTo(Department::class, 'to_department_id');
    }

    public function fromRoom()
    {
        return $this->belongsTo(Room::class, 'from_room_id');
    }

    public function toRoom()
    {
        return $this->belongsTo(Room::class, 'to_room_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
