<x-layouts::app title="Laporan analitik tersimpan">
    <div class="mx-auto max-w-6xl space-y-6">
        <header class="space-y-2">
            <flux:link :href="route('analytics.index')">← Analitik pariwisata</flux:link>
            <h1 class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ $snapshot->destination_name ?? 'Semua destinasi' }}</h1>
            <p class="text-sm text-zinc-600 dark:text-zinc-300">
                Disimpan {{ \Carbon\CarbonImmutable::parse($snapshot->created_at, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY, HH:mm') }} WIB.
            </p>
        </header>
        @if (session('status'))
            <p role="status" class="rounded-xl border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100">{{ session('status') }}</p>
        @endif
        @include('intelligence.analytics.report', ['report' => $report])
    </div>
</x-layouts::app>
