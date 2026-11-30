@extends('layouts.public')

@use('App\Enums\OrderStatus')

@php
    $digits = strlen((string) $settings->totalNumbers());
    $label = fn (int $n) => str_pad((string) $n, $digits, '0', STR_PAD_LEFT);
    $drawAt = $settings->drawAt();
    $shareText = 'Comprei meus números na '.$settings->title().' 💗 Participe também: '.url('/');
@endphp

@section('title', 'Sua compra - '.$settings->title())
@section('og_title', $settings->title())
@section('og_image', asset('images/og-acao-solidaria.jpg'))
@section('noindex', true)

@section('content')
    @include('raffle.partials.header')

    <main class="mx-auto max-w-xl px-5 pb-16">
        @switch($order->status)
            @case(OrderStatus::Approved)
                <div class="rounded-3xl border border-camp-line bg-camp-card p-8 text-center">
                    <p class="text-5xl">🎉</p>
                    <h1 class="mt-4 font-display text-3xl font-semibold">Pagamento confirmado!</h1>
                    <p class="mt-2 text-camp-muted">Obrigada, {{ \Illuminate\Support\Str::before($order->buyer_name, ' ') }}! Seus números:</p>

                    <div class="mt-5 flex flex-wrap justify-center gap-2">
                        @foreach ($numbers as $n)
                            <span class="rounded-lg bg-camp-rose px-3 py-1.5 font-display text-lg font-semibold text-white tabular-nums">{{ $label($n) }}</span>
                        @endforeach
                    </div>

                    @if ($order->needs_attention_at)
                        <p class="mt-5 rounded-xl bg-amber-100 p-3 text-sm text-amber-900">
                            Seu pagamento entrou depois do fim da reserva e alguns números já tinham sido vendidos para outra pessoa.
                            A organização vai entrar em contato pelo WhatsApp para resolver.
                        </p>
                    @endif

                    @if ($drawAt)
                        <p class="mt-6 text-camp-muted">O sorteio é em <strong class="text-camp-ink">{{ $drawAt->format('d/m') }}</strong>, ao vivo no Instagram. Se você ganhar, avisamos pelo WhatsApp.</p>
                    @endif
                    <p class="mt-2 text-sm text-camp-muted">Pode consultar seus números quando quiser em <a href="{{ route('raffle.my-numbers') }}" class="font-semibold text-camp-rose underline underline-offset-4">Meus números</a>.</p>

                    <div class="mt-8 flex flex-col gap-3">
                        <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener"
                           class="rounded-full bg-camp-green px-6 py-3 font-semibold text-white hover:opacity-90">Compartilhar no WhatsApp</a>
                        <a href="{{ route('home') }}#numeros" class="rounded-full border border-camp-line px-6 py-3 font-semibold hover:border-camp-rose">Comprar mais números</a>
                    </div>
                </div>
                @break

            @case(OrderStatus::Pending)
                <div class="rounded-3xl border border-camp-line bg-camp-card p-6 sm:p-8"
                     data-status-url="{{ route('raffle.orders.status', $order) }}"
                     data-current-status="{{ $order->status->value }}">
                    <p class="text-sm font-semibold uppercase tracking-[0.14em] text-camp-rose">Números reservados</p>
                    <h1 class="mt-2 font-display text-3xl font-semibold">Falta só pagar <span class="whitespace-nowrap">{{ $order->formatted_amount }}</span></h1>

                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @foreach ($numbers as $n)
                            <span class="rounded-md bg-camp-rose-soft px-2 py-0.5 text-sm font-semibold text-camp-rose tabular-nums">{{ $label($n) }}</span>
                        @endforeach
                    </div>

                    <div class="mt-5 flex items-center gap-3 rounded-xl bg-amber-100 p-4 text-sm text-amber-900" aria-live="polite">
                        <span class="relative flex size-3 shrink-0">
                            <span class="absolute inline-flex size-full animate-ping rounded-full bg-amber-500 opacity-60"></span>
                            <span class="relative inline-flex size-3 rounded-full bg-amber-600"></span>
                        </span>
                        <span>Seus números ficam reservados por mais <strong data-expires-at="{{ $order->reserved_until->toIso8601String() }}">--:--</strong>. Pague antes disso.</span>
                    </div>

                    <label for="pix-code" class="mt-6 block font-semibold">Pix copia e cola</label>
                    <textarea id="pix-code" readonly rows="3"
                              class="mt-2 w-full resize-none rounded-xl border border-camp-line bg-camp-bg p-3 font-mono text-xs break-all">{{ $order->pix_qr_code }}</textarea>
                    <button type="button" data-copy-target="#pix-code"
                            class="mt-3 w-full rounded-full bg-camp-rose px-6 py-4 text-lg font-semibold text-white hover:bg-camp-rose-dark">
                        Copiar código Pix
                    </button>

                    @if ($order->pix_qr_code_base64)
                        <div class="mt-8 text-center">
                            <p class="font-semibold">Ou escaneie o QR Code</p>
                            <img src="data:image/png;base64,{{ $order->pix_qr_code_base64 }}" alt="QR Code do Pix"
                                 width="240" height="240" class="mx-auto mt-3 size-60 rounded-xl border border-camp-line bg-white p-2">
                        </div>
                    @endif

                    <p class="mt-6 text-center text-sm text-camp-muted">Esta página atualiza sozinha quando o pagamento for confirmado.</p>
                </div>
                @break

            @default
                <div class="rounded-3xl border border-camp-line bg-camp-card p-8 text-center">
                    <h1 class="font-display text-3xl font-semibold">
                        {{ $order->status === OrderStatus::Refunded ? 'Esta compra foi estornada' : 'A reserva expirou' }}
                    </h1>
                    <p class="mt-3 text-camp-muted">
                        @if ($order->status === OrderStatus::Refunded)
                            O valor foi devolvido e os números voltaram a ficar disponíveis.
                        @else
                            O Pix não foi pago a tempo e os números voltaram a ficar disponíveis. Você pode escolher de novo em segundos.
                        @endif
                    </p>
                    <a href="{{ route('home') }}#numeros" class="mt-8 inline-block rounded-full bg-camp-rose px-6 py-3 font-semibold text-white hover:bg-camp-rose-dark">Escolher números</a>
                </div>
        @endswitch
    </main>
@endsection

@section('footer')
    @include('raffle.partials.footer')
@endsection
