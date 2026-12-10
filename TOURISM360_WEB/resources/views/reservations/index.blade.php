@extends('tourism.layout')

@section('title', __('My reservations'))

@section('content')
    <section class="container subpage-shell">
        <a class="back-link" href="{{ route('dashboard') }}"><span aria-hidden="true">←</span> {{ __('Dashboard') }}</a>
        <header class="subpage-header">
            <h1>{{ __('My reservations') }}</h1>
            <p>{{ __('Review your simulated reservations and tickets.') }}</p>
        </header>

        @if ($bookings->isEmpty())
            <div class="destination-facts reservation-panel">
                <p>{{ __('You have no reservations yet.') }}</p>
                <a class="button button--primary" href="{{ route('destinations.index') }}">{{ __('Explore destinations') }}</a>
            </div>
        @else
            <ul class="reservation-list reservation-panel">
                @foreach ($bookings as $booking)
                    <li class="destination-facts">
                        <h2>{{ $booking->product_name }}</h2>
                        <p>{{ app()->isLocale('en') && filled($booking->destination_name_en) ? $booking->destination_name_en : $booking->destination_name }} · {{ \Carbon\CarbonImmutable::parse($booking->start_at, 'UTC')->setTimezone($booking->destination_timezone ?: 'Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('D, j M Y H:i') }} {{ match ($booking->destination_timezone) {'Asia/Makassar' => __('WITA'), 'Asia/Jayapura' => __('WIT'), default => __('WIB')} }}</p>
                        <p>{{ $booking->quantity }} {{ __('tickets') }} · @include('reservations.status', ['status' => $reservations->status($booking)])</p>
                        <a class="button button--outline" href="{{ route('reservations.show', $booking->id) }}">{{ __('View reservation #:id', ['id' => $booking->id]) }}</a>
                    </li>
                @endforeach
            </ul>
            @if ($bookings->hasPages())
                <nav class="reservation-actions" aria-label="{{ __('Reservation pages') }}">
                    @if ($bookings->previousPageUrl())
                        <a class="button button--outline" href="{{ $bookings->previousPageUrl() }}" rel="prev">{{ __('Previous') }}</a>
                    @endif
                    @if ($bookings->nextPageUrl())
                        <a class="button button--outline" href="{{ $bookings->nextPageUrl() }}" rel="next">{{ __('Next') }}</a>
                    @endif
                </nav>
            @endif
        @endif
    </section>
@endsection
