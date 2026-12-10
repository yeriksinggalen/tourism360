<x-layouts::app :title="$case->title">
    <div class="mx-auto w-full max-w-5xl space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-5">
            <div class="min-w-0">
                <a href="{{ route('learning.lecturer.index') }}" class="text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-200">← Learning Lab</a>
                <h1 class="mt-3 break-words text-3xl font-semibold tracking-tight">{{ $case->title }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                    <p>Pertemuan {{ $case->meeting_no }} · {{ $case->destination_name }}</p>
                    @include('learning.partials.status', ['status' => $case->status])
                </div>
            </div>
            @if ($case->status === 'draft')
                <form method="POST" action="{{ route('learning.lecturer.publish', $case->id) }}">
                    @csrf
                    <flux:button variant="primary" type="submit">Terbitkan kasus</flux:button>
                </form>
            @elseif ($case->status === 'published')
                <form method="POST" action="{{ route('learning.lecturer.archive', $case->id) }}">
                    @csrf
                    <flux:button type="submit">Arsipkan kasus</flux:button>
                </form>
            @endif
        </header>

        @include('learning.partials.notice')

        <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                <h2 class="text-lg font-semibold">Versi dataset dan skenario</h2>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Setiap versi menyimpan angka dasar untuk riwayat simulasi.</p>
            </div>
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($versions as $version)
                    @php
                        $baseline = \App\Services\Learning\Simulation::decode($version->payload_json);
                        $parameters = \App\Services\Learning\Simulation::decode($version->parameters_json);
                    @endphp
                    <li class="space-y-2 px-5 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="break-words font-semibold">{{ $version->name }}</p>
                            <span class="w-fit rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">Versi {{ $version->version }}</span>
                            @if ($version->synthetic)
                                <span class="text-xs text-zinc-600 dark:text-zinc-300">Data sintetis</span>
                            @endif
                        </div>
                        <p class="text-sm text-zinc-600 dark:text-zinc-300">
                            {{ $baseline['daily_visitors'] ?? '—' }} pengunjung/hari · {{ $baseline['daily_capacity'] ?? '—' }} kapasitas/hari · {{ $parameters['duration_days'] ?? '—' }} hari simulasi
                        </p>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-zinc-600 dark:text-zinc-300">Tambahkan dataset dan skenario untuk menerbitkan kasus.</li>
                @endforelse
            </ul>
            @if ($versions->hasPages())
                <div class="border-t border-zinc-200 p-4 dark:border-zinc-800">{{ $versions->links() }}</div>
            @endif
        </section>

        @if ($case->status !== 'archived')
            <details class="rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900" @if ($errors->any()) open @endif>
                <summary class="cursor-pointer px-5 py-4 font-semibold">Tambah versi dataset</summary>
                <form method="POST" action="{{ route('learning.lecturer.dataset', $case->id) }}" class="space-y-7 border-t border-zinc-200 p-5 dark:border-zinc-800 sm:p-7">
                    @csrf
                    @include('learning.partials.scenario-fields')
                    <flux:button type="submit" variant="primary">Simpan versi</flux:button>
                </form>
            </details>
        @endif

        <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <h2 class="border-b border-zinc-200 px-5 py-4 text-lg font-semibold dark:border-zinc-800">Solusi mahasiswa</h2>
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($reviews as $item)
                    <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-4">
                        <div class="min-w-0">
                            <a href="{{ route('learning.lecturer.review', $item->id) }}" class="break-words font-semibold text-emerald-800 hover:underline dark:text-emerald-200">{{ $item->student_name }}</a>
                            <p class="mt-1 break-words text-sm text-zinc-600 dark:text-zinc-300">{{ $item->scenario_name }}</p>
                        </div>
                        @include('learning.partials.status', ['status' => $item->status])
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-zinc-600 dark:text-zinc-300">Belum ada solusi yang dikirim.</li>
                @endforelse
            </ul>
            @if ($reviews->hasPages())
                <div class="border-t border-zinc-200 p-4 dark:border-zinc-800">{{ $reviews->links() }}</div>
            @endif
        </section>
    </div>
</x-layouts::app>
