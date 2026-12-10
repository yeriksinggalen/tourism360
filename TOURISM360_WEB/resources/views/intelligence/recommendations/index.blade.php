@extends('tourism.layout')

@section('title', __('Destination recommendations'))

@section('content')
    <section class="container subpage-shell" aria-labelledby="judul-rekomendasi">
        <header class="subpage-header">
            <h1 id="judul-rekomendasi">{{ __('Destination recommendations') }}</h1>
            <p>{{ __('Choose interests and locations to see matches in the Tourism360 catalog.') }}</p>
        </header>

        <form class="catalog-filter" method="get" action="{{ route('recommendations.index') }}" aria-label="{{ __('Travel preferences') }}">
            <div class="filter-field">
                <label for="recommendation-category">{{ __('Travel interest') }}</label>
                <select name="category" id="recommendation-category">
                    <option value="">{{ __('All interests') }}</option>
                    @foreach ($categories as $option)
                        <option value="{{ $option }}" @selected($category === $option)>{{ $categoryLabels[$option] ?? $option }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label for="recommendation-province">{{ __('Province') }}</label>
                <select name="province" id="recommendation-province">
                    <option value="">{{ __('All provinces') }}</option>
                    @foreach ($provinces as $option)
                        <option value="{{ $option }}" @selected($province === $option)>{{ $provinceLabels[$option] ?? $option }}</option>
                    @endforeach
                </select>
            </div>
            <button class="button button--primary" type="submit">{{ __('Show recommendations') }}</button>
        </form>

        @if ($suggestions->isNotEmpty())
            <h2 class="results-count">{{ __('Destination picks') }}</h2>
            @if ($category !== '' || $province !== '')
                <p class="destination-description">
                    {{ __('Destinations matching both filters appear first, followed by matches for interest and location.') }}
                </p>
            @endif
            <div class="destination-grid">
                @foreach ($suggestions as $destination)
                    @include('tourism.destination-card', ['destination' => $destination])
                @endforeach
            </div>
        @else
            <div class="empty-state">
                <p>{{ __('No destinations have been published yet.') }}</p>
                <a class="button button--outline" href="{{ route('destinations.index') }}">{{ __('Open catalog') }}</a>
            </div>
        @endif
    </section>
@endsection
