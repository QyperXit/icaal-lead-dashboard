<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A website or form allowed to send leads to the intake API. Only a SHA-256 hash of its key
 * is stored, so a copy of the database doesn't contain working keys (D9).
 *
 * @property int $id
 * @property string $name
 * @property string $key_hash
 * @property Carbon|null $last_used_at
 */
#[Fillable(['name'])]
#[Hidden(['key_hash'])]
class LeadSource extends Model
{
    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    /**
     * Creates the source and returns the plain key. It is shown once and can't be recovered.
     *
     * @return array{source: self, key: string}
     */
    public static function register(string $name, ?string $key = null): array
    {
        $key ??= 'lk_'.Str::random(40);

        $source = new self(['name' => $name]);
        $source->key_hash = self::hash($key);
        $source->save();

        return ['source' => $source, 'key' => $key];
    }

    public static function findByKey(string $key): ?self
    {
        return self::where('key_hash', self::hash($key))->first();
    }

    private static function hash(string $key): string
    {
        return hash('sha256', $key);
    }
}
