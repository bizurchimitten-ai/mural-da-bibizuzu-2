<?php

namespace Tests\Feature;

use App\Actions\Raffle\ReserveNumbers;
use App\Enums\NumberStatus;
use App\Enums\OrderStatus;
use App\Models\Draw;
use App\Models\Order;
use App\Models\Prize;
use App\Models\RaffleNumber;
use App\Support\RaffleSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RafflePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.mercadopago.access_token' => 'TEST-token']);
        Http::preventStrayRequests();
        Http::fake(['api.mercadopago.com/v1/payments' => fn () => Http::response([
            'id' => fake()->unique()->numberBetween(1, 999999),
            'status' => 'pending',
            'point_of_interaction' => ['transaction_data' => ['qr_code' => '00020126PIXACAO', 'qr_code_base64' => 'iVBORw0KGgo=']],
        ], 201)]);
    }

    /** @return array<string, mixed> */
    private function form(array $overrides = []): array
    {
        return [
            'buyer_name' => 'Maria Souza',
            'buyer_phone' => '(53) 99999-8888',
            'buyer_email' => 'Maria@Example.com ',
            'consent' => '1',
            'numbers' => [10, 20],
            ...$overrides,
        ];
    }

    private function orderFor(array $numbers): Order
    {
        return app(ReserveNumbers::class)->handle(
            ['buyer_name' => 'Maria Souza', 'buyer_phone' => '53999998888', 'buyer_email' => 'maria@example.com'],
            $numbers,
        );
    }

    // ------------------------------------------------------------------
    // Página principal
    // ------------------------------------------------------------------

    public function test_home_shows_raffle_prizes_and_board(): void
    {
        $this->orderFor([1, 2])->markApproved();

        $this->get('/')
            ->assertOk()
            ->assertSee('Ação solidária entre amigos da Bianca')
            ->assertSee('R$ 10,00 por número')
            ->assertSee('42 prêmios')
            ->assertSee('Cesta Natura (R$ 500 em produtos)')
            ->assertSee('Voucher de R$ 200,00 (Queixo Atado)')
            ->assertSee('síndrome de Stickler')
            ->assertSee('Sorteio 18/12 às 20h00', false)
            ->assertSee('ssaaa', false); // estado compacto da grade no JSON inicial
    }

    public function test_mural_is_hidden_by_default(): void
    {
        $this->get('/mural')->assertNotFound();
        $this->get('/')->assertDontSee('Mural de carinho');
    }

    public function test_settings_change_the_page_without_deploy(): void
    {
        app(RaffleSettings::class)->save([
            'raffle.title' => 'Ação Nova',
            'raffle.price_cents' => 1500,
            'raffle.story' => "Primeiro parágrafo.\n\nSegundo parágrafo.",
        ]);

        $this->get('/')->assertSee('Ação Nova')->assertSee('R$ 15,00 por número')->assertSee('Segundo parágrafo.');
    }

    public function test_board_endpoint_returns_compact_state(): void
    {
        $this->orderFor([3]);

        $this->getJson(route('raffle.board'))
            ->assertOk()
            ->assertJson(['total' => 1500, 'reserved' => 1, 'sold' => 0, 'sales_open' => true])
            ->assertJsonPath('state', 'aar'.str_repeat('a', 1497));
    }

    public function test_closed_sales_hide_buying(): void
    {
        app(RaffleSettings::class)->save(['raffle.sales_open' => false]);

        $this->get('/')->assertSee('As vendas estão encerradas')->assertDontSee('data-raffle', false);
        $this->post(route('raffle.orders.store'), $this->form())->assertSessionHasErrors(['purchase' => 'As vendas estão encerradas.']);
        $this->assertSame(0, Order::count());
    }

    // ------------------------------------------------------------------
    // Compra
    // ------------------------------------------------------------------

    public function test_buying_chosen_numbers_redirects_to_pix(): void
    {
        $response = $this->post(route('raffle.orders.store'), $this->form());

        $order = Order::sole();
        $response->assertRedirect(route('raffle.orders.show', $order));
        $this->assertSame('53999998888', $order->buyer_phone);
        $this->assertSame('maria@example.com', $order->buyer_email);
        $this->assertSame(2000, $order->amount_cents);
        $this->assertSame([10, 20], $order->heldNumbers());

        Http::assertSent(fn (HttpRequest $r) => $r['transaction_amount'] === 20.0);
    }

    public function test_buying_random_numbers(): void
    {
        $this->post(route('raffle.orders.store'), $this->form(['numbers' => null, 'random_count' => 7]))
            ->assertRedirect();

        $this->assertCount(7, Order::sole()->heldNumbers());
    }

    public function test_validation_messages_in_portuguese(): void
    {
        $this->post(route('raffle.orders.store'), $this->form([
            'buyer_name' => 'A',
            'buyer_phone' => '9999',
            'buyer_email' => 'nao-e-email',
            'consent' => null,
            'numbers' => [],
        ]))->assertSessionHasErrors([
            'buyer_name' => 'Informe seu nome completo.',
            'buyer_phone' => 'Informe o WhatsApp com DDD, ex.: (53) 99999-8888.',
            'buyer_email' => 'Informe um e-mail válido.',
            'consent' => 'É preciso concordar com as regras para continuar.',
            'numbers' => 'Escolha pelo menos um número.',
        ]);
    }

    public function test_phone_with_country_code_is_accepted(): void
    {
        $this->post(route('raffle.orders.store'), $this->form(['buyer_phone' => '+55 53 99999-8888']))->assertSessionHasNoErrors();

        $this->assertSame('53999998888', Order::sole()->buyer_phone);
    }

    public function test_limit_per_purchase(): void
    {
        $this->post(route('raffle.orders.store'), $this->form(['numbers' => range(1, 51)]))
            ->assertSessionHasErrors(['numbers' => 'Você pode comprar até 50 números por vez.']);
    }

    public function test_numbers_taken_by_someone_else_return_friendly_error(): void
    {
        $this->orderFor([20]);

        $this->from('/')->post(route('raffle.orders.store'), $this->form())
            ->assertRedirect(url('/').'#numeros')
            ->assertSessionHasErrors(['purchase' => 'O número 20 acabou de ser reservado por outra pessoa. Escolha outro.'])
            ->assertSessionHas('taken_numbers', [20])
            ->assertSessionHasInput('buyer_name', 'Maria Souza');

        $this->assertSame(NumberStatus::Available, RaffleNumber::find(10)->status);
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->post(route('raffle.orders.store'), $this->form(['website' => 'spam']))->assertSessionHasErrors('website');

        $this->assertSame(0, Order::count());
    }

    public function test_buying_is_rate_limited(): void
    {
        foreach (range(1, 6) as $i) {
            $this->post(route('raffle.orders.store'), $this->form(['numbers' => [$i]]));
        }

        $this->post(route('raffle.orders.store'), $this->form(['numbers' => [99]]))->assertStatus(429);
    }

    // ------------------------------------------------------------------
    // Tela da compra
    // ------------------------------------------------------------------

    public function test_pending_order_page_shows_pix_numbers_and_countdown(): void
    {
        $this->post(route('raffle.orders.store'), $this->form());
        $order = Order::sole();

        $this->get(route('raffle.orders.show', $order))
            ->assertOk()
            ->assertSee('Falta só pagar')
            ->assertSee('R$ 20,00')
            ->assertSee('0010')
            ->assertSee('00020126PIXACAO')
            ->assertSee(route('raffle.orders.status', $order))
            ->assertSee('noindex', false)
            ->assertDontSee('maria@example.com')
            ->assertDontSee('99999-8888');
    }

    public function test_paid_order_page_lists_numbers(): void
    {
        $order = $this->orderFor([7, 1500]);
        $order->markApproved();

        $this->get(route('raffle.orders.show', $order))
            ->assertSee('Pagamento confirmado!')
            ->assertSee('Obrigada, Maria!')
            ->assertSee('0007')
            ->assertSee('1500')
            ->assertDontSee('Copiar código Pix');
    }

    public function test_expired_order_page(): void
    {
        $order = $this->orderFor([7]);
        $order->markExpired();

        $this->get(route('raffle.orders.show', $order))->assertSee('A reserva expirou')->assertSee('Escolher números');
    }

    public function test_order_status_endpoint(): void
    {
        $order = $this->orderFor([7]);
        $order->markApproved();

        $this->getJson(route('raffle.orders.status', $order))->assertJson(['status' => 'approved', 'label' => 'Paga']);
        $this->getJson('/compra/'.$order->id.'/status')->assertNotFound();
    }

    // ------------------------------------------------------------------
    // Meus números
    // ------------------------------------------------------------------

    public function test_my_numbers_requires_phone_and_email_together(): void
    {
        $paid = $this->orderFor([5, 6]);
        $paid->markApproved();
        $expired = $this->orderFor([9]);
        $expired->markExpired();

        $this->post(route('raffle.my-numbers.lookup'), ['buyer_phone' => '(53) 99999-8888', 'buyer_email' => 'MARIA@example.com'])
            ->assertOk()
            ->assertSee('0005')
            ->assertSee('0006')
            ->assertDontSee('0009');

        $this->post(route('raffle.my-numbers.lookup'), ['buyer_phone' => '(53) 99999-8888', 'buyer_email' => 'outra@example.com'])
            ->assertOk()
            ->assertSee('Nenhuma compra encontrada')
            ->assertDontSee('0005');
    }

    // ------------------------------------------------------------------
    // Resultados
    // ------------------------------------------------------------------

    public function test_results_show_number_and_abbreviated_name_only(): void
    {
        $order = $this->orderFor([42]);
        $order->markApproved();
        Draw::create(['prize_id' => Prize::ordered()->first()->id, 'number' => 42, 'order_id' => $order->id, 'drawn_at' => now()]);

        $this->get('/')
            ->assertSee('Resultado do sorteio')
            ->assertSee('0042')
            ->assertSee('Maria S.')
            ->assertDontSee('Maria Souza');
    }

    public function test_results_can_be_hidden(): void
    {
        $order = $this->orderFor([42]);
        $order->markApproved();
        Draw::create(['prize_id' => Prize::ordered()->first()->id, 'number' => 42, 'order_id' => $order->id, 'drawn_at' => now()]);
        app(RaffleSettings::class)->save(['raffle.show_results' => false]);

        $this->get('/')->assertDontSee('Resultado do sorteio');
    }

    public function test_status_of_paid_order_survives_board_cache(): void
    {
        $order = $this->orderFor([3]);
        $this->getJson(route('raffle.board'))->assertJson(['reserved' => 1]);

        $order->markApproved();

        $this->getJson(route('raffle.board'))->assertJson(['reserved' => 0, 'sold' => 1]);
        $this->assertSame(OrderStatus::Approved, $order->status);
    }
}
