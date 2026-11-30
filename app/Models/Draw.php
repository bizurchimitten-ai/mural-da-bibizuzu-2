<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $prize_id
 * @property int $number
 * @property int|null $order_id
 * @property Carbon $drawn_at
 * @property-read Prize $prize
 * @property-read Order|null $order
 */
class Draw extends Model
{
    protected $fillable = ['prize_id', 'number', 'order_id', 'drawn_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['drawn_at' => 'datetime'];
    }

    /** @return BelongsTo<Prize, $this> */
    public function prize(): BelongsTo
    {
        return $this->belongsTo(Prize::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
