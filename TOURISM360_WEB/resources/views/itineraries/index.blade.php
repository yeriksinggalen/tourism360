<x-layouts::app :title="__('Trip itinerary')">
    <div class="mx-auto max-w-7xl space-y-7">
        <header>
            <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Trip itinerary') }}</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ __('Choose a date and organize the destinations you want to visit.') }}</p>
        </header>

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_23rem]">
            <section aria-labelledby="my-plans" class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <h2 id="my-plans" class="text-lg font-semibold">{{ __('My trips') }}</h2>
                <div class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($itineraries as $itinerary)
                        <a href="{{ route('itineraries.show', ['itinerary' => $itinerary->id, 'destination' => $destination?->slug]) }}" class="flex items-center justify-between gap-3 py-4 hover:text-emerald-700 dark:hover:text-emerald-300">
                            <span class="min-w-0">
                                <strong class="block break-words font-semibold">{{ $itinerary->title }}</strong>
                                <span class="text-sm text-zinc-600 dark:text-zinc-300">{{ \Carbon\CarbonImmutable::parse($itinerary->travel_date)->locale(app()->getLocale())->translatedFormat('j F Y') }} · {{ __(':count destinations', ['count' => $itinerary->stop_count]) }}</span>
                            </span>
                            <flux:icon.chevron-right class="size-4 shrink-0" />
                        </a>
                    @empty
                        <p class="py-6 text-sm text-zinc-600 dark:text-zinc-300">{{ __('Your trips will appear here after you create one.') }}</p>
                    @endforelse
                </div>
                <div class="mt-3">{{ $itineraries->links() }}</div>
            </section>

            <section aria-labelledby="new-plan" class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <h2 id="new-plan" class="text-lg font-semibold">{{ __('Create a trip') }}</h2>
                <form class="mt-4 space-y-4" method="POST" action="{{ route('itineraries.store') }}">
                    @csrf
                    <flux:input name="title" :label="__('Trip name')" :value="old('title')" :maxlength="120" required />
                    <flux:input name="travel_date" type="date" :label="__('Trip date')" :value="old('travel_date')" required />
                    @if ($destination)
                        <input type="hidden" name="destination_id" value="{{ $destination->id }}">
                        <p class="rounded-xl bg-emerald-50 px-3 py-2 text-sm text-emerald-950 dark:bg-emerald-950 dark:text-emerald-100">{{ __('First destination: :name', ['name' => $destination->localized('name')]) }}</p>
                    @endif
                    @error('destination_id') <p class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                    <flux:button type="submit" variant="primary" class="w-full">{{ __('Create itinerary') }}</flux:button>
                </form>
            </section>
        </div>
    </div>
</x-layouts::app>
