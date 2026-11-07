{{-- Letreiro com os recados mais recentes. $messages: Collection<Donation> --}}
@php
    $duration = $messages->count() * config('campaign.marquee.seconds_per_card');
@endphp

<section class="border-t border-camp-line py-10" aria-labelledby="marquee-title">
    <div class="mx-auto flex max-w-5xl flex-wrap items-end justify-between gap-3 px-5">
        <div>
            <h2 id="marquee-title" class="font-display text-2xl font-semibold">Recados que já chegaram 💗</h2>
            <p class="mt-1 text-sm text-camp-muted">Cada doação vem com uma mensagem para a {{ config('campaign.beneficiary') }}. <span class="md:hidden">Toque para pausar.</span></p>
        </div>
        <a href="#mural" class="text-sm font-semibold text-camp-rose underline underline-offset-4">Ver mural completo</a>
    </div>

    <div class="marquee mt-6" data-marquee style="--marquee-duration: {{ $duration }}s">
        <div class="marquee-viewport">
            <div class="marquee-track">
                {{-- A lista aparece duas vezes para o loop não ter emenda; a cópia é ignorada por leitores de tela --}}
                @foreach ([false, true] as $isCopy)
                    <ul @class(['flex shrink-0 gap-4 pr-4', 'marquee-copy' => $isCopy]) @if ($isCopy) aria-hidden="true" @endif>
                        @foreach ($messages as $donation)
                            <li class="flex w-64 shrink-0 flex-col sm:w-72 rounded-2xl border border-camp-line bg-camp-card p-5">
                                <p class="line-clamp-4 leading-relaxed break-words">“{{ $donation->message }}”</p>
                                <p class="mt-auto pt-4 text-sm">
                                    <span class="font-semibold">{{ $donation->display_name }}</span>
                                    <span class="text-camp-muted">· {{ $donation->approved_at?->diffForHumans() }}</span>
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    </div>

    <div class="mt-6 text-center">
        <a href="#doar" class="inline-block rounded-full bg-camp-rose px-6 py-3 font-semibold text-white hover:bg-camp-rose-dark">Deixe a sua mensagem também →</a>
    </div>
</section>
