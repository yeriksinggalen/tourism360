<nav aria-label="{{ $tabLabel }}" class="flex flex-wrap gap-6 border-b border-zinc-200 dark:border-zinc-700">
    @foreach ($tabItems as $key => [$label, $url])
        <a href="{{ $url }}" @if ($activeTab === $key) aria-current="page" @endif
            @class([
                'border-b-2 py-3 text-sm font-medium whitespace-nowrap',
                'border-emerald-700 text-emerald-900 dark:border-emerald-400 dark:text-emerald-200' => $activeTab === $key,
                'border-transparent text-zinc-600 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-100' => $activeTab !== $key,
            ])>
            {{ $label }}
        </a>
    @endforeach
</nav>
