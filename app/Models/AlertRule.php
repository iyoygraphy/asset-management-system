<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AlertRule extends Model { protected $fillable = ['event_key','label','days_before','email_enabled','dashboard_enabled','is_active']; protected function casts(): array { return ['email_enabled'=>'boolean','dashboard_enabled'=>'boolean','is_active'=>'boolean']; } }
