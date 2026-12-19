<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasUuids;

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    /** @return array<string, mixed> */
    public static function read(string $key): array
    {
        return self::firstWhere('key', $key)->value ?? [];
    }

    /** @param array<string, mixed> $value */
    public static function store(string $key, array $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
