<?php

namespace Tests\Feature;

use App\Actions\Donations\CreateDonation;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Services\MercadoPago\MercadoPagoException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MercadoPagoIntegrationTest extends TestCase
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

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    private function mpPayment(Donation $donation, string $status, array $overrides = []): array
    {
        return [
            'id' => (int) ($donation->mp_payment_id ?? 123),
            'status' => $status,
            'transaction_amount' => $donation->amount_cents / 100,
            'external_reference' => $donation->public_id,
            'date_approved' => $status === 'approved' ? '2026-11-06T15:00:00.000-03:00' : null,
            ...$overrides,
        ];
    }

    private function fakeGetPayment(array $payment): void
    {
        Http::fake(['api.mercadopago.com/v1/payments/*' => Http::response($payment)]);
    }

    private function sendWebhook(string $paymentId, ?string $secret = self::SECRET, string $type = 'payment')
    {
        $ts = (string) time();
        $requestId = 'req-'.uniqid();
        $hash = hash_hmac('sha256', "id:{$paymentId};request-id:{$requestId};ts:{$ts};", (string) $secret);

        return $this->postJson(
            "/webhook/mercadopago?data.id={$paymentId}&type={$type}",
            ['action' => 'payment.updated', 'type' => $type, 'data' => ['id' => $paymentId]],
            ['x-signature' => "ts={$ts},v1={$hash}", 'x-request-id' => $requestId],
        );
    }

    private function pendingDonation(array $attributes = []): Donation
    {
        $donation = Donation::factory()->create($attributes);
        $donation->forceFill(['mp_payment_id' => '123'])->save();

        return $donation;
    }

    // ------------------------------------------------------------------
    // Criação do Pix
    // ------------------------------------------------------------------

    public function test_creates_pix_and_stores_qr_code(): void
    {
        Http::fake(['api.mercadopago.com/v1/payments' => Http::response([
            'id' => 987654,
            'status' => 'pending',
            'point_of_interaction' => ['transaction_data' => ['qr_code' => '000201PIX', 'qr_code_base64' => 'iVBOR']],
        ], 201)]);

        $donation = app(CreateDonation::class)->handle([
            'donor_name' => 'Maria', 'message' => 'Força!', 'amount_cents' => 2550,
            'is_anonymous' => false, 'hide_amount' => false, 'payer_email' => 'maria@example.com',
        ]);

        $this->assertSame('987654', $donation->mp_payment_id);
        $this->assertSame('000201PIX', $donation->pix_qr_code);
        $this->assertSame(DonationStatus::Pending, $donation->status);

        Http::assertSent(function (HttpRequest $request) use ($donation) {
            return $request['transaction_amount'] === 25.5
                && $request['payment_method_id'] === 'pix'
                && $request['external_reference'] === $donation->public_id
                && $request['payer']['email'] === 'maria@example.com'
                && $request->hasHeader('X-Idempotency-Key', $donation->public_id)
                && $request->hasHeader('Authorization', 'Bearer TEST-token');
        });
    }

    public function test_failed_pix_creation_expires_the_donation(): void
    {
        Http::fake(['api.mercadopago.com/*' => Http::response(['message' => 'invalid payer'], 400)]);

        try {
            app(CreateDonation::class)->handle([
                'donor_name' => 'Maria', 'message' => null, 'amount_cents' => 500,
                'is_anonymous' => false, 'hide_amount' => false, 'payer_email' => 'maria@example.com',
            ]);
            $this->fail('Deveria lançar MercadoPagoException');
        } catch (MercadoPagoException $e) {
            $this->assertStringContainsString('invalid payer', $e->getMessage());
        }

        $this->assertSame(DonationStatus::Expired, Donation::first()->status);
    }

    // ------------------------------------------------------------------
    // Webhook
    // ------------------------------------------------------------------

    public function test_webhook_approves_donation(): void
    {
        $donation = $this->pendingDonation();
        $this->fakeGetPayment($this->mpPayment($donation, 'approved'));

        $this->sendWebhook('123')->assertOk();

        $donation->refresh();
        $this->assertSame(DonationStatus::Approved, $donation->status);
        $this->assertSame('2026-11-06 15:00:00', $donation->approved_at->setTimezone('America/Sao_Paulo')->format('Y-m-d H:i:s'));
    }

    public function test_repeated_webhook_is_harmless(): void
    {
        $donation = $this->pendingDonation();
        $this->fakeGetPayment($this->mpPayment($donation, 'approved'));

        $this->sendWebhook('123')->assertOk();
        $this->sendWebhook('123')->assertOk();

        $this->assertSame(DonationStatus::Approved, $donation->fresh()->status);
    }

    public function test_webhook_with_invalid_signature_is_rejected_without_calling_mp(): void
    {
        $donation = $this->pendingDonation();

        $this->sendWebhook('123', secret: 'segredo-errado')->assertStatus(401);

        Http::assertNothingSent();
        $this->assertSame(DonationStatus::Pending, $donation->fresh()->status);
    }

    public function test_webhook_without_signature_header_is_rejected(): void
    {
        $this->postJson('/webhook/mercadopago?data.id=123&type=payment', ['type' => 'payment'])
            ->assertStatus(401);
    }

    public function test_webhook_ignores_amount_mismatch(): void
    {
        $donation = $this->pendingDonation(['amount_cents' => 5000]);
        $this->fakeGetPayment($this->mpPayment($donation, 'approved', ['transaction_amount' => 0.01]));

        $this->sendWebhook('123')->assertOk();

        $this->assertSame(DonationStatus::Pending, $donation->fresh()->status);
    }

    public function test_webhook_for_unknown_payment_returns_ok(): void
    {
        $this->fakeGetPayment(['id' => 555, 'status' => 'approved', 'transaction_amount' => 10, 'external_reference' => 'nao-existe']);

        $this->sendWebhook('555')->assertOk();

        $this->assertSame(0, Donation::count());
    }

    public function test_webhook_ignores_other_event_types(): void
    {
        $this->sendWebhook('123', type: 'merchant_order')->assertOk();

        Http::assertNothingSent();
    }

    public function test_refund_removes_donation_from_wall(): void
    {
        $donation = $this->pendingDonation();
        $donation->markApproved();
        $this->fakeGetPayment($this->mpPayment($donation, 'refunded'));

        $this->sendWebhook('123')->assertOk();

        $this->assertSame(DonationStatus::Refunded, $donation->fresh()->status);
        $this->assertSame(0, Donation::onWall()->count());
    }

    public function test_webhook_asks_mp_to_retry_when_mp_is_down(): void
    {
        $this->pendingDonation();
        Http::fake(['api.mercadopago.com/*' => Http::response('erro', 503)]);

        $this->sendWebhook('123')->assertStatus(500);
    }

    // ------------------------------------------------------------------
    // Polling e expiração
    // ------------------------------------------------------------------

    public function test_status_endpoint_catches_up_when_webhook_was_lost(): void
    {
        $donation = $this->pendingDonation();
        $this->fakeGetPayment($this->mpPayment($donation, 'approved'));

        $this->getJson(route('donations.status', $donation))
            ->assertOk()
            ->assertJson(['status' => 'approved', 'label' => 'Confirmada']);
    }

    public function test_status_endpoint_checks_mp_at_most_every_10_seconds(): void
    {
        $donation = $this->pendingDonation();
        $this->fakeGetPayment($this->mpPayment($donation, 'pending'));

        $this->getJson(route('donations.status', $donation))->assertJson(['status' => 'pending']);
        $this->getJson(route('donations.status', $donation))->assertJson(['status' => 'pending']);

        Http::assertSentCount(1);
    }

    public function test_status_endpoint_uses_public_id_not_sequential_id(): void
    {
        $donation = $this->pendingDonation();

        $this->getJson('/doacao/'.$donation->id.'/status')->assertNotFound();
    }

    public function test_expire_command_expires_unpaid_and_rescues_paid(): void
    {
        $unpaid = Donation::factory()->overdue()->create();
        $unpaid->forceFill(['mp_payment_id' => '111'])->save();
        $paid = Donation::factory()->overdue()->create();
        $paid->forceFill(['mp_payment_id' => '222'])->save();
        $onTime = Donation::factory()->create();

        Http::fake([
            'api.mercadopago.com/v1/payments/111' => Http::response($this->mpPayment($unpaid, 'pending')),
            'api.mercadopago.com/v1/payments/222' => Http::response($this->mpPayment($paid, 'approved')),
        ]);

        $this->artisan('donations:expire')->assertSuccessful();

        $this->assertSame(DonationStatus::Expired, $unpaid->fresh()->status);
        $this->assertSame(DonationStatus::Approved, $paid->fresh()->status);
        $this->assertSame(DonationStatus::Pending, $onTime->fresh()->status);
    }

    public function test_simulate_approval_command(): void
    {
        $donation = Donation::factory()->create();

        $this->artisan('donations:simulate-approval', ['public_id' => $donation->public_id])->assertSuccessful();

        $this->assertSame(DonationStatus::Approved, $donation->fresh()->status);
    }

    public function test_demo_commands_create_and_clear_only_demo_donations(): void
    {
        $real = Donation::factory()->approved()->create();

        $this->artisan('donations:demo', ['quantidade' => 6])->assertSuccessful();
        $this->assertSame(7, Donation::approved()->count());

        $this->artisan('donations:demo-clear')->assertSuccessful();
        $this->assertSame([$real->id], Donation::pluck('id')->all());
    }

    public function test_demo_commands_are_blocked_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('donations:demo')->assertFailed();
        $this->assertSame(0, Donation::count());
    }
}
