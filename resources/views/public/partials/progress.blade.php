{{-- Barra de progresso da meta. $campaign: App\Support\Campaign --}}
@php($updatedAt = $campaign->externalUpdatedAt())
<div class="mt-7 rounded-2xl border border-camp-line bg-camp-card p-5">
    <div class="flex items-baseline justify-between gap-3">
        <p class="font-display text-3xl font-semibold">
            @if ($campaign->externalRaisedCents() > 0)<span class="text-camp-muted" title="Valor aproximado">≈</span>@endif
            {{ $campaign->format($campaign->raisedCents()) }}
        </p>
        <p class="text-sm font-semibold text-camp-rose">{{ number_format($campaign->progressPercent(), 1, ',', '.') }}%</p>
    </div>
    <p class="text-sm text-camp-muted">arrecadados de {{ $campaign->format($campaign->goalCents()) }}</p>

    <div class="mt-4 h-3 overflow-hidden rounded-full bg-camp-rose-soft"
         role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $campaign->progressPercent() }}"
         aria-label="Progresso da meta">
        {{-- mínimo de 2% só para a barra não parecer quebrada no começo --}}
        <div class="h-full rounded-full bg-camp-rose" style="width: {{ max(2, $campaign->progressPercent()) }}%"></div>
    </div>

    <p class="mt-3 text-sm text-camp-muted">
        {{ $campaign->donationsCount() }} {{ $campaign->donationsCount() === 1 ? 'doação' : 'doações' }} pelo site
    </p>

    @if ($campaign->externalRaisedCents() > 0)
        <p class="mt-2 text-xs leading-relaxed text-camp-muted">
            Valor aproximado: soma as doações deste site, atualizadas na hora, com o que foi arrecadado pela Vakinha e pelo Pix direto,
            atualizado manualmente{{ $updatedAt ? ' em '.$updatedAt->timezone(config('app.timezone'))->format('d/m \\à\\s H\\hi') : '' }}.
        </p>
    @endif
</div>
