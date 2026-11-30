@php
    /** @var \App\Support\Campaign $campaign */
    $campaign = app(\App\Support\Campaign::class);
    $updatedAt = $campaign->externalUpdatedAt();
    $money = fn (int $cents) => \App\Support\Money::formatInput($cents);
@endphp

<x-layouts::app title="Mural de doações">
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-8">
        <div>
            <flux:heading size="xl">Mural de doações</flux:heading>
            <flux:text class="mt-1">Visão geral da arrecadação.</flux:text>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-green-600/30 bg-green-600/10 px-4 py-3 text-sm text-green-700 dark:text-green-400" role="status">
                {{ session('status') }}
            </div>
        @endif

        @php($toReview = \App\Http\Controllers\Admin\DonationModerationController::pendingReviewCount())
        @if ($toReview > 0)
            <a href="{{ route('admin.donations.index', ['filtro' => 'revisar']) }}"
               class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 hover:bg-amber-500/20 dark:text-amber-300">
                {{ $toReview }} {{ $toReview === 1 ? 'mensagem ocultada' : 'mensagens ocultadas' }} pelo filtro automático {{ $toReview === 1 ? 'espera' : 'esperam' }} revisão →
            </a>
        @endif

        {{-- Números --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Total aproximado', $campaign->format($campaign->raisedCents()), number_format($campaign->progressPercent(), 1, ',', '.').'% da meta'],
                ['Pelo site', $campaign->format($campaign->siteRaisedCents()), $campaign->donationsCount().' doações confirmadas'],
                ['Vakinha', $campaign->format($campaign->vakinhaRaisedCents()), 'manual'],
                ['Pix direto', $campaign->format($campaign->directPixRaisedCents()), 'manual'],
            ] as [$label, $value, $hint])
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <flux:text>{{ $label }}</flux:text>
                    <p class="mt-1 text-2xl font-semibold">{{ $value }}</p>
                    <flux:text class="mt-1 text-xs">{{ $hint }}</flux:text>
                </div>
            @endforeach
        </div>

        {{-- Valores manuais --}}
        <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            <flux:heading size="lg">Arrecadação fora do site</flux:heading>
            <flux:text class="mt-1">
                Copie o total atual da Vakinha e do Pix direto e salve. O site soma esses valores às doações feitas pela página
                e mostra o resultado como aproximado.
                @if ($updatedAt)
                    Última atualização: {{ $updatedAt->timezone(config('app.timezone'))->format('d/m/Y \à\s H:i') }}.
                @endif
            </flux:text>

            <form method="POST" action="{{ route('admin.external-raised.update') }}" class="mt-6 grid gap-4 sm:grid-cols-2">
                @csrf
                @method('PUT')

                <flux:input name="vakinha" label="Total na Vakinha (R$)" inputmode="decimal" data-money maxlength="15"
                            value="{{ old('vakinha', $money($campaign->vakinhaRaisedCents())) }}" />
                <flux:input name="direct_pix" label="Total no Pix direto (R$)" inputmode="decimal" data-money maxlength="15"
                            value="{{ old('direct_pix', $money($campaign->directPixRaisedCents())) }}" />

                @if ($errors->any())
                    <div class="text-sm text-red-600 sm:col-span-2 dark:text-red-400">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <flux:button type="submit" variant="primary">Salvar valores</flux:button>
                </div>
            </form>
        </div>
    </div>
</x-layouts::app>
