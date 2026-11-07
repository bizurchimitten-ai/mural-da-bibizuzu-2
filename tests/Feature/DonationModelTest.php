<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Models\Donation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_donation_starts_pending_with_public_ulid(): void
    {
        $donation = Donation::factory()->create();

        $this->assertSame(DonationStatus::Pending, $donation->status);
        $this->assertSame(26, strlen($donation->public_id));
        $this->assertSame($donation->public_id, $donation->getRouteKey());
    }

    public function test_status_cannot_be_mass_assigned(): void
    {
        // Factories ignoram $fillable, então o teste usa create() direto,
        // como o controller vai fazer com os dados do formulário.
        $donation = Donation::create([
            ...Donation::factory()->raw(),
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        $this->assertSame(DonationStatus::Pending, $donation->fresh()->status);
    }

    public function test_approval_is_idempotent(): void
    {
        $donation = Donation::factory()->create();

        $this->assertTrue($donation->markApproved());
        $firstApprovedAt = $donation->approved_at;

        $this->travel(5)->minutes();
        $this->assertFalse($donation->markApproved()); // webhook repetido não muda nada

        $this->assertSame(DonationStatus::Approved, $donation->status);
        $this->assertEquals($firstApprovedAt, $donation->approved_at);
    }

    public function test_late_payment_on_expired_pix_is_still_approved(): void
    {
        $donation = Donation::factory()->expired()->create();

        $this->assertTrue($donation->markApproved());
        $this->assertSame(DonationStatus::Approved, $donation->status);
    }

    public function test_approved_donation_cannot_expire_but_can_be_refunded(): void
    {
        $donation = Donation::factory()->approved()->create();

        $this->assertFalse($donation->markExpired());
        $this->assertTrue($donation->markRefunded());
        $this->assertSame(DonationStatus::Refunded, $donation->status);
    }

    public function test_wall_shows_only_approved_and_not_hidden(): void
    {
        $visible = Donation::factory()->approved()->create();
        Donation::factory()->approved()->hiddenByModeration()->create();
        Donation::factory()->create(); // pending
        Donation::factory()->expired()->create();

        $this->assertEquals([$visible->id], Donation::onWall()->pluck('id')->all());
    }

    public function test_total_counts_hidden_messages_but_not_pending_or_refunded(): void
    {
        Donation::factory()->approved()->create(['amount_cents' => 1000]);
        Donation::factory()->approved()->hiddenByModeration()->create(['amount_cents' => 2000]);
        Donation::factory()->create(['amount_cents' => 50000]);
        $refunded = Donation::factory()->approved()->create(['amount_cents' => 7000]);
        $refunded->markRefunded();

        $this->assertSame(3000, Donation::totalRaisedCents());
    }

    public function test_biggest_ranking_skips_hidden_amounts(): void
    {
        $small = Donation::factory()->approved()->create(['amount_cents' => 1000]);
        Donation::factory()->approved()->hiddenAmount()->create(['amount_cents' => 99999]);
        $big = Donation::factory()->approved()->create(['amount_cents' => 5000]);

        $this->assertEquals([$big->id, $small->id], Donation::onWall()->biggest()->pluck('id')->all());
    }

    public function test_overdue_finds_only_pending_past_expiration(): void
    {
        $overdue = Donation::factory()->overdue()->create();
        Donation::factory()->create(); // ainda no prazo
        Donation::factory()->approved()->overdue()->create();

        $this->assertEquals([$overdue->id], Donation::overdue()->pluck('id')->all());
    }

    public function test_display_helpers(): void
    {
        $donation = Donation::factory()->make(['donor_name' => 'Maria', 'amount_cents' => 123456]);
        $this->assertSame('Maria', $donation->display_name);
        $this->assertSame('R$ 1.234,56', $donation->display_amount);

        $anon = Donation::factory()->anonymous()->hiddenAmount()->make();
        $this->assertSame('Anônimo', $anon->display_name);
        $this->assertNull($anon->display_amount);
    }

    public function test_sensitive_fields_are_not_serialized(): void
    {
        $json = Donation::factory()->create()->toArray();

        $this->assertArrayNotHasKey('payer_email', $json);
        $this->assertArrayNotHasKey('pix_qr_code_base64', $json);
        $this->assertArrayNotHasKey('id', $json);
    }
}
