<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Disposal extends Model
{
    protected $fillable = [
        'number', 'asset_id', 'reason', 'notes', 'sale_value', 'disposed_at',
        'status', 'document_path', 'requested_by', 'approved_by', 'rejected_by', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'sale_value' => 'decimal:2',
            'disposed_at' => 'date',
        ];
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
