<x-layouts::app title="Penilaian solusi">
    <div class="mx-auto w-full max-w-5xl space-y-6">
        <header>
            <a href="{{ route('learning.lecturer.show', $submission->case_id) }}" class="text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-200">← Studi kasus</a>
            <h1 class="mt-3 text-3xl font-semibold tracking-tight">Penilaian solusi</h1>
            <p class="mt-2 break-words text-sm text-zinc-600 dark:text-zinc-300">{{ $submission->student_name }} · {{ $submission->case_title }} · {{ $submission->scenario_name }}</p>
        </header>

        @include('learning.partials.notice')
        @include('learning.partials.results')
        @include('learning.partials.solution')

        @if ($assessment)
            <section class="space-y-4 rounded-2xl border border-emerald-950/10 bg-emerald-50 p-5 dark:border-emerald-800 dark:bg-emerald-950/40 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">Umpan balik</h2>
                    <flux:button :href="route('learning.lecturer.export', $submission->id)" icon="arrow-down-tray">Ekspor CSV</flux:button>
                </div>
                <p class="text-2xl font-semibold tabular-nums">{{ number_format($assessment->score, 2, ',', '.') }} <span class="text-sm font-normal text-zinc-600 dark:text-zinc-300">/ 100</span></p>
                <p class="whitespace-pre-line break-words text-sm leading-relaxed">{{ $assessment->feedback }}</p>
            </section>
        @elseif ($submission->status === 'submitted')
            <form method="POST" action="{{ route('learning.lecturer.assess', $submission->id) }}" class="space-y-4 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
                @csrf
                <h2 class="text-lg font-semibold">Berikan penilaian</h2>
                <flux:input name="score" label="Nilai (0–100)" type="number" min="0" max="100" step="0.01" :value="old('score')" required />
                <flux:textarea name="feedback" label="Umpan balik" rows="5" maxlength="5000" required>{{ old('feedback') }}</flux:textarea>
                <flux:button type="submit" variant="primary">Simpan penilaian</flux:button>
            </form>
        @endif
    </div>
</x-layouts::app>
