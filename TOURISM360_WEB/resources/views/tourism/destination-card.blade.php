<article class="destination-card">
    <a class="destination-card-link" href="{{ route('destinations.show', $destination) }}">
        <div class="destination-card-photo">
            @include('tourism.destination-photo', ['destination' => $destination])
            <span class="destination-category">{{ $destination->localized('category') }}</span>
        </div>
        <div class="destination-card-body">
            <div>
                <p class="destination-province"><span class="location-dot" aria-hidden="true"></span>{{ $destination->localized('province') }}</p>
                <h3>{{ $destination->localized('name') }}</h3>
                <p class="destination-card-summary">{{ \Illuminate\Support\Str::limit($destination->localized('description'), 112) }}</p>
            </div>
            <span class="destination-arrow" aria-hidden="true">↗</span>
        </div>
    </a>
</article>
