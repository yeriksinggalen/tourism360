@php
    $noticeTimezone = $destination->timezone ?: 'Asia/Jakarta';
@endphp

<section class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-zinc-700 dark:bg-zinc-900">
    <div>
        <h2 class="text-lg font-semibold">Pengumuman kondisi destinasi</h2>
        <p class="mt-1 max-w-3xl text-sm text-zinc-600 dark:text-zinc-300">Sampaikan perubahan akses, cuaca, keselamatan, atau layanan. Sertakan sumber dan masa berlaku agar wisatawan dapat menilai kebaruannya.</p>
    </div>

    <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
        @forelse ($notices as $notice)
            @php
                $isExpired = $notice->ends_at->isPast();
                $isScheduled = $notice->starts_at->isFuture();
                $noticeStatus = ! $notice->is_published ? 'Draf' : ($isExpired ? 'Kedaluwarsa' : ($isScheduled ? 'Terjadwal' : 'Terbit'));
            @endphp
            <details class="py-3 first:pt-0">
                <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2">
                    <span class="font-medium">{{ $notice->title }}</span>
                    <span class="flex flex-wrap items-center gap-2 text-xs">
                        <flux:badge size="sm" :color="$notice->severity === 'critical' ? 'red' : ($notice->severity === 'caution' ? 'amber' : 'zinc')">{{ \App\Http\Controllers\Operations\DestinationController::NOTICE_SEVERITIES[$notice->severity] }}</flux:badge>
                        <span class="text-zinc-600 dark:text-zinc-300">{{ $noticeStatus }}</span>
                    </span>
                </summary>
                <form method="POST" action="{{ route('operations.destinations.notices.update', [$destination, $notice->id]) }}" class="mt-4 space-y-4 rounded-xl bg-zinc-50 p-4 dark:bg-zinc-800/70">
                    @csrf
                    @method('PATCH')
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input name="title" label="Judul" :value="$notice->title" maxlength="140" required />
                        <flux:input name="title_en" label="Judul dalam bahasa Inggris (opsional)" :value="$notice->title_en" maxlength="140" />
                        <flux:select name="category" label="Jenis kondisi" required>
                            @foreach (\App\Http\Controllers\Operations\DestinationController::NOTICE_CATEGORIES as $key => $label)
                                <option value="{{ $key }}" @selected($notice->category === $key)>{{ $label }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select name="severity" label="Tingkat perhatian" required>
                            @foreach (\App\Http\Controllers\Operations\DestinationController::NOTICE_SEVERITIES as $key => $label)
                                <option value="{{ $key }}" @selected($notice->severity === $key)>{{ $label }}</option>
                            @endforeach
                        </flux:select>
                        <flux:input name="source_label" label="Sumber informasi" :value="$notice->source_label" maxlength="120" required />
                        <flux:input name="source_url" label="Tautan sumber (opsional)" type="url" :value="$notice->source_url" maxlength="2048" placeholder="https://" />
                        <flux:input name="starts_at" label="Mulai ({{ $noticeTimezone }})" type="datetime-local" :value="$notice->starts_at->setTimezone($noticeTimezone)->format('Y-m-d\\TH:i')" required />
                        <flux:input name="ends_at" label="Berakhir ({{ $noticeTimezone }})" type="datetime-local" :value="$notice->ends_at->setTimezone($noticeTimezone)->format('Y-m-d\\TH:i')" required />
                    </div>
                    <flux:textarea name="message" label="Informasi untuk wisatawan" rows="3" maxlength="3000" required>{{ $notice->message }}</flux:textarea>
                    <flux:textarea name="message_en" label="Pesan wisatawan bahasa Inggris (opsional)" rows="3" maxlength="3000">{{ $notice->message_en }}</flux:textarea>
                    <label class="flex items-start gap-2 text-sm">
                        <input type="checkbox" name="is_published" value="1" class="mt-1 rounded border-zinc-300" @checked($notice->is_published)>
                        <span>Terbitkan pada halaman wisatawan (pengumuman otomatis berhenti setelah waktu berakhir).</span>
                    </label>
                    <flux:button type="submit">Simpan pengumuman</flux:button>
                </form>
            </details>
        @empty
            <p class="text-sm text-zinc-600 dark:text-zinc-300">Belum ada pengumuman kondisi untuk destinasi ini.</p>
        @endforelse
    </div>
    {{ $notices->links() }}

    <details class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <summary class="cursor-pointer font-semibold">Buat pengumuman</summary>
        <form method="POST" action="{{ route('operations.destinations.notices.store', $destination) }}" class="mt-4 space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input name="title" label="Judul" :value="old('title')" maxlength="140" required />
                <flux:input name="title_en" label="Judul dalam bahasa Inggris (opsional)" :value="old('title_en')" maxlength="140" />
                <flux:select name="category" label="Jenis kondisi" required>
                    @foreach (\App\Http\Controllers\Operations\DestinationController::NOTICE_CATEGORIES as $key => $label)
                        <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                    @endforeach
                </flux:select>
                <flux:select name="severity" label="Tingkat perhatian" required>
                    @foreach (\App\Http\Controllers\Operations\DestinationController::NOTICE_SEVERITIES as $key => $label)
                        <option value="{{ $key }}" @selected(old('severity', 'info') === $key)>{{ $label }}</option>
                    @endforeach
                </flux:select>
                <flux:input name="source_label" label="Sumber informasi" :value="old('source_label')" maxlength="120" placeholder="Contoh: Pengelola kawasan" required />
                <flux:input name="source_url" label="Tautan sumber (opsional)" type="url" :value="old('source_url')" maxlength="2048" placeholder="https://" />
                <flux:input name="starts_at" label="Mulai ({{ $noticeTimezone }})" type="datetime-local" :value="old('starts_at', now($noticeTimezone)->format('Y-m-d\\TH:i'))" required />
                <flux:input name="ends_at" label="Berakhir ({{ $noticeTimezone }})" type="datetime-local" :value="old('ends_at', now($noticeTimezone)->addDay()->format('Y-m-d\\TH:i'))" required />
            </div>
            <flux:textarea name="message" label="Informasi untuk wisatawan" rows="3" maxlength="3000" required>{{ old('message') }}</flux:textarea>
            <flux:textarea name="message_en" label="Pesan wisatawan bahasa Inggris (opsional)" rows="3" maxlength="3000">{{ old('message_en') }}</flux:textarea>
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="is_published" value="1" class="mt-1 rounded border-zinc-300" @checked(old('is_published'))>
                <span>Terbitkan setelah disimpan. Pengumuman berhenti tampil saat waktu berakhir.</span>
            </label>
            <flux:button variant="primary" type="submit">Simpan pengumuman</flux:button>
        </form>
    </details>
</section>

<section class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-zinc-700 dark:bg-zinc-900">
    <h2 class="text-lg font-semibold">Keluhan pengunjung</h2>
    <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
        @forelse ($complaints as $complaint)
            <li class="flex flex-col gap-3 py-4 first:pt-0 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0 flex-1 space-y-1">
                    <p class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Keluhan #{{ $complaint->id }}</p>
                    <p class="text-sm break-words">{{ $complaint->description }}</p>
                </div>
                <form method="POST" action="{{ route('operations.destinations.complaints.update', [$destination, $complaint->id]) }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    @method('PATCH')
                    <flux:select name="complaint_status" label="Status" class="min-w-40">
                        @foreach (\App\Http\Controllers\Operations\DestinationController::COMPLAINT_STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($complaint->status === $key)>{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:button type="submit">Simpan status</flux:button>
                </form>
            </li>
        @empty
            <li class="text-sm text-zinc-600 dark:text-zinc-300">Belum ada keluhan untuk destinasi ini.</li>
        @endforelse
    </ul>
    {{ $complaints->links() }}
</section>

<div class="grid items-start gap-5 xl:grid-cols-2">
    <section class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-zinc-700 dark:bg-zinc-900">
        <h2 class="text-lg font-semibold">Tur virtual</h2>
        <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
            @forelse ($tours as $tour)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0">
                    @if (parse_url($tour->panorama_url, PHP_URL_SCHEME) === 'https')
                        <flux:link :href="$tour->panorama_url" rel="noopener noreferrer" target="_blank">{{ $tour->title }}</flux:link>
                    @else
                        <span class="text-sm">{{ $tour->title }}</span>
                    @endif
                    <form method="POST" action="{{ route('operations.destinations.tours.destroy', [$destination, $tour->id]) }}">
                        @csrf
                        @method('DELETE')
                        <flux:button type="submit" size="sm" variant="ghost" :aria-label="'Hapus tur '.$tour->title">Hapus</flux:button>
                    </form>
                </li>
            @empty
                <li class="text-sm text-zinc-600 dark:text-zinc-300">Belum ada tautan panorama yang dipublikasikan.</li>
            @endforelse
        </ul>
        {{ $tours->links() }}
        <form method="POST" action="{{ route('operations.destinations.tours.store', $destination) }}" class="space-y-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
            @csrf
            <flux:input name="title" label="Judul tur" :value="old('title')" maxlength="255" required />
            <flux:input name="panorama_url" label="URL panorama" type="url" :value="old('panorama_url')" placeholder="https://" maxlength="2048" required />
            <flux:button variant="primary" type="submit">Tambah tur</flux:button>
        </form>
    </section>

    <section class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-zinc-700 dark:bg-zinc-900">
        <h2 class="text-lg font-semibold">Penilaian risiko</h2>
        <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
            @forelse ($risks as $risk)
                <li class="space-y-1 py-3 first:pt-0">
                    <p class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-sm font-semibold">{{ $risk->dimension }}</span>
                        <flux:badge size="sm" color="zinc">{{ number_format($risk->score, 1, ',', '.') }} / 100</flux:badge>
                    </p>
                    <p class="text-sm break-words text-zinc-600 dark:text-zinc-300">{{ $risk->mitigation }}</p>
                </li>
            @empty
                <li class="text-sm text-zinc-600 dark:text-zinc-300">Belum ada penilaian risiko yang tercatat.</li>
            @endforelse
        </ul>
        {{ $risks->links() }}
        <form method="POST" action="{{ route('operations.destinations.risks.store', $destination) }}" class="space-y-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
            @csrf
            <div class="grid items-end gap-4 sm:grid-cols-2">
                <flux:input name="dimension" label="Aspek risiko" :value="old('dimension')" maxlength="80" placeholder="Contoh: akses evakuasi" required />
                <flux:input name="score" label="Skor risiko (0–100)" type="number" :value="old('score')" min="0" max="100" step="0.01" required />
            </div>
            <flux:textarea name="mitigation" label="Rencana mitigasi" rows="3" maxlength="3000" required>{{ old('mitigation') }}</flux:textarea>
            <flux:button variant="primary" type="submit">Catat penilaian</flux:button>
        </form>
    </section>
</div>
