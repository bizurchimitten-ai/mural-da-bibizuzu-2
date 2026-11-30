@if (session('status'))
    <div class="rounded-lg border border-green-600/30 bg-green-600/10 px-4 py-3 text-sm text-green-700 dark:text-green-400" role="status">
        {{ session('status') }}
    </div>
@endif
