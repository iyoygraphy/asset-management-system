<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditSession extends Model
{
    protected $fillable = [
        'number', 'name', 'branch_id', 'department_id', 'room_id', 'category_id',
        'status', 'starts_at', 'ends_at', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public function results()
    {
        return $this->hasMany(AuditResult::class);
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

    public function category()
    {
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
