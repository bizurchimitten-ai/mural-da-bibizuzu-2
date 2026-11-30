<?php

namespace Tests\Feature;

use App\Actions\Payments\RefreshPendingPayment;
use App\Actions\Raffle\CreatePurchase;
use App\Enums\NumberStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\RaffleNumber;
use App\Services\MercadoPago\MercadoPagoException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RafflePaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'segredo-de-teste';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.mercadopago.access_token' => 'TEST-token',
            'services.mercadopago.webhook_secret' => self::SECRET,
        ]);
        Http::preventStrayRequests();
    }

    /** @param  list<int>  $numbers */
    private function purchase(array $numbers = [10, 20], int $paymentId = 777): Order
    {
        Http::fake(['api.mercadopago.com/v1/payments' => Http::response([
            'id' => $paymentId,
            'status' => 'pending',
            'point_of_interaction' => ['transaction_data' => ['qr_code' => '000201PIX', 'qr_code_base64' => 'iVBOR']],
        ], 201)]);

        return app(CreatePurchase::class)->handle(
            ['buyer_name' => 'Maria Souza', 'buyer_phone' => '53999998888', 'buyer_email' => 'maria@example.com'],
            $numbers,
        );
    }

    /** @return array<string, mixed> */
    private function mpPayment(Order $order, string $status): array
    {
        return [
            'id' => (int) $order->mp_payment_id,
            'status' => $status,
            'transaction_amount' => $order->amount_cents / 100,
            'external_reference' => $order->public_id,
            'date_approved' => $status === 'approved' ? '2026-12-01T15:00:00.000-03:00' : null,
        ];
    }

    private function sendWebhook(string $paymentId)
    {
        $ts = (string) time();
        $requestId = 'req-'.uniqid();
        $hash = hash_hmac('sha256', "id:{$paymentId};request-id:{$requestId};ts:{$ts};", self::SECRET);

        return $this->postJson(
            "/webhook/mercadopago?data.id={$paymentId}&type=payment",
            ['type' => 'payment', 'data' => ['id' => $paymentId]],
            ['x-signature' => "ts={$ts},v1={$hash}", 'x-request-id' => $requestId],
        );
    }

    public function test_purchase_creates_pix_with_generic_description(): void
    {
        $order = $this->purchase();

        $this->assertSame('777', $order->mp_payment_id);
        $this->assertSame('000201PIX', $order->pix_qr_code);

        Http::assertSent(function (HttpRequest $request) use ($order) {
            return $request['transaction_amount'] === 20.0
                && $request['external_reference'] === $order->public_id
                && $request['payer']['email'] === 'maria@example.com'
                && ! str_contains(strtolower($request['description']), 'rifa')
                && ! str_contains(strtolower($request['description']), 'sorteio')
                && isset($request['date_of_expiration']);
        });
    }

    public function test_mp_failure_releases_numbers_immediately(): void
    {
        Http::fake(['api.mercadopago.com/*' => Http::response(['message' => 'erro'], 500)]);

        try {
            app(CreatePurchase::class)->handle(
                ['buyer_name' => 'Maria', 'buyer_phone' => '53999998888', 'buyer_email' => 'maria@example.com'],
                [10],
            );
            $this->fail('Deveria lançar MercadoPagoException');
        } catch (MercadoPagoException) {
        }

        $this->assertSame(OrderStatus::Expired, Order::sole()->status);
        $this->assertSame(NumberStatus::Available, RaffleNumber::find(10)->status);
    }

    public function test_webhook_approves_order_and_sells_numbers(): void
    {
        $order = $this->purchase();
        Http::fake(['api.mercadopago.com/v1/payments/*' => Http::response($this->mpPayment($order, 'approved'))]);

        $this->sendWebhook('777')->assertOk();

        $this->assertSame(OrderStatus::Approved, $order->fresh()->status);
        $this->assertSame(NumberStatus::Sold, RaffleNumber::find(20)->status);
    }

    public function test_webhook_refund_releases_numbers(): void
    {
        $order = $this->purchase();
        $order->markApproved();
        Http::fake(['api.mercadopago.com/v1/payments/*' => Http::response($this->mpPayment($order, 'refunded'))]);

        $this->sendWebhook('777')->assertOk();

        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
        $this->assertSame(NumberStatus::Available, RaffleNumber::find(10)->status);
    }

    public function test_end_of_reservation_cancels_pix_before_releasing_numbers(): void
    {
        $order = $this->purchase();
        $this->travel(16)->minutes();

        Http::fake([
            'api.mercadopago.com/v1/payments/777' => function (HttpRequest $request) use ($order) {
                return $request->method() === 'PUT'
                    ? Http::response($this->mpPayment($order, 'cancelled'))
                    : Http::response($this->mpPayment($order, 'pending'));
            },
        ]);

        $this->artisan('payments:expire')->assertSuccessful();

        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertSame(NumberStatus::Available, RaffleNumber::find(10)->status);
        Http::assertSent(fn (HttpRequest $r) => $r->method() === 'PUT' && $r['status'] === 'cancelled');
    }

    public function test_paid_at_the_last_second_is_approved_instead_of_cancelled(): void
    {
        $order = $this->purchase();
        $this->travel(16)->minutes();

        $calls = 0;
        Http::fake([
            'api.mercadopago.com/v1/payments/777' => function (HttpRequest $request) use ($order, &$calls) {
                $calls++;

                // 1ª consulta ainda diz pendente; o cancelamento é recusado porque pagou nesse meio-tempo
                return match (true) {
                    $request->method() === 'PUT' => Http::response(['message' => 'Payment already approved'], 400),
                    $calls === 1 => Http::response($this->mpPayment($order, 'pending')),
                    default => Http::response($this->mpPayment($order, 'approved')),
                };
            },
        ]);

        app(RefreshPendingPayment::class)->handle($order);

        $this->assertSame(OrderStatus::Approved, $order->fresh()->status);
        $this->assertSame(NumberStatus::Sold, RaffleNumber::find(10)->status);
    }

    public function test_numbers_stay_reserved_while_mp_is_unreachable(): void
    {
        $order = $this->purchase();
        $this->travel(16)->minutes();
        Http::fake(['api.mercadopago.com/*' => Http::response('fora do ar', 503)]);

        app(RefreshPendingPayment::class)->handle($order);

        // Sem confirmação do MP de que o Pix foi cancelado, os números não voltam à venda
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertSame(NumberStatus::Reserved, RaffleNumber::find(10)->status);
    }

    public function test_reservation_still_running_is_not_cancelled(): void
    {
        $order = $this->purchase();
        Http::fake(['api.mercadopago.com/v1/payments/777' => Http::response($this->mpPayment($order, 'pending'))]);

        $this->artisan('payments:expire')->assertSuccessful();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        Http::assertNotSent(fn (HttpRequest $r) => $r->method() === 'PUT');
    }

    public function test_simulate_approval_command_works_for_orders(): void
    {
        $order = $this->purchase();

        $this->artisan('payments:simulate-approval', ['public_id' => $order->public_id])->assertSuccessful();

        $this->assertSame(OrderStatus::Approved, $order->fresh()->status);
    }
}
