<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Support\Campaign;
use App\Support\RaffleSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Campaign $campaign, RaffleSettings $settings): View
    {
        abort_unless($settings->muralEnabled(), 404);

        return view('public.home', [
            'campaign' => $campaign,
            'recent' => Donation::query()->onWall()->mostRecent()
                ->paginate(12, pageName: 'pagina')
                ->fragment('mural'),
            'biggest' => Donation::query()->onWall()->biggest()->limit(10)->get(),
            'marquee' => $this->marqueeMessages(),
        ]);
    }

    /**
     * Recados mais recentes para o letreiro (só doações com mensagem).
     * Coleção vazia quando ainda há poucos recados: o letreiro não aparece.
     *
     * @return Collection<int, Donation>
     */
    private function marqueeMessages(): Collection
    {
        $messages = Donation::query()
            ->onWall()
            ->whereNotNull('message')
            ->where('message', '!=', '')
            ->mostRecent()
            ->limit(config('campaign.marquee.limit'))
            ->get();

        return $messages->count() >= config('campaign.marquee.min_messages') ? $messages : new Collection;
    }
}
