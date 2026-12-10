<x-layouts::app :title="__('Tourism analytics')">
    <div class="mx-auto w-full max-w-7xl space-y-6 sm:space-y-8">
        <x-workspace-hero :title="__('Tourism analytics')" :description="__('Compare booking activity across destinations and monitor virtual sensor readings.')" :eyebrow="__('Data analyst')" icon="chart-bar-square" />

        <section class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900 sm:p-5" aria-label="Filter dan tindakan laporan">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <form method="get" action="{{ route('analytics.index') }}" class="grid w-full gap-3 sm:flex sm:w-auto sm:items-end">
                    <flux:select name="days" label="Periode">
                        @foreach ([7, 30, 90] as $days)
                            <option value="{{ $days }}" @selected($filters['days'] === $days)>{{ $days }} hari terakhir</option>
                        @endforeach
                    </flux:select>
                    <flux:select name="destination" label="Destinasi">
                        <option value="">Semua destinasi</option>
                        @foreach ($destinations as $destination)
                            <option value="{{ $destination->id }}" @selected($filters['destination'] === $destination->id)>{{ $destination->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:button type="submit" variant="primary">Terapkan</flux:button>
                </form>
                <div class="flex flex-wrap items-center gap-2">
                    <flux:button :href="route('analytics.export', array_filter($filters))" icon="arrow-down-tray">Unduh CSV</flux:button>
                    <form method="post" action="{{ route('analytics.store') }}">
                        @csrf
                        <input type="hidden" name="days" value="{{ $filters['days'] }}">
                        <input type="hidden" name="destination" value="{{ $filters['destination'] }}">
                        <flux:button type="submit">Simpan laporan</flux:button>
                    </form>
                </div>
            </div>
        </section>

        @include('intelligence.analytics.report', ['report' => $report])

        <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900" aria-labelledby="laporan-tersimpan">
            <h2 id="laporan-tersimpan" class="font-semibold text-zinc-950 dark:text-white">Laporan tersimpan</h2>
            <ul class="mt-3 divide-y divide-zinc-100 text-sm dark:divide-zinc-800">
                @forelse ($saved as $snapshot)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                        <flux:link :href="route('analytics.show', $snapshot->id)">{{ $snapshot->destination_name ?? 'Semua destinasi' }}</flux:link>
                        <span class="text-zinc-500 dark:text-zinc-400">{{ \Carbon\CarbonImmutable::parse($snapshot->created_at, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY, HH:mm') }} WIB</span>
                    </li>
                @empty
                    <li class="text-zinc-600 dark:text-zinc-300">Simpan laporan untuk mencatat angka yang ditampilkan saat ini.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts::app>
