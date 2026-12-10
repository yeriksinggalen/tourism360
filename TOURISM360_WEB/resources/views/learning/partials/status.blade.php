@php
    $statusLabel = match ($status) {
        'draft' => 'Draf',
        'published' => 'Terbit',
        'archived' => 'Diarsipkan',
        'submitted' => 'Menunggu penilaian',
        'assessed' => 'Sudah dinilai',
        default => 'Belum ada solusi',
    };
    $statusStyle = match ($status) {
        'published', 'assessed' => 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
        'submitted' => 'bg-amber-50 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
        default => 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200',
    };
@endphp
<span class="inline-flex w-fit rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyle }}">{{ $statusLabel }}</span>
