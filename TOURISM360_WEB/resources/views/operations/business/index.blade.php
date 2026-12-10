@extends('operations.layout')

@section('title', 'Operasional usaha')
@section('description', 'Kelola layanan, kuota jadwal, pesanan, dan umpan balik dari destinasi yang ditugaskan.')

@section('actions')
    @if ($tab === 'layanan')
        <flux:button variant="primary" icon="plus" :href="route('operations.business.products.create')">Tambah layanan</flux:button>
    @elseif ($tab === 'jadwal')
        <flux:button variant="primary" icon="plus" :href="route('operations.business.slots.create')">Tambah jadwal</flux:button>
    @endif
@endsection

@section('workspace')
    @include('operations.partials.metrics', ['metrics' => [
        'Layanan aktif' => number_format($activeProducts, 0, ',', '.'),
        'Jadwal mendatang' => number_format($futureSlots, 0, ',', '.'),
        'Pesanan terkonfirmasi' => number_format($confirmedOrders, 0, ',', '.'),
        'Pendapatan simulasi' => 'Rp'.number_format($simulatedRevenue, 2, ',', '.'),
    ]])

    @include('operations.partials.tabs', ['tabLabel' => 'Operasional usaha', 'activeTab' => $tab, 'tabItems' => [
        'layanan' => ['Layanan', route('operations.business.index')],
        'jadwal' => ['Jadwal', route('operations.business.index', ['tab' => 'jadwal'])],
        'pesanan' => ['Pesanan', route('operations.business.index', ['tab' => 'pesanan'])],
        'ulasan' => ['Ulasan', route('operations.business.index', ['tab' => 'ulasan'])],
    ]])

    @if ($tab === 'pesanan')
        <form method="GET" action="{{ route('operations.business.index') }}" class="flex flex-wrap items-end gap-3">
            <input name="tab" type="hidden" value="pesanan">
            <flux:select name="status" label="Status pesanan" class="min-w-48">
                @foreach (['' => 'Semua status', 'pending' => 'Belum dibayar', 'confirmed' => 'Terkonfirmasi', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $key => $label)
                    <option value="{{ $key }}" @selected(($status ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </flux:select>
            <flux:button type="submit">Terapkan</flux:button>
        </form>
    @endif

    <section aria-label="Daftar {{ $tab }}" class="overflow-x-auto rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        @if ($rows->isEmpty())
            <div class="px-6 py-10 text-center">
                <p class="font-medium">Belum ada {{ $tab }}.</p>
                @if ($status)
                    <a class="mt-2 inline-block text-sm text-emerald-800 underline dark:text-emerald-200" href="{{ route('operations.business.index', ['tab' => 'pesanan']) }}">Lihat semua pesanan</a>
                @endif
            </div>
        @else
            @php
                $columns = match ($tab) {
                    'jadwal' => ['Layanan', 'Waktu mulai (WIB)', 'Kuota', ''],
                    'pesanan' => ['Pesanan', 'Pelanggan', 'Waktu mulai (WIB)', 'Tiket', 'Status', ''],
                    'ulasan' => ['Layanan', 'Penilaian', 'Komentar', ''],
                    default => ['Layanan', 'Jenis', 'Harga simulasi', 'Status', ''],
                };
            @endphp
            <table class="min-w-full text-left text-sm">
                <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                    <tr>
                        @foreach ($columns as $column)
                            <th scope="col" class="px-4 py-3 font-medium whitespace-nowrap sm:px-5">
                                @if ($column === '')
                                    Tindakan
                                @else
                                    {{ $column }}
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row" class="px-4 py-4 text-left font-semibold sm:px-5">
                                @if ($tab === 'pesanan')
                                    <span class="whitespace-nowrap">#{{ $row->id }} · {{ $row->product_name }}</span>
                                @else
                                    {{ $row->product_name ?? $row->name }}
                                @endif
                                <span class="mt-1 block text-xs font-normal text-zinc-600 dark:text-zinc-300">{{ $row->destination_name }}</span>
                            </th>
                            @if ($tab === 'jadwal')
                                <td class="px-4 py-4 whitespace-nowrap sm:px-5">{{ \Carbon\CarbonImmutable::parse($row->start_at, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }}</td>
                                <td class="px-4 py-4 sm:px-5">{{ number_format($row->quota, 0, ',', '.') }}</td>
                                <td class="px-4 py-4 text-right whitespace-nowrap sm:px-5">
                                    @if (\Carbon\CarbonImmutable::parse($row->start_at, 'UTC')->isFuture())
                                        <flux:link :href="route('operations.business.slots.edit', $row->id)">Edit kuota</flux:link>
                                    @else
                                        <span class="text-zinc-600 dark:text-zinc-300">Sudah berlalu</span>
                                    @endif
                                </td>
                            @elseif ($tab === 'pesanan')
                                <td class="px-4 py-4 sm:px-5">{{ $row->customer }}</td>
                                <td class="px-4 py-4 whitespace-nowrap sm:px-5">{{ \Carbon\CarbonImmutable::parse($row->start_at, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }}</td>
                                <td class="px-4 py-4 sm:px-5">{{ $row->quantity }}</td>
                                <td class="px-4 py-4 whitespace-nowrap sm:px-5">@include('operations.partials.order-status', ['state' => $reservations->status($row)])</td>
                                <td class="px-4 py-4 text-right whitespace-nowrap sm:px-5">
                                    <flux:link :href="route('operations.business.orders.show', $row->id)">Buka pesanan</flux:link>
                                </td>
                            @elseif ($tab === 'ulasan')
                                <td class="px-4 py-4 whitespace-nowrap sm:px-5">{{ $row->rating }} / 5</td>
                                <td class="max-w-md px-4 py-4 break-words sm:px-5">{{ $row->comment ?? '—' }}</td>
                                <td class="px-4 py-4 text-right whitespace-nowrap sm:px-5">
                                    <flux:link :href="route('operations.business.orders.show', $row->id)">Buka pesanan</flux:link>
                                </td>
                            @else
                                <td class="px-4 py-4 whitespace-nowrap sm:px-5">{{ \App\Http\Controllers\Operations\BusinessController::PRODUCT_TYPES[$row->type] ?? $row->type }}</td>
                                <td class="px-4 py-4 whitespace-nowrap sm:px-5">Rp{{ number_format($row->price, 2, ',', '.') }}</td>
                                <td class="px-4 py-4 sm:px-5"><flux:badge :color="$row->active ? 'green' : 'zinc'" size="sm">{{ $row->active ? 'Aktif' : 'Nonaktif' }}</flux:badge></td>
                                <td class="px-4 py-4 text-right whitespace-nowrap sm:px-5">
                                    <flux:link :href="route('operations.business.products.edit', $row->id)">Edit layanan</flux:link>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
    {{ $rows->links() }}
@endsection
