@php
    $digits = strlen((string) $settings->totalNumbers());
@endphp

<x-layouts::app title="Sorteio">
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
        <div>
            <flux:heading size="xl">Sorteio</flux:heading>
            <flux:text class="mt-1">
                Sorteia entre os {{ $sold }} números vendidos. Cada prêmio é sorteado separadamente, então um número pode ganhar mais de um.
                Lembre de encerrar as vendas nas Configurações antes da live.
            </flux:text>
        </div>

        @include('admin.partials.status')
        @error('draw')
            <div class="rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-400" role="alert">{{ $message }}</div>
        @enderror

        @if ($settings->salesOpen())
            <div class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-300">
                As vendas ainda estão abertas. Números vendidos depois de um sorteio não concorrem aos prêmios já sorteados.
            </div>
        @endif

        @if ($next)
            <form method="POST" action="{{ route('admin.draws.draw', $next) }}" class="rounded-xl border border-zinc-200 p-6 text-center dark:border-zinc-700">
                @csrf
                <flux:text>Próximo prêmio ({{ $next->position }}º)</flux:text>
                <p class="mt-1 text-xl font-semibold">{{ $next->title }}</p>
                <flux:button type="submit" variant="primary" class="mt-4" icon="sparkles">Sortear este prêmio</flux:button>
            </form>
        @else
            <div class="rounded-xl border border-green-600/30 bg-green-600/10 p-6 text-center text-green-800 dark:text-green-300">
                Todos os prêmios foram sorteados! 🎉
            </div>
        @endif

        <ol class="flex flex-col divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @foreach ($prizes as $prize)
                <li class="flex flex-wrap items-center gap-3 px-4 py-3">
                    <span class="w-8 text-right font-semibold tabular-nums text-zinc-500">{{ $loop->iteration }}º</span>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $prize->title }}</p>
                        @if ($prize->draw)
                            <flux:text class="text-xs">
                                Nº <strong>{{ str_pad((string) $prize->draw->number, $digits, '0', STR_PAD_LEFT) }}</strong>
                                · {{ $prize->draw->order?->buyer_name ?? 'sem comprador' }}
                                @if ($prize->draw->order)
                                    · <a href="https://wa.me/55{{ $prize->draw->order->buyer_phone }}" target="_blank" rel="noopener" class="underline">{{ $prize->draw->order->formatted_phone }}</a>
                                @endif
                            </flux:text>
                        @endif
                    </div>
                    @if ($prize->draw)
                        <flux:button size="sm" variant="ghost" :href="route('admin.draws.show', $prize)">Ver</flux:button>
                        <form method="POST" action="{{ route('admin.draws.undo', $prize) }}"
                              onsubmit="return confirm('Desfazer o resultado deste prêmio? Use só se o sorteio precisar ser refeito.')">
                            @csrf @method('DELETE')
                            <flux:button size="sm" variant="ghost" type="submit">Desfazer</flux:button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.draws.draw', $prize) }}">
                            @csrf
                            <flux:button size="sm" type="submit">Sortear</flux:button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</x-layouts::app>
