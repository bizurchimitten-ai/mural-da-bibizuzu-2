<?php

namespace Tests\Feature;

use App\Actions\Raffle\ConfigureNumberPool;
use App\Actions\Raffle\ReserveNumbers;
use App\Exceptions\NumbersUnavailableException;
use App\Models\Order;
use App\Models\RaffleNumber;
use App\Models\User;
use App\Support\RaffleBoard;
use App\Support\RaffleSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Faixa padrão do projeto: 1500 a 3000 (1501 números).
 */
class NumberRangeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $useSimpleNumbering = false;

    private function reserve(array $numbers): Order
    {
        return app(ReserveNumbers::class)->handle(
            ['buyer_name' => 'Maria Souza', 'buyer_phone' => '53999998888', 'buyer_email' => 'maria@example.com'],
            $numbers,
        );
    }

    public function test_default_range_is_1500_to_3000(): void
    {
        $settings = app(RaffleSettings::class);
        $board = app(RaffleBoard::class)->snapshot();

        $this->assertSame(1500, $settings->firstNumber());
        $this->assertSame(3000, $settings->lastNumber());
        $this->assertSame(1501, RaffleNumber::count());
        $this->assertSame(1500, (int) RaffleNumber::min('number'));
        $this->assertSame(3000, (int) RaffleNumber::max('number'));
        $this->assertSame(['first' => 1500, 'last' => 3000, 'total' => 1501], array_intersect_key($board, array_flip(['first', 'last', 'total'])));
    }

    public function test_board_state_starts_at_first_number(): void
    {
        $this->reserve([1500, 1502]);

        $state = app(RaffleBoard::class)->snapshot()['state'];

        $this->assertSame('rar', substr($state, 0, 3));
    }

    public function test_numbers_outside_range_are_rejected(): void
    {
        $this->expectException(NumbersUnavailableException::class);

        $this->reserve([1499]);
    }

    public function test_purchase_form_validates_against_range(): void
    {
        config(['services.mercadopago.access_token' => 'TEST-token']);
        Http::fake(['api.mercadopago.com/*' => Http::response(['id' => 1, 'status' => 'pending'], 201)]);
        $form = ['buyer_name' => 'Maria Souza', 'buyer_phone' => '53999998888', 'buyer_email' => 'maria@example.com', 'consent' => '1'];

        $this->post(route('raffle.orders.store'), [...$form, 'numbers' => [1]])->assertSessionHasErrors('numbers.0');
        $this->post(route('raffle.orders.store'), [...$form, 'numbers' => [3001]])->assertSessionHasErrors('numbers.0');
        $this->post(route('raffle.orders.store'), [...$form, 'numbers' => [1500, 3000]])->assertSessionHasNoErrors();

        $this->assertSame([1500, 3000], Order::sole()->heldNumbers());
    }

    public function test_page_receives_first_number_for_the_grid(): void
    {
        $this->get('/')->assertOk()->assertSee('"first":1500', false)->assertSee('de 1.501', false);
    }

    public function test_labels_have_same_width(): void
    {
        $settings = app(RaffleSettings::class);

        $this->assertSame('1500', $settings->label(1500));
        $this->assertSame('3000', $settings->label(3000));

        $settings->save(['raffle.first_number' => 1, 'raffle.total_numbers' => 1500]);
        $this->assertSame('0007', $settings->label(7));
    }

    public function test_range_can_change_while_sold_numbers_stay_inside(): void
    {
        $this->reserve([2000])->markApproved();
        $pool = app(ConfigureNumberPool::class);

        $pool->handle(1501, 2000); // 1501 a 3500: o 2000 continua dentro
        $this->assertSame(1501, (int) RaffleNumber::min('number'));
        $this->assertSame(3500, (int) RaffleNumber::max('number'));
        $this->assertSame('sold', RaffleNumber::find(2000)->status->value);

        try {
            $pool->handle(1, 1500); // 1 a 1500 deixaria o 2000 de fora
            $this->fail('Deveria recusar a faixa');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('2000', $e->getMessage());
        }
    }

    public function test_admin_changes_range_from_settings(): void
    {
        $this->actingAs(User::factory()->create())->put(route('admin.settings.update'), [
            'price' => '10,00', 'max_per_order' => 50, 'reservation_minutes' => 15,
            'first_number' => 1, 'total_numbers' => 1500,
            'sales_open' => '1', 'draw_at' => '2026-12-18T20:00',
            'title' => 'Título', 'summary' => 'Resumo', 'story' => 'História',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, (int) RaffleNumber::min('number'));
        $this->assertSame(1500, (int) RaffleNumber::max('number'));
        $this->assertSame(1500, app(RaffleSettings::class)->lastNumber());
    }

    public function test_migration_keeps_existing_numbering_when_there_were_sales(): void
    {
        // Simula um banco que já vendeu na faixa antiga (1 a 1500) e roda a migration de novo
        app(ConfigureNumberPool::class)->handle(1, 1500);
        $this->reserve([10])->markApproved();

        $migration = require database_path('migrations/2026_12_01_000000_renumber_pool_to_1500_3000.php');
        $migration->up();

        $this->assertSame(1, (int) RaffleNumber::min('number'));
        $this->assertSame('sold', RaffleNumber::find(10)->status->value);
        $this->assertSame(1, app(RaffleSettings::class)->firstNumber());
        $this->assertSame(1500, app(RaffleSettings::class)->totalNumbers());
    }
}
