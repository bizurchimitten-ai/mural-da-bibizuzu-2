<?php

namespace Tests\Feature;

use App\Actions\Raffle\ConfigureNumberPool;
use App\Actions\Raffle\ReserveNumbers;
use App\Enums\NumberStatus;
use App\Enums\OrderStatus;
use App\Exceptions\NumbersUnavailableException;
use App\Exceptions\SalesClosedException;
use App\Models\Order;
use App\Models\RaffleNumber;
use App\Support\RaffleBoard;
use App\Support\RaffleSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class RaffleReservationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{buyer_name: string, buyer_phone: string, buyer_email: string} */
    private function buyer(string $name = 'Maria Souza'): array
    {
        return ['buyer_name' => $name, 'buyer_phone' => '53999998888', 'buyer_email' => 'maria@example.com'];
    }

    private function reserve(array $numbers = [], int $random = 0, string $name = 'Maria Souza'): Order
    {
        return app(ReserveNumbers::class)->handle($this->buyer($name), $numbers, $random);
    }

    private function statusOf(int $number): NumberStatus
    {
        return RaffleNumber::findOrFail($number)->status;
    }

    public function test_pool_starts_with_1500_available_numbers(): void
    {
        $board = app(RaffleBoard::class)->snapshot();

        $this->assertSame(1500, $board['total']);
        $this->assertSame(1500, $board['available']);
        $this->assertSame(str_repeat('a', 1500), $board['state']);
    }

    public function test_reserves_chosen_numbers_and_prices_the_order(): void
    {
        $order = $this->reserve([7, 13, 1500]);

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(3, $order->quantity);
        $this->assertSame(1000, $order->unit_price_cents);
        $this->assertSame(3000, $order->amount_cents);
        $this->assertSame([7, 13, 1500], $order->heldNumbers());
        $this->assertSame([7, 13, 1500], $order->requestedNumbers());
        $this->assertSame(NumberStatus::Reserved, $this->statusOf(13));

        $board = app(RaffleBoard::class)->snapshot();
        $this->assertSame(3, $board['reserved']);
        $this->assertSame('r', $board['state'][6]); // número 7
    }

    public function test_reservation_lasts_configured_minutes_but_pix_at_least_30(): void
    {
        $order = $this->reserve([1]);

        $this->assertEqualsWithDelta(15 * 60, now()->diffInSeconds($order->reserved_until), 5);
        $this->assertGreaterThanOrEqual(30 * 60, now()->diffInSeconds($order->pix_expires_at));
    }

    public function test_same_number_cannot_be_reserved_twice(): void
    {
        $this->reserve([10, 11]);

        try {
            $this->reserve([11, 12], name: 'Outra Pessoa');
            $this->fail('Deveria lançar NumbersUnavailableException');
        } catch (NumbersUnavailableException $e) {
            $this->assertSame([11], $e->numbers);
        }

        // A tentativa falha por inteiro: o 12 continua livre e não sobra compra pela metade
        $this->assertSame(NumberStatus::Available, $this->statusOf(12));
        $this->assertSame(1, Order::count());
    }

    public function test_numbers_outside_the_pool_are_rejected(): void
    {
        $this->expectException(NumbersUnavailableException::class);

        $this->reserve([1501]);
    }

    public function test_random_reservation_picks_only_available_numbers(): void
    {
        $this->reserve(range(1, 40));
        $order = $this->reserve(random: 30, name: 'Sorte Grande');

        $held = $order->heldNumbers();
        $this->assertCount(30, $held);
        $this->assertSame([], array_intersect($held, range(1, 40)));
    }

    public function test_random_reservation_fails_when_not_enough_numbers(): void
    {
        app(ConfigureNumberPool::class)->handle(1, 10);
        $this->reserve(range(1, 8));

        $this->expectException(NumbersUnavailableException::class);
        $this->reserve(random: 5);
    }

    public function test_quantity_limit_comes_from_settings(): void
    {
        app(RaffleSettings::class)->save(['raffle.max_per_order' => 3]);

        $this->reserve([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->reserve([4, 5, 6, 7]);
    }

    public function test_price_change_only_affects_new_orders(): void
    {
        $old = $this->reserve([1]);
        app(RaffleSettings::class)->save(['raffle.price_cents' => 1500]);
        $new = $this->reserve([2]);

        $this->assertSame(1000, $old->fresh()->amount_cents);
        $this->assertSame(1500, $new->amount_cents);
    }

    public function test_closed_sales_block_reservations(): void
    {
        app(RaffleSettings::class)->save(['raffle.sales_open' => false]);

        $this->expectException(SalesClosedException::class);
        $this->reserve([1]);
    }

    // ------------------------------------------------------------------
    // Transições
    // ------------------------------------------------------------------

    public function test_approval_sells_the_numbers(): void
    {
        $order = $this->reserve([5, 6]);

        $this->assertTrue($order->markApproved());
        $this->assertFalse($order->markApproved()); // idempotente

        $this->assertSame(NumberStatus::Sold, $this->statusOf(5));
        $this->assertNotNull(RaffleNumber::find(6)->sold_at);
        $this->assertSame(2, app(RaffleBoard::class)->snapshot()['sold']);
    }

    public function test_expiration_releases_the_numbers(): void
    {
        $order = $this->reserve([5, 6]);

        $this->assertTrue($order->markExpired());

        $this->assertSame(NumberStatus::Available, $this->statusOf(5));
        $this->assertNull(RaffleNumber::find(6)->order_id);
        $this->assertSame([], $order->heldNumbers());
        $this->assertSame([5, 6], $order->requestedNumbers()); // histórico preservado
    }

    public function test_paid_order_cannot_expire_but_refund_releases_numbers(): void
    {
        $order = $this->reserve([5]);
        $order->markApproved();

        $this->assertFalse($order->markExpired());
        $this->assertSame(NumberStatus::Sold, $this->statusOf(5));

        $this->assertTrue($order->markRefunded());
        $this->assertSame(NumberStatus::Available, $this->statusOf(5));
    }

    public function test_late_payment_reclaims_numbers_still_free(): void
    {
        $order = $this->reserve([5, 6]);
        $order->markExpired();

        $order->markApproved();

        $this->assertSame(OrderStatus::Approved, $order->status);
        $this->assertSame([5, 6], $order->heldNumbers());
        $this->assertNull($order->needs_attention_at);
    }

    public function test_late_payment_with_number_taken_is_flagged_for_attention(): void
    {
        $order = $this->reserve([5, 6]);
        $order->markExpired();
        $this->reserve([6], name: 'Outra Pessoa')->markApproved();

        $order->markApproved();

        $this->assertSame([5], $order->heldNumbers());
        $this->assertNotNull($order->needs_attention_at);
        $this->assertSame('Outra P.', RaffleNumber::find(6)->order->public_name);
    }

    // ------------------------------------------------------------------
    // Quantidade de números
    // ------------------------------------------------------------------

    public function test_pool_can_grow_and_shrink_only_over_free_numbers(): void
    {
        $pool = app(ConfigureNumberPool::class);

        $pool->handle(1, 2000);
        $this->assertSame(2000, RaffleNumber::count());

        $this->reserve([1800]);

        try {
            $pool->handle(1, 1500);
            $this->fail('Não deveria reduzir abaixo de um número reservado');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('1800', $e->getMessage());
        }

        $pool->handle(1, 1800);
        $this->assertSame(1800, RaffleNumber::count());
    }

    public function test_public_name_and_phone_formatting(): void
    {
        $order = Order::factory()->make(['buyer_name' => '  maria  da silva souza ', 'buyer_phone' => '53999998888']);

        $this->assertSame('Maria S.', $order->public_name);
        $this->assertSame('(53) 99999-8888', $order->formatted_phone);
    }
}
