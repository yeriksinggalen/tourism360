@php
    $photo = config('tourism_photos.'.$destination->slug);
    $photoFile = ($lazy ?? true) ? str_replace('.webp', '-card.webp', $photo['file'] ?? '') : ($photo['file'] ?? '');
@endphp

@if ($photo)
    <img src="{{ asset('images/tourism/'.$photoFile) }}"
        alt="{{ app()->isLocale('en') ? $photo['alt_en'] : $photo['alt_id'] }}" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}"
        @if ($lazy ?? true) loading="lazy" @else fetchpriority="high" @endif decoding="async">
@else
    <div class="photo-fallback size-full bg-gradient-to-br from-[#174737] via-[#4d8d79] to-[#d4a84f]" aria-hidden="true"></div>
@endif
