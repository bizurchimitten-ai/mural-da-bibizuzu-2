@use('App\Enums\DonationStatus')
@use('App\Http\Controllers\Admin\DonationModerationController')

@php
    $badgeColor = fn (DonationStatus $status) => match ($status) {
        DonationStatus::Approved => 'green',
        DonationStatus::Pending => 'amber',
        DonationStatus::Expired => 'zinc',
        DonationStatus::Refunded => 'red',
    };
@endphp

<x-layouts::app title="Doações">
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
        <div>
            <flux:heading size="xl">Doações</flux:heading>
            <flux:text class="mt-1">Modere o que aparece no mural. Ocultar não cancela a doação: o valor continua somando na meta.</flux:text>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-green-600/30 bg-green-600/10 px-4 py-3 text-sm text-green-700 dark:text-green-400" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($toReview > 0 && $filter !== 'revisar')
            <a href="{{ route('admin.donations.index', ['filtro' => 'revisar']) }}"
               class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 hover:bg-amber-500/20 dark:text-amber-300">
                {{ $toReview }} {{ $toReview === 1 ? 'mensagem foi ocultada' : 'mensagens foram ocultadas' }} pelo filtro automático e
                {{ $toReview === 1 ? 'espera' : 'esperam' }} revisão →
            </a>
        @endif

        {{-- Filtros --}}
        <form method="GET" action="{{ route('admin.donations.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="sm:w-60">
                <flux:select name="filtro" label="Mostrar" onchange="this.form.submit()">
                    @foreach (DonationModerationController::FILTERS as $key => $label)
                        <flux:select.option value="{{ $key }}" :selected="$filter === $key">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="flex-1">
                <flux:input name="busca" label="Buscar" value="{{ $search }}" placeholder="Nome, mensagem, e-mail ou ID do pagamento" />
            </div>
            <flux:button type="submit">Buscar</flux:button>
        </form>

        <flux:text>{{ $donations->total() }} {{ $donations->total() === 1 ? 'resultado' : 'resultados' }}</flux:text>

        {{-- Lista (cards, para funcionar bem no celular) --}}
        <div class="flex flex-col gap-3">
            @forelse ($donations as $donation)
                <article @class([
                    'rounded-xl border p-4',
                    'border-zinc-200 dark:border-zinc-700' => ! $donation->isHidden(),
                    'border-dashed border-amber-500/50 bg-amber-500/5' => $donation->isHidden(),
                ])>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold">{{ $donation->donor_name ?: 'Sem nome' }}</span>
                                @if ($donation->is_anonymous)
                                    <flux:badge size="sm">aparece como Anônimo</flux:badge>
                                @endif
                                <flux:badge size="sm" :color="$badgeColor($donation->status)">{{ $donation->status->label() }}</flux:badge>
                                @if ($donation->wasHiddenByFilter())
                                    <flux:badge size="sm" color="amber">ocultada pelo filtro</flux:badge>
                                @elseif ($donation->isHidden())
                                    <flux:badge size="sm" color="amber">ocultada</flux:badge>
                                @endif
                            </div>
                            <flux:text class="mt-1 text-xs">
                                {{ ($donation->approved_at ?? $donation->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                · {{ $donation->payer_email }}
                                @if ($donation->mp_payment_id) · MP {{ $donation->mp_payment_id }} @endif
                            </flux:text>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-semibold">{{ \App\Support\Money::format($donation->amount_cents) }}</p>
                            @if ($donation->hide_amount)
                                <flux:text class="text-xs">valor oculto no mural</flux:text>
                            @endif
                        </div>
                    </div>

                    @if (filled($donation->message))
                        <p class="mt-3 whitespace-pre-line break-words rounded-lg bg-zinc-50 p-3 text-sm dark:bg-white/5">{{ $donation->message }}</p>
                    @else
                        <flux:text class="mt-3 text-sm italic">Sem mensagem.</flux:text>
                    @endif

                    @if ($donation->status === DonationStatus::Approved)
                        <div class="mt-3 flex justify-end">
                            @if ($donation->isHidden())
                                <form method="POST" action="{{ route('admin.donations.unhide', $donation) }}">
                                    @csrf @method('PATCH')
                                    <flux:button size="sm" type="submit" variant="primary" icon="eye">Mostrar no mural</flux:button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.donations.hide', $donation) }}">
                                    @csrf @method('PATCH')
                                    <flux:button size="sm" type="submit" icon="eye-slash">Ocultar do mural</flux:button>
                                </form>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
                    <flux:text>Nenhuma doação encontrada.</flux:text>
                </div>
            @endforelse
        </div>

        @if ($donations->hasPages())
            <div class="flex justify-between">
                @if ($donations->onFirstPage()) <span></span> @else
                    <flux:button size="sm" :href="$donations->previousPageUrl()">← Anteriores</flux:button>
                @endif
                @if ($donations->hasMorePages())
                    <flux:button size="sm" :href="$donations->nextPageUrl()">Próximas →</flux:button>
                @endif
            </div>
        @endif
    </div>
</x-layouts::app>
