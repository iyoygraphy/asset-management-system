<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    protected $fillable = ['name'];

    public function models()
    {
        return $this->hasMany(AssetModel::class);
    }

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }
}
