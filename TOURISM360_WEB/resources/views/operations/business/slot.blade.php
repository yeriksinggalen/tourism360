@extends('operations.layout')

@section('title', $slot ? 'Edit kuota jadwal' : 'Tambah jadwal')
@section('description', 'Kelola waktu kunjungan dan jumlah tiket yang tersedia.')

@section('back')
    <flux:link :href="route('operations.business.index', ['tab' => 'jadwal'])" class="text-sm">Kembali ke jadwal</flux:link>
@endsection

@section('workspace')
    <section class="max-w-3xl rounded-2xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-zinc-700 dark:bg-zinc-900">
        @if (! $slot && $products->isEmpty())
            <p class="text-sm text-zinc-600 dark:text-zinc-300">Tambahkan layanan sebelum membuat jadwal.</p>
            <flux:button class="mt-4" :href="route('operations.business.products.create')">Tambah layanan</flux:button>
        @else
            <form method="POST" action="{{ $slot ? route('operations.business.slots.update', $slot->id) : route('operations.business.slots.store') }}" class="space-y-5">
                @csrf
                @if ($slot)
                    @method('PUT')
                    <div class="space-y-1">
                        <p class="font-medium">{{ $slot->product_name }}</p>
                        <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ \Carbon\CarbonImmutable::parse($slot->start_at, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</p>
                    </div>
                @else
                    <flux:select name="product_id" label="Layanan" required>
                        <option value="">Pilih layanan</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>
                                {{ $product->name }} · {{ $product->destination_name }}
                            </option>
                        @endforeach
                    </flux:select>
                    <flux:input name="start_at" label="Waktu mulai (WIB)" type="datetime-local" :value="old('start_at')" required />
                @endif
                <flux:input name="quota" label="Jumlah tiket tersedia" type="number" min="1" max="1000000" :value="old('quota', $slot?->quota)" required />
                <flux:button variant="primary" type="submit">Simpan jadwal</flux:button>
            </form>
        @endif
    </section>
@endsection
