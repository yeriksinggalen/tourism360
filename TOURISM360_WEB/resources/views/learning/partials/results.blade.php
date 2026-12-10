@if (isset($results['total_admitted'], $results['unserved_demand'], $results['occupancy_pct'], $results['demand_pressure_pct'], $results['estimated_revenue'], $results['estimated_margin']))
    <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6" aria-label="Hasil simulasi">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-lg font-semibold">Hasil simulasi</h2>
            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-300">{{ $results['duration_days'] ?? '—' }} hari · {{ $results['capacity_status'] ?? '—' }}</p>
        </div>
        <dl class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-3">
            @foreach ([
                'Kunjungan terlayani' => number_format($results['total_admitted'], 0, ',', '.').' orang',
                'Permintaan tak terlayani' => number_format($results['unserved_demand'], 0, ',', '.').' orang',
                'Okupansi' => number_format($results['occupancy_pct'], 1, ',', '.').'%',
                'Tekanan permintaan' => number_format($results['demand_pressure_pct'], 1, ',', '.').'%',
                'Proyeksi pendapatan' => 'Rp'.number_format($results['estimated_revenue'], 0, ',', '.'),
                'Proyeksi marjin variabel' => 'Rp'.number_format($results['estimated_margin'], 0, ',', '.'),
            ] as $label => $value)
                <div class="rounded-xl bg-zinc-50 p-3 dark:bg-zinc-800 sm:p-4">
                    <dt class="text-xs text-zinc-600 dark:text-zinc-300 sm:text-sm">{{ $label }}</dt>
                    <dd class="mt-1 break-words text-sm font-semibold tracking-tight sm:text-lg">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif
