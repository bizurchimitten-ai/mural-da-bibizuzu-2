@php
    $drawAt = $settings->drawAt();
@endphp
<aside id="regras" class="scroll-mt-4 self-start rounded-2xl bg-camp-bg p-6">
    <h3 class="font-display text-xl font-semibold">Como funciona</h3>
    <ul class="mt-4 space-y-3 text-sm leading-relaxed">
        <li class="flex gap-3"><span class="mt-1.5 size-2 shrink-0 rounded-full bg-camp-rose"></span>Cada número custa {{ \App\Support\Money::format($settings->priceCents()) }}. Escolha os seus na grade ou deixe a sorte escolher.</li>
        <li class="flex gap-3"><span class="mt-1.5 size-2 shrink-0 rounded-full bg-camp-rose"></span>Os números ficam reservados por {{ $settings->reservationMinutes() }} minutos enquanto você paga o Pix. Sem pagamento, eles voltam a ficar disponíveis.</li>
        @if ($drawAt)
            <li class="flex gap-3"><span class="mt-1.5 size-2 shrink-0 rounded-full bg-camp-rose"></span>O sorteio será em {{ $drawAt->translatedFormat('j \d\e F') }}{{ $drawAt->format('H:i') !== '00:00' ? ', às '.$drawAt->format('H\hi') : '' }}, ao vivo no Instagram.
                @if ($settings->instagramUrl())
                    <a href="{{ $settings->instagramUrl() }}" target="_blank" rel="noopener" class="font-semibold text-camp-rose underline underline-offset-4">Acompanhe aqui</a>.
                @endif
            </li>
        @endif
        <li class="flex gap-3"><span class="mt-1.5 size-2 shrink-0 rounded-full bg-camp-rose"></span>Cada prêmio tem um sorteio próprio, então um mesmo número pode ganhar mais de um prêmio.</li>
        <li class="flex gap-3"><span class="mt-1.5 size-2 shrink-0 rounded-full bg-camp-rose"></span>Quem ganhar é avisado pelo WhatsApp informado na compra.</li>
    </ul>
</aside>
