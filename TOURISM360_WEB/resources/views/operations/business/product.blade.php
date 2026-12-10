@extends('operations.layout')

@section('title', $product ? 'Edit layanan' : 'Tambah layanan')
@section('description', 'Atur layanan yang ditampilkan bersama jadwal kunjungan dan kuota.')

@section('back')
    <flux:link :href="route('operations.business.index')" class="text-sm">Kembali ke layanan</flux:link>
@endsection

@section('workspace')
    <section class="max-w-3xl rounded-2xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-zinc-700 dark:bg-zinc-900">
        @if (! $product && $assignments->isEmpty())
            <p class="text-sm text-zinc-600 dark:text-zinc-300">Administrator perlu menugaskan akun Anda ke satu destinasi sebelum layanan dapat ditambahkan.</p>
        @else
            <form method="POST" action="{{ $product ? route('operations.business.products.update', $product->id) : route('operations.business.products.store') }}" class="space-y-5">
                @csrf
                @if ($product)
                    @method('PUT')
                    <p class="text-sm text-zinc-600 dark:text-zinc-300">Destinasi {{ $product->destination_name }}</p>
                @else
                    <flux:select name="stakeholder_id" label="Penugasan destinasi" required>
                        <option value="">Pilih destinasi</option>
                        @foreach ($assignments as $assignment)
                            <option value="{{ $assignment->id }}" @selected((string) old('stakeholder_id') === (string) $assignment->id)>
                                {{ $assignment->destination_name }} · {{ $assignment->name }}
                            </option>
                        @endforeach
                    </flux:select>
                @endif

                <flux:input name="name" label="Nama layanan" :value="old('name', $product?->name)" maxlength="255" required />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select name="type" label="Jenis layanan" required>
                        @foreach (\App\Http\Controllers\Operations\BusinessController::PRODUCT_TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(old('type', $product?->type) === $key)>{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:input name="price" label="Harga simulasi (Rp)" type="number" step="0.01" min="0" :value="old('price', $product?->price)" required />
                </div>
                <flux:select name="active" label="Ketersediaan" required>
                    <option value="1" @selected((string) old('active', (int) ($product?->active ?? true)) === '1')>Aktif</option>
                    <option value="0" @selected((string) old('active', (int) ($product?->active ?? true)) === '0')>Nonaktif</option>
                </flux:select>

                <flux:button variant="primary" type="submit">Simpan layanan</flux:button>
            </form>
        @endif
    </section>
@endsection
