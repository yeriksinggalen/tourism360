@extends('tourism.layout')

@section('title', __('Explore Indonesia'))
@section('description', __('Discover trusted destination guides, visit notes, maps, and trip planning for travel across Indonesia.'))

@section('content')
    <section class="container" aria-labelledby="judul-beranda">
        <div class="hero">
            <picture class="hero-picture">
                <source media="(max-width: 640px)" srcset="{{ asset('images/tourism/padar-mobile.webp') }}">
                <img src="{{ asset('images/tourism/padar.webp') }}" width="1920" height="1282" alt="" fetchpriority="high">
            </picture>
            <div class="hero-content">
                <p class="hero-eyebrow"><span aria-hidden="true"></span> {{ __('Discover · plan · go') }}</p>
                <h1 id="judul-beranda">@if (app()->isLocale('en')) Explore<br><em>Indonesia.</em>@else Jelajahi<br><em>Indonesia.</em>@endif</h1>
                <p class="hero-description">{{ __('Explore with destination guides, local visit notes, maps, and a trip plan you can save for later.') }}</p>

                <form class="hero-search" action="{{ route('destinations.index') }}" method="get" role="search" aria-label="{{ __('Search destinations or provinces') }}">
                    <span class="search-icon" aria-hidden="true"></span>
                    <label class="visually-hidden" for="home-search">{{ __('Search destinations or provinces') }}</label>
                    <input id="home-search" type="search" name="q" maxlength="100" placeholder="{{ __('Search destination') }}" autocomplete="off">
                    <button class="button button--sand" type="submit">{{ __('Explore') }} <span aria-hidden="true">↗</span></button>
                </form>
            </div>
            <a class="hero-location" href="{{ route('destinations.index', ['q' => 'Labuan Bajo']) }}">
                <span class="location-dot" aria-hidden="true"></span> {{ __('Padar Island, East Nusa Tenggara') }}
            </a>
        </div>
    </section>

    <section class="container value-strip" aria-label="{{ __('Why plan with Tourism360') }}">
        <article class="value-item">
            <span class="value-number" aria-hidden="true">01</span>
            <div><h2>{{ __('Choose with context') }}</h2><p>{{ __('Compare destination profiles, practical visit notes, and source links before you go.') }}</p></div>
        </article>
        <article class="value-item">
            <span class="value-number" aria-hidden="true">02</span>
            <div><h2>{{ __('Make a plan that fits') }}</h2><p>{{ __('Search by place or interest, explore the map, and save destinations to an itinerary.') }}</p></div>
        </article>
        <article class="value-item">
            <span class="value-number" aria-hidden="true">03</span>
            <div><h2>{{ __('Continue with trusted sources') }}</h2><p>{{ __('Use official guides and linked travel providers for current details and booking.') }}</p></div>
        </article>
    </section>

    <section class="container featured" aria-labelledby="judul-pilihan">
        <div class="section-heading">
            <div>
                <h2 id="judul-pilihan">{{ __('Featured destinations') }}</h2>
                <p>{{ __('Discover nature, history, and coastlines across Indonesia.') }}</p>
            </div>
            <a class="button button--outline" href="{{ route('destinations.index') }}">{{ __('See all destinations') }} <span aria-hidden="true">↗</span></a>
        </div>

        <div class="destination-grid">
            @forelse ($destinations as $destination)
                @include('tourism.destination-card', ['destination' => $destination])
            @empty
                <p class="empty-state">{{ __('No destinations have been published yet.') }}</p>
            @endforelse
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <section class="container category-section" aria-labelledby="judul-minat">
            <div class="section-heading">
                <div>
                    <h2 id="judul-minat">{{ __('Explore by interest') }}</h2>
                    <p>{{ __('Start with nature, heritage, culture, or coastal travel.') }}</p>
                </div>
                <a class="button button--outline" href="{{ route('recommendations.index') }}">{{ __('Find recommendations') }} <span aria-hidden="true">↗</span></a>
            </div>
            <div class="category-links">
                @foreach ($categories as $category => $total)
                    <a href="{{ route('destinations.index', ['category' => $category]) }}">
                        <strong>{{ $categoryLabels[$category] ?? $category }}</strong>
                        <span>{{ $total }} {{ __('destinations') }} <span aria-hidden="true">↗</span></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="container booking-prompt" aria-labelledby="judul-pemesanan">
        <div>
            <p class="booking-eyebrow">{{ __('Ready for the next step?') }}</p>
            <h2 id="judul-pemesanan">{{ __('Compare here. Book with the provider.') }}</h2>
            <p>{{ __('Tourism360 helps you choose and plan. Follow a linked official site or travel provider to check live prices, availability, and booking terms.') }}</p>
        </div>
        <a class="button button--sand" href="{{ route('destinations.index') }}">{{ __('Explore all destinations') }} <span aria-hidden="true">↗</span></a>
    </section>

    <section class="container" id="tentang" aria-labelledby="judul-tentang">
        <div class="about">
            <div>
                <h2 id="judul-tentang">{{ __('About Tourism360') }}</h2>
                <p>{{ __('Tourism360 brings destination guides, maps, trip plans, and trusted travel links together. Compare places here; check live prices and availability on linked provider sites. Prices and reservations in the app are simulations.') }}</p>
            </div>
            <details class="credits" id="kredit-foto">
                <summary>{{ __('Credits') }}</summary>
                @include('tourism.partials.photo-credits')
            </details>
        </div>
    </section>
@endsection
