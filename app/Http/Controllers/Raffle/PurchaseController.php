<?php

namespace App\Http\Controllers\Raffle;

use App\Actions\Payments\RefreshPendingPayment;
use App\Actions\Raffle\CreatePurchase;
use App\Enums\OrderStatus;
use App\Exceptions\NumbersUnavailableException;
use App\Exceptions\SalesClosedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePurchaseRequest;
use App\Models\Order;
use App\Services\MercadoPago\MercadoPagoException;
use App\Support\RaffleSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    private const MP_CHECK_INTERVAL_SECONDS = 10;

    public function store(StorePurchaseRequest $request, CreatePurchase $purchase): RedirectResponse
    {
        try {
            $order = $purchase->handle($request->buyer(), $request->numbers(), $request->randomCount());
        } catch (NumbersUnavailableException $e) {
            $message = $e->numbers === []
                ? 'Não há números disponíveis suficientes. Tente uma quantidade menor.'
                : (count($e->numbers) === 1
                    ? "O número {$e->numbers[0]} acabou de ser reservado por outra pessoa. Escolha outro."
                    : 'Os números '.implode(', ', $e->numbers).' acabaram de ser reservados por outras pessoas. Escolha outros.');

            return $this->backToNumbers($message, $e->numbers);
        } catch (SalesClosedException) {
            return $this->backToNumbers('As vendas estão encerradas.');
        } catch (MercadoPagoException $e) {
            Log::error('Falha ao gerar Pix da compra', ['error' => $e->getMessage()]);

            return $this->backToNumbers('Não conseguimos gerar o Pix agora. Seus números não foram reservados; tente de novo em alguns instantes.');
        }

        return redirect()->route('raffle.orders.show', $order);
    }

    /** Tela do Pix → vira confirmação quando o pagamento entra. */
    public function show(Order $order, RaffleSettings $settings): View
    {
        return view('raffle.order', [
            'order' => $order,
            'settings' => $settings,
            'numbers' => $order->status === OrderStatus::Approved ? $order->heldNumbers() : $order->requestedNumbers(),
        ]);
    }

    /** Polling da tela do Pix. */
    public function status(Order $order, RefreshPendingPayment $refresh): JsonResponse
    {
        // O webhook normalmente resolve. Se atrasar, a própria tela consulta o MP
        // (no máximo a cada 10s por compra, não importa quantas abas abertas).
        if ($order->isAwaitingPayment()
            && Cache::add("order-mp-check:{$order->public_id}", true, self::MP_CHECK_INTERVAL_SECONDS)) {
            $refresh->handle($order);
            $order->refresh();
        }

        return response()->json([
            'status' => $order->status->value,
            'label' => $order->status->label(),
            'reserved_until' => $order->reserved_until->toIso8601String(),
        ]);
    }

    /** @param  list<int>  $taken */
    private function backToNumbers(string $message, array $taken = []): RedirectResponse
    {
        return back()
            ->withInput()
            ->withErrors(['purchase' => $message])
            ->with('taken_numbers', $taken)
            ->withFragment('numeros');
    }
}
