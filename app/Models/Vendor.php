<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    protected $fillable = ['name', 'contact_name', 'email', 'phone', 'address'];

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }
}
