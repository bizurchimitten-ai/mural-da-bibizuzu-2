<x-layouts::app title="Editar prêmio">
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
        <div>
            <flux:heading size="xl">Editar prêmio</flux:heading>
            <flux:text class="mt-1">{{ $prize->position }}º na ordem do sorteio.</flux:text>
        </div>

        <form method="POST" action="{{ route('admin.prizes.update', $prize) }}" enctype="multipart/form-data"
              class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            @csrf
            @method('PUT')
            <flux:input name="title" label="Nome do prêmio" maxlength="160" value="{{ old('title', $prize->title) }}" />
            <flux:input name="description" label="Descrição (opcional)" maxlength="500" value="{{ old('description', $prize->description) }}" />

            @if ($prize->image_path)
                <div class="flex items-center gap-4">
                    <img src="{{ route('raffle.prizes.image', $prize) }}" alt="" class="size-20 rounded-xl object-cover">
                    @include('admin.partials.checkbox', ['name' => 'remove_image', 'label' => 'Remover a foto', 'checked' => false])
                </div>
            @endif
            <flux:input type="file" name="image" label="{{ $prize->image_path ? 'Trocar a foto' : 'Foto (opcional)' }}" accept="image/jpeg,image/png,image/webp" />

            @if ($errors->any())
                <div class="text-sm text-red-600 dark:text-red-400">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">Salvar</flux:button>
                <flux:button :href="route('admin.prizes.index')">Cancelar</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
