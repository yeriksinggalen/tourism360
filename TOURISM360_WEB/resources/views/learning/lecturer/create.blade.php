<x-layouts::app title="Buat studi kasus">
    <div class="mx-auto w-full max-w-5xl space-y-6">
        <header>
            <a href="{{ route('learning.lecturer.index') }}" class="text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-200">← Learning Lab</a>
            <h1 class="mt-3 text-3xl font-semibold tracking-tight">Buat studi kasus</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Kasus disimpan sebagai draf bersama dataset dan skenario pertama.</p>
        </header>

        @include('learning.partials.notice')

        @if ($destinations->isNotEmpty())
            <form method="POST" action="{{ route('learning.lecturer.store') }}" class="space-y-7 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-7">
                @csrf
                <fieldset class="space-y-4">
                    <legend class="text-base font-semibold">Identitas kasus</legend>
                    <flux:input name="title" label="Judul kasus" :value="old('title')" maxlength="180" required />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input name="meeting_no" label="Pertemuan ke" type="number" min="1" max="99" :value="old('meeting_no', 1)" required />
                        <flux:field>
                            <flux:label>Destinasi</flux:label>
                            <flux:select name="destination_id" required>
                                <flux:select.option value="">Pilih destinasi</flux:select.option>
                                @foreach ($destinations as $destination)
                                    <flux:select.option :value="$destination->id" :selected="(string) old('destination_id') === (string) $destination->id">{{ $destination->name }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="destination_id" />
                        </flux:field>
                    </div>
                </fieldset>
                @include('learning.partials.scenario-fields')
                <div class="flex flex-wrap gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-800">
                    <flux:button type="submit" variant="primary">Simpan draf</flux:button>
                    <flux:button :href="route('learning.lecturer.index')">Kembali</flux:button>
                </div>
            </form>
        @else
            <p class="rounded-2xl border border-zinc-200 bg-white px-5 py-6 text-sm dark:border-zinc-800 dark:bg-zinc-900">Pembuatan kasus tersedia setelah destinasi terbit di katalog.</p>
        @endif
    </div>
</x-layouts::app>
