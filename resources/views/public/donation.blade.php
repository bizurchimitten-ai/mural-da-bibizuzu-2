@extends('layouts.public')

@use('App\Enums\DonationStatus')

@section('title', 'Sua doação - '.config('campaign.title'))
@section('noindex', true)

@php
    $name = config('campaign.beneficiary');
    $amount = \App\Models\Donation::formatCents($donation->amount_cents);
    $shareText = 'Acabei de ajudar a '.$name.' 💗 Ajude também: '.url('/');
@endphp

@section('content')
    <header class="mx-auto flex max-w-xl items-center justify-between px-5 py-5">
        <a href="{{ route('mural') }}" class="font-display text-lg font-semibold">Ajude a {{ $name }}</a>
        <a href="{{ route('mural') }}#mural" class="text-sm font-semibold text-camp-rose">Ver mural</a>
    </header>

    <main class="mx-auto max-w-xl px-5 pb-16">
        @switch($donation->status)
            @case(DonationStatus::Approved)
                <div class="rounded-3xl border border-camp-line bg-camp-card p-8 text-center">
                    <p class="text-5xl">💗</p>
                    <h1 class="mt-4 font-display text-3xl font-semibold">
                        Obrigada{{ $donation->is_anonymous ? '' : ', '.$donation->donor_name }}!
                    </h1>
                    <p class="mt-3 text-lg text-camp-muted">
                        Sua doação de <strong class="text-camp-ink">{{ $amount }}</strong> foi confirmada.
                        @if ($donation->isHidden())
                            Ela já está somando na meta.
                        @else
                            Sua mensagem já está no mural.
                        @endif
                    </p>
                    <div class="mt-8 flex flex-col gap-3">
                        <a href="{{ route('mural') }}#mural" class="rounded-full bg-camp-rose px-6 py-3 font-semibold text-white hover:bg-camp-rose-dark">Ver no mural</a>
                        <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener"
                           class="rounded-full bg-camp-green px-6 py-3 font-semibold text-white hover:opacity-90">Compartilhar no WhatsApp</a>
                    </div>
                </div>
                @break

            @case(DonationStatus::Pending)
                <div class="rounded-3xl border border-camp-line bg-camp-card p-6 sm:p-8"
                     data-status-url="{{ route('donations.status', $donation) }}"
                     data-current-status="{{ $donation->status->value }}">
                    <p class="text-sm font-semibold uppercase tracking-[0.14em] text-camp-rose">Pix gerado</p>
                    <h1 class="mt-2 font-display text-3xl font-semibold">Falta só pagar <span class="whitespace-nowrap">{{ $amount }}</span></h1>
                    <p class="mt-2 text-camp-muted">
                        Abra o app do seu banco, escolha <strong>Pix</strong> e use o código abaixo.
                        Esta página atualiza sozinha quando o pagamento for confirmado.
                    </p>

                    {{-- No celular, copia e cola é o caminho mais comum, então vem primeiro --}}
                    <label for="pix-code" class="mt-6 block font-semibold">Pix copia e cola</label>
                    <textarea id="pix-code" readonly rows="3"
                              class="mt-2 w-full resize-none rounded-xl border border-camp-line bg-camp-bg p-3 font-mono text-xs break-all">{{ $donation->pix_qr_code }}</textarea>
                    <button type="button" data-copy-target="#pix-code"
                            class="mt-3 w-full rounded-full bg-camp-rose px-6 py-4 text-lg font-semibold text-white hover:bg-camp-rose-dark">
                        Copiar código Pix
                    </button>

                    @if ($donation->pix_qr_code_base64)
                        <div class="mt-8 text-center">
                            <p class="font-semibold">Ou escaneie o QR Code</p>
                            <img src="data:image/png;base64,{{ $donation->pix_qr_code_base64 }}" alt="QR Code do Pix"
                                 width="240" height="240" class="mx-auto mt-3 size-60 rounded-xl border border-camp-line bg-white p-2">
                        </div>
                    @endif

                    <div class="mt-8 flex items-center justify-center gap-3 rounded-xl bg-camp-bg p-4 text-sm" aria-live="polite">
                        <span class="relative flex size-3">
                            <span class="absolute inline-flex size-full animate-ping rounded-full bg-camp-rose opacity-60"></span>
                            <span class="relative inline-flex size-3 rounded-full bg-camp-rose"></span>
                        </span>
                        <span>Aguardando pagamento · expira em <strong data-expires-at="{{ $donation->expires_at?->toIso8601String() }}">--:--</strong></span>
                    </div>
                </div>
                @break

            @default
                {{-- Expirada ou estornada --}}
                <div class="rounded-3xl border border-camp-line bg-camp-card p-8 text-center">
                    <h1 class="font-display text-3xl font-semibold">
                        {{ $donation->status === DonationStatus::Refunded ? 'Esta doação foi estornada' : 'Este Pix expirou' }}
                    </h1>
                    <p class="mt-3 text-camp-muted">
                        @if ($donation->status === DonationStatus::Refunded)
                            O valor foi devolvido e a doação não aparece mais no mural.
                        @else
                            O código não pode mais ser pago, mas você pode gerar um novo em segundos.
                        @endif
                    </p>
                    <a href="{{ route('mural') }}#doar" class="mt-8 inline-block rounded-full bg-camp-rose px-6 py-3 font-semibold text-white hover:bg-camp-rose-dark">Fazer uma nova doação</a>
                </div>
        @endswitch
    </main>
@endsection
