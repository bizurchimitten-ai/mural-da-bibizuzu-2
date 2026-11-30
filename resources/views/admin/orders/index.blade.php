@use('App\Enums\OrderStatus')
@use('App\Http\Controllers\Admin\OrderController')

@php
    $digits = strlen((string) app(\App\Support\RaffleSettings::class)->totalNumbers());
    $badge = fn (OrderStatus $s) => match ($s) {
        OrderStatus::Approved => 'green',
        OrderStatus::Pending => 'amber',
        OrderStatus::Expired => 'zinc',
        OrderStatus::Refunded => 'red',
    };
@endphp

<x-layouts::app title="Compras">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        <div>
            <flux:heading size="xl">Compras</flux:heading>
            <flux:text class="mt-1">Busque por nome, WhatsApp, e-mail, número escolhido ou ID do pagamento.</flux:text>
        </div>

        <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="sm:w-60">
                <flux:select name="filtro" label="Mostrar" onchange="this.form.submit()">
                    @foreach (OrderController::FILTERS as $key => $label)
                        <flux:select.option value="{{ $key }}" :selected="$filter === $key">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="flex-1">
                <flux:input name="busca" label="Buscar" value="{{ $search }}" placeholder="Ex.: Maria, 53999998888, 0427" />
            </div>
            <flux:button type="submit">Buscar</flux:button>
        </form>

        <flux:text>{{ $orders->total() }} {{ $orders->total() === 1 ? 'resultado' : 'resultados' }}</flux:text>

        <div class="flex flex-col gap-3">
            @forelse ($orders as $order)
                @php($numbers = $order->status === OrderStatus::Approved ? $order->heldNumbers() : $order->requestedNumbers())
                <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold">{{ $order->buyer_name }}</span>
                                <flux:badge size="sm" :color="$badge($order->status)">{{ $order->status->label() }}</flux:badge>
                                @if ($order->needs_attention_at && $order->status === OrderStatus::Approved)
                                    <flux:badge size="sm" color="amber">atenção</flux:badge>
                                @endif
                            </div>
                            <flux:text class="mt-1 text-xs">
                                {{ $order->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                · <a href="https://wa.me/55{{ $order->buyer_phone }}" target="_blank" rel="noopener" class="underline">{{ $order->formatted_phone }}</a>
                                · {{ $order->buyer_email }}
                                @if ($order->mp_payment_id) · MP {{ $order->mp_payment_id }} @endif
                            </flux:text>
                        </div>
                        <p class="text-lg font-semibold">{{ $order->formatted_amount }}</p>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($numbers as $n)
                            <span class="rounded bg-zinc-100 px-1.5 py-0.5 text-xs font-semibold tabular-nums dark:bg-white/10">{{ str_pad((string) $n, $digits, '0', STR_PAD_LEFT) }}</span>
                        @endforeach
                    </div>
                    @if ($order->needs_attention_at && $order->status === OrderStatus::Approved)
                        <flux:text class="mt-2 text-xs text-amber-700 dark:text-amber-400">
                            Pediu {{ $order->quantity }} número(s) e ficou com {{ count($numbers) }}: o pagamento entrou depois da reserva acabar.
                            Combine com a pessoa (outros números ou devolução).
                        </flux:text>
                    @endif
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
                    <flux:text>Nenhuma compra encontrada.</flux:text>
                </div>
            @endforelse
        </div>

        @if ($orders->hasPages())
            <div class="flex justify-between">
                @if ($orders->onFirstPage()) <span></span> @else
                    <flux:button size="sm" :href="$orders->previousPageUrl()">← Anteriores</flux:button>
                @endif
                @if ($orders->hasMorePages())
                    <flux:button size="sm" :href="$orders->nextPageUrl()">Próximas →</flux:button>
                @endif
            </div>
        @endif
    </div>
</x-layouts::app>
