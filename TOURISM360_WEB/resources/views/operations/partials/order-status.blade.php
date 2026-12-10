@php
    [$label, $color] = match ($state) {
        'pending' => ['Menunggu pembayaran', 'amber'],
        'confirmed' => ['Terkonfirmasi', 'green'],
        'completed' => ['Selesai', 'blue'],
        'cancelled' => ['Dibatalkan', 'red'],
        'expired' => ['Kedaluwarsa', 'zinc'],
        default => ['Tidak diketahui', 'zinc'],
    };
@endphp
<flux:badge :color="$color" size="sm">{{ $label }}</flux:badge>
