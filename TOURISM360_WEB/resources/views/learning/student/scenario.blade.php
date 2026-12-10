<x-layouts::app :title="$scenario->name">
    <div class="mx-auto w-full max-w-5xl space-y-6">
        <header>
            <a href="{{ route('learning.student.index') }}" class="text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-200">← Learning Lab</a>
            <h1 class="mt-3 break-words text-3xl font-semibold tracking-tight">{{ $scenario->name }}</h1>
            <p class="mt-2 break-words text-sm text-zinc-600 dark:text-zinc-300">{{ $scenario->title }} · {{ $scenario->destination_name }} · Pertemuan {{ $scenario->meeting_no }}</p>
        </header>

        @include('learning.partials.notice')

        <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-lg font-semibold">Angka dasar</h2>
                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-300">Dataset sintetis · versi {{ $scenario->version }}</p>
            </div>
            <dl class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ([
                    'daily_visitors' => ['Pengunjung per hari', false],
                    'daily_capacity' => ['Kapasitas per hari', false],
                    'spend_per_visitor' => ['Belanja per pengunjung', true],
                    'cost_per_visitor' => ['Biaya per pengunjung', true],
                ] as $field => [$label, $currency])
                    <div class="rounded-xl bg-zinc-50 p-3 dark:bg-zinc-800 sm:p-4">
                        <dt class="text-xs text-zinc-600 dark:text-zinc-300 sm:text-sm">{{ $label }}</dt>
                        <dd class="mt-1 break-words text-base font-semibold tracking-tight sm:text-lg">{{ is_numeric($baseline[$field] ?? null) ? ($currency ? 'Rp' : '').number_format($baseline[$field], 0, ',', '.') : '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <form method="POST" action="{{ route('learning.student.run', $scenario->id) }}" class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
            @csrf
            <div>
                <h2 class="text-lg font-semibold">Parameter simulasi</h2>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Angka negatif mengurangi permintaan atau kapasitas dibandingkan angka dasar.</p>
            </div>
            @include('learning.partials.parameter-fields')
            <flux:button type="submit" variant="primary">Jalankan simulasi</flux:button>
        </form>
    </div>
</x-layouts::app>
