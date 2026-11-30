<x-layouts::app title="Prêmios">
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
        <div>
            <flux:heading size="xl">Prêmios</flux:heading>
            <flux:text class="mt-1">A ordem desta lista é a ordem do sorteio e a ordem em que aparecem no site.</flux:text>
        </div>

        @include('admin.partials.status')

        <form method="POST" action="{{ route('admin.prizes.store') }}" enctype="multipart/form-data"
              class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            @csrf
            <flux:heading size="lg">Adicionar prêmio</flux:heading>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input name="title" label="Nome do prêmio" maxlength="160" value="{{ old('title') }}" placeholder="Ex.: Voucher R$ 100 (Loja X)" />
                <flux:input name="description" label="Descrição (opcional)" maxlength="500" value="{{ old('description') }}" />
            </div>
            <flux:input type="file" name="image" label="Foto (opcional)" accept="image/jpeg,image/png,image/webp" />
            @if ($errors->any())
                <div class="text-sm text-red-600 dark:text-red-400">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <div><flux:button type="submit" variant="primary" icon="plus">Adicionar ao fim da lista</flux:button></div>
        </form>

        <flux:text>{{ $prizes->count() }} prêmios</flux:text>

        <ol class="flex flex-col divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @foreach ($prizes as $prize)
                <li id="premio-{{ $prize->id }}" class="flex flex-wrap items-center gap-3 px-4 py-3">
                    <span class="w-8 text-right font-semibold tabular-nums text-zinc-500">{{ $loop->iteration }}º</span>
                    @if ($prize->image_path)
                        <img src="{{ route('raffle.prizes.image', $prize) }}" alt="" class="size-10 rounded-lg object-cover">
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $prize->title }}</p>
                        @if ($prize->description)<flux:text class="text-xs">{{ $prize->description }}</flux:text>@endif
                        @if ($prize->draw)
                            <flux:badge size="sm" color="green" class="mt-1">sorteado: nº {{ $prize->draw->number }}</flux:badge>
                        @endif
                    </div>
                    <div class="flex items-center gap-1">
                        <form method="POST" action="{{ route('admin.prizes.move', $prize) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="direction" value="up">
                            <flux:button size="sm" variant="ghost" icon="arrow-up" type="submit" :disabled="$loop->first" aria-label="Subir" />
                        </form>
                        <form method="POST" action="{{ route('admin.prizes.move', $prize) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="direction" value="down">
                            <flux:button size="sm" variant="ghost" icon="arrow-down" type="submit" :disabled="$loop->last" aria-label="Descer" />
                        </form>
                        <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('admin.prizes.edit', $prize)" aria-label="Editar" />
                        <form method="POST" action="{{ route('admin.prizes.destroy', $prize) }}"
                              onsubmit="return confirm('Remover o prêmio &quot;{{ addslashes($prize->title) }}&quot;?{{ $prize->draw ? ' O resultado do sorteio dele também será apagado.' : '' }}')">
                            @csrf @method('DELETE')
                            <flux:button size="sm" variant="ghost" icon="trash" type="submit" aria-label="Remover" />
                        </form>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</x-layouts::app>
