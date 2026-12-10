<x-layouts::app :title="__('Trip details')">
    <div class="mx-auto max-w-7xl space-y-7">
        <header>
            <a class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-800 hover:underline dark:text-emerald-300" href="{{ route('itineraries.index') }}">
                <flux:icon.arrow-left class="size-4" /> {{ __('All trips') }}
            </a>
            <h1 class="mt-4 break-words text-3xl font-semibold tracking-tight sm:text-4xl">{{ $trip->title }}</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ \Carbon\CarbonImmutable::parse($trip->travel_date)->locale(app()->getLocale())->translatedFormat('l, j F Y') }}</p>
        </header>

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_23rem]">
            <section aria-labelledby="trip-stops" class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <h2 id="trip-stops" class="text-lg font-semibold">{{ __('Visit order') }}</h2>
                <ol class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($items as $item)
                        <li class="flex flex-wrap items-center gap-3 py-4">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-emerald-50 text-sm font-semibold text-emerald-900 dark:bg-emerald-950 dark:text-emerald-100">{{ $loop->iteration }}</span>
                            <span class="min-w-0 flex-1">
                                @if ($item->status === 'published')
                                    <a class="break-words font-semibold hover:underline" href="{{ route('destinations.show', $item->slug) }}">{{ app()->isLocale('en') && filled($item->name_en) ? $item->name_en : $item->name }}</a>
                                @else
                                    <strong class="break-words font-semibold">{{ app()->isLocale('en') && filled($item->name_en) ? $item->name_en : $item->name }}</strong>
                                @endif
                                <span class="block text-sm text-zinc-600 dark:text-zinc-300">
                                    {{ app()->isLocale('en') && filled($item->province_en) ? $item->province_en : $item->province }}
                                    @if ($item->planned_at)
                                        · {{ \Carbon\CarbonImmutable::parse($item->planned_at, 'UTC')->setTimezone($item->timezone ?: 'Asia/Jakarta')->format('H:i') }} {{ match ($item->timezone) {'Asia/Makassar' => __('WITA'), 'Asia/Jayapura' => __('WIT'), default => __('WIB')} }}
                                    @endif
                                </span>
                            </span>
                            <form method="POST" action="{{ route('itineraries.stops.destroy', [$trip->id, $item->id]) }}">
                                @csrf
                                @method('DELETE')
                                <flux:button size="sm" variant="ghost" type="submit" :aria-label="__('Remove :name from trip', ['name' => app()->isLocale('en') && filled($item->name_en) ? $item->name_en : $item->name])">{{ __('Remove') }}</flux:button>
                            </form>
                        </li>
                    @empty
                        <li class="py-6 text-sm text-zinc-600 dark:text-zinc-300">{{ __('Add a destination to start your trip.') }}</li>
                    @endforelse
                </ol>
            </section>

            <section aria-labelledby="add-trip-stop" class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <h2 id="add-trip-stop" class="text-lg font-semibold">{{ __('Add a destination') }}</h2>
                <form class="mt-4 space-y-4" method="POST" action="{{ route('itineraries.stops.store', $trip->id) }}">
                    @csrf
                    <flux:select name="destination_id" :label="__('Destination')" required>
                        <option value="">{{ __('Choose a destination') }}</option>
                        @foreach ($published as $destination)
                            <option value="{{ $destination->id }}" @selected((int) old('destination_id', $selected) === $destination->id)>{{ app()->isLocale('en') && filled($destination->name_en) ? $destination->name_en : $destination->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:input name="visit_time" type="time" :label="__('Visit time (destination local time, optional)')" :value="old('visit_time')" />
                    <flux:button type="submit" variant="primary" class="w-full">{{ __('Add to trip') }}</flux:button>
                </form>
            </section>
        </div>
    </div>
</x-layouts::app>
