@extends('operations.layout')

@section('title', 'Pengelolaan destinasi')
@section('description', 'Perbarui informasi publik dan pantau tindak lanjut operasional pada destinasi yang ditugaskan.')

@section('workspace')
    @include('operations.partials.metrics', ['metrics' => [
        'Destinasi ditugaskan' => number_format($destinations->total(), 0, ',', '.'),
        'Terbit di katalog' => number_format($published, 0, ',', '.'),
        'Keluhan perlu tindak lanjut' => number_format($complaints, 0, ',', '.'),
    ]])

    <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900" aria-label="Daftar destinasi ditugaskan">
        @if ($destinations->isEmpty())
            <p class="p-8 text-sm text-zinc-600 dark:text-zinc-300">Destinasi yang ditugaskan administrator akan muncul di sini.</p>
        @else
            <div class="grid gap-3 p-3 md:hidden">
                @foreach ($destinations as $destination)
                    <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="font-semibold text-zinc-900 dark:text-white">{{ $destination->name }}</h2>
                                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $destination->province }} · {{ $destination->category }}</p>
                            </div>
                            <flux:badge :color="$destination->status === 'published' ? 'green' : 'zinc'" size="sm">
                                {{ \App\Services\Operations\DestinationProfile::STATUSES[$destination->status] }}
                            </flux:badge>
                        </div>
                        <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-300">Kapasitas tercatat <span class="font-medium text-zinc-900 dark:text-white">{{ number_format($destination->capacity, 0, ',', '.') }} orang</span></p>
                        <a href="{{ route('operations.destinations.edit', $destination) }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-zinc-300 px-4 text-sm font-medium text-zinc-900 hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:border-zinc-600 dark:text-white dark:hover:bg-zinc-800">Kelola destinasi</a>
                    </article>
                @endforeach
            </div>

            <div class="relative hidden overflow-x-auto md:block">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium sm:px-5">Destinasi</th>
                        <th scope="col" class="px-4 py-3 font-medium sm:px-5">Kategori</th>
                        <th scope="col" class="px-4 py-3 font-medium sm:px-5">Kapasitas</th>
                        <th scope="col" class="px-4 py-3 font-medium sm:px-5">Status</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium sm:px-5">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($destinations as $destination)
                        <tr>
                            <th scope="row" class="px-4 py-4 text-left font-semibold sm:px-5">
                                {{ $destination->name }}
                                <span class="mt-1 block text-xs font-normal text-zinc-600 dark:text-zinc-300">{{ $destination->province }}</span>
                            </th>
                            <td class="px-4 py-4 sm:px-5">{{ $destination->category }}</td>
                            <td class="px-4 py-4 whitespace-nowrap sm:px-5">{{ number_format($destination->capacity, 0, ',', '.') }} orang</td>
                            <td class="px-4 py-4 sm:px-5">
                                <flux:badge :color="$destination->status === 'published' ? 'green' : 'zinc'" size="sm">
                                    {{ \App\Services\Operations\DestinationProfile::STATUSES[$destination->status] }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-4 text-right whitespace-nowrap sm:px-5">
                                <flux:link :href="route('operations.destinations.edit', $destination)">Kelola destinasi</flux:link>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        @endif
    </section>
    {{ $destinations->links() }}
@endsection
