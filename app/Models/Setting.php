<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (!Schema::hasTable('settings')) {
            return $default;
        }

        $record = static::query()->where('key', $key)->first();

        return $record ? $record->value : $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * @param array<string, string|null> $values
     */
    public static function setMany(array $values): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        foreach ($values as $key => $value) {
            static::setValue($key, $value);
        }
    }
}
