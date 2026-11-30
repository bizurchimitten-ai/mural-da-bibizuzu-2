<?php

namespace Tests\Feature;

use App\Actions\Donations\CreateDonation;
use App\Actions\Moderation\ContentFilter;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // Filtro automático
    // ------------------------------------------------------------------

    /** @return array<string, array{string, bool}> */
    public static function texts(): array
    {
        return [
            'palavrão simples' => ['que porra é essa', true],
            'maiúsculas e acento' => ['DESGRAÇA', true],
            'letras repetidas' => ['merdaaaa', true],
            'números no lugar de letras' => ['m3rd4', true],
            'link http' => ['me chama em https://exemplo.com', true],
            'link www' => ['acessa www.promo.net', true],
            'domínio solto' => ['visita bit.ly agora', true],
            'mensagem carinhosa' => ['Força, Bia! Estamos contigo 💗', false],
            'não pega pedaço de palavra' => ['vou cuidar de você', false],
            'não pega "computador"' => ['te mando pelo computador', false],
            'e-mail não é link' => ['qualquer coisa me chama', false],
        ];
    }

    #[DataProvider('texts')]
    public function test_content_filter(string $text, bool $offensive): void
    {
        $this->assertSame($offensive, app(ContentFilter::class)->isOffensive($text));
    }

    private function createDonation(array $data): Donation
    {
        config(['services.mercadopago.access_token' => 'TEST-token']);
        // Closure: cada chamada ao MP devolve um ID de pagamento diferente
        Http::fake(['api.mercadopago.com/*' => fn () => Http::response([
            'id' => fake()->unique()->numberBetween(1, 999999),
            'status' => 'pending',
            'point_of_interaction' => ['transaction_data' => ['qr_code' => 'x', 'qr_code_base64' => 'y']],
        ], 201)]);

        return app(CreateDonation::class)->handle([
            'donor_name' => 'Maria', 'message' => null, 'amount_cents' => 1000,
            'is_anonymous' => false, 'hide_amount' => false, 'payer_email' => 'maria@example.com',
            ...$data,
        ]);
    }

    public function test_offensive_message_is_hidden_on_creation_but_still_counts(): void
    {
        $donation = $this->createDonation(['message' => 'vai tomar no cu']);
        $donation->markApproved();

        $this->assertTrue($donation->fresh()->wasHiddenByFilter());
        $this->assertSame(0, Donation::onWall()->count());
        $this->assertSame(1000, Donation::totalRaisedCents());
    }

    public function test_offensive_name_is_caught_unless_anonymous(): void
    {
        $this->assertTrue($this->createDonation(['donor_name' => 'Fulano Babaca'])->isHidden());
        $this->assertFalse($this->createDonation(['donor_name' => 'Fulano Babaca', 'is_anonymous' => true])->isHidden());
    }

    public function test_clean_message_is_not_hidden(): void
    {
        $this->assertFalse($this->createDonation(['message' => 'Força, Bia!'])->isHidden());
    }

    // ------------------------------------------------------------------
    // Painel
    // ------------------------------------------------------------------

    public function test_admin_lists_confirmed_donations_by_default(): void
    {
        Donation::factory()->approved()->create(['donor_name' => 'Confirmada Ana']);
        Donation::factory()->create(['donor_name' => 'Pendente Beto']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.donations.index'))
            ->assertOk()
            ->assertSee('Confirmada Ana')
            ->assertDontSee('Pendente Beto');
    }

    public function test_admin_sees_real_name_and_email_of_anonymous_donors(): void
    {
        Donation::factory()->approved()->anonymous()->create(['donor_name' => 'Nome Real', 'payer_email' => 'real@example.com']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.donations.index'))
            ->assertSee('Nome Real')
            ->assertSee('real@example.com')
            ->assertSee('aparece como Anônimo');
    }

    public function test_review_filter_and_alert(): void
    {
        $flagged = Donation::factory()->approved()->create(['donor_name' => 'Filtrada']);
        $flagged->hide(Donation::HIDDEN_AUTO);
        Donation::factory()->approved()->hiddenByModeration()->create(['donor_name' => 'Oculta Manual']);

        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.mural'))
            ->assertSee('1 mensagem ocultada pelo filtro automático espera revisão');

        $this->actingAs($admin)->get(route('admin.donations.index', ['filtro' => 'revisar']))
            ->assertSee('Filtrada')
            ->assertSee('ocultada pelo filtro')
            ->assertDontSee('Oculta Manual');
    }

    public function test_search_by_name_message_email_or_payment_id(): void
    {
        $target = Donation::factory()->approved()->create(['donor_name' => 'Zuleica', 'message' => 'mensagem única']);
        Donation::factory()->approved()->create(['donor_name' => 'Outra Pessoa']);

        $admin = User::factory()->create();

        foreach (['zule', 'única', $target->payer_email, $target->mp_payment_id] as $term) {
            $this->actingAs($admin)
                ->get(route('admin.donations.index', ['busca' => $term]))
                ->assertSee('Zuleica')
                ->assertDontSee('Outra Pessoa');
        }
    }

    public function test_admin_hides_and_unhides(): void
    {
        $donation = Donation::factory()->approved()->create();
        $admin = User::factory()->create();

        $this->actingAs($admin)->patch(route('admin.donations.hide', $donation))->assertSessionHas('status');
        $this->assertSame(Donation::HIDDEN_MANUAL, $donation->fresh()->hidden_reason);
        $this->assertSame(0, Donation::onWall()->count());

        $this->actingAs($admin)->patch(route('admin.donations.unhide', $donation));
        $this->assertFalse($donation->fresh()->isHidden());
        $this->assertNull($donation->fresh()->hidden_reason);
        $this->assertSame(1, Donation::onWall()->count());
    }

    public function test_guests_cannot_moderate(): void
    {
        $donation = Donation::factory()->approved()->create();

        $this->get(route('admin.donations.index'))->assertRedirect(route('login'));
        $this->patch(route('admin.donations.hide', $donation))->assertRedirect(route('login'));

        $this->assertFalse($donation->fresh()->isHidden());
    }

    public function test_thanks_page_does_not_promise_wall_when_hidden(): void
    {
        $donation = Donation::factory()->approved()->create(['donor_name' => 'Maria']);
        $donation->hide(Donation::HIDDEN_AUTO);

        $this->get(route('donations.show', $donation))
            ->assertSee('Obrigada, Maria!')
            ->assertDontSee('Sua mensagem já está no mural');
    }

    public function test_status_filter_values(): void
    {
        Donation::factory()->expired()->create(['donor_name' => 'Expirou']);
        $refunded = Donation::factory()->approved()->create(['donor_name' => 'Estornou']);
        $refunded->markRefunded();

        $admin = User::factory()->create();
        $this->actingAs($admin)->get(route('admin.donations.index', ['filtro' => 'expiradas']))->assertSee('Expirou')->assertDontSee('Estornou');
        $this->actingAs($admin)->get(route('admin.donations.index', ['filtro' => 'estornadas']))->assertSee('Estornou')->assertDontSee('Expirou');
        $this->assertSame(DonationStatus::Refunded, $refunded->fresh()->status);
    }
}
