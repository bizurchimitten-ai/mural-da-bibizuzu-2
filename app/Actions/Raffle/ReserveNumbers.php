<?php

namespace App\Actions\Raffle;

use App\Enums\NumberStatus;
use App\Exceptions\NumbersUnavailableException;
use App\Exceptions\SalesClosedException;
use App\Models\Order;
use App\Models\RaffleNumber;
use App\Support\RaffleBoard;
use App\Support\RaffleSettings;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cria a compra e reserva os números, tudo numa transação só.
 *
 * A garantia de que um número nunca fica com dois compradores está no UPDATE
 * condicional ("só se ainda estiver disponível"): se a quantidade de linhas
 * atualizadas não bater, alguém pegou um dos números antes e a transação
 * inteira é desfeita. Com o SQLite em modo IMMEDIATE, duas reservas ao mesmo
 * tempo são executadas uma depois da outra.
 */
class ReserveNumbers
{
    public function __construct(private readonly RaffleSettings $settings) {}

    /**
     * @param  array{buyer_name: string, buyer_phone: string, buyer_email: string}  $buyer
     * @param  list<int>  $numbers  números escolhidos (vazio quando $randomCount é usado)
     *
     * @throws NumbersUnavailableException
     * @throws SalesClosedException
     */
    public function handle(array $buyer, array $numbers = [], int $randomCount = 0): Order
    {
        if (! $this->settings->salesOpen()) {
            throw new SalesClosedException('As vendas estão encerradas.');
        }

        $numbers = array_values(array_unique(array_map('intval', $numbers)));
        $quantity = $numbers === [] ? $randomCount : count($numbers);

        if ($quantity < 1 || $quantity > $this->settings->maxPerOrder()) {
            throw new InvalidArgumentException('Quantidade de números inválida.');
        }

        $order = DB::transaction(function () use ($buyer, $numbers, $quantity) {
            if ($numbers === []) {
                $numbers = RaffleNumber::query()
                    ->where('status', NumberStatus::Available)
                    ->inRandomOrder()
                    ->limit($quantity)
                    ->pluck('number')
                    ->map(fn ($n) => (int) $n)
                    ->all();

                if (count($numbers) < $quantity) {
                    throw new NumbersUnavailableException([], 'Não há números disponíveis suficientes.');
                }
            }

            $now = now();
            $reservedUntil = $now->addMinutes($this->settings->reservationMinutes());
            $unitPrice = $this->settings->priceCents();

            $order = Order::create([
                ...$buyer,
                'consented_at' => $now,
                'quantity' => $quantity,
                'unit_price_cents' => $unitPrice,
                'amount_cents' => $unitPrice * $quantity,
                'reserved_until' => $reservedUntil,
                // O MP exige no mínimo 30 min de validade no Pix. A reserva pode ser
                // menor: quando ela acaba, o sistema cancela o Pix (RefreshPendingPayment).
                'pix_expires_at' => $now->addMinutes(max($this->settings->reservationMinutes(), 30) + 1),
            ]);

            $reserved = RaffleNumber::query()
                ->whereIn('number', $numbers)
                ->where('status', NumberStatus::Available)
                ->update(['status' => NumberStatus::Reserved, 'order_id' => $order->id]);

            if ($reserved !== count($numbers)) {
                $taken = RaffleNumber::query()
                    ->whereIn('number', $numbers)
                    ->where(fn ($q) => $q->where('status', '!=', NumberStatus::Available)->where(fn ($q) => $q->whereNull('order_id')->orWhere('order_id', '!=', $order->id)))
                    ->orderBy('number')
                    ->pluck('number')
                    ->map(fn ($n) => (int) $n)
                    ->all();

                // Números que nem existem (fora de 1..total) também contam como indisponíveis
                $existing = RaffleNumber::query()->whereIn('number', $numbers)->pluck('number')->map(fn ($n) => (int) $n)->all();
                $taken = array_values(array_unique([...$taken, ...array_diff($numbers, $existing)]));
                sort($taken);

                throw new NumbersUnavailableException($taken);
            }

            DB::table('order_numbers')->insert(array_map(
                fn (int $n) => ['order_id' => $order->id, 'number' => $n],
                $numbers,
            ));

            return $order;
        });

        RaffleBoard::forget();

        return $order;
    }
}
