<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AssetCustomField extends Model { protected $fillable = ['category_id','name','key','type','options','is_required','sort_order']; protected function casts(): array { return ['options'=>'array','is_required'=>'boolean']; } }
