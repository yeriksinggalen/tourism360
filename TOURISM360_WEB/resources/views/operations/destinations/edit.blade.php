@extends('operations.layout')

@section('title', $destination->name)
@section('description', $destination->province.' · '.$destination->category)

@section('back')
    <flux:link :href="route('operations.destinations.index')" class="text-sm">Kembali ke destinasi</flux:link>
@endsection

@section('actions')
    @if ($destination->status === 'published')
        <flux:button :href="route('destinations.show', $destination)">Lihat halaman publik</flux:button>
    @endif
@endsection

@section('workspace')
    @include('operations.partials.tabs', ['tabLabel' => 'Pengelolaan destinasi', 'activeTab' => $tab, 'tabItems' => [
        'profil' => ['Profil publik', route('operations.destinations.edit', $destination)],
        'operasional' => ['Operasional', route('operations.destinations.edit', ['destination' => $destination, 'tab' => 'operasional'])],
    ]])

    @if ($tab === 'profil')
        <section class="max-w-4xl rounded-2xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-zinc-700 dark:bg-zinc-900">
            <form method="POST" action="{{ route('operations.destinations.update', $destination) }}" class="space-y-5">
                @csrf
                @method('PUT')
                @include('operations.destinations.profile-fields')
                <flux:button variant="primary" type="submit">Simpan profil</flux:button>
            </form>
        </section>
    @else
        @include('operations.destinations.operations')
    @endif
@endsection
