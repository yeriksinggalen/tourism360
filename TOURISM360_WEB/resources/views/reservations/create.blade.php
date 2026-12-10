@extends('tourism.layout')

@section('title', __('Reservation :name', ['name' => $destination->localized('name')]))

@section('content')
    <section class="container subpage-shell">
        <a class="back-link" href="{{ route('destinations.show', $destination->slug) }}"><span aria-hidden="true">←</span> {{ $destination->localized('name') }}</a>
        <header class="subpage-header">
            <h1>{{ __('Reservation simulation') }}</h1>
            <p>{{ __('Choose a visit time for :name. Times are shown in :timezone.', ['name' => $destination->localized('name'), 'timezone' => match ($destination->timezone) {'Asia/Jakarta', 'Asia/Pontianak' => __('Western Indonesia Time'), 'Asia/Makassar' => __('Central Indonesia Time'), 'Asia/Jayapura' => __('Eastern Indonesia Time'), default => $destination->timezone}]) }}</p>
        </header>

        <div class="destination-facts reservation-panel">
            @if (! config('tourism.reservation_simulation'))
                <p>{{ __('Reservation simulation is closed.') }}</p>
            @elseif ($slots->where('available_quantity', '>', 0)->isEmpty())
                <p>{{ __('No available time slots. Try another destination.') }}</p>
                <a class="button button--outline" href="{{ route('destinations.index') }}">{{ __('View destinations') }}</a>
            @else
                <form class="reservation-form" method="POST" action="{{ route('reservations.store', $destination->slug) }}">
                    @csrf
                    <input type="hidden" name="request_key" value="{{ $requestKey }}">

                    <div class="search-field">
                        <label for="service_slot_id">{{ __('Service and time slot') }}</label>
                        <select id="service_slot_id" name="service_slot_id" required @error('service_slot_id') aria-invalid="true" aria-describedby="slot-error" @enderror>
                            <option value="">{{ __('Choose a time slot') }}</option>
                            @foreach ($slots as $slot)
                                <option value="{{ $slot->id }}" @selected((string) old('service_slot_id') === (string) $slot->id && $slot->available_quantity > 0) @disabled($slot->available_quantity <= 0)>
                                    {{ $slot->name }} · {{ \Carbon\CarbonImmutable::parse($slot->start_at, 'UTC')->setTimezone($destination->timezone ?: 'Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('D, j M Y H:i') }} · {{ __('IDR :amount', ['amount' => number_format($slot->price, 2, app()->isLocale('en') ? '.' : ',', app()->isLocale('en') ? ',' : '.')]) }} · {{ $slot->available_quantity > 0 ? __(':quantity remaining', ['quantity' => $slot->available_quantity]) : __('Full') }}
                                </option>
                            @endforeach
                        </select>
                        @error('service_slot_id') <p class="form-error" id="slot-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="search-field">
                        <label for="quantity">{{ __('Ticket quantity') }}</label>
                        <input id="quantity" name="quantity" type="number" min="1" max="{{ \App\Services\ReservationService::MAX_QUANTITY }}" value="{{ old('quantity', 1) }}" required @error('quantity') aria-invalid="true" aria-describedby="quantity-error" @enderror>
                        @error('quantity') <p class="form-error" id="quantity-error">{{ $message }}</p> @enderror
                    </div>
                    @error('request_key') <p class="form-error" role="alert">Muat ulang formulir dan coba kembali.</p> @enderror

                    <p>{{ __('Quota is held for up to :minutes minutes or until the time slot begins.', ['minutes' => \App\Services\ReservationService::HOLD_MINUTES]) }}</p>
                    <div><button class="button button--primary" type="submit">{{ __('Continue to simulation') }}</button></div>
                </form>
            @endif
        </div>
    </section>
@endsection
