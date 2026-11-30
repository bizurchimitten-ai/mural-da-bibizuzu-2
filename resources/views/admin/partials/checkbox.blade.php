{{-- Checkbox nativo: sempre envia o valor no formulário (não depende de JS). --}}
<label class="flex items-start gap-3">
    <input type="checkbox" name="{{ $name }}" value="1" @checked($checked)
           class="mt-0.5 size-5 shrink-0 rounded border-zinc-300 accent-[#b4234a]">
    <span>
        <span class="block text-sm font-medium text-zinc-800 dark:text-white">{{ $label }}</span>
        @isset($description)
            <span class="mt-0.5 block text-sm text-zinc-500 dark:text-zinc-400">{{ $description }}</span>
        @endisset
    </span>
</label>
