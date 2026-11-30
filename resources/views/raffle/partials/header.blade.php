<header class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-5 py-5">
    <a href="{{ route('home') }}" class="min-w-0 font-display text-base leading-tight font-semibold sm:text-lg">{{ $settings->title() }}</a>
    <nav class="flex shrink-0 items-center gap-1 whitespace-nowrap text-sm font-semibold sm:gap-2">
        <a href="{{ route('home') }}#premios" class="hidden rounded-full px-3 py-2 hover:bg-camp-card sm:inline-block">Prêmios</a>
        <a href="{{ route('raffle.my-numbers') }}" class="rounded-full px-3 py-2 hover:bg-camp-card">Meus números</a>
        @if ($settings->salesOpen())
            <a href="{{ route('home') }}#numeros" class="rounded-full bg-camp-rose px-4 py-2 text-white hover:bg-camp-rose-dark">Comprar</a>
        @endif
    </nav>
</header>
