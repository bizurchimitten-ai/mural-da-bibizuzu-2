<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Http\Requests\StoreDonationRequest;
use App\Models\Donation;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // O mural fica desligado por padrão (a página principal é a ação solidária)
        Setting::put('mural.enabled', '1');

        config(['services.mercadopago.access_token' => 'TEST-token']);
        Http::preventStrayRequests();
    }

    /** @return array<string, mixed> */
    private function validForm(array $overrides = []): array
    {
        return [
            'amount' => '25,50',
            'donor_name' => 'Maria',
            'message' => 'Força, Bianca!',
            'payer_email' => 'maria@example.com',
            'consent' => '1',
            ...$overrides,
        ];
    }

    private function fakePixCreation(): void
    {
        Http::fake(['api.mercadopago.com/v1/payments' => Http::response([
            'id' => 4242,
            'status' => 'pending',
            'point_of_interaction' => ['transaction_data' => ['qr_code' => '00020126PIXCOPIAECOLA', 'qr_code_base64' => 'iVBORw0KGgo=']],
        ], 201)]);
    }

    // ------------------------------------------------------------------
    // Home
    // ------------------------------------------------------------------

    public function test_home_shows_story_progress_and_wall(): void
    {
        Donation::factory()->approved()->create(['donor_name' => 'Joana', 'message' => 'Estamos contigo', 'amount_cents' => 5000]);

        $this->get('/mural')
            ->assertOk()
            ->assertSee('Ajude a Bianca a viver com menos dor')
            ->assertSee('síndrome de Stickler')
            ->assertSee('R$ 50,00')
            ->assertSee('Joana')
            ->assertSee('Estamos contigo')
            ->assertSee('og:image', false);
    }

    public function test_home_hides_moderated_pending_and_sensitive_data(): void
    {
        Donation::factory()->approved()->hiddenByModeration()->create(['message' => 'MENSAGEM-OCULTA']);
        Donation::factory()->create(['message' => 'MENSAGEM-PENDENTE', 'payer_email' => 'segredo@example.com']);
        Donation::factory()->approved()->anonymous()->create(['donor_name' => 'NOME-SECRETO', 'payer_email' => 'outro@example.com']);

        $this->get('/mural')
            ->assertOk()
            ->assertDontSee('MENSAGEM-OCULTA')
            ->assertDontSee('MENSAGEM-PENDENTE')
            ->assertDontSee('NOME-SECRETO')
            ->assertDontSee('@example.com')
            ->assertSee('Anônimo');
    }

    public function test_messages_are_escaped_against_xss(): void
    {
        Donation::factory()->approved()->create(['message' => '<script>alert(1)</script>']);

        $this->get('/mural')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_progress_sums_site_vakinha_and_direct_pix(): void
    {
        Setting::put(Setting::VAKINHA_RAISED_CENTS, '800000');      // R$ 8.000
        Setting::put(Setting::DIRECT_PIX_RAISED_CENTS, '200000');   // R$ 2.000
        Donation::factory()->approved()->create(['amount_cents' => 200_000]); // R$ 2.000

        $this->get('/mural')
            ->assertSee('R$ 12.000,00')
            ->assertSee('10,0%')
            ->assertSee('Valor aproximado');
    }

    public function test_without_manual_values_there_is_no_approximation_notice(): void
    {
        Donation::factory()->approved()->create(['amount_cents' => 5000]);

        $this->get('/mural')->assertDontSee('Valor aproximado');
    }

    public function test_biggest_tab_shows_ranking_position(): void
    {
        Donation::factory()->approved()->create(['donor_name' => 'Segunda', 'amount_cents' => 5000]);
        Donation::factory()->approved()->create(['donor_name' => 'Primeira', 'amount_cents' => 9000]);

        $html = $this->get('/mural')->assertSee('1º lugar', false)->assertSee('2º lugar', false)->getContent();

        $this->assertLessThan(strpos($html, '2º lugar'), strpos($html, '1º lugar'));
        $this->assertSame(2, substr_count($html, 'data-masonry'));
    }

    // ------------------------------------------------------------------
    // Letreiro de recados
    // ------------------------------------------------------------------

    public function test_marquee_is_hidden_until_there_are_enough_messages(): void
    {
        Donation::factory()->approved()->count(4)->create(['message' => 'Recado']);

        $this->get('/mural')->assertDontSee('Recados que já chegaram');
    }

    public function test_marquee_shows_recent_messages_only(): void
    {
        Donation::factory()->approved()->count(5)->create(['message' => 'Recado visível']);
        Donation::factory()->approved()->create(['message' => null, 'donor_name' => 'SEM-RECADO']);
        Donation::factory()->approved()->hiddenByModeration()->create(['message' => 'RECADO-OCULTO']);
        Donation::factory()->create(['message' => 'RECADO-PENDENTE']);

        $html = $this->get('/mural')->assertSee('Recados que já chegaram')->getContent();

        // cada recado: 2x no letreiro (loop) + 2x no mural (abas recentes e maiores)
        $this->assertSame(5 * 4, substr_count($html, 'Recado visível'));
        $this->assertStringNotContainsString('RECADO-OCULTO', $html);
        $this->assertStringNotContainsString('RECADO-PENDENTE', $html);
        $this->assertSame(2, substr_count($html, 'SEM-RECADO')); // só nas abas do mural, não no letreiro
    }

    public function test_marquee_limits_cards_and_escapes_html(): void
    {
        config(['campaign.marquee.limit' => 6]);
        Donation::factory()->approved()->count(10)->create(['message' => '<b>oi</b>']);

        $html = $this->get('/mural')->getContent();

        $this->assertStringNotContainsString('<b>oi</b>', $html);
        $this->assertStringContainsString('--marquee-duration: 54s', $html); // 6 cards x 9s
    }

    // ------------------------------------------------------------------
    // Formulário
    // ------------------------------------------------------------------

    public function test_valid_form_creates_pix_and_redirects_to_payment_page(): void
    {
        $this->fakePixCreation();

        $response = $this->post(route('donations.store'), $this->validForm());

        $donation = Donation::sole();
        $response->assertRedirect(route('donations.show', $donation));
        $this->assertSame(2550, $donation->amount_cents);
        $this->assertSame('Maria', $donation->donor_name);
        $this->assertSame('4242', $donation->mp_payment_id);
    }

    public function test_validation_errors_are_in_portuguese(): void
    {
        $this->post(route('donations.store'), $this->validForm([
            'amount' => '2',
            'donor_name' => '',
            'payer_email' => 'nao-e-email',
            'consent' => null,
        ]))->assertSessionHasErrors([
            'amount_cents' => 'O valor mínimo é R$ 5,00.',
            'donor_name' => 'Informe seu nome ou marque a opção de doar anonimamente.',
            'payer_email' => 'Informe um e-mail válido.',
            'consent' => 'É preciso concordar com a publicação para continuar.',
        ]);

        $this->assertSame(0, Donation::count());
    }

    public function test_anonymous_donation_does_not_need_name(): void
    {
        $this->fakePixCreation();

        $this->post(route('donations.store'), $this->validForm(['donor_name' => '', 'is_anonymous' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Donation::sole()->is_anonymous);
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->post(route('donations.store'), $this->validForm(['website' => 'http://spam.example']))
            ->assertSessionHasErrors('website');

        Http::assertNothingSent();
    }

    public function test_status_cannot_be_injected_through_the_form(): void
    {
        $this->fakePixCreation();

        $this->post(route('donations.store'), $this->validForm(['status' => 'approved', 'hidden_at' => null]));

        $this->assertSame(DonationStatus::Pending, Donation::sole()->status);
    }

    public function test_mp_failure_returns_to_form_with_friendly_error(): void
    {
        Http::fake(['api.mercadopago.com/*' => Http::response(['message' => 'erro interno'], 500)]);

        $this->from('/')->post(route('donations.store'), $this->validForm())
            ->assertRedirect(url('/').'#doar')
            ->assertSessionHasErrors(['payment' => 'Não conseguimos gerar o Pix agora. Tente de novo em alguns instantes.'])
            ->assertSessionHasInput('donor_name', 'Maria');
    }

    public function test_creating_pix_is_rate_limited(): void
    {
        $this->fakePixCreation();

        foreach (range(1, 5) as $i) {
            $this->post(route('donations.store'), $this->validForm());
        }

        $this->post(route('donations.store'), $this->validForm())->assertStatus(429);
    }

    /** @return array<string, array{mixed, ?int}> */
    public static function amounts(): array
    {
        return [
            'inteiro' => ['25', 2500],
            'vírgula' => ['25,5', 2550],
            'centavos' => ['25,50', 2550],
            'milhar br' => ['1.234,56', 123456],
            'milhar sem centavos' => ['1.000', 100000],
            'ponto decimal' => ['25.50', 2550],
            'com R$' => ['R$ 30', 3000],
            'vazio' => ['', null],
            'texto' => ['abc', null],
        ];
    }

    #[DataProvider('amounts')]
    public function test_amount_parsing(mixed $input, ?int $expected): void
    {
        $this->assertSame($expected, StoreDonationRequest::parseAmountToCents($input));
    }

    // ------------------------------------------------------------------
    // Tela do Pix
    // ------------------------------------------------------------------

    public function test_payment_page_shows_pix_code_while_pending(): void
    {
        $donation = Donation::factory()->create(['amount_cents' => 2500]);
        $donation->forceFill(['pix_qr_code' => '00020126PIXCOPIAECOLA', 'pix_qr_code_base64' => 'iVBORw0KGgo='])->save();

        $this->get(route('donations.show', $donation))
            ->assertOk()
            ->assertSee('Falta só pagar')
            ->assertSee('R$ 25,00')
            ->assertSee('00020126PIXCOPIAECOLA')
            ->assertSee(route('donations.status', $donation))
            ->assertSee('noindex', false)
            ->assertDontSee($donation->payer_email);
    }

    public function test_payment_page_thanks_after_approval(): void
    {
        $donation = Donation::factory()->approved()->create(['donor_name' => 'Maria']);

        $this->get(route('donations.show', $donation))
            ->assertOk()
            ->assertSee('Obrigada, Maria!')
            ->assertDontSee('Copiar código Pix');
    }

    public function test_payment_page_for_expired_pix_offers_new_donation(): void
    {
        $donation = Donation::factory()->expired()->create();

        $this->get(route('donations.show', $donation))
            ->assertOk()
            ->assertSee('Este Pix expirou')
            ->assertSee('Fazer uma nova doação');
    }
}
