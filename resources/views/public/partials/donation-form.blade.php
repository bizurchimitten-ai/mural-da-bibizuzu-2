@php
    $input = 'w-full rounded-xl border border-camp-line bg-white px-4 py-3 text-base outline-none transition focus:border-camp-rose focus:ring-2 focus:ring-camp-rose/20';
    $minLabel = 'R$ '.number_format(config('donations.min_amount_cents') / 100, 2, ',', '.');
@endphp

<form method="POST" action="{{ route('donations.store') }}" class="rounded-3xl border border-camp-line bg-camp-card p-6 sm:p-8" novalidate>
    @csrf

    <h2 class="font-display text-3xl font-semibold">Faça sua doação</h2>
    <p class="mt-1 text-camp-muted">Via Pix, com uma mensagem para o mural.</p>

    @if ($errors->any())
        <div class="mt-6 rounded-xl border border-camp-rose/30 bg-camp-rose-soft p-4 text-sm" role="alert">
            <p class="font-semibold text-camp-rose">{{ $errors->first('payment') ?: 'Confira os campos destacados abaixo.' }}</p>
        </div>
    @endif

    {{-- Honeypot: escondido de pessoas, visível para robôs --}}
    <div class="absolute -left-[9999px]" aria-hidden="true">
        <label>Não preencha <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
    </div>

    {{-- Valor --}}
    <fieldset class="mt-6">
        <legend class="font-semibold">Valor</legend>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach (config('campaign.suggested_amounts') as $value)
                <button type="button" data-amount="{{ $value }}"
                        class="rounded-full border border-camp-line px-4 py-2 font-semibold hover:border-camp-rose data-[active]:border-camp-rose data-[active]:bg-camp-rose data-[active]:text-white">
                    R$ {{ $value }}
                </button>
            @endforeach
        </div>
        <label for="amount" class="sr-only">Outro valor</label>
        <div class="relative mt-3">
            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center font-semibold text-camp-muted">R$</span>
            <input id="amount" name="amount" type="text" inputmode="decimal" autocomplete="off" data-money maxlength="15"
                   value="{{ old('amount') }}" placeholder="Outro valor (ex.: 30,00)"
                   class="{{ $input }} pl-12 @error('amount_cents') border-camp-rose @enderror">
        </div>
        @error('amount_cents')
            <p class="mt-2 text-sm text-camp-rose">{{ $message }}</p>
        @else
            <p class="mt-2 text-sm text-camp-muted">Mínimo de {{ $minLabel }}.</p>
        @enderror
    </fieldset>

    {{-- Nome --}}
    <div class="mt-6">
        <label for="donor_name" class="font-semibold">Seu nome</label>
        <input id="donor_name" name="donor_name" type="text" autocomplete="name"
               maxlength="{{ config('donations.name_max_length') }}"
               value="{{ old('donor_name') }}" placeholder="Como quer aparecer no mural"
               class="{{ $input }} mt-2 disabled:bg-camp-bg disabled:text-camp-muted @error('donor_name') border-camp-rose @enderror">
        @error('donor_name')
            <p class="mt-2 text-sm text-camp-rose">{{ $message }}</p>
        @enderror
        <label class="mt-3 flex items-center gap-3 text-sm">
            <input type="checkbox" name="is_anonymous" value="1" data-anon-toggle @checked(old('is_anonymous'))
                   class="size-5 accent-[#b4234a]">
            Doar anonimamente (aparece como "Anônimo")
        </label>
    </div>

    {{-- Mensagem --}}
    <div class="mt-6">
        <div class="flex items-baseline justify-between">
            <label for="message" class="font-semibold">Mensagem <span class="font-normal text-camp-muted">(opcional)</span></label>
            <span class="text-xs text-camp-muted" data-counter-for="message"></span>
        </div>
        <textarea id="message" name="message" rows="4" maxlength="{{ config('donations.message_max_length') }}"
                  placeholder="Deixe um recado de carinho para a {{ config('campaign.beneficiary') }}"
                  class="{{ $input }} mt-2 resize-y @error('message') border-camp-rose @enderror">{{ old('message') }}</textarea>
        @error('message')
            <p class="mt-2 text-sm text-camp-rose">{{ $message }}</p>
        @enderror
    </div>

    {{-- E-mail --}}
    <div class="mt-6">
        <label for="payer_email" class="font-semibold">Seu e-mail</label>
        <input id="payer_email" name="payer_email" type="email" autocomplete="email" inputmode="email"
               value="{{ old('payer_email') }}" placeholder="voce@exemplo.com"
               class="{{ $input }} mt-2 @error('payer_email') border-camp-rose @enderror">
        @error('payer_email')
            <p class="mt-2 text-sm text-camp-rose">{{ $message }}</p>
        @else
            <p class="mt-2 text-sm text-camp-muted">Exigido pelo Mercado Pago para gerar o Pix. Não aparece no site.</p>
        @enderror
    </div>

    {{-- Privacidade --}}
    <div class="mt-6 space-y-3 rounded-xl bg-camp-bg p-4 text-sm">
        <label class="flex items-start gap-3">
            <input type="checkbox" name="hide_amount" value="1" @checked(old('hide_amount')) class="mt-0.5 size-5 shrink-0 accent-[#b4234a]">
            Não mostrar o valor da minha doação no mural
        </label>
        <label class="flex items-start gap-3">
            <input type="checkbox" name="consent" value="1" @checked(old('consent')) required class="mt-0.5 size-5 shrink-0 accent-[#b4234a]">
            <span>Concordo que meu nome (ou "Anônimo"), minha mensagem e o valor (se não ocultado) apareçam publicamente no mural.</span>
        </label>
        @error('consent')
            <p class="text-camp-rose">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit" class="mt-6 w-full rounded-full bg-camp-rose px-6 py-4 text-lg font-semibold text-white hover:bg-camp-rose-dark disabled:opacity-60" data-submit>
        Gerar Pix
    </button>
    <p class="mt-3 text-center text-sm text-camp-muted">
        Você recebe um QR Code e um código copia e cola. O Pix vale por {{ config('donations.pix_expiration_minutes') }} minutos.
    </p>
</form>
