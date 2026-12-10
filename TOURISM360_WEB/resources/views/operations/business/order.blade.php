@extends('operations.layout')

@section('title', 'Pesanan #'.$order->id)
@section('description', $order->product_name.' · '.$order->destination_name)

@section('back')
    <flux:link :href="route('operations.business.index', ['tab' => 'pesanan'])" class="text-sm">Kembali ke pesanan</flux:link>
@endsection

@section('actions')
    @include('operations.partials.order-status', ['state' => $status])
@endsection

@section('workspace')
    <div class="grid gap-5 lg:grid-cols-2">
        <section class="rounded-2xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Rincian pesanan</h2>
            <dl class="mt-4 divide-y divide-zinc-100 text-sm dark:divide-zinc-800">
                @foreach ([
                    'Pelanggan' => $order->customer,
                    'Jadwal' => \Carbon\CarbonImmutable::parse($order->start_at, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i').' WIB',
                    'Jumlah tiket' => $order->quantity,
                    'Total' => 'Rp'.number_format($order->total, 2, ',', '.'),
                    'Pembayaran simulasi' => match ($paymentStatus) { 'succeeded' => 'Berhasil', 'failed' => 'Gagal', default => 'Belum tercatat' },
                ] as $label => $value)
                    <div class="flex items-start justify-between gap-3 py-3">
                        <dt class="text-zinc-600 dark:text-zinc-300">{{ $label }}</dt>
                        <dd class="text-right font-medium">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="rounded-2xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold">Check-in tiket</h2>
            @if ($status === 'confirmed')
                <p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-zinc-300">Pindai tiket dengan pemindai QR, lalu tempel kode hasil pemindaian.</p>
                <form method="POST" action="{{ route('operations.business.orders.check-in', $order->id) }}" class="mt-4 space-y-4">
                    @csrf
                    <flux:input name="ticket_code" label="Kode hasil pemindaian" maxlength="96" autocomplete="off" spellcheck="false" required />
                    <flux:button variant="primary" type="submit">Catat check-in</flux:button>
                </form>
            @endif
            <ul class="mt-4 divide-y divide-zinc-100 text-sm dark:divide-zinc-800">
                @forelse ($tickets as $ticket)
                    <li class="flex items-center justify-between gap-3 py-3">
                        <span class="font-medium">Tiket #{{ $ticket->id }}</span>
                        @if ($ticket->status === 'checked_in')
                            <span class="text-emerald-800 dark:text-emerald-300">Sudah check-in</span>
                        @else
                            <span class="text-zinc-600 dark:text-zinc-300">{{ $ticket->status === 'void' ? 'Dibatalkan' : 'Belum dipakai' }}</span>
                        @endif
                    </li>
                @empty
                    <li class="py-3 text-zinc-600 dark:text-zinc-300">Tiket belum diterbitkan.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
