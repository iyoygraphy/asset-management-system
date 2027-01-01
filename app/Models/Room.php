<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['branch_id', 'building_id', 'code', 'name'];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }
}
