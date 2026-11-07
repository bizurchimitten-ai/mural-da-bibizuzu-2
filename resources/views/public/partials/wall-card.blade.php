{{--
    Card de uma doação no mural.
    $donation: App\Models\Donation
    $rank (opcional): posição no ranking de maiores doações
--}}
<article class="rounded-2xl border border-camp-line bg-camp-card p-5">
    <header class="flex items-start justify-between gap-3">
        @isset($rank)
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-camp-bg font-display text-sm font-semibold text-camp-rose"
                  aria-label="{{ $rank }}º lugar">{{ $rank }}º</span>
        @endisset
        <div class="min-w-0 flex-1">
            <h3 class="truncate font-semibold">{{ $donation->display_name }}</h3>
            <p class="text-xs text-camp-muted">
                <time datetime="{{ $donation->approved_at?->toIso8601String() }}">{{ $donation->approved_at?->diffForHumans() }}</time>
            </p>
        </div>
        @if ($donation->display_amount)
            <span class="shrink-0 rounded-full bg-camp-rose-soft px-3 py-1 text-sm font-semibold text-camp-rose">
                {{ $donation->display_amount }}
            </span>
        @endif
    </header>

    @if (filled($donation->message))
        {{-- {{ }} escapa o HTML (proteção contra XSS); whitespace-pre-line preserva as quebras de linha --}}
        <p class="mt-3 leading-relaxed whitespace-pre-line break-words">{{ $donation->message }}</p>
    @endif
</article>
