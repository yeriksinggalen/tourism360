<x-layouts::app :title="__('Learning Lab')">
    <div class="mx-auto w-full max-w-7xl space-y-6 sm:space-y-8">
        <x-workspace-hero :title="__('Learning Lab')" :description="__('Create applied tourism cases, publish scenarios, and keep student reviews moving.')" :eyebrow="__('Lecturer workspace')" icon="academic-cap">
            <x-slot:actions>
                <flux:button :href="route('learning.lecturer.create')" variant="primary" icon="plus">{{ __('Create case') }}</flux:button>
            </x-slot:actions>
        </x-workspace-hero>

        @include('learning.partials.notice')

        <dl class="grid gap-3 sm:grid-cols-3">
            @foreach (['Kasus terbit' => $publishedCount, 'Draf' => $draftCount, 'Menunggu penilaian' => $pendingReviews] as $label => $count)
                <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                    <dt class="text-sm text-zinc-600 dark:text-zinc-300">{{ $label }}</dt>
                    <dd class="mt-2 text-3xl font-semibold tabular-nums">{{ number_format($count, 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
            <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="border-b border-zinc-200 px-5 py-4 text-lg font-semibold dark:border-zinc-800">Studi kasus</h2>
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($cases as $case)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                            <div class="min-w-0">
                                <a href="{{ route('learning.lecturer.show', $case->id) }}" class="break-words font-semibold text-emerald-800 hover:underline dark:text-emerald-200">{{ $case->title }}</a>
                                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Pertemuan {{ $case->meeting_no }} · {{ $case->destination_name }}</p>
                            </div>
                            @include('learning.partials.status', ['status' => $case->status])
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-zinc-600 dark:text-zinc-300">Belum ada studi kasus.</li>
                    @endforelse
                </ul>
                @if ($cases->hasPages())
                    <div class="border-t border-zinc-200 p-4 dark:border-zinc-800">{{ $cases->links() }}</div>
                @endif
            </section>
            <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="border-b border-zinc-200 px-5 py-4 text-lg font-semibold dark:border-zinc-800">Antrean penilaian</h2>
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($reviewQueue as $item)
                        <li class="px-5 py-4">
                            <a href="{{ route('learning.lecturer.review', $item->id) }}" class="break-words font-semibold text-emerald-800 hover:underline dark:text-emerald-200">{{ $item->student_name }}</a>
                            <p class="mt-1 break-words text-sm text-zinc-600 dark:text-zinc-300">{{ $item->title }}</p>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-zinc-600 dark:text-zinc-300">Belum ada solusi untuk dinilai.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-layouts::app>
