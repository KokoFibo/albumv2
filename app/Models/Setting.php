<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'app_settings';
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = [];

    public static function get(string $key, $default = null)
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function put(string $key, $value): void
    {
        static::query()->updateOrInsert(['key' => $key], ['value' => (string) $value]);
    }

    public static function defaultQuotaBytes(): int { return (int) static::get('default_quota_gb', config('album.default_quota_gb')) * 1073741824; }
    public static function inviteExpiryDays(): int { return (int) static::get('invite_expiry_days', config('album.invite_expiry_days')); }
}
