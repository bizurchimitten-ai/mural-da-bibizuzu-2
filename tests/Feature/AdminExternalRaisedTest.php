<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\Setting;
use App\Models\User;
use App\Support\Campaign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminExternalRaisedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // O mural fica desligado por padrão (a página principal é a ação solidária)
        Setting::put('mural.enabled', '1');
    }

    public function test_dashboard_shows_breakdown(): void
    {
        Setting::put(Setting::VAKINHA_RAISED_CENTS, '1234567');
        Donation::factory()->approved()->create(['amount_cents' => 5000]);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.mural'))
            ->assertOk()
            ->assertSee('R$ 12.345,67')   // Vakinha
            ->assertSee('R$ 50,00')       // site
            ->assertSee('R$ 12.395,67');  // total
    }

    public function test_admin_updates_external_values_in_brazilian_format(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('admin.external-raised.update'), ['vakinha' => '15.320,50', 'direct_pix' => '980'])
            ->assertRedirect(route('admin.mural'))
            ->assertSessionHas('status');

        $campaign = app(Campaign::class);
        $this->assertSame(1_532_050, $campaign->vakinhaRaisedCents());
        $this->assertSame(98_000, $campaign->directPixRaisedCents());
        $this->assertNotNull($campaign->externalUpdatedAt());
    }

    public function test_invalid_values_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('admin.external-raised.update'), ['vakinha' => 'abc', 'direct_pix' => ''])
            ->assertSessionHasErrors(['vakinha_cents', 'direct_pix_cents']);

        $this->assertNull(Setting::get(Setting::VAKINHA_RAISED_CENTS));
    }

    public function test_guests_cannot_update_values(): void
    {
        $this->put(route('admin.external-raised.update'), ['vakinha' => '999999', 'direct_pix' => '0'])
            ->assertRedirect(route('login'));

        $this->assertNull(Setting::get(Setting::VAKINHA_RAISED_CENTS));
    }

    public function test_public_page_reflects_new_values_immediately(): void
    {
        $this->get('/mural')->assertSee('R$ 0,00');

        Setting::put(Setting::VAKINHA_RAISED_CENTS, '500000');

        $this->get('/mural')->assertSee('R$ 5.000,00'); // cache foi limpo ao salvar
    }
}
