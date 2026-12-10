@if ($notices->isNotEmpty())
    <section class="destination-notices" aria-labelledby="destination-notices-title">
        <h2 id="destination-notices-title">{{ __('Current visitor notices') }}</h2>
        <ul>
            @foreach ($notices as $notice)
                @php
                    $noticeColor = match ($notice->severity) {
                        'critical' => 'critical',
                        'caution' => 'caution',
                        default => 'info',
                    };
                    $category = __(match ($notice->category) {
                        'access' => 'Access and transport',
                        'weather' => 'Weather and natural conditions',
                        'safety' => 'Safety',
                        'facilities' => 'Facilities and services',
                        'conservation' => 'Conservation',
                        default => 'Visitor information',
                    });
                    $severity = __(match ($notice->severity) {
                        'critical' => 'Important',
                        'caution' => 'Caution',
                        default => 'Information',
                    });
                @endphp
                <li class="destination-notice destination-notice--{{ $noticeColor }}">
                    <div class="destination-notice-heading">
                        <h3>{{ $notice->localized('title') }}</h3>
                        <span>{{ $severity }} · {{ $category }}</span>
                    </div>
                    <p>{{ $notice->localized('message') }}</p>
                    <p class="destination-notice-meta">
                        {{ __('Valid until :date', ['date' => $notice->ends_at->setTimezone($destination->timezone ?: 'Asia/Jakarta')->translatedFormat('j M Y, H:i')]) }}
                        · {{ __('Source: :source', ['source' => $notice->source_label]) }}
                        @if ($notice->source_url)
                            · <a href="{{ $notice->source_url }}" target="_blank" rel="noopener noreferrer">{{ __('Open source') }}</a>
                        @endif
                    </p>
                </li>
            @endforeach
        </ul>
    </section>
@endif
