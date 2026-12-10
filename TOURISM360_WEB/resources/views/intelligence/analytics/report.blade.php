@php
    $dateLabel = fn ($date) => \Carbon\CarbonImmutable::parse($date)->locale('id')->isoFormat('D MMM YYYY');
    $currency = fn ($cents) => 'Rp'.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, ',', '.');
    $recent = array_reverse(array_slice($report['trend'], -14));
    $maxBookings = max(1, ...array_column($recent, 'bookings'));
    $virtualTrend = array_reverse(array_slice($report['virtual_trend'] ?? [], -14));
    $maxPeople = max(1, ...array_column($virtualTrend, 'peak'));
    $metrics = [
        ['label' => 'Reservasi dibuat', 'value' => number_format($report['totals']['bookings'], 0, ',', '.'), 'note' => 'Seluruh status reservasi'],
        ['label' => 'Tiket terkonfirmasi', 'value' => number_format($report['totals']['tickets'], 0, ',', '.'), 'note' => 'Tiket pada reservasi terkonfirmasi atau selesai'],
        ['label' => 'Nilai pembayaran simulasi', 'value' => $currency($report['totals']['amount_cents']), 'note' => 'Simulasi pembayaran berhasil'],
        ['label' => 'Pembacaan sensor virtual', 'value' => number_format($report['virtual_observations'], 0, ',', '.'), 'note' => $report['virtual_peak'] === null ? 'Belum ada pembacaan' : 'Puncak satu pembacaan: '.number_format($report['virtual_peak'], 0, ',', '.').' orang'],
    ];
@endphp

<section aria-label="Ringkasan periode" class="space-y-3">
    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-300">{{ $dateLabel($report['start']) }} – {{ $dateLabel($report['end']) }} · WIB</p>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($metrics as $metric)
            <article class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="text-sm font-medium text-zinc-700 dark:text-zinc-200">{{ $metric['label'] }}</h2>
                <p class="mt-2 break-words text-2xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-white sm:text-3xl">{{ $metric['value'] }}</p>
                <p class="mt-2 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $metric['note'] }}</p>
            </article>
        @endforeach
    </div>
</section>

<div class="grid items-start gap-4 lg:grid-cols-2">
    <section class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900" aria-labelledby="tren-reservasi">
        <h2 id="tren-reservasi" class="font-semibold text-zinc-950 dark:text-white">Tren reservasi</h2>
        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ count($recent) }} hari terakhir dalam periode terpilih</p>
        @if ($report['totals']['bookings'] === 0)
            <p class="mt-4 rounded-xl bg-zinc-50 p-4 text-sm text-zinc-600 dark:bg-zinc-950 dark:text-zinc-300">Belum ada reservasi dalam periode ini.</p>
        @else
            <ul class="mt-4 space-y-2">
                @foreach ($recent as $day)
                    @php($caption = \Carbon\CarbonImmutable::parse($day['date'])->locale('id')->isoFormat('D MMM'))
                    <li class="grid grid-cols-[3.75rem_minmax(0,1fr)_2.5rem] items-center gap-2 text-xs text-zinc-600 dark:text-zinc-300">
                        <span>{{ $caption }}</span>
                        <progress class="block h-2 w-full accent-emerald-700 dark:accent-emerald-400" aria-label="Reservasi {{ $caption }}" max="{{ $maxBookings }}" value="{{ $day['bookings'] }}"></progress>
                        <span class="text-right tabular-nums">{{ $day['bookings'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
        <div class="mt-5 border-t border-zinc-100 pt-4 dark:border-zinc-800">
            <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">Estimasi reservasi harian</h3>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">
                @if ($report['forecast'] === null)
                    Belum ada aktivitas pada hari lengkap yang dapat dipakai untuk estimasi.
                @else
                    <span class="font-semibold">{{ number_format($report['forecast'], 1, ',', '.') }} reservasi per hari</span> berdasarkan rata-rata {{ $report['forecast_days'] }} hari lengkap terakhir.
                @endif
            </p>
        </div>
    </section>

    <div class="min-w-0 space-y-4">
        @if ($virtualTrend !== [])
            <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900" aria-labelledby="tren-sensor">
                <h2 id="tren-sensor" class="font-semibold text-zinc-950 dark:text-white">Puncak kepadatan virtual</h2>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Hitungan tertinggi pada satu destinasi per hari, maksimal 14 hari dengan pembacaan.</p>
                <ul class="mt-4 space-y-2">
                    @foreach ($virtualTrend as $day)
                        @php($caption = \Carbon\CarbonImmutable::parse($day['date'])->locale('id')->isoFormat('D MMM'))
                        <li class="grid grid-cols-[3.75rem_minmax(0,1fr)_4.5rem] items-center gap-2 text-xs text-zinc-600 dark:text-zinc-300">
                            <span>{{ $caption }}</span>
                            <progress class="block h-2 w-full accent-sky-700 dark:accent-sky-400" aria-label="Puncak virtual {{ $caption }}" max="{{ $maxPeople }}" value="{{ $day['peak'] }}"></progress>
                            <span class="text-right tabular-nums">{{ number_format($day['peak'], 0, ',', '.') }} orang</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        <section class="rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900" aria-labelledby="perbandingan-destinasi">
            <div class="p-5">
                <h2 id="perbandingan-destinasi" class="font-semibold text-zinc-950 dark:text-white">Perbandingan destinasi</h2>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Hingga 10 destinasi berdasarkan jumlah reservasi.</p>
            </div>
            @if ($report['destinations'] === [])
                <p class="px-5 pb-5 text-sm text-zinc-600 dark:text-zinc-300">Data perbandingan muncul setelah destinasi menerima reservasi.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-96 text-left text-sm">
                        <thead class="border-y border-zinc-100 bg-zinc-50 text-xs text-zinc-600 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300">
                            <tr>
                                <th scope="col" class="px-4 py-3">Destinasi</th>
                                <th scope="col" class="px-3 py-3 text-right">Reservasi</th>
                                <th scope="col" class="px-3 py-3 text-right">Tiket</th>
                                <th scope="col" class="px-4 py-3 text-right">Nilai simulasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 text-zinc-700 dark:divide-zinc-800 dark:text-zinc-200">
                            @foreach ($report['destinations'] as $row)
                                <tr>
                                    <th scope="row" class="px-4 py-3 font-medium">{{ $row['name'] }}</th>
                                    <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row['bookings'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row['tickets'], 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $currency($row['amount_cents']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</div>
