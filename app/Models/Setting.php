<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Configuração chave → valor, editada pelo painel.
 *
 * As leituras ficam em cache (a página pública lê em toda visita);
 * gravar limpa o cache da chave.
 *
 * @property string $key
 * @property string|null $value
 * @property Carbon $updated_at
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    public const VAKINHA_RAISED_CENTS = 'vakinha_raised_cents';

    public const DIRECT_PIX_RAISED_CENTS = 'direct_pix_raised_cents';

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::cached($key)['value'] ?? $default;
    }

    public static function getInt(string $key): int
    {
        return (int) static::get($key, '0');
    }

    public static function lastUpdatedAt(string $key): ?Carbon
    {
        $updatedAt = self::cached($key)['updated_at'] ?? null;

        return $updatedAt ? Carbon::parse($updatedAt) : null;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value])->touch();

        Cache::forget(self::cacheKey($key));
    }

    /** @return array{value?: ?string, updated_at?: ?string} */
    private static function cached(string $key): array
    {
        return Cache::rememberForever(self::cacheKey($key), function () use ($key) {
            $setting = static::query()->find($key);

            return $setting
                ? ['value' => $setting->value, 'updated_at' => $setting->updated_at->toIso8601String()]
                : [];
        });
    }

    private static function cacheKey(string $key): string
    {
        return "setting:{$key}";
    }
}
