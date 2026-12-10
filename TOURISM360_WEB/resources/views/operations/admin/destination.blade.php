@extends('operations.layout')

@section('title', 'Tambah destinasi')
@section('description', 'Buat entri destinasi untuk katalog dan penugasan pengelola.')

@section('back')
    <flux:link :href="route('operations.admin.index')" class="text-sm">Kembali ke administrasi</flux:link>
@endsection

@section('workspace')
    <section class="max-w-4xl rounded-2xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-zinc-700 dark:bg-zinc-900">
        <form method="POST" action="{{ route('operations.admin.destinations.store') }}" class="space-y-5">
            @csrf
            @include('operations.destinations.profile-fields', ['destination' => null])
            <flux:button variant="primary" type="submit">Simpan destinasi</flux:button>
        </form>
    </section>
@endsection
