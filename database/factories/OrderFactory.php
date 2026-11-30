<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Cria só a compra. Para compras com números de verdade, use ReserveNumbers
 * (é o que os testes da ação solidária fazem).
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'buyer_name' => fake()->name(),
            'buyer_phone' => '539'.fake()->numerify('########'),
            'buyer_email' => fake()->safeEmail(),
            'consented_at' => now(),
            'quantity' => 1,
            'unit_price_cents' => 1000,
            'amount_cents' => 1000,
            'reserved_until' => now()->addMinutes(15),
            'pix_expires_at' => now()->addMinutes(31),
        ];
    }
}
