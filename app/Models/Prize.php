<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $position
 * @property string $title
 * @property string|null $description
 * @property string|null $image_path
 * @property-read Draw|null $draw
 */
class Prize extends Model
{
    protected $fillable = ['position', 'title', 'description', 'image_path'];

    /** @return HasOne<Draw, $this> */
    public function draw(): HasOne
    {
        return $this->hasOne(Draw::class);
    }

    /** @return Builder<static> */
    public static function ordered(): Builder
    {
        return static::query()->orderBy('position')->orderBy('id');
    }

    /** Coloca o prêmio na última posição. */
    public static function nextPosition(): int
    {
        return (int) static::query()->max('position') + 1;
    }

    /** Renumera 1, 2, 3… sem buracos (depois de remover ou mover). */
    public static function normalizePositions(): void
    {
        static::ordered()->get()->each(function (Prize $prize, int $index) {
            if ($prize->position !== $index + 1) {
                $prize->forceFill(['position' => $index + 1])->saveQuietly();
            }
        });
    }
}
