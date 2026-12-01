<?php

namespace Tests\Feature;

use App\Actions\Raffle\DrawPrize;
use App\Actions\Raffle\ReserveNumbers;
use App\Models\Draw;
use App\Models\Order;
use App\Models\Prize;
use App\Models\RaffleNumber;
use App\Models\User;
use App\Support\RaffleSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RaffleAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    private function paidOrder(array $numbers, string $name = 'Maria Souza', string $phone = '53999998888'): Order
    {
        $order = app(ReserveNumbers::class)->handle(
            ['buyer_name' => $name, 'buyer_phone' => $phone, 'buyer_email' => 'maria@example.com'],
            $numbers,
        );
        $order->markApproved();

        return $order;
    }

    /** @return array<string, mixed> */
    private function settingsForm(array $overrides = []): array
    {
        return [
            'price' => '10,00',
            'max_per_order' => 50,
            'reservation_minutes' => 15,
            'first_number' => 1,
            'total_numbers' => 1500,
            'sales_open' => '1',
            'draw_at' => '2026-12-18T20:00',
            'instagram_url' => '',
            'title' => 'Ação solidária entre amigos da Bianca',
            'summary' => 'Resumo',
            'story' => "Parágrafo 1\r\n\r\nParágrafo 2",
            'show_results' => '1',
            ...$overrides,
        ];
    }

    public function test_every_admin_page_requires_login(): void
    {
        $prize = Prize::ordered()->first();

        foreach ([route('dashboard'), route('admin.orders.index'), route('admin.prizes.index'), route('admin.settings.edit'), route('admin.draws.index')] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->post(route('admin.draws.draw', $prize))->assertRedirect(route('login'));
        $this->assertSame(0, Draw::count());
    }

    public function test_dashboard_shows_sales_numbers(): void
    {
        $this->paidOrder([1, 2, 3]);

        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('3 de 1.500')
            ->assertSee('R$ 30,00')
            ->assertSee('Maria Souza');
    }

    public function test_sidebar_shows_mural_only_when_enabled(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))->assertDontSee('Arrecadação');

        app(RaffleSettings::class)->save(['mural.enabled' => true]);

        $this->actingAs($this->admin)->get(route('dashboard'))->assertSee('Arrecadação');
    }

    // ------------------------------------------------------------------
    // Compras
    // ------------------------------------------------------------------

    public function test_orders_search_by_raffle_number_phone_and_name(): void
    {
        $this->paidOrder([427], 'Ana Paula', '53988887777');
        $this->paidOrder([12], 'Outro Comprador', '51911112222');

        foreach (['0427', '427', '(53) 98888', 'ana paula'] as $term) {
            $this->actingAs($this->admin)->get(route('admin.orders.index', ['busca' => $term]))
                ->assertOk()
                ->assertSee('Ana Paula')
                ->assertDontSee('Outro Comprador');
        }
    }

    public function test_orders_list_shows_whatsapp_link(): void
    {
        $this->paidOrder([5]);

        $this->actingAs($this->admin)->get(route('admin.orders.index'))
            ->assertSee('https://wa.me/5553999998888', false)
            ->assertSee('(53) 99999-8888');
    }

    // ------------------------------------------------------------------
    // Configurações
    // ------------------------------------------------------------------

    public function test_settings_update_changes_site_immediately(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.settings.update'), $this->settingsForm(['price' => '12,50', 'sales_open' => null, 'total_numbers' => 1600]))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status');

        $settings = app(RaffleSettings::class);
        $this->assertSame(1250, $settings->priceCents());
        $this->assertFalse($settings->salesOpen());
        $this->assertSame(1600, RaffleNumber::count());
        $this->assertSame("Parágrafo 1\n\nParágrafo 2", $settings->get('raffle.story'));

        $this->get('/')->assertSee('As vendas estão encerradas');
    }

    public function test_cannot_shrink_numbers_below_a_sold_one(): void
    {
        $this->paidOrder([1400]);

        $this->actingAs($this->admin)
            ->put(route('admin.settings.update'), $this->settingsForm(['total_numbers' => 1000]))
            ->assertSessionHasErrors('first_number');

        $this->assertSame(1500, RaffleNumber::count());
    }

    public function test_settings_validation(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.settings.update'), $this->settingsForm(['price' => 'abc', 'reservation_minutes' => 1, 'instagram_url' => 'nao-e-link']))
            ->assertSessionHasErrors(['price_cents', 'reservation_minutes', 'instagram_url']);
    }

    // ------------------------------------------------------------------
    // Prêmios
    // ------------------------------------------------------------------

    public function test_prizes_crud_with_photo(): void
    {
        Storage::fake('uploads');

        $this->actingAs($this->admin)->post(route('admin.prizes.store'), [
            'title' => 'Prêmio Novo',
            'image' => UploadedFile::fake()->image('foto.png', 400, 400),
        ])->assertRedirect(route('admin.prizes.index'));

        $prize = Prize::query()->where('title', 'Prêmio Novo')->sole();
        $this->assertSame(43, $prize->position);
        Storage::disk('uploads')->assertExists($prize->image_path);
        $this->get(route('raffle.prizes.image', $prize))->assertOk();

        $this->actingAs($this->admin)->put(route('admin.prizes.update', $prize), ['title' => 'Prêmio Editado', 'remove_image' => '1']);
        $old = $prize->image_path;
        $prize->refresh();
        $this->assertSame('Prêmio Editado', $prize->title);
        $this->assertNull($prize->image_path);
        Storage::disk('uploads')->assertMissing($old);

        $this->actingAs($this->admin)->delete(route('admin.prizes.destroy', $prize));
        $this->assertSame(42, Prize::count());
    }

    public function test_prizes_reorder_and_removal_keep_positions_sequential(): void
    {
        $second = Prize::ordered()->skip(1)->first();

        $this->actingAs($this->admin)->patch(route('admin.prizes.move', $second), ['direction' => 'up']);
        $this->assertSame($second->id, Prize::ordered()->first()->id);

        $this->actingAs($this->admin)->delete(route('admin.prizes.destroy', Prize::ordered()->first()));
        $this->assertSame(range(1, 41), Prize::ordered()->pluck('position')->all());
    }

    public function test_upload_rejects_non_images(): void
    {
        Storage::fake('uploads');

        $this->actingAs($this->admin)->post(route('admin.prizes.store'), [
            'title' => 'X',
            'image' => UploadedFile::fake()->create('arquivo.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('image');
    }

    // ------------------------------------------------------------------
    // Sorteio
    // ------------------------------------------------------------------

    public function test_draw_picks_a_sold_number_and_records_winner(): void
    {
        $order = $this->paidOrder([77]);
        app(ReserveNumbers::class)->handle(['buyer_name' => 'Reserva', 'buyer_phone' => '53911112222', 'buyer_email' => 'r@example.com'], [78]);
        $prize = Prize::ordered()->first();

        $this->actingAs($this->admin)->post(route('admin.draws.draw', $prize))
            ->assertRedirect(route('admin.draws.show', ['prize' => $prize, 'revelar' => 1]));

        $draw = Draw::sole();
        $this->assertSame(77, $draw->number); // o 78 está só reservado: não concorre
        $this->assertSame($order->id, $draw->order_id);

        $this->actingAs($this->admin)->get(route('admin.draws.show', ['prize' => $prize, 'revelar' => 1]))
            ->assertOk()
            ->assertSee('••••')
            ->assertSee('Maria S.')
            ->assertSee('data-draw-reveal="0077"', false);
    }

    public function test_same_number_can_win_several_prizes(): void
    {
        $this->paidOrder([5]);

        foreach (Prize::ordered()->limit(3)->get() as $prize) {
            $this->actingAs($this->admin)->post(route('admin.draws.draw', $prize));
        }

        $this->assertSame([5, 5, 5], Draw::pluck('number')->all());
    }

    public function test_prize_cannot_be_drawn_twice_until_undone(): void
    {
        $this->paidOrder([5, 6, 7]);
        $prize = Prize::ordered()->first();

        $this->actingAs($this->admin)->post(route('admin.draws.draw', $prize));
        $this->actingAs($this->admin)->post(route('admin.draws.draw', $prize))->assertSessionHasErrors('draw');
        $this->assertSame(1, Draw::count());

        $this->actingAs($this->admin)->delete(route('admin.draws.undo', $prize));
        $this->assertSame(0, Draw::count());
    }

    public function test_draw_without_sales_shows_error(): void
    {
        $this->actingAs($this->admin)->post(route('admin.draws.draw', Prize::ordered()->first()))
            ->assertSessionHasErrors(['draw' => 'Nenhum número foi vendido ainda.']);
    }

    public function test_draw_is_uniform_across_sold_numbers(): void
    {
        $this->paidOrder([1, 2, 3, 4]);
        $prize = Prize::ordered()->first();
        $counts = array_fill(1, 4, 0);

        foreach (range(1, 400) as $i) {
            $draw = app(DrawPrize::class)->handle($prize);
            $counts[$draw->number]++;
            $draw->delete();
        }

        foreach ($counts as $count) {
            $this->assertGreaterThan(50, $count); // esperado ~100 cada
        }
    }

    public function test_demo_commands_create_and_clear_only_demo_orders(): void
    {
        $real = $this->paidOrder([1]);

        $this->artisan('raffle:demo', ['compras' => 5])->assertSuccessful();
        $this->assertSame(6, Order::count());

        $this->artisan('raffle:demo-clear')->assertSuccessful();
        $this->assertSame([$real->id], Order::pluck('id')->all());
        $this->assertSame(1, RaffleNumber::query()->whereNotNull('order_id')->count());
    }

    public function test_settings_form_renders_native_checkboxes_with_current_state(): void
    {
        // Checkbox nativo garante que o valor vai no formulário. Se não fosse, salvar
        // qualquer outra configuração fecharia as vendas sem ninguém perceber.
        $html = $this->actingAs($this->admin)->get(route('admin.settings.edit'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<input type="checkbox" name="sales_open" value="1"\s+checked/', $html);
        $this->assertMatchesRegularExpression('/<input type="checkbox" name="show_results" value="1"\s+checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input type="checkbox" name="mural_enabled" value="1"\s+checked/', $html);
    }
}
