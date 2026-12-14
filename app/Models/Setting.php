<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $settings = self::cached();

        return $settings[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public static function cached(): array
    {
        return Cache::rememberForever('cms.settings', function (): array {
            return self::query()->pluck('value', 'key')->all();
        });
    }

    public static function setValue(string $key, mixed $value, string $group = 'general'): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
        Cache::forget('cms.settings');
    }
}
