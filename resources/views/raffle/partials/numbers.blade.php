@php
    $price = \App\Support\Money::format($settings->priceCents());
    $max = $settings->maxPerOrder();
    $raffleData = [
        'state' => $board['state'],
        'first' => $board['first'],
        'boardUrl' => route('raffle.board'),
        'priceCents' => $settings->priceCents(),
        'max' => $max,
        'pageSize' => 100,
        'salesOpen' => $settings->salesOpen(),
        'oldNumbers' => array_values(array_map('intval', (array) old('numbers', []))),
        'oldRandom' => (int) old('random_count', 0),
        'taken' => session('taken_numbers', []),
        'reopenCheckout' => $errors->hasAny(['buyer_name', 'buyer_phone', 'buyer_email', 'consent', 'numbers', 'random_count']),
    ];
@endphp

<section id="numeros" class="scroll-mt-4 border-t border-camp-line">
    <div class="mx-auto max-w-5xl px-5 py-14">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="font-display text-3xl font-semibold">Escolha seus números</h2>
                <p class="mt-1 text-camp-muted">{{ $price }} cada · até {{ $max }} números por compra · <span data-available-count>{{ $board['available'] }}</span> disponíveis</p>
            </div>
        </div>

        @error('purchase')
            <div class="mt-6 rounded-xl border border-camp-rose/30 bg-camp-rose-soft p-4 text-sm font-semibold text-camp-rose" role="alert">{{ $message }}</div>
        @enderror

        @if (! $settings->salesOpen())
            <div class="mt-6 rounded-2xl border border-camp-line bg-camp-card p-6 text-center">
                <p class="font-display text-xl font-semibold">As vendas estão encerradas</p>
                <p class="mt-1 text-camp-muted">Obrigada a todos que participaram! Acompanhe o sorteio no Instagram.</p>
            </div>
        @else
            {{-- Compra rápida: números aleatórios --}}
            <div class="mt-8 flex flex-col gap-4 rounded-2xl bg-camp-rose-soft p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-semibold">Não sabe qual escolher?</p>
                    <p class="text-sm text-camp-muted">Deixe a sorte decidir por você.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center rounded-full bg-camp-card ring-1 ring-camp-line">
                        <button type="button" data-random-minus class="size-11 rounded-full text-xl font-semibold hover:bg-camp-bg" aria-label="Menos um número">−</button>
                        <input type="number" min="1" max="{{ $max }}" value="5" data-random-count inputmode="numeric"
                               class="w-14 bg-transparent text-center text-lg font-semibold outline-none [appearance:textfield]" aria-label="Quantidade de números aleatórios">
                        <button type="button" data-random-plus class="size-11 rounded-full text-xl font-semibold hover:bg-camp-bg" aria-label="Mais um número">+</button>
                    </div>
                    <button type="button" data-random-buy class="rounded-full bg-camp-rose px-5 py-3 font-semibold text-white hover:bg-camp-rose-dark">
                        Comprar aleatórios · <span data-random-total></span>
                    </button>
                </div>
            </div>

            {{-- Grade --}}
            <div class="mt-8 rounded-2xl border border-camp-line bg-camp-card p-4 sm:p-6" data-raffle>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <ul class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-camp-muted">
                        <li class="flex items-center gap-1.5"><span class="size-3 rounded border border-camp-line bg-white"></span>Disponível</li>
                        <li class="flex items-center gap-1.5"><span class="size-3 rounded bg-camp-rose"></span>Selecionado</li>
                        <li class="flex items-center gap-1.5"><span class="size-3 rounded bg-amber-200"></span>Reservado</li>
                        <li class="flex items-center gap-1.5"><span class="size-3 rounded bg-camp-line"></span>Vendido</li>
                    </ul>
                    <div class="flex flex-wrap items-center gap-3 text-sm">
                        <label class="flex items-center gap-2">
                            <input type="checkbox" data-only-available class="size-4 accent-[#b4234a]"> Só disponíveis
                        </label>
                        <form data-goto class="flex items-center gap-1">
                            <input type="number" inputmode="numeric" placeholder="Ir para nº" aria-label="Ir para o número"
                                   class="w-28 rounded-full border border-camp-line bg-white px-3 py-1.5 outline-none focus:border-camp-rose">
                        </form>
                    </div>
                </div>

                <div class="relative mt-4 -mx-1 flex gap-1.5 overflow-x-auto px-1 pb-2" data-pages role="tablist" aria-label="Faixas de números"></div>

                <div class="mt-3 grid grid-cols-5 gap-1.5 sm:grid-cols-10" data-grid aria-live="polite"></div>

                <p class="mt-3 hidden text-sm font-semibold text-camp-rose" data-notice role="status"></p>

                <noscript>
                    <p class="mt-4 text-sm text-camp-muted">Ative o JavaScript para escolher os números, ou use a compra de números aleatórios acima.</p>
                </noscript>
            </div>
        @endif
    </div>
</section>

{{-- Barra fixa com a seleção --}}
<div class="fixed inset-x-0 bottom-0 z-20 hidden border-t border-camp-line bg-camp-card/95 backdrop-blur" data-selection-bar>
    <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-5 py-3">
        <div class="min-w-0">
            <p class="font-semibold"><span data-selection-count>0</span> número(s) · <span data-selection-total>R$ 0,00</span></p>
            <p class="truncate text-xs text-camp-muted" data-selection-list></p>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <button type="button" data-selection-clear class="rounded-full px-3 py-2 text-sm font-semibold text-camp-muted hover:text-camp-ink">Limpar</button>
            <button type="button" data-selection-buy class="rounded-full bg-camp-rose px-5 py-3 font-semibold text-white hover:bg-camp-rose-dark">Continuar</button>
        </div>
    </div>
</div>

<script type="application/json" id="raffle-data">@json($raffleData)</script>
