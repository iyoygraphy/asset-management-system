<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetCategory extends Model
{
    protected $fillable = [
        'code', 'name', 'description', 'depreciation_method',
        'useful_life_months', 'salvage_value', 'use_global_depreciation', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'salvage_value' => 'decimal:2',
            'use_global_depreciation' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function assets()
    {
        return $this->hasMany(Asset::class, 'category_id');
    }

    public function fields()
    {
        return $this->hasMany(AssetCustomField::class, 'category_id')->orderBy('sort_order')->orderBy('id');
    }
}
