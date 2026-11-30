@php
    $label = str_pad((string) $draw->number, $digits, '0', STR_PAD_LEFT);
    $reveal = request()->boolean('revelar');
@endphp

<x-layouts::app :title="'Sorteio: '.$prize->title">
    <div class="mx-auto flex w-full max-w-3xl flex-col items-center gap-6 py-6 text-center">
        <flux:text>{{ $position }}º prêmio</flux:text>
        <p class="text-2xl font-semibold sm:text-3xl">{{ $prize->title }}</p>

        <div class="my-4 rounded-3xl bg-camp-rose px-10 py-8 text-white shadow-xl sm:px-16">
            <p class="text-sm font-semibold uppercase tracking-[0.2em] text-white/80">Número sorteado</p>
            <p class="mt-2 font-display text-7xl font-semibold tabular-nums sm:text-9xl"
               data-draw-reveal="{{ $label }}" data-draw-animate="{{ $reveal ? '1' : '0' }}" data-draw-digits="{{ $digits }}">{{ $reveal ? str_repeat('•', $digits) : $label }}</p>
        </div>

        <div data-draw-winner @class(['transition-opacity duration-500', 'opacity-0' => $reveal])>
            @if ($draw->order)
                <p class="text-3xl font-semibold">{{ $draw->order->public_name }}</p>
                <flux:text class="mt-2">Contato (não mostrar na live): {{ $draw->order->buyer_name }} · {{ $draw->order->formatted_phone }}</flux:text>
            @else
                <flux:text>Número sem comprador registrado.</flux:text>
            @endif
        </div>

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            @if ($next)
                <form method="POST" action="{{ route('admin.draws.draw', $next) }}">
                    @csrf
                    <flux:button type="submit" variant="primary" icon="sparkles">Sortear o próximo: {{ $next->title }}</flux:button>
                </form>
            @endif
            <flux:button :href="route('admin.draws.index')">Lista de prêmios</flux:button>
        </div>
    </div>
</x-layouts::app>
