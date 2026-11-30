@extends('layouts.public')

@use('App\Enums\OrderStatus')

@php
    $input = 'w-full rounded-xl border border-camp-line bg-white px-4 py-3 text-base outline-none transition focus:border-camp-rose focus:ring-2 focus:ring-camp-rose/20';
    $digits = strlen((string) $settings->totalNumbers());
    $label = fn (int $n) => str_pad((string) $n, $digits, '0', STR_PAD_LEFT);
@endphp

@section('title', 'Meus números - '.$settings->title())
@section('og_image', asset('images/og-acao-solidaria.jpg'))
@section('noindex', true)

@push('head')
    @vite('resources/js/raffle.js')
@endpush

@section('content')
    @include('raffle.partials.header')

    <main class="mx-auto max-w-xl px-5 pb-16">
        <div class="rounded-3xl border border-camp-line bg-camp-card p-6 sm:p-8">
            <h1 class="font-display text-3xl font-semibold">Meus números</h1>
            <p class="mt-1 text-camp-muted">Informe o WhatsApp e o e-mail usados na compra.</p>

            <form method="POST" action="{{ route('raffle.my-numbers.lookup') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="buyer_phone" class="font-semibold">WhatsApp</label>
                    <input id="buyer_phone" name="buyer_phone" type="tel" inputmode="tel" autocomplete="tel-national" data-phone
                           value="{{ old('buyer_phone', request('buyer_phone')) }}" placeholder="(53) 99999-8888" class="{{ $input }} mt-2">
                    @error('buyer_phone')<p class="mt-1 text-sm text-camp-rose">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="buyer_email" class="font-semibold">E-mail</label>
                    <input id="buyer_email" name="buyer_email" type="email" inputmode="email" autocomplete="email"
                           value="{{ old('buyer_email', request('buyer_email')) }}" placeholder="voce@exemplo.com" class="{{ $input }} mt-2">
                    @error('buyer_email')<p class="mt-1 text-sm text-camp-rose">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="w-full rounded-full bg-camp-rose px-6 py-3 font-semibold text-white hover:bg-camp-rose-dark">Consultar</button>
            </form>
        </div>

        @if ($orders !== null)
            <div class="mt-6 space-y-4">
                @forelse ($orders as $order)
                    @php
                        $numbers = $order->status === OrderStatus::Approved ? $order->heldNumbers() : $order->requestedNumbers();
                    @endphp
                    <article class="rounded-2xl border border-camp-line bg-camp-card p-5">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm text-camp-muted">{{ $order->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · {{ $order->formatted_amount }}</p>
                            <span @class([
                                'rounded-full px-3 py-1 text-xs font-semibold',
                                'bg-green-100 text-green-800' => $order->status === OrderStatus::Approved,
                                'bg-amber-100 text-amber-800' => $order->status === OrderStatus::Pending,
                            ])>{{ $order->status->label() }}</span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($numbers as $n)
                                <span class="rounded-md bg-camp-rose px-2 py-0.5 text-sm font-semibold text-white tabular-nums">{{ $label($n) }}</span>
                            @endforeach
                        </div>
                        @if ($order->status === OrderStatus::Pending)
                            <a href="{{ route('raffle.orders.show', $order) }}" class="mt-4 inline-block text-sm font-semibold text-camp-rose underline underline-offset-4">Pagar o Pix desta reserva</a>
                        @endif
                    </article>
                @empty
                    <p class="rounded-2xl border border-dashed border-camp-line p-6 text-center text-camp-muted">
                        Nenhuma compra encontrada com esse WhatsApp e e-mail. Confira se digitou igual ao da compra.
                    </p>
                @endforelse
            </div>
        @endif
    </main>
@endsection

@section('footer')
    @include('raffle.partials.footer')
@endsection
