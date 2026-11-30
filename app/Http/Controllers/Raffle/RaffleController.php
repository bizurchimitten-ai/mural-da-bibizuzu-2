<?php

namespace App\Http\Controllers\Raffle;

use App\Http\Controllers\Controller;
use App\Models\Prize;
use App\Support\RaffleBoard;
use App\Support\RaffleSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class RaffleController extends Controller
{
    public function home(RaffleSettings $settings, RaffleBoard $board): View
    {
        $prizes = Prize::ordered()->with('draw.order')->get();

        return view('raffle.home', [
            'settings' => $settings,
            'board' => $board->snapshot(),
            'prizes' => $prizes,
            'results' => $settings->showResults() ? $prizes->filter(fn (Prize $p) => $p->draw !== null)->values() : collect(),
        ]);
    }

    /** Estado compacto da grade, para atualizar a página sem recarregar. */
    public function board(RaffleBoard $board, RaffleSettings $settings): JsonResponse
    {
        return response()->json([...$board->snapshot(), 'sales_open' => $settings->salesOpen()])
            ->header('Cache-Control', 'public, max-age=3');
    }
}
