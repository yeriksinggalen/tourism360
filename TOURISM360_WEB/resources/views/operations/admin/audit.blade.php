@php
    $actionLabels = [
        'access_denied' => 'Akses ditolak',
        'account_access_updated' => 'Akses akun diperbarui',
        'assignment_created' => 'Penugasan dibuat',
        'assignment_revoked' => 'Penugasan dicabut',
        'destination_created' => 'Destinasi dibuat',
        'destination_updated' => 'Profil destinasi diperbarui',
        'product_created' => 'Layanan dibuat',
        'product_updated' => 'Layanan diperbarui',
        'slot_created' => 'Jadwal dibuat',
        'slot_quota_updated' => 'Kuota jadwal diperbarui',
        'ticket_checked_in' => 'Check-in tiket dicatat',
        'ticket_check_in_rejected' => 'Check-in tiket ditolak',
        'complaint_status_updated' => 'Status keluhan diperbarui',
        'virtual_tour_created' => 'Tur virtual dibuat',
        'virtual_tour_removed' => 'Tur virtual dihapus',
        'risk_assessment_created' => 'Penilaian risiko dicatat',
    ];
@endphp

<section class="overflow-x-auto rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900" aria-label="Catatan aktivitas">
    @if ($logs->isEmpty())
        <p class="p-8 text-sm text-zinc-600 dark:text-zinc-300">Belum ada aktivitas audit yang tercatat.</p>
    @else
        <table class="min-w-full text-left text-sm">
            <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium sm:px-5">Aktivitas</th>
                    <th scope="col" class="px-4 py-3 font-medium sm:px-5">Akun</th>
                    <th scope="col" class="px-4 py-3 font-medium sm:px-5">Referensi</th>
                    <th scope="col" class="px-4 py-3 font-medium whitespace-nowrap sm:px-5">Waktu (WIB)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($logs as $log)
                    <tr>
                        <th scope="row" class="px-4 py-4 text-left font-semibold sm:px-5">{{ $actionLabels[$log->action] ?? str($log->action)->headline() }}</th>
                        <td class="px-4 py-4 sm:px-5">{{ $log->actor_name ?? 'Sistem' }}</td>
                        <td class="px-4 py-4 whitespace-nowrap sm:px-5">{{ $log->entity }}{{ $log->entity_id ? ' #'.$log->entity_id : '' }}</td>
                        <td class="px-4 py-4 whitespace-nowrap sm:px-5">{{ \Carbon\CarbonImmutable::parse($log->created_at, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
{{ $logs->links() }}
