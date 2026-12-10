@extends('tourism.layout')

@section('title', __('Reservation #:id', ['id' => $booking->id]))

@section('content')
    @php
        $destinationName = app()->isLocale('en') && filled($booking->destination_name_en) ? $booking->destination_name_en : $booking->destination_name;
        $destinationTimezone = $booking->destination_timezone ?: 'Asia/Jakarta';
        $timezoneLabel = match ($destinationTimezone) {
            'Asia/Makassar' => __('WITA'),
            'Asia/Jayapura' => __('WIT'),
            default => __('WIB'),
        };
    @endphp
    <section class="container subpage-shell">
        <a class="back-link" href="{{ route('reservations.index') }}"><span aria-hidden="true">←</span> {{ __('My reservations') }}</a>
        <header class="subpage-header">
            <h1>{{ $booking->product_name }}</h1>
            <p>{{ $destinationName }} · {{ __('Reservation #:id', ['id' => $booking->id]) }}</p>
        </header>

        <div class="reservation-list reservation-panel">
            @if (session('reservation_message'))
                <p class="destination-facts" role="status">{{ session('reservation_message') }}</p>
            @endif
            <section class="destination-facts" aria-labelledby="reservation-details">
                <h2 id="reservation-details">{{ __('Reservation details') }}</h2>
                <dl>
                    <div><dt>{{ __('Status') }}</dt><dd>@include('reservations.status', ['status' => $status])</dd></div>
                    <div><dt>{{ __('Schedule') }}</dt><dd>{{ \Carbon\CarbonImmutable::parse($booking->start_at, 'UTC')->setTimezone($destinationTimezone)->locale(app()->getLocale())->translatedFormat('D, j M Y H:i') }} {{ $timezoneLabel }}</dd></div>
                    <div><dt>{{ __('Ticket quantity') }}</dt><dd>{{ $booking->quantity }}</dd></div>
                    <div><dt>{{ __('Simulated total') }}</dt><dd>{{ __('IDR :amount', ['amount' => number_format($booking->total, 2, app()->isLocale('en') ? '.' : ',', app()->isLocale('en') ? ',' : '.')]) }}</dd></div>
                </dl>
            </section>

            @if ($status === 'pending' && config('tourism.reservation_simulation'))
                <section class="destination-facts" aria-labelledby="payment-heading">
                    <h2 id="payment-heading">{{ __('Payment simulation') }}</h2>
                    <p>{{ __('This is a free simulation. Your quota is held until :time.', ['time' => $holdEndsAt->setTimezone($destinationTimezone)->format('H:i').' '.$timezoneLabel]) }}</p>
                    <form class="reservation-actions" method="POST" action="{{ route('reservations.payment', $booking->id) }}">
                        @csrf
                        <button class="button button--primary" type="submit" name="outcome" value="succeeded">{{ __('Simulate successful payment') }}</button>
                        <button class="button button--outline" type="submit" name="outcome" value="failed">{{ __('Simulate failed payment') }}</button>
                    </form>
                    @error('outcome') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                </section>
            @elseif (in_array($status, ['cancelled', 'expired'], true))
                <div><a class="button button--primary" href="{{ route('reservations.create', $booking->destination_slug) }}">{{ __('Choose another time') }}</a></div>
            @endif

            @if ($tickets->isNotEmpty())
                <section class="destination-facts" aria-labelledby="ticket-heading">
                    <h2 id="ticket-heading">{{ __('Simulation tickets') }}</h2>
                    <ul class="ticket-list">
                        @foreach ($tickets as $ticket)
                            <li>
                                <strong>{{ __('Ticket #:id', ['id' => $ticket->id]) }}</strong>
                                @if ($ticket->status === 'issued')
                                    <img src="{{ route('reservations.qr', [$booking->id, $ticket->id]) }}" width="192" height="192" alt="{{ __('Ticket QR code :id', ['id' => $ticket->id]) }}" loading="lazy" decoding="async">
                                @elseif ($ticket->status === 'checked_in')
                                    <p>{{ __('Check-in recorded') }}</p>
                                @else
                                    <p>{{ __('Ticket cancelled') }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($status === 'completed')
                <section class="destination-facts" aria-labelledby="review-heading">
                    <h2 id="review-heading">{{ __('Service review') }}</h2>
                    <form class="reservation-form" method="POST" action="{{ route('reservations.reviews.store', $booking->id) }}">
                        @csrf
                        <div class="search-field">
                            <label for="review-rating">{{ __('Service rating') }}</label>
                            <select id="review-rating" name="rating" required>
                                <option value="">{{ __('Choose a rating') }}</option>
                                @for ($rating = 5; $rating >= 1; $rating--)
                                    <option value="{{ $rating }}" @selected((int) old('rating', $review?->rating) === $rating)>{{ __(':rating out of 5', ['rating' => $rating]) }}</option>
                                @endfor
                            </select>
                            @error('rating') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="search-field">
                            <label for="review-comment">{{ __('Short review (optional)') }}</label>
                            <textarea id="review-comment" name="comment" rows="3" maxlength="1000">{{ old('comment', $review?->comment) }}</textarea>
                            @error('comment') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div><button class="button button--primary" type="submit">{{ __('Save review') }}</button></div>
                    </form>
                </section>
            @endif
        </div>
    </section>
@endsection
