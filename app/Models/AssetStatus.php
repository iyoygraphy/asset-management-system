<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetStatus extends Model
{
    protected $fillable = ['name', 'key', 'color', 'behavior', 'is_terminal', 'sort_order'];

    protected function casts(): array
    {
        return ['is_terminal' => 'boolean'];
    }

    public function assets()
    {
        return $this->hasMany(Asset::class, 'status_id');
    }
}
