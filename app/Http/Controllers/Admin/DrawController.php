<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Raffle\DrawPrize;
use App\Enums\NumberStatus;
use App\Http\Controllers\Controller;
use App\Models\Draw;
use App\Models\Prize;
use App\Models\RaffleNumber;
use App\Support\RaffleSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class DrawController extends Controller
{
    public function index(RaffleSettings $settings): View
    {
        $prizes = Prize::ordered()->with('draw.order')->get();

        return view('admin.draws.index', [
            'prizes' => $prizes,
            'next' => $prizes->first(fn (Prize $p) => $p->draw === null),
            'sold' => RaffleNumber::query()->where('status', NumberStatus::Sold)->count(),
            'settings' => $settings,
        ]);
    }

    public function draw(Prize $prize, DrawPrize $draw): RedirectResponse
    {
        try {
            $draw->handle($prize);
        } catch (RuntimeException $e) {
            return to_route('admin.draws.index')->withErrors(['draw' => $e->getMessage()]);
        }

        return to_route('admin.draws.show', ['prize' => $prize, 'revelar' => 1]);
    }

    /** Tela grande para mostrar na live. */
    public function show(Prize $prize, RaffleSettings $settings): View|RedirectResponse
    {
        $prize->load('draw.order');

        if ($prize->draw === null) {
            return to_route('admin.draws.index');
        }

        $next = Prize::ordered()->whereDoesntHave('draw')->first();

        return view('admin.draws.show', [
            'prize' => $prize,
            'draw' => $prize->draw,
            'next' => $next,
            'position' => Prize::query()->where('position', '<', $prize->position)->count() + 1,
            'label' => $settings->label($prize->draw->number),
            'digits' => strlen((string) $settings->lastNumber()),
        ]);
    }

    public function undo(Prize $prize): RedirectResponse
    {
        Draw::query()->where('prize_id', $prize->id)->delete();

        return to_route('admin.draws.index')->with('status', "Resultado de \"{$prize->title}\" desfeito. Pode sortear de novo.");
    }
}
