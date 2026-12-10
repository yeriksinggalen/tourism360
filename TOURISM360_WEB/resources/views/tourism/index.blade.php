@extends('tourism.layout')

@section('title', __('Destination catalog'))

@section('content')
    <section class="container subpage-shell" aria-labelledby="judul-daftar">
        <header class="subpage-header">
            <h1 id="judul-daftar">{{ __('Destination catalog') }}</h1>
            <p>{{ __('Find places by name, province, or category.') }}</p>
        </header>

        <form class="catalog-filter" action="{{ route('destinations.index') }}" method="get" role="search" aria-label="{{ __('Filter destination catalog') }}">
            <div class="filter-field filter-field--search">
                <label for="catalog-search">{{ __('Search destination') }}</label>
                <input id="catalog-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="{{ __('Example: Bali or Borobudur') }}">
            </div>
            <div class="filter-field">
                <label for="catalog-category">{{ __('Category') }}</label>
                <select name="category" id="catalog-category">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($categories as $option)
                        <option value="{{ $option }}" @selected($category === $option)>{{ $categoryLabels[$option] ?? $option }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label for="catalog-province">{{ __('Province') }}</label>
                <select name="province" id="catalog-province">
                    <option value="">{{ __('All provinces') }}</option>
                    @foreach ($provinces as $option)
                        <option value="{{ $option }}" @selected($province === $option)>{{ $provinceLabels[$option] ?? $option }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="button button--primary">{{ __('Search destinations') }} <span aria-hidden="true">↗</span></button>
        </form>

        <h2 class="results-count">{{ number_format($destinations->total(), 0, ',', '.') }} {{ __('destinations found') }}</h2>
        @if ($destinations->isNotEmpty())
            <x-destination-map :destinations="$destinations" :title="__('Map of destinations on this page')" />
        @endif
        <div class="destination-grid">
            @forelse ($destinations as $destination)
                @include('tourism.destination-card', ['destination' => $destination])
            @empty
                <div class="empty-state">
                    <p>{{ __('Try another name, province, or category.') }}</p>
                    <a class="button button--outline" href="{{ route('destinations.index') }}">{{ __('Show all destinations') }}</a>
                </div>
            @endforelse
        </div>

        @if ($destinations->hasPages())
            <nav class="catalog-pagination" aria-label="{{ __('Destination catalog pages') }}">
                @if ($destinations->previousPageUrl())
                    <a class="button button--outline" href="{{ $destinations->previousPageUrl() }}"><span aria-hidden="true">←</span> {{ __('Previous') }}</a>
                @endif
                <span>{{ __('Page :current of :last', ['current' => $destinations->currentPage(), 'last' => $destinations->lastPage()]) }}</span>
                @if ($destinations->nextPageUrl())
                    <a class="button button--outline" href="{{ $destinations->nextPageUrl() }}">{{ __('Next') }} <span aria-hidden="true">→</span></a>
                @endif
            </nav>
        @endif
    </section>
@endsection
