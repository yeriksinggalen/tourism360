<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', __('Explore Indonesian destinations with Tourism360, a travel planning and tourism learning platform.'))">
    <meta name="theme-color" content="#174737">
    <title>@yield('title', __('Explore Indonesia')) · Tourism360</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    @fonts
    @vite(['resources/css/tourism.css', 'resources/js/tourism.js'])
    @stack('head')
</head>
<body>
    <a href="#konten" class="skip-link">{{ __('Skip to content') }}</a>
    <p class="network-status" data-network-status role="status" aria-live="polite" hidden></p>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ __('Tourism360, home') }}">
                <span class="brand-mark" aria-hidden="true">✦</span>
                <span>Tourism<span class="brand-accent">360</span></span>
            </a>
            <nav class="main-nav" aria-label="{{ __('Main navigation') }}">
                <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>{{ __('Home') }}</a>
                <a href="{{ route('destinations.index') }}" @if (request()->routeIs('destinations.*')) aria-current="{{ request()->routeIs('destinations.index') ? 'page' : 'location' }}" @endif>{{ __('Destinations') }}</a>
                <a href="{{ route('recommendations.index') }}" @if (request()->routeIs('recommendations.*')) aria-current="page" @endif>{{ __('Recommendations') }}</a>
            </nav>
            <x-locale-switcher />
            @auth
                <a class="button button--primary account-link" href="{{ route('dashboard') }}">{{ __('Dashboard') }} <span aria-hidden="true">↗</span></a>
            @else
                <a class="button button--primary account-link" href="{{ route('login') }}">{{ __('Sign in') }} <span aria-hidden="true">↗</span></a>
            @endauth
        </div>
    </header>

    <main id="konten">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
                <a class="brand" href="{{ route('home') }}" aria-label="{{ __('Tourism360, home') }}">
                <span class="brand-mark" aria-hidden="true">✦</span>
                <span>Tourism<span class="brand-accent">360</span></span>
            </a>
            <p>{{ __('An Indonesian tourism discovery and trip planning platform.') }}</p>
            <a href="{{ route('home') }}#kredit-foto">{{ __('Photo credits') }}</a>
        </div>
    </footer>
    <noscript><p class="offline-note">{{ __('JavaScript is off. The catalog and trip information are still available; interactive maps need JavaScript.') }}</p></noscript>
</body>
</html>
