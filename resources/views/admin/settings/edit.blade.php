@php
    $drawAt = $settings->drawAt();
@endphp

<x-layouts::app title="Configurações">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
        <div>
            <flux:heading size="xl">Configurações da ação solidária</flux:heading>
            <flux:text class="mt-1">Tudo aqui muda o site na hora, sem precisar de deploy.</flux:text>
        </div>

        @include('admin.partials.status')

        @if ($errors->any())
            <div class="rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-400" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.settings.update') }}" class="flex flex-col gap-8">
            @csrf
            @method('PUT')

            <section class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading size="lg">Vendas</flux:heading>

                @include('admin.partials.checkbox', ['name' => 'sales_open', 'label' => 'Vendas abertas', 'checked' => (bool) old('sales_open', $settings->salesOpen()), 'description' => 'Desmarque para encerrar as vendas (ex.: antes da live do sorteio).'])

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input name="price" label="Preço do número (R$)" inputmode="decimal" data-money maxlength="10"
                                value="{{ old('price', \App\Support\Money::formatInput($settings->priceCents())) }}"
                                description="Compras já feitas mantêm o preço da hora em que foram feitas." />
                    <flux:input name="max_per_order" type="number" min="1" max="200" label="Máximo de números por compra"
                                value="{{ old('max_per_order', $settings->maxPerOrder()) }}" />
                    <flux:input name="reservation_minutes" type="number" min="5" max="60" label="Minutos de reserva até pagar"
                                value="{{ old('reservation_minutes', $settings->reservationMinutes()) }}" />
                    <flux:input name="first_number" type="number" min="0" max="90000" label="Primeiro número"
                                value="{{ old('first_number', $settings->firstNumber()) }}" />
                    <flux:input name="total_numbers" type="number" min="1" max="10000" label="Quantidade de números"
                                value="{{ old('total_numbers', $settings->totalNumbers()) }}" />
                </div>
                <flux:text class="text-sm">
                    Faixa atual: de <strong>{{ $settings->firstNumber() }}</strong> a <strong>{{ $settings->lastNumber() }}</strong>
                    ({{ number_format($settings->totalNumbers(), 0, ',', '.') }} números).
                    Dá para mudar a faixa a qualquer momento, desde que nenhum número reservado ou vendido fique de fora dela.
                </flux:text>
            </section>

            <section class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading size="lg">Sorteio</flux:heading>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input name="draw_at" type="datetime-local" label="Data e hora do sorteio"
                                value="{{ old('draw_at', $drawAt?->format('Y-m-d\TH:i')) }}" />
                    <flux:input name="instagram_url" type="url" label="Link do Instagram (opcional)" placeholder="https://instagram.com/..."
                                value="{{ old('instagram_url', $settings->instagramUrl()) }}" />
                </div>
                @include('admin.partials.checkbox', ['name' => 'show_results', 'label' => 'Mostrar os resultados no site', 'checked' => (bool) old('show_results', $settings->showResults()), 'description' => 'Quando houver prêmios sorteados, aparecem no topo da página com número e nome abreviado.'])
            </section>

            <section class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading size="lg">Textos da página</flux:heading>
                <flux:input name="title" label="Título" maxlength="120" value="{{ old('title', $settings->title()) }}" />
                <flux:textarea name="summary" label="Resumo (aparece no topo e no WhatsApp)" rows="3" maxlength="400">{{ old('summary', $settings->summary()) }}</flux:textarea>
                <flux:textarea name="story" label="História" rows="10" maxlength="6000"
                               description="Deixe uma linha em branco entre os parágrafos.">{{ old('story', $settings->get('raffle.story')) }}</flux:textarea>
            </section>

            <section class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading size="lg">Mural de doações</flux:heading>
                @include('admin.partials.checkbox', ['name' => 'mural_enabled', 'label' => 'Mural de doações ativo', 'checked' => (bool) old('mural_enabled', $settings->muralEnabled()), 'description' => 'Desligado, a página /mural não existe e o menu do mural some do painel.'])
            </section>

            <div>
                <flux:button type="submit" variant="primary">Salvar configurações</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
