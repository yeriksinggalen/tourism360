@extends('operations.layout')

@section('title', 'Administrasi')
@section('description', 'Kelola akses akun, penugasan destinasi, dan catatan aktivitas sistem.')

@section('actions')
    <flux:button variant="primary" icon="plus" :href="route('operations.admin.destinations.create')">Tambah destinasi</flux:button>
@endsection

@section('workspace')
    @if ($tab === 'accounts')
        @include('operations.partials.metrics', ['metrics' => [
            'Akun aktif' => number_format($activeUsers, 0, ',', '.'),
            'Peran tersedia' => number_format($roleCount, 0, ',', '.'),
            'Destinasi tercatat' => number_format($managedDestinations, 0, ',', '.'),
        ]])
    @endif

    @include('operations.partials.tabs', ['tabLabel' => 'Administrasi', 'activeTab' => $tab, 'tabItems' => [
        'accounts' => ['Akun pengguna', route('operations.admin.index')],
        'audit' => ['Log audit', route('operations.admin.index', ['tab' => 'audit'])],
    ]])

    @if ($tab === 'accounts')
        @include('operations.admin.users')
    @else
        @include('operations.admin.audit')
    @endif
@endsection
