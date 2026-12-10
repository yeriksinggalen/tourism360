<p>{{ __('Photos are resized and converted to WebP for the website. Share-alike photos remain under the same or a compatible license.') }}</p>
<ul class="photo-credit-list">
    @foreach (config('tourism_photos') as $photo)
        <li>
            <a href="{{ $photo['source_url'] }}" target="_blank" rel="external noopener noreferrer">{{ $photo['credit_name'] }} · {{ $photo['author'] }}</a>
            (<a href="{{ $photo['license_url'] }}" target="_blank" rel="external noopener noreferrer">{{ $photo['license'] }}</a>)
        </li>
    @endforeach
</ul>
