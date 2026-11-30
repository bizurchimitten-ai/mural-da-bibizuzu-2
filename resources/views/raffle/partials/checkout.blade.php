@php
    $input = 'w-full rounded-xl border border-camp-line bg-white px-4 py-3 text-base outline-none transition focus:border-camp-rose focus:ring-2 focus:ring-camp-rose/20';
    $drawAt = $settings->drawAt();
@endphp

<dialog id="checkout" class="m-auto w-[min(100%-2rem,32rem)] rounded-3xl p-0 text-camp-ink backdrop:bg-camp-ink/50" aria-labelledby="checkout-title">
    <form method="POST" action="{{ route('raffle.orders.store') }}" class="p-6 sm:p-8" novalidate data-checkout-form>
        @csrf
        <div class="flex items-start justify-between gap-4">
            <h2 id="checkout-title" class="font-display text-2xl font-semibold">Finalizar compra</h2>
            <button type="button" data-checkout-close class="-mr-2 -mt-1 rounded-full px-3 py-1 text-2xl text-camp-muted hover:text-camp-ink" aria-label="Fechar">×</button>
        </div>

        <div class="mt-4 rounded-xl bg-camp-bg p-4">
            <p class="text-sm text-camp-muted" data-checkout-summary></p>
            <div class="mt-2 flex flex-wrap gap-1.5" data-checkout-numbers></div>
            <p class="mt-3 font-semibold">Total: <span data-checkout-total></span></p>
        </div>

        <div data-checkout-hidden></div>

        <div class="absolute -left-[9999px]" aria-hidden="true">
            <label>Não preencha <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>

        @if ($errors->hasAny(['buyer_name', 'buyer_phone', 'buyer_email', 'consent', 'numbers', 'random_count', 'website']))
            <div class="mt-4 rounded-xl border border-camp-rose/30 bg-camp-rose-soft p-3 text-sm text-camp-rose" role="alert">
                @foreach ($errors->only(['numbers', 'random_count', 'website']) as $message)
                    <p>{{ $message }}</p>
                @endforeach
                @if ($errors->hasAny(['buyer_name', 'buyer_phone', 'buyer_email', 'consent']))
                    <p class="font-semibold">Confira os campos destacados.</p>
                @endif
            </div>
        @endif

        <div class="mt-5">
            <label for="buyer_name" class="font-semibold">Nome completo</label>
            <input id="buyer_name" name="buyer_name" type="text" autocomplete="name" maxlength="80" value="{{ old('buyer_name') }}"
                   class="{{ $input }} mt-2 @error('buyer_name') border-camp-rose @enderror">
            @error('buyer_name')<p class="mt-1 text-sm text-camp-rose">{{ $message }}</p>@enderror
        </div>

        <div class="mt-4">
            <label for="buyer_phone" class="font-semibold">WhatsApp</label>
            <input id="buyer_phone" name="buyer_phone" type="tel" autocomplete="tel-national" inputmode="tel" maxlength="16" data-phone
                   value="{{ old('buyer_phone') }}" placeholder="(53) 99999-8888"
                   class="{{ $input }} mt-2 @error('buyer_phone') border-camp-rose @enderror">
            @error('buyer_phone')
                <p class="mt-1 text-sm text-camp-rose">{{ $message }}</p>
            @else
                <p class="mt-1 text-sm text-camp-muted">Para avisar se você ganhar.</p>
            @enderror
        </div>

        <div class="mt-4">
            <label for="buyer_email" class="font-semibold">E-mail</label>
            <input id="buyer_email" name="buyer_email" type="email" autocomplete="email" inputmode="email" maxlength="120"
                   value="{{ old('buyer_email') }}" placeholder="voce@exemplo.com"
                   class="{{ $input }} mt-2 @error('buyer_email') border-camp-rose @enderror">
            @error('buyer_email')<p class="mt-1 text-sm text-camp-rose">{{ $message }}</p>@enderror
        </div>

        <label class="mt-5 flex items-start gap-3 rounded-xl bg-camp-bg p-4 text-sm">
            <input type="checkbox" name="consent" value="1" @checked(old('consent')) class="mt-0.5 size-5 shrink-0 accent-[#b4234a]">
            <span>
                Li <a href="#regras" class="font-semibold text-camp-rose underline underline-offset-4" data-checkout-close>como funciona</a>:
                os números ficam reservados por {{ $settings->reservationMinutes() }} minutos até o pagamento,
                {{ $drawAt ? 'o sorteio é em '.$drawAt->format('d/m').' ao vivo no Instagram,' : '' }}
                cada número pode ganhar mais de um prêmio e meu primeiro nome com a inicial do sobrenome pode aparecer nos resultados.
            </span>
        </label>
        @error('consent')<p class="mt-1 text-sm text-camp-rose">{{ $message }}</p>@enderror

        <button type="submit" class="mt-6 w-full rounded-full bg-camp-rose px-6 py-4 text-lg font-semibold text-white hover:bg-camp-rose-dark disabled:opacity-60" data-submit>
            Gerar Pix
        </button>
        <p class="mt-3 text-center text-xs text-camp-muted">Você recebe um QR Code e um código copia e cola.</p>
    </form>
</dialog>
