@extends('layouts.public')

@php
    $drawAt = $settings->drawAt();
    $price = \App\Support\Money::format($settings->priceCents());
    $soldPercent = $board['total'] > 0 ? round($board['sold'] / $board['total'] * 100, 1) : 0;
    $shareText = $settings->title().' 💗 Números a '.$price.', '.$prizes->count().' prêmios. Participe: '.url('/');
@endphp

@section('title', $settings->title())
@section('og_title', $settings->title())
@section('description', $settings->summary())
@section('og_image', asset('images/og-acao-solidaria.jpg'))

@push('head')
    @vite('resources/js/raffle.js')
@endpush

@section('content')
    @include('raffle.partials.header')

    {{-- Destaque --}}
    <section class="mx-auto grid max-w-5xl gap-8 px-5 pb-14 pt-2 md:grid-cols-[5fr_6fr] md:items-center md:gap-12">
        <picture class="block overflow-hidden rounded-3xl bg-camp-line">
            <source srcset="{{ asset('images/bianca.webp') }}" type="image/webp">
            <img src="{{ asset('images/bianca.jpg') }}" alt="Foto da Bianca" width="720" height="1280"
                 class="aspect-[4/5] w-full object-cover object-[50%_35%]">
        </picture>

        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.14em] text-camp-rose">Ajude a Bianca</p>
            <h1 class="mt-3 font-display text-4xl leading-[1.05] font-semibold sm:text-5xl">{{ $settings->title() }}</h1>
            <p class="mt-4 text-lg leading-relaxed text-camp-muted">{{ $settings->summary() }}</p>

            <ul class="mt-6 flex flex-wrap gap-2 text-sm font-semibold">
                <li class="rounded-full bg-camp-card px-4 py-2 ring-1 ring-camp-line">{{ $price }} por número</li>
                <li class="rounded-full bg-camp-card px-4 py-2 ring-1 ring-camp-line">{{ $prizes->count() }} prêmios</li>
                @if ($drawAt)
                    <li class="rounded-full bg-camp-card px-4 py-2 ring-1 ring-camp-line">
                        Sorteio {{ $drawAt->format('d/m') }}{{ $drawAt->format('H:i') !== '00:00' ? ' às '.$drawAt->format('H\hi') : '' }}, ao vivo no Instagram
                    </li>
                @endif
            </ul>

            <div class="mt-6 rounded-2xl border border-camp-line bg-camp-card p-5">
                <div class="flex items-baseline justify-between gap-3">
                    <p class="font-display text-3xl font-semibold"><span data-sold-count>{{ $board['sold'] }}</span> <span class="text-lg text-camp-muted">de {{ number_format($board['total'], 0, ',', '.') }}</span></p>
                    <p class="text-sm font-semibold text-camp-rose"><span data-sold-percent>{{ number_format($soldPercent, 1, ',', '.') }}</span>%</p>
                </div>
                <p class="text-sm text-camp-muted">números vendidos</p>
                <div class="mt-4 h-3 overflow-hidden rounded-full bg-camp-rose-soft" role="progressbar" aria-label="Números vendidos"
                     aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $soldPercent }}">
                    <div class="h-full rounded-full bg-camp-rose transition-[width] duration-700" style="width: {{ max(2, $soldPercent) }}%" data-sold-bar></div>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                @if ($settings->salesOpen())
                    <a href="#numeros" class="rounded-full bg-camp-rose px-6 py-3 font-semibold text-white hover:bg-camp-rose-dark">Escolher meus números</a>
                @endif
                <a href="#premios" class="rounded-full border border-camp-line bg-camp-card px-6 py-3 font-semibold hover:border-camp-rose">Ver os {{ $prizes->count() }} prêmios</a>
            </div>
        </div>
    </section>

    @if ($results->isNotEmpty())
        @include('raffle.partials.results')
    @endif

    @include('raffle.partials.prizes')

    @include('raffle.partials.numbers')

    {{-- História --}}
    <section class="bg-camp-card">
        <div class="mx-auto grid max-w-5xl gap-10 px-5 py-14 md:grid-cols-[3fr_2fr]">
            <div class="space-y-5 text-lg leading-relaxed">
                <h2 class="font-display text-3xl font-semibold">Por que esta ação existe</h2>
                @foreach ($settings->storyParagraphs() as $paragraph)
                    <p class="whitespace-pre-line">{{ $paragraph }}</p>
                @endforeach
            </div>

            @include('raffle.partials.rules')
        </div>
    </section>

    {{-- Compartilhar --}}
    <section class="mx-auto max-w-5xl px-5 py-14 text-center">
        <h2 class="font-display text-3xl font-semibold">Compartilhe com quem pode ajudar</h2>
        <p class="mx-auto mt-2 max-w-xl text-camp-muted">Quanto mais gente participar, mais perto a Bianca chega da cirurgia.</p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener"
               class="rounded-full bg-camp-green px-6 py-3 font-semibold text-white hover:opacity-90">Compartilhar no WhatsApp</a>
            <button type="button" data-copy="{{ url('/') }}" class="rounded-full border border-camp-line bg-camp-card px-6 py-3 font-semibold hover:border-camp-rose">Copiar link</button>
        </div>
    </section>

    @include('raffle.partials.checkout')
@endsection

@section('footer')
    @include('raffle.partials.footer')
@endsection
