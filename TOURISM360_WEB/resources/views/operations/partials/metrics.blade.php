<dl class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Ringkasan operasional">
    @foreach ($metrics as $label => $value)
        <div class="relative isolate overflow-hidden rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div aria-hidden="true" class="absolute -right-8 -top-10 -z-10 size-24 rounded-full bg-emerald-50 dark:bg-emerald-950/50"></div>
            <dt class="text-xs font-semibold uppercase tracking-[.08em] text-zinc-600 sm:text-sm dark:text-zinc-300">{{ $label }}</dt>
            <dd class="mt-3 text-2xl font-semibold tracking-tight text-zinc-950 tabular-nums sm:text-3xl dark:text-white">{{ $value }}</dd>
            <span aria-hidden="true" class="mt-4 block h-1 w-10 rounded-full bg-gradient-to-r from-emerald-800 to-[#c5d9a3] dark:from-emerald-400 dark:to-lime-200"></span>
        </div>
    @endforeach
</dl>
