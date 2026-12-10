@props(['destinations', 'title'])

@pushOnce('head', 'destination-map')
    @vite('resources/js/destination-map.js')
@endPushOnce
<section class="destination-map" data-destination-map hidden
    data-tile-url="{{ config('tourism.map_tiles_url') ?? '' }}"
    data-attribution-text="{{ config('tourism.map_attribution_text') }}"
    data-attribution-url="{{ config('tourism.map_attribution_url') }}">
    <div class="destination-map-header">
        <h2>{{ $title }}</h2>
        <button class="button button--outline" type="button" data-open-map aria-expanded="false">{{ __('Show map') }} <span aria-hidden="true">↗</span></button>
    </div>
    <div class="map-canvas" data-map-canvas role="region" aria-label="{{ $title }}" tabindex="0" hidden></div>

    <template data-map-points>
        @foreach ($destinations as $place)
            <a href="{{ route('destinations.show', $place) }}" data-lat="{{ $place->lat }}" data-lng="{{ $place->lng }}">{{ $place->localized('name') }}</a>
        @endforeach
    </template>
</section>
