<?php

namespace App\Http\Controllers;

use App\Actions\Payments\RefreshPendingPayment;
use App\Enums\DonationStatus;
use App\Models\Donation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * Polling da tela do QR: "já pagou?"
 */
class DonationStatusController extends Controller
{
    /** Intervalo mínimo entre consultas ao MP para a mesma doação. */
    private const MP_CHECK_INTERVAL_SECONDS = 10;

    public function __invoke(Donation $donation, RefreshPendingPayment $refresh): JsonResponse
    {
        // O webhook normalmente resolve sozinho. Mas, se ele atrasar, a própria
        // tela consulta o MP — no máximo uma vez a cada 10s por doação, não
        // importa quantas abas a pessoa abriu.
        if ($donation->status === DonationStatus::Pending
            && Cache::add("donation-mp-check:{$donation->public_id}", true, self::MP_CHECK_INTERVAL_SECONDS)) {
            $refresh->handle($donation);
            $donation->refresh();
        }

        return response()->json([
            'status' => $donation->status->value,
            'label' => $donation->status->label(),
            'expires_at' => $donation->expires_at?->toIso8601String(),
        ]);
    }
}
