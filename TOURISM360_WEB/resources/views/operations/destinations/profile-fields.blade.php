<flux:input name="name" label="Nama destinasi" :value="old('name', $destination?->name)" maxlength="255" required />

@if (! $destination)
    <flux:input name="slug" label="Alamat halaman" placeholder="contoh: taman-wisata" :value="old('slug')" maxlength="150" pattern="[a-z0-9]+(-[a-z0-9]+)*" required />
@endif

<div class="grid gap-4 sm:grid-cols-2">
    <flux:input name="category" label="Kategori" :value="old('category', $destination?->category)" maxlength="80" required />
    <flux:input name="province" label="Provinsi" :value="old('province', $destination?->province)" maxlength="80" required />
    <flux:input name="regency" label="Kabupaten atau kota" :value="old('regency', $destination?->regency)" maxlength="160" />
    <flux:select name="timezone" label="Zona waktu">
        @foreach (['' => 'Belum ditentukan', 'Asia/Jakarta' => 'WIB · Jakarta', 'Asia/Pontianak' => 'WIB · Pontianak', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'] as $key => $label)
            <option value="{{ $key }}" @selected((old('timezone', $destination?->timezone) ?? '') === $key)>{{ $label }}</option>
        @endforeach
    </flux:select>
    <flux:input name="lat" label="Lintang" type="number" min="-90" max="90" step="0.000001" :value="old('lat', $destination?->lat)" required />
    <flux:input name="lng" label="Bujur" type="number" min="-180" max="180" step="0.000001" :value="old('lng', $destination?->lng)" required />
    <flux:input name="capacity" label="Kapasitas pengunjung" type="number" min="0" max="1000000" :value="old('capacity', $destination?->capacity)" required />
    <flux:select name="status" label="Status publikasi" required>
        @foreach (\App\Services\Operations\DestinationProfile::STATUSES as $key => $label)
            <option value="{{ $key }}" @selected(old('status', $destination?->status ?? 'draft') === $key)>{{ $label }}</option>
        @endforeach
    </flux:select>
</div>

<flux:input name="official_url" label="Situs resmi destinasi" type="url" :value="old('official_url', $destination?->official_url)" maxlength="2048" placeholder="https://" />
<flux:input name="source_verified_at" label="Tanggal verifikasi sumber" type="date" :value="old('source_verified_at', $destination?->source_verified_at?->format('Y-m-d'))" />
<flux:textarea name="description" label="Deskripsi publik" rows="5" maxlength="6000" required>{{ old('description', $destination?->description) }}</flux:textarea>
<flux:textarea name="visit_notes" label="Catatan kunjungan" rows="4" maxlength="4000">{{ old('visit_notes', $destination?->visit_notes) }}</flux:textarea>

<details class="space-y-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700" @if (old('name_en') || $destination?->name_en) open @endif>
    <summary class="cursor-pointer font-semibold">Konten bahasa Inggris</summary>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <flux:input name="name_en" label="Nama destinasi (EN)" :value="old('name_en', $destination?->name_en)" maxlength="255" />
        <flux:input name="category_en" label="Kategori (EN)" :value="old('category_en', $destination?->category_en)" maxlength="80" />
        <flux:input name="province_en" label="Provinsi (EN)" :value="old('province_en', $destination?->province_en)" maxlength="80" />
        <flux:input name="regency_en" label="Wilayah (EN)" :value="old('regency_en', $destination?->regency_en)" maxlength="160" />
        <flux:textarea name="description_en" label="Deskripsi publik (EN)" rows="5" maxlength="6000">{{ old('description_en', $destination?->description_en) }}</flux:textarea>
        <flux:textarea name="visit_notes_en" label="Catatan kunjungan (EN)" rows="5" maxlength="4000">{{ old('visit_notes_en', $destination?->visit_notes_en) }}</flux:textarea>
    </div>
</details>

@php
    $references = old('travel_references', $destination?->travel_references ?? []);
    $references = is_array($references) ? array_values($references) : [];
    $referenceRows = min(8, max(2, count($references) + 1));
@endphp
<fieldset class="space-y-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
    <legend class="px-1 text-sm font-semibold">Referensi perjalanan</legend>
    @for ($index = 0; $index < $referenceRows; $index++)
        <div class="grid gap-3 sm:grid-cols-3">
            <flux:input :name="'travel_references['.$index.'][label]'" :label="'Judul referensi '.($index + 1)" :value="data_get($references, $index.'.label')" maxlength="120" />
            <flux:input :name="'travel_references['.$index.'][url]'" :label="'URL referensi '.($index + 1)" type="url" :value="data_get($references, $index.'.url')" placeholder="https://" maxlength="2048" />
            <flux:select :name="'travel_references['.$index.'][kind]'" :label="'Jenis referensi '.($index + 1)">
                @foreach (['' => 'Pilih jenis', 'official' => 'Situs resmi', 'stays' => 'Penginapan', 'activities' => 'Aktivitas dan transportasi', 'reviews' => 'Ulasan', 'general' => 'Lainnya'] as $kind => $label)
                    <option value="{{ $kind }}" @selected(data_get($references, $index.'.kind') === $kind)>{{ $label }}</option>
                @endforeach
            </flux:select>
        </div>
    @endfor
</fieldset>

@php
    $transportOptions = old('transport_options', $destination?->transport_options ?? []);
    $transportOptions = is_array($transportOptions) ? array_values($transportOptions) : [];
    $transportRows = min(8, max(2, count($transportOptions) + 1));
@endphp
<fieldset class="space-y-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
    <legend class="px-1 text-sm font-semibold">Akses dan transportasi</legend>
    <p class="text-sm text-zinc-600 dark:text-zinc-300">Jelaskan titik masuk, moda lanjutan, dan hal yang perlu dikonfirmasi. Jangan cantumkan jadwal atau tarif yang cepat berubah.</p>
    @for ($index = 0; $index < $transportRows; $index++)
        <div class="space-y-3 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800/60">
            <div class="grid gap-3 sm:grid-cols-2">
                <flux:input :name="'transport_options['.$index.'][label]'" :label="'Judul akses '.($index + 1).' (ID)'" :value="data_get($transportOptions, $index.'.label')" maxlength="120" />
                <flux:input :name="'transport_options['.$index.'][label_en]'" :label="'Judul akses '.($index + 1).' (EN)'" :value="data_get($transportOptions, $index.'.label_en')" maxlength="120" />
                <flux:textarea :name="'transport_options['.$index.'][details]'" :label="'Rincian akses '.($index + 1).' (ID)'" rows="3" maxlength="1200">{{ data_get($transportOptions, $index.'.details') }}</flux:textarea>
                <flux:textarea :name="'transport_options['.$index.'][details_en]'" :label="'Rincian akses '.($index + 1).' (EN)'" rows="3" maxlength="1200">{{ data_get($transportOptions, $index.'.details_en') }}</flux:textarea>
                <flux:input :name="'transport_options['.$index.'][source_label]'" :label="'Nama sumber '.($index + 1).' (ID)'" :value="data_get($transportOptions, $index.'.source_label')" maxlength="120" />
                <flux:input :name="'transport_options['.$index.'][source_label_en]'" :label="'Nama sumber '.($index + 1).' (EN)'" :value="data_get($transportOptions, $index.'.source_label_en')" maxlength="120" />
                <flux:input :name="'transport_options['.$index.'][source_url]'" :label="'Tautan sumber '.($index + 1)" type="url" :value="data_get($transportOptions, $index.'.source_url')" placeholder="https://" maxlength="2048" />
            </div>
        </div>
    @endfor
</fieldset>

@php
    $accommodationAreas = old('accommodation_areas', $destination?->accommodation_areas ?? []);
    $accommodationAreas = is_array($accommodationAreas) ? array_values($accommodationAreas) : [];
    $accommodationRows = min(8, max(2, count($accommodationAreas) + 1));
@endphp
<fieldset class="space-y-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
    <legend class="px-1 text-sm font-semibold">Area dan layanan akomodasi</legend>
    <p class="text-sm text-zinc-600 dark:text-zinc-300">Rekomendasikan area menginap berdasarkan karakter perjalanan, lalu tautkan pencarian penyedia. Harga dan ketersediaan diperiksa wisatawan di situs penyedia.</p>
    @for ($index = 0; $index < $accommodationRows; $index++)
        <div class="space-y-3 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800/60">
            <div class="grid gap-3 sm:grid-cols-2">
                <flux:input :name="'accommodation_areas['.$index.'][label]'" :label="'Nama area '.($index + 1).' (ID)'" :value="data_get($accommodationAreas, $index.'.label')" maxlength="120" />
                <flux:input :name="'accommodation_areas['.$index.'][label_en]'" :label="'Nama area '.($index + 1).' (EN)'" :value="data_get($accommodationAreas, $index.'.label_en')" maxlength="120" />
                <flux:textarea :name="'accommodation_areas['.$index.'][details]'" :label="'Saran area '.($index + 1).' (ID)'" rows="3" maxlength="1200">{{ data_get($accommodationAreas, $index.'.details') }}</flux:textarea>
                <flux:textarea :name="'accommodation_areas['.$index.'][details_en]'" :label="'Saran area '.($index + 1).' (EN)'" rows="3" maxlength="1200">{{ data_get($accommodationAreas, $index.'.details_en') }}</flux:textarea>
                <flux:input :name="'accommodation_areas['.$index.'][provider_label]'" :label="'Tombol penyedia '.($index + 1).' (ID)'" :value="data_get($accommodationAreas, $index.'.provider_label')" maxlength="120" />
                <flux:input :name="'accommodation_areas['.$index.'][provider_label_en]'" :label="'Tombol penyedia '.($index + 1).' (EN)'" :value="data_get($accommodationAreas, $index.'.provider_label_en')" maxlength="120" />
                <flux:input :name="'accommodation_areas['.$index.'][provider_url]'" :label="'Tautan pencarian '.($index + 1)" type="url" :value="data_get($accommodationAreas, $index.'.provider_url')" placeholder="https://" maxlength="2048" />
            </div>
        </div>
    @endfor
</fieldset>
