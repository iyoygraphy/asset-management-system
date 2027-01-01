<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    private static ?array $settingsCache = null;
    protected $table = 'app_settings';
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            if (self::$settingsCache === null) self::$settingsCache = Schema::hasTable('app_settings') ? static::query()->pluck('value','key')->all() : [];
            $value = self::$settingsCache[$key] ?? null;
            if ($value === null) return $default;
            $decoded = json_decode($value, true);
            return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function flushCache(): void
    {
        self::$settingsCache = null;
    }

    public static function put(string $key, mixed $value): void
    {
        $stored=is_string($value)?$value:json_encode($value);static::query()->updateOrCreate(['key' => $key], ['value' => $stored]);self::$settingsCache??=[];self::$settingsCache[$key]=$stored;
    }
}
