@extends('tourism.layout')

@section('title', $destination->localized('name'))
@section('description', $destination->localized('description'))

@section('content')
    <article class="container subpage-shell">
        <a class="back-link" href="{{ route('destinations.index') }}"><span aria-hidden="true">←</span> {{ __('All destinations') }}</a>
        <header class="subpage-header destination-heading">
            <p class="destination-province"><span class="location-dot" aria-hidden="true"></span>{{ $destination->localized('province') }} · {{ $destination->localized('category') }}</p>
            <h1>{{ $destination->localized('name') }}</h1>
        </header>

        <div class="detail-image">
            @include('tourism.destination-photo', ['destination' => $destination, 'lazy' => false])
        </div>
        @php
            $photoCredit = config('tourism_photos.'.$destination->slug);
        @endphp
        @if ($photoCredit)
            <p class="photo-caption">{{ __('Photo by :author', ['author' => $photoCredit['author']]) }} · <a href="{{ $photoCredit['source_url'] }}" target="_blank" rel="external noopener noreferrer">{{ __('Image source') }}</a> · <a href="{{ $photoCredit['license_url'] }}" target="_blank" rel="external noopener noreferrer">{{ $photoCredit['license'] }}</a></p>
        @endif

        @include('tourism.partials.notices', ['notices' => $notices, 'destination' => $destination])

        <div class="detail-content">
            <section aria-labelledby="judul-detail">
                <h2 id="judul-detail">{{ __('About :name', ['name' => $destination->localized('name')]) }}</h2>
                <p class="destination-description">{{ $destination->localized('description') }}</p>

                @if (filled($destination->localized('visit_notes')))
                    <h3 class="detail-subheading">{{ __('Plan your visit') }}</h3>
                    <p class="destination-description">{{ $destination->localized('visit_notes') }}</p>
                @endif

                @if (auth()->guest() || auth()->user()->hasRole('tourist'))
                    <div class="detail-actions">
                        <a class="button button--primary" href="{{ route('itineraries.index', ['destination' => $destination->slug]) }}">{{ __('Add to itinerary') }} <span aria-hidden="true">↗</span></a>
                        @if ($hasService)
                            <a class="button button--outline" href="{{ route('reservations.create', ['destination' => $destination->slug]) }}">{{ __('Reservation simulation') }} <span aria-hidden="true">↗</span></a>
                        @endif
                    </div>
                @endif

                @if ($tours->isNotEmpty())
                    <h3 class="detail-subheading">{{ __('Virtual tours') }}</h3>
                    <ul class="detail-references">
                        @foreach ($tours as $tour)
                            <li><a href="{{ $tour->panorama_url }}" target="_blank" rel="external noopener noreferrer">{{ $tour->title }} <span aria-hidden="true">↗</span></a></li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <aside class="destination-facts" aria-labelledby="judul-informasi">
                <h2 id="judul-informasi">{{ __('Destination information') }}</h2>
                <dl>
                    <div><dt>{{ __('Province') }}</dt><dd>{{ $destination->localized('province') }}</dd></div>
                    @if ($destination->regency)
                        <div><dt>{{ __('Area') }}</dt><dd>{{ $destination->localized('regency') }}</dd></div>
                    @endif
                    <div><dt>{{ __('Category') }}</dt><dd>{{ $destination->localized('category') }}</dd></div>
                    @if ($destination->timezone)
                        <div><dt>{{ __('Time zone') }}</dt><dd>{{ match ($destination->timezone) {'Asia/Jakarta', 'Asia/Pontianak' => __('Western Indonesia Time'), 'Asia/Makassar' => __('Central Indonesia Time'), 'Asia/Jayapura' => __('Eastern Indonesia Time'), default => $destination->timezone} }}</dd></div>
                    @endif
                    @if (app()->isLocal() && $destination->capacity > 0)
                        <div><dt>{{ __('Simulated capacity') }}</dt><dd>{{ number_format($destination->capacity, 0, ',', '.') }} {{ __('people') }}</dd></div>
                    @endif
                </dl>
                @if ($destination->lat !== null && $destination->lng !== null)
                    <a class="button button--outline" href="https://www.openstreetmap.org/?mlat={{ $destination->lat }}&amp;mlon={{ $destination->lng }}#map=14/{{ $destination->lat }}/{{ $destination->lng }}">
                        {{ __('Open map') }} <span aria-hidden="true">↗</span>
                    </a>
                @endif

                @if ($destination->official_url || $destination->travel_references)
                    <h3 class="detail-subheading">{{ __('Travel references') }}</h3>
                    <ul class="detail-references">
                        @if (str_starts_with($destination->official_url ?? '', 'https://'))
                            <li><a href="{{ $destination->official_url }}" target="_blank" rel="external noopener noreferrer">{{ __('Official destination guide') }} <span aria-hidden="true">↗</span></a></li>
                        @endif
                        @foreach ($destination->travel_references ?? [] as $reference)
                            @if (is_array($reference) && is_string($reference['label'] ?? null) && is_string($reference['url'] ?? null) && str_starts_with($reference['url'], 'https://'))
                                <li><a href="{{ $reference['url'] }}" target="_blank" rel="external noopener noreferrer">{{ $reference['label'] }} <span aria-hidden="true">↗</span></a></li>
                            @endif
                        @endforeach
                    </ul>
                    <p class="reference-disclaimer">{{ __('Prices, availability, and booking terms are provided by each linked organization and may change.') }}</p>
                @endif
                @if ($destination->source_verified_at)
                    <p class="reference-disclaimer">{{ __('Destination information last checked: :date', ['date' => $destination->source_verified_at->locale(app()->getLocale())->translatedFormat('j F Y')]) }}</p>
                @endif
            </aside>
        </div>

        @php
            $transportOptions = array_filter($destination->transport_options ?? [], 'is_array');
            $accommodationAreas = array_filter($destination->accommodation_areas ?? [], 'is_array');
        @endphp
        @if ($transportOptions || $accommodationAreas)
            <div class="destination-logistics">
                @if ($transportOptions)
                    <section class="logistics-section" aria-labelledby="transport-title">
                        <div class="logistics-heading">
                            <span class="logistics-kicker">{{ __('Before you go') }}</span>
                            <h2 id="transport-title">{{ __('Getting there') }}</h2>
                            <p>{{ __('Understand the main access routes and onward connections before setting out.') }}</p>
                        </div>
                        <div class="logistics-grid">
                            @foreach ($transportOptions as $option)
                                <article class="logistics-card">
                                    <h3>{{ $destination->localizedGuideEntry($option, 'label') }}</h3>
                                    <p>{{ $destination->localizedGuideEntry($option, 'details') }}</p>
                                    @if (filled($option['source_label'] ?? null) && is_string($option['source_url'] ?? null) && str_starts_with($option['source_url'], 'https://'))
                                        <a class="logistics-link" href="{{ $option['source_url'] }}" target="_blank" rel="external noopener noreferrer">{{ __('Source: :source', ['source' => $destination->localizedGuideEntry($option, 'source_label')]) }} <span aria-hidden="true">↗</span></a>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                        <p class="logistics-note">{{ __('Transport schedules, routes, and operating conditions can change. Confirm current details with the operator before departure.') }}</p>
                    </section>
                @endif

                @if ($accommodationAreas)
                    <section class="logistics-section" aria-labelledby="stay-title">
                        <div class="logistics-heading">
                            <span class="logistics-kicker">{{ __('Stay nearby') }}</span>
                            <h2 id="stay-title">{{ __('Where to stay') }}</h2>
                            <p>{{ __('Choose an area that fits your itinerary, then compare current options with a travel provider.') }}</p>
                        </div>
                        <div class="logistics-grid">
                            @foreach ($accommodationAreas as $area)
                                <article class="logistics-card logistics-card--stay">
                                    <h3>{{ $destination->localizedGuideEntry($area, 'label') }}</h3>
                                    <p>{{ $destination->localizedGuideEntry($area, 'details') }}</p>
                                    @if (filled($destination->localizedGuideEntry($area, 'provider_label')) && is_string($area['provider_url'] ?? null) && str_starts_with($area['provider_url'], 'https://'))
                                        <a class="button button--outline logistics-provider" href="{{ $area['provider_url'] }}" target="_blank" rel="external sponsored noopener noreferrer">{{ $destination->localizedGuideEntry($area, 'provider_label') }} <span aria-hidden="true">↗</span></a>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                        <p class="logistics-note">{{ __('Compare location, facilities, recent reviews, and cancellation terms before booking.') }}</p>
                    </section>
                @endif
            </div>
        @endif

        <x-destination-map :destinations="[$destination]" :title="__('Map of :name', ['name' => $destination->localized('name')])" />
        @if (auth()->user()?->hasRole('tourist'))
            <section class="destination-facts reservation-panel" aria-labelledby="visitor-feedback">
                <h2 id="visitor-feedback">{{ __('Visitor feedback') }}</h2>
                @if (session('destination_feedback'))
                    <p role="status">{{ session('destination_feedback') }}</p>
                @endif
                <form class="reservation-form" method="POST" action="{{ route('destinations.complaints.store', $destination) }}">
                    @csrf
                    <div class="search-field">
                        <label for="destination-feedback">{{ __('Facilities or visit issue') }}</label>
                        <textarea id="destination-feedback" name="description" rows="3" maxlength="2000" required>{{ old('description') }}</textarea>
                        @error('description') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div><button type="submit" class="button button--outline">{{ __('Send feedback') }}</button></div>
                </form>
            </section>
        @endif
    </article>
@endsection
