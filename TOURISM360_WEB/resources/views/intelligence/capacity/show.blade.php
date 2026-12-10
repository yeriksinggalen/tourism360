<x-layouts::app :title="'Kapasitas '.$destination->name">
    <div class="mx-auto max-w-6xl space-y-6">
        <header class="space-y-2">
            <flux:link :href="route('capacity.index')">← Monitoring kapasitas</flux:link>
            <h1 class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ $destination->name }}</h1>
            <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">Destinasi {{ $destination->category }} di {{ $destination->province }}. Pembacaan di halaman ini berasal dari sensor virtual.</p>
        </header>

        @if (session('status'))
            <p role="status" class="rounded-xl border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100">{{ session('status') }}</p>
        @endif

        @php
            $latest = $readings->first();
            $percentage = $latest && $destination->capacity > 0 ? (int) floor($latest->value * 100 / $destination->capacity) : null;
            [$label, $tone] = match (true) {
                $percentage >= \App\Services\Intelligence\CapacityMonitor::CRITICAL_PERCENT => ['Kritis', 'accent-red-600'],
                $percentage >= \App\Services\Intelligence\CapacityMonitor::WARNING_PERCENT => ['Waspada', 'accent-amber-600'],
                $percentage !== null => ['Normal', 'accent-emerald-700 dark:accent-emerald-400'],
                default => ['Belum diukur', 'accent-zinc-400'],
            };
        @endphp

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900 sm:p-6" aria-labelledby="kepadatan-terakhir">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="kepadatan-terakhir" class="font-semibold text-zinc-950 dark:text-white">Kepadatan terakhir</h2>
                    <flux:badge size="sm" :color="match ($label) {'Kritis' => 'red', 'Waspada' => 'amber', 'Normal' => 'emerald', default => 'zinc'}">{{ $label }}</flux:badge>
                </div>
                <p class="mt-4 text-4xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-white">{{ $percentage === null ? '—' : $percentage.'%' }}</p>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                    @if ($latest)
                        {{ number_format($latest->value, 0, ',', '.') }} dari {{ number_format($destination->capacity, 0, ',', '.') }} orang
                    @else
                        Kapasitas rujukan {{ number_format($destination->capacity, 0, ',', '.') }} orang
                    @endif
                </p>
                @if ($percentage !== null)
                    <progress class="mt-4 block h-2 w-full {{ $tone }}" aria-label="Persentase kapasitas" max="100" value="{{ min(100, $percentage) }}"></progress>
                @endif
                <p class="mt-4 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                    Waspada pada {{ \App\Services\Intelligence\CapacityMonitor::WARNING_PERCENT }}%. Kritis pada {{ \App\Services\Intelligence\CapacityMonitor::CRITICAL_PERCENT }}%. Pembacaan di bawah ambang menutup peringatan sebelumnya.
                </p>
            </section>

            <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900 sm:p-6" aria-labelledby="rekam-pembacaan">
                <h2 id="rekam-pembacaan" class="font-semibold text-zinc-950 dark:text-white">Catat pembacaan simulasi</h2>
                @if ($canRecord)
                    <form class="mt-4 flex flex-wrap items-start gap-3" method="post" action="{{ route('capacity.readings.store', $destination) }}">
                        @csrf
                        <div class="w-full max-w-xs">
                            <flux:input name="value" type="number" label="Jumlah pengunjung (orang)" min="0" max="10000000" :value="old('value')" required />
                        </div>
                        <flux:button class="self-end" type="submit" variant="primary">Simpan pembacaan</flux:button>
                    </form>
                @else
                    <p class="mt-3 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">Catatan baru tersedia untuk destinasi yang masih dikelola, memiliki kapasitas, dan memakai sensor aktif.</p>
                @endif
            </section>
        </div>

        <div class="grid items-start gap-4 xl:grid-cols-2">
            <section class="min-w-0 rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900" aria-labelledby="peringatan-kapasitas">
                <h2 id="peringatan-kapasitas" class="p-5 font-semibold text-zinc-950 dark:text-white">Peringatan kapasitas</h2>
                @error('status')
                    <p role="alert" class="px-5 pb-3 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
                @if ($alerts->isEmpty())
                    <p class="px-5 pb-5 text-sm text-zinc-600 dark:text-zinc-300">Belum ada peringatan.</p>
                @else
                    <div class="divide-y divide-zinc-100 border-t border-zinc-100 dark:divide-zinc-800 dark:border-zinc-800">
                        @foreach ($alerts as $alert)
                            <div class="flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
                                <div>
                                    <p class="text-sm font-semibold text-zinc-950 dark:text-white">
                                        {{ $alert->severity === 'critical' ? 'Kapasitas kritis' : 'Kapasitas waspada' }}
                                    </p>
                                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ match ($alert->status) {'open' => 'Aktif', 'acknowledged' => 'Ditinjau', default => 'Selesai'} }} · {{ \Carbon\CarbonImmutable::parse($alert->created_at, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM, HH:mm') }} WIB
                                    </p>
                                </div>
                                @if ($alert->status !== 'resolved')
                                    <form method="post" action="{{ route('capacity.alerts.update', [$destination, $alert->id]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $alert->status === 'open' ? 'acknowledged' : 'resolved' }}">
                                        <flux:button type="submit" size="sm">{{ $alert->status === 'open' ? 'Tandai ditinjau' : 'Selesaikan' }}</flux:button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="min-w-0 rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900" aria-labelledby="riwayat-pembacaan">
                <h2 id="riwayat-pembacaan" class="p-5 font-semibold text-zinc-950 dark:text-white">Pembacaan terakhir</h2>
                @if ($readings->isEmpty())
                    <p class="px-5 pb-5 text-sm text-zinc-600 dark:text-zinc-300">Belum ada pembacaan.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-64 text-left text-sm">
                            <thead class="border-y border-zinc-100 bg-zinc-50 text-xs text-zinc-600 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300">
                                <tr><th scope="col" class="px-5 py-2.5">Waktu (WIB)</th><th scope="col" class="px-5 py-2.5 text-right">Pengunjung</th></tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100 text-zinc-700 dark:divide-zinc-800 dark:text-zinc-200">
                                @foreach ($readings as $reading)
                                    <tr>
                                        <td class="px-5 py-2.5">{{ \Carbon\CarbonImmutable::parse($reading->recorded_at, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY, HH:mm') }}</td>
                                        <td class="px-5 py-2.5 text-right font-medium tabular-nums">{{ number_format($reading->value, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-layouts::app>
