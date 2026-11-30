@php
    $soldPercent = $board['total'] > 0 ? round($board['sold'] / $board['total'] * 100, 1) : 0;
    $drawAt = $settings->drawAt();
    $digits = strlen((string) $board['total']);
@endphp

<x-layouts::app title="Painel">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-8">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <flux:heading size="xl">Painel da ação solidária</flux:heading>
                <flux:text class="mt-1">
                    Vendas {{ $settings->salesOpen() ? 'abertas' : 'encerradas' }}
                    @if ($drawAt) · sorteio em {{ $drawAt->format('d/m/Y \à\s H:i') }} @endif
                </flux:text>
            </div>
            <flux:button :href="route('admin.settings.edit')" icon="cog-6-tooth" wire:navigate>Configurações</flux:button>
        </div>

        @if ($attention > 0)
            <a href="{{ route('admin.orders.index', ['filtro' => 'atencao']) }}"
               class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 hover:bg-amber-500/20 dark:text-amber-300">
                {{ $attention }} {{ $attention === 1 ? 'compra paga precisa' : 'compras pagas precisam' }} de atenção: o pagamento entrou depois do fim da reserva e algum número já tinha outro dono →
            </a>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Números vendidos', $board['sold'].' de '.$board['total'], number_format($soldPercent, 1, ',', '.').'% · '.$board['available'].' disponíveis'],
                ['Arrecadado', \App\Support\Money::format($revenueCents), $paidOrders.' compras pagas · '.$buyers.' compradores'],
                ['Reservados agora', (string) $board['reserved'], $pendingOrders.' Pix aguardando pagamento'],
                ['Preço do número', \App\Support\Money::format($settings->priceCents()), 'até '.$settings->maxPerOrder().' por compra · reserva de '.$settings->reservationMinutes().' min'],
            ] as [$label, $value, $hint])
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <flux:text>{{ $label }}</flux:text>
                    <p class="mt-1 text-2xl font-semibold">{{ $value }}</p>
                    <flux:text class="mt-1 text-xs">{{ $hint }}</flux:text>
                </div>
            @endforeach
        </div>

        <div class="h-3 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
            <div class="h-full rounded-full bg-camp-rose" style="width: {{ max(1, $soldPercent) }}%"></div>
        </div>

        <div>
            <div class="flex items-center justify-between">
                <flux:heading size="lg">Últimas compras pagas</flux:heading>
                <flux:button size="sm" variant="ghost" :href="route('admin.orders.index')" wire:navigate>Ver todas</flux:button>
            </div>
            <div class="mt-3 divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                @forelse ($recent as $order)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="font-medium">{{ $order->buyer_name }}</p>
                            <flux:text class="text-xs">{{ $order->approved_at?->timezone(config('app.timezone'))->format('d/m H:i') }} · {{ $order->quantity }} número(s)</flux:text>
                        </div>
                        <p class="font-semibold">{{ $order->formatted_amount }}</p>
                    </div>
                @empty
                    <flux:text class="px-4 py-6 text-center">Nenhuma compra paga ainda.</flux:text>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts::app>
