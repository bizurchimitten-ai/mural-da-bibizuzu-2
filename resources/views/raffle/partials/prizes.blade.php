@php
    $visible = 9;
@endphp
<section id="premios" class="scroll-mt-4 border-t border-camp-line">
    <div class="mx-auto max-w-5xl px-5 py-14">
        <h2 class="font-display text-3xl font-semibold">{{ $prizes->count() }} prêmios doados com carinho</h2>
        <p class="mt-1 text-camp-muted">Cada prêmio tem seu próprio sorteio. Obrigada a cada pessoa e negócio que apoiou!</p>

        <ol class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($prizes as $prize)
                <li @class(['flex items-center gap-4 rounded-2xl border border-camp-line bg-camp-card p-4']) @if ($loop->iteration > $visible) data-prize-extra @endif>
                    @if ($prize->image_path)
                        <img src="{{ route('raffle.prizes.image', $prize) }}" alt="" loading="lazy" width="64" height="64"
                             class="size-16 shrink-0 rounded-xl object-cover">
                    @else
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-camp-rose-soft font-display text-sm font-semibold text-camp-rose">{{ $loop->iteration }}º</span>
                    @endif
                    <div class="min-w-0">
                        <p class="font-semibold leading-snug">{{ $prize->title }}</p>
                        @if ($prize->description)
                            <p class="mt-0.5 text-sm text-camp-muted">{{ $prize->description }}</p>
                        @endif
                        @if ($prize->image_path)
                            <p class="mt-0.5 text-xs font-semibold text-camp-rose">{{ $loop->iteration }}º prêmio</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>

        @if ($prizes->count() > $visible)
            <div class="mt-6 text-center" data-prizes-toggle-wrap hidden>
                <button type="button" data-prizes-toggle class="rounded-full border border-camp-line bg-camp-card px-6 py-3 font-semibold hover:border-camp-rose">
                    Ver todos os {{ $prizes->count() }} prêmios
                </button>
            </div>
        @endif
    </div>
</section>
