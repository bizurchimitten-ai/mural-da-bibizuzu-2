<?php

namespace App\Support;

use App\Models\Donation;
use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * Números da campanha.
 *
 * Total = doações deste site (automático, vem do banco)
 *       + Vakinha (manual, atualizado no painel)
 *       + Pix direto (manual, atualizado no painel)
 *
 * Por ter partes manuais, o total é sempre uma aproximação.
 */
class Campaign
{
    private ?int $siteRaised = null;

    public function goalCents(): int
    {
        return (int) config('campaign.goal_cents');
    }

    public function siteRaisedCents(): int
    {
        return $this->siteRaised ??= Donation::totalRaisedCents();
    }

    public function vakinhaRaisedCents(): int
    {
        return Setting::getInt(Setting::VAKINHA_RAISED_CENTS);
    }

    public function directPixRaisedCents(): int
    {
        return Setting::getInt(Setting::DIRECT_PIX_RAISED_CENTS);
    }

    public function externalRaisedCents(): int
    {
        return $this->vakinhaRaisedCents() + $this->directPixRaisedCents();
    }

    public function raisedCents(): int
    {
        return $this->siteRaisedCents() + $this->externalRaisedCents();
    }

    /** Quando os valores manuais foram atualizados pela última vez. */
    public function externalUpdatedAt(): ?Carbon
    {
        return collect([
            Setting::lastUpdatedAt(Setting::VAKINHA_RAISED_CENTS),
            Setting::lastUpdatedAt(Setting::DIRECT_PIX_RAISED_CENTS),
        ])->filter()->max();
    }

    /** Percentual da meta (0–100, uma casa decimal). */
    public function progressPercent(): float
    {
        if ($this->goalCents() <= 0) {
            return 0.0;
        }

        return min(100.0, round($this->raisedCents() / $this->goalCents() * 100, 1));
    }

    public function donationsCount(): int
    {
        return Donation::query()->approved()->count();
    }

    public function format(int $cents): string
    {
        return Money::format($cents);
    }
}
