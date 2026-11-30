<?php

namespace App\Models;

use App\Enums\NumberStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $number
 * @property NumberStatus $status
 * @property int|null $order_id
 * @property Carbon|null $sold_at
 */
class RaffleNumber extends Model
{
    protected $primaryKey = 'number';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => NumberStatus::class,
            'sold_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
