<x-layouts::app :title="__('Learning Lab')">
    <div class="mx-auto w-full max-w-7xl space-y-6 sm:space-y-8">
        <x-workspace-hero :title="__('Learning Lab')" :description="__('Work through tourism scenarios, submit your analysis, and follow feedback from your lecturer.')" :eyebrow="__('Student workspace')" icon="academic-cap" />

        @include('learning.partials.notice')

        <section class="space-y-4" aria-labelledby="scenario-heading">
            <h2 class="text-xl font-semibold" id="scenario-heading">Skenario terbit</h2>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($scenarios as $scenario)
                    <article class="flex min-w-0 flex-col gap-4 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex flex-wrap gap-x-2 text-xs font-semibold text-emerald-800 dark:text-emerald-300">
                            <span>Pertemuan {{ $scenario->meeting_no }}</span><span aria-hidden="true">·</span><span>Dataset v{{ $scenario->version }}</span>
                        </div>
                        <div class="grow">
                            <h3 class="break-words text-lg font-semibold tracking-tight">{{ $scenario->name }}</h3>
                            <p class="mt-1 break-words text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">{{ $scenario->title }} · {{ $scenario->destination_name }}</p>
                        </div>
                        <div><flux:button :href="route('learning.student.scenario', $scenario->id)" icon-trailing="arrow-right">Buka skenario</flux:button></div>
                    </article>
                @empty
                    <p class="rounded-2xl border border-zinc-200 bg-white p-5 text-sm text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300 sm:col-span-2 xl:col-span-3">Belum ada skenario terbit. Skenario akan tampil setelah diterbitkan dosen.</p>
                @endforelse
            </div>
            @if ($scenarios->hasPages())
                {{ $scenarios->appends(request()->only('riwayat'))->links() }}
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <h2 class="border-b border-zinc-200 px-5 py-4 text-lg font-semibold dark:border-zinc-800">Riwayat simulasi saya</h2>
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($runs as $run)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div class="min-w-0">
                            <a href="{{ route('learning.student.show', $run->id) }}" class="break-words font-semibold text-emerald-800 hover:underline dark:text-emerald-200">{{ $run->scenario_name }}</a>
                            <p class="mt-1 break-words text-sm text-zinc-600 dark:text-zinc-300">{{ $run->case_title }} · {{ \Illuminate\Support\Facades\Date::parse($run->created_at, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y') }}</p>
                        </div>
                        @include('learning.partials.status', ['status' => $run->submission_status])
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-zinc-600 dark:text-zinc-300">Hasil dari skenario yang Anda jalankan akan muncul di sini.</li>
                @endforelse
            </ul>
            @if ($runs->hasPages())
                <div class="border-t border-zinc-200 p-4 dark:border-zinc-800">{{ $runs->links() }}</div>
            @endif
        </section>
    </div>
</x-layouts::app>
