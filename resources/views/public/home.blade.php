@extends('layouts.public')

@php
    $name = config('campaign.beneficiary');
    $shareText = config('campaign.title').' 💗 Doe via Pix e deixe sua mensagem no mural: '.url('/');
@endphp

@section('content')
    {{-- Barra superior --}}
    <header class="mx-auto flex max-w-5xl items-center justify-between px-5 py-5">
        <a href="{{ route('mural') }}" class="font-display text-lg font-semibold">Ajude a {{ $name }}</a>
        <a href="#doar" class="rounded-full bg-camp-rose px-4 py-2 text-sm font-semibold text-white hover:bg-camp-rose-dark">Doar via Pix</a>
    </header>

    {{-- Destaque: foto + título + progresso --}}
    <section class="mx-auto grid max-w-5xl gap-8 px-5 pb-14 pt-2 md:grid-cols-[5fr_6fr] md:items-center md:gap-12">
        <picture class="block overflow-hidden rounded-3xl bg-camp-line">
            <source srcset="{{ asset('images/bianca.webp') }}" type="image/webp">
            <img src="{{ asset('images/bianca.jpg') }}" alt="Foto da {{ $name }}"
                 width="720" height="1280"
                 class="aspect-[4/5] w-full object-cover object-[50%_35%]">
        </picture>

        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.14em] text-camp-rose">Campanha solidária</p>
            <h1 class="mt-3 font-display text-4xl leading-[1.05] font-semibold sm:text-5xl">{{ config('campaign.title') }}</h1>
            <p class="mt-4 text-lg leading-relaxed text-camp-muted">{{ config('campaign.summary') }}</p>

            @include('public.partials.progress', ['campaign' => $campaign])

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="#doar" class="rounded-full bg-camp-rose px-6 py-3 font-semibold text-white hover:bg-camp-rose-dark">Quero doar</a>
                <a href="#mural" class="rounded-full border border-camp-line bg-camp-card px-6 py-3 font-semibold hover:border-camp-rose">Ver o mural</a>
            </div>
        </div>
    </section>

    {{-- Letreiro de recados (só aparece quando já há recados suficientes) --}}
    @if ($marquee->isNotEmpty())
        @include('public.partials.marquee', ['messages' => $marquee])
    @endif

    {{-- História --}}
    <section class="bg-camp-card">
        <div class="mx-auto grid max-w-5xl gap-10 px-5 py-14 md:grid-cols-[3fr_2fr]">
            <div class="space-y-5 text-lg leading-relaxed">
                <h2 class="font-display text-3xl font-semibold">A história da {{ $name }}</h2>
                <p>Meu nome é Bianca, tenho 22 anos e, desde criança, enfrento uma jornada de cirurgias, tratamentos e desafios por causa da síndrome de Stickler.</p>
                <p>Nos últimos meses, as dores nos meus quadris pioraram muito e passaram a limitar cada vez mais minha vida. Depois de buscar ajuda especializada, surgiu a possibilidade de realizar duas cirurgias, uma em cada quadril, para tentar recuperar minha qualidade de vida e voltar a fazer coisas simples que hoje a dor dificulta.</p>
                <p>Não foi fácil tomar a decisão de pedir ajuda, mas entendi que não preciso enfrentar tudo sozinha. ❤️</p>
                <p>Obrigada, de coração, a todos que estão fazendo parte dessa caminhada. Cada gesto de carinho e apoio me aproxima um pouco mais dessa oportunidade de viver com menos dor e mais liberdade. 🥹</p>
            </div>

            <aside class="space-y-4 self-start">
                <div class="rounded-2xl bg-camp-bg p-6">
                    <h3 class="font-display text-xl font-semibold">Para onde vai o dinheiro</h3>
                    <p class="mt-2 text-sm text-camp-muted">Os custos hospitalares são cobertos pelo plano de saúde. Ficam por conta da {{ $name }}:</p>
                    <ul class="mt-4 space-y-2">
                        @foreach (['Honorários da equipe cirúrgica', 'Medicamentos', 'Fisioterapia', 'Deslocamentos'] as $item)
                            <li class="flex gap-3"><span class="mt-2 size-2 shrink-0 rounded-full bg-camp-rose"></span>{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="rounded-2xl border border-camp-rose/30 bg-camp-rose-soft p-6">
                    <p class="text-sm font-semibold uppercase tracking-wide text-camp-rose">Prazo</p>
                    <p class="mt-1">O valor da primeira cirurgia precisa ser arrecadado até o <strong>{{ config('campaign.deadline_label') }}</strong>.</p>
                </div>
            </aside>
        </div>
    </section>

    {{-- Formulário de doação --}}
    <section id="doar" class="scroll-mt-4">
        <div class="mx-auto grid max-w-5xl gap-10 px-5 py-14 md:grid-cols-[3fr_2fr]">
            @include('public.partials.donation-form')

            <aside class="space-y-4 self-start">
                <div class="rounded-2xl border border-camp-line bg-camp-card p-6">
                    <h3 class="font-display text-xl font-semibold">Como funciona</h3>
                    <ol class="mt-4 space-y-3 text-sm">
                        <li class="flex gap-3"><span class="font-display text-lg font-semibold text-camp-rose">1</span> Escolha o valor e escreva sua mensagem.</li>
                        <li class="flex gap-3"><span class="font-display text-lg font-semibold text-camp-rose">2</span> Pague o Pix pelo app do seu banco (QR Code ou copia e cola).</li>
                        <li class="flex gap-3"><span class="font-display text-lg font-semibold text-camp-rose">3</span> Assim que o pagamento confirmar, sua mensagem aparece no mural.</li>
                    </ol>
                </div>

                <div class="rounded-2xl border border-camp-line bg-camp-card p-6 text-sm">
                    <h3 class="font-display text-xl font-semibold">Outras formas de ajudar</h3>
                    <p class="mt-3">
                        <a href="{{ config('campaign.vakinha_url') }}" target="_blank" rel="noopener" class="font-semibold text-camp-rose underline underline-offset-4">Doar pela Vakinha</a>
                    </p>
                    <p class="mt-3">Pix direto (e-mail):</p>
                    <div class="mt-1 flex items-center gap-2">
                        <code class="truncate rounded-lg bg-camp-bg px-3 py-2">{{ config('campaign.direct_pix_key') }}</code>
                        <button type="button" data-copy="{{ config('campaign.direct_pix_key') }}" class="shrink-0 rounded-lg border border-camp-line px-3 py-2 font-semibold hover:border-camp-rose">Copiar</button>
                    </div>
                    <p class="mt-2 text-camp-muted">Doações pela Vakinha ou pelo Pix direto não aparecem no mural.</p>
                </div>
            </aside>
        </div>
    </section>

    {{-- Mural --}}
    <section id="mural" class="scroll-mt-4 bg-camp-card">
        <div class="mx-auto max-w-5xl px-5 py-14">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="font-display text-3xl font-semibold">Mural de carinho</h2>
                    <p class="mt-1 text-camp-muted">Mensagens de quem já ajudou a {{ $name }}.</p>
                </div>
                <div class="flex rounded-full bg-camp-bg p-1 text-sm font-semibold" role="tablist">
                    <button type="button" role="tab" data-tab="recentes" aria-selected="true" class="rounded-full px-4 py-2">Mais recentes</button>
                    <button type="button" role="tab" data-tab="maiores" aria-selected="false" class="rounded-full px-4 py-2">Maiores doações</button>
                </div>
            </div>

            <div data-panel="recentes" class="mt-8">
                @if ($recent->isEmpty())
                    @include('public.partials.wall-empty')
                @else
                    <div class="grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3" data-masonry>
                        @foreach ($recent as $donation)
                            @include('public.partials.wall-card', ['donation' => $donation])
                        @endforeach
                    </div>
                    @if ($recent->hasPages())
                        <nav class="mt-6 flex justify-center gap-3 text-sm font-semibold">
                            @if (! $recent->onFirstPage())
                                <a href="{{ $recent->previousPageUrl() }}" class="rounded-full border border-camp-line px-5 py-2 hover:border-camp-rose">← Mais novas</a>
                            @endif
                            @if ($recent->hasMorePages())
                                <a href="{{ $recent->nextPageUrl() }}" class="rounded-full border border-camp-line px-5 py-2 hover:border-camp-rose">Mais antigas →</a>
                            @endif
                        </nav>
                    @endif
                @endif
            </div>

            <div data-panel="maiores" class="mt-8" hidden>
                @if ($biggest->isEmpty())
                    @include('public.partials.wall-empty')
                @else
                    <div class="grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3" data-masonry>
                        @foreach ($biggest as $donation)
                            @include('public.partials.wall-card', ['donation' => $donation, 'rank' => $loop->iteration])
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Compartilhar --}}
    <section class="mx-auto max-w-5xl px-5 py-14 text-center">
        <h2 class="font-display text-3xl font-semibold">Não pode doar agora?</h2>
        <p class="mx-auto mt-2 max-w-xl text-camp-muted">Compartilhar já é uma ajuda enorme. Quanto mais gente conhecer a história da {{ $name }}, mais perto ela chega da cirurgia.</p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener"
               class="rounded-full bg-camp-green px-6 py-3 font-semibold text-white hover:opacity-90">Compartilhar no WhatsApp</a>
            <button type="button" data-copy="{{ url('/') }}" class="rounded-full border border-camp-line bg-camp-card px-6 py-3 font-semibold hover:border-camp-rose">Copiar link</button>
        </div>
    </section>

    {{-- Botão fixo no celular --}}
    <div class="fixed inset-x-0 bottom-0 z-10 border-t border-camp-line bg-camp-bg/95 p-3 backdrop-blur md:hidden" data-sticky-cta>
        <a href="#doar" class="block rounded-full bg-camp-rose py-3 text-center font-semibold text-white">Doar via Pix</a>
    </div>
    <div class="h-20 md:hidden"></div>
@endsection
