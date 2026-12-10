<x-layouts::app title="Monitoring kapasitas">
    <div class="mx-auto max-w-6xl space-y-7">
        <header>
            <h1 class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">Monitoring kapasitas</h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">
                Periksa tingkat kepadatan, catat pembacaan sensor virtual, dan tindak lanjuti peringatan di destinasi Anda.
            </p>
        </header>

        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-label="Destinasi yang dikelola">
            @forelse ($destinations as $destination)
                @php
                    $sensor = $sensors->get($destination->id);
                    $value = $sensor?->latest_value;
                    $ratio = $value !== null && $destination->capacity > 0 ? (int) floor($value * 100 / $destination->capacity) : null;
                    $tone = match (true) {
                        $ratio >= 100 => 'accent-red-600',
                        $ratio >= 80 => 'accent-amber-600',
                        default => 'accent-emerald-700 dark:accent-emerald-400',
                    };
                @endphp
                <article class="flex min-w-0 flex-col rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $destination->province }}</p>
                    <h2 class="mt-1 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $destination->name }}</h2>
                    <div class="my-5 flex-1">
                        @if ($ratio !== null)
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <p class="text-3xl font-semibold tabular-nums text-zinc-950 dark:text-white">{{ $ratio }}%</p>
                                <p class="text-sm tabular-nums text-zinc-600 dark:text-zinc-300">{{ number_format($value, 0, ',', '.') }} / {{ number_format($destination->capacity, 0, ',', '.') }} orang</p>
                            </div>
                            <progress class="mt-2 block h-2 w-full {{ $tone }}" aria-label="Persentase kapasitas {{ $destination->name }}" max="100" value="{{ min(100, $ratio) }}"></progress>
                            <p class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">
                                Sensor virtual · {{ \Carbon\CarbonImmutable::parse($sensor->latest_recorded_at, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY, HH:mm') }} WIB
                            </p>
                        @else
                            <p class="text-sm leading-relaxed text-zinc-500 dark:text-zinc-400">Belum ada pembacaan sensor virtual.</p>
                        @endif
                    </div>
                    <flux:button variant="outline" :href="route('capacity.show', $destination->slug)">Buka monitoring</flux:button>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-zinc-300 p-6 text-sm text-zinc-600 dark:border-zinc-700 dark:text-zinc-300 sm:col-span-2 lg:col-span-3">
                    Belum ada destinasi yang ditugaskan kepada akun ini. Hubungi administrator untuk penugasan.
                </div>
            @endforelse
        </section>

        {{ $destinations->links() }}
    </div>
</x-layouts::app>
