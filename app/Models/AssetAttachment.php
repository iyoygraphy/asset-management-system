<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AssetAttachment extends Model { protected $fillable = ['asset_id','label','path','mime_type','uploaded_by']; }
