<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AssetEvent extends Model { protected $fillable = ['asset_id','user_id','event_type','summary','payload']; protected function casts(): array { return ['payload'=>'array']; } public function asset(){return $this->belongsTo(Asset::class);} public function user(){return $this->belongsTo(User::class);} }
