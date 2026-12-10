<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main id="workspace-content" role="main" tabindex="-1">
        @if (session('workspace_status'))
            <p role="status" class="mx-auto mb-5 max-w-7xl rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100">
                {{ session('workspace_status') }}
            </p>
        @endif
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
