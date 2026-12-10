<x-layouts::app title="Hasil simulasi">
    <div class="mx-auto w-full max-w-5xl space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <a href="{{ route('learning.student.index') }}" class="text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-200">← Learning Lab</a>
                <h1 class="mt-3 break-words text-3xl font-semibold tracking-tight">{{ $run->scenario_name }}</h1>
                <p class="mt-2 break-words text-sm text-zinc-600 dark:text-zinc-300">{{ $run->case_title }} · Dataset sintetis versi {{ $run->version }}</p>
            </div>
            @include('learning.partials.status', ['status' => $submission?->status])
        </header>

        @include('learning.partials.notice')
        @include('learning.partials.results')

        @if (isset($inputs['demand_change_pct'], $inputs['capacity_change_pct'], $inputs['warning_pct']))
            <dl class="grid grid-cols-1 gap-3 rounded-2xl border border-zinc-200 p-5 text-sm dark:border-zinc-800 sm:grid-cols-3">
                @foreach (['demand_change_pct' => 'Perubahan permintaan', 'capacity_change_pct' => 'Perubahan kapasitas', 'warning_pct' => 'Ambang kepadatan'] as $field => $label)
                    <div class="flex flex-wrap items-center justify-between gap-1 sm:block">
                        <dt class="text-zinc-600 dark:text-zinc-300">{{ $label }}</dt>
                        <dd class="font-semibold sm:mt-1">{{ $inputs[$field] }}%</dd>
                    </div>
                @endforeach
            </dl>
        @endif

        @if ($assessment)
            <section class="space-y-3 rounded-2xl border border-emerald-950/10 bg-emerald-50 p-5 dark:border-emerald-800 dark:bg-emerald-950/40 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">Umpan balik dosen</h2>
                    <p class="text-xl font-semibold tabular-nums">{{ number_format($assessment->score, 2, ',', '.') }} <span class="text-sm font-normal text-zinc-600 dark:text-zinc-300">/ 100</span></p>
                </div>
                <p class="whitespace-pre-line break-words text-sm leading-relaxed">{{ $assessment->feedback }}</p>
            </section>
        @endif

        @if ($submission && $submission->status !== 'draft')
            @include('learning.partials.solution')
        @else
            <form method="POST" action="{{ route('learning.student.submit', $run->id) }}" class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
                @csrf
                <div>
                    <h2 class="text-lg font-semibold">Susun solusi</h2>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Lengkapi analisis dan kebutuhan solusi sebelum mengirimkannya untuk dinilai.</p>
                </div>
                <flux:textarea name="problem" label="Masalah dan analisis" rows="4" maxlength="5000" required>{{ old('problem', $submission?->problem) }}</flux:textarea>
                <flux:textarea name="requirements" label="Kebutuhan solusi (satu per baris)" rows="4" maxlength="5000" required>{{ old('requirements', implode("\n", array_filter($requirements, 'is_string'))) }}</flux:textarea>
                <flux:input name="prototype_url" label="Tautan prototipe (opsional)" type="url" placeholder="https://" :value="old('prototype_url', $submission?->prototype_url)" maxlength="1000" />

                <fieldset class="space-y-3">
                    <legend class="text-sm font-semibold">Peta jalan (opsional)</legend>
                    @for ($index = 0; $index < 3; $index++)
                        <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(150px,0.45fr)]">
                            <flux:input :name="'roadmap['.$index.'][action]'" :label="'Prioritas '.($index + 1)" :value="old('roadmap.'.$index.'.action', $roadmap->get($index)?->action)" maxlength="800" />
                            <flux:input :name="'roadmap['.$index.'][target_date]'" label="Tanggal target" type="date" :value="old('roadmap.'.$index.'.target_date', $roadmap->get($index)?->target_date)" />
                        </div>
                    @endfor
                </fieldset>

                <div class="flex flex-wrap gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <flux:button type="submit" name="intent" value="submit" variant="primary">Kirim untuk dinilai</flux:button>
                    <flux:button type="submit" name="intent" value="draft" formnovalidate>Simpan draf</flux:button>
                </div>
            </form>
        @endif
    </div>
</x-layouts::app>
