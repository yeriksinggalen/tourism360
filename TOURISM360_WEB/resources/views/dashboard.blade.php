<x-layouts::app :title="__('Dashboard')">
    @php
        $heroActions = $role === \App\Enums\RoleName::Tourist
            ? [
                ['route' => 'destinations.index', 'title' => 'Explore the catalog', 'icon' => 'map'],
                ['route' => 'itineraries.index', 'title' => 'Trip itinerary', 'icon' => 'calendar-days'],
            ]
            : array_slice($links, 0, 2);
        $maxBreakdown = max(1, ...array_column($breakdown['rows'], 'value'));
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-7 sm:space-y-9">
        <x-workspace-hero
            :title="__('Hello, :name', ['name' => $user->name])"
            :description="__($overview['description'])"
            :eyebrow="__($role->label())"
            :icon="$overview['icon']"
        >
            <x-slot:actions>
                @foreach ($heroActions as $index => $action)
                    <a href="{{ route($action['route']) }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#f2d28f] {{ $index === 0 ? 'bg-[#f2d28f] text-[#183a2d] hover:bg-[#f9e1b2]' : 'border border-white/25 bg-white/[.06] text-white hover:bg-white/[.13]' }}">
                        {{ __($action['title']) }}
                        <flux:icon :name="$action['icon']" class="size-4" />
                    </a>
                @endforeach
            </x-slot:actions>

            <x-slot:panel>
                @if (isset($links[0]))
                    {{ __($links[0]['title']) }}
                @else
                    {{ __('Overview') }}
                @endif
            </x-slot:panel>
        </x-workspace-hero>

        @if ($user->is_demo)
            <aside class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-amber-950 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100" aria-label="{{ __('Sample data for local demo accounts') }}">
                <flux:icon name="information-circle" class="mt-0.5 size-5 shrink-0" />
                <p class="text-sm leading-relaxed">{{ __('Dashboard figures are sample data for this local demo account.') }}</p>
            </aside>
        @endif

        <section class="flex flex-col justify-between gap-4 rounded-2xl border border-zinc-200 bg-white px-5 py-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 sm:flex-row sm:items-center" aria-label="{{ __('Export performance report') }}">
            <div>
                <p class="font-semibold text-zinc-950 dark:text-white">{{ __('Export performance report') }}</p>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ __('Download the same role-specific KPIs and 90-day performance chart for sharing.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ([['pdf', 'PDF', 'document-arrow-down'], ['docx', 'DOCX', 'document-text'], ['xlsx', 'XLSX', 'table-cells']] as [$format, $label, $icon])
                    <a href="{{ route('dashboard.export', ['format' => $format]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-zinc-300 bg-white px-3.5 py-2 text-sm font-semibold text-zinc-800 transition hover:border-emerald-700 hover:bg-emerald-50 hover:text-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:border-emerald-400 dark:hover:bg-emerald-950">
                        <flux:icon :name="$icon" class="size-4" />
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="dashboard-kpis">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[.14em] text-emerald-800 dark:text-emerald-300">{{ __('At a glance') }}</p>
                    <h2 id="dashboard-kpis" class="mt-1 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Key performance indicators') }}</h2>
                </div>
                <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $user->is_demo ? __('Sample data for local demo accounts') : __('Live workspace data') }}</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($metrics as $metric)
                    <article class="group relative isolate min-h-40 overflow-hidden rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-zinc-700 dark:bg-zinc-900">
                        <div aria-hidden="true" class="absolute -right-9 -top-10 -z-10 size-28 rounded-full opacity-[.09] transition group-hover:scale-110" style="background-color: {{ $metric['color'] }}"></div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="grid size-11 place-items-center rounded-xl bg-[#e7f0e7] text-[#174737] dark:bg-[#153b30] dark:text-[#ddedbf]">
                                <flux:icon :name="$metric['icon']" class="size-5" />
                            </div>
                            <span class="mt-1 inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-emerald-800 dark:text-emerald-300">
                                <span class="size-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                                {{ __('Current') }}
                            </span>
                        </div>
                        <p class="mt-4 text-sm font-medium text-zinc-600 dark:text-zinc-300">{{ __($metric['label']) }}</p>
                        <div class="mt-0.5 flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                            <p class="text-3xl font-semibold tabular-nums tracking-tight text-zinc-950 dark:text-white">{{ is_numeric($metric['value']) ? number_format((float) $metric['value'], 0, ',', '.') : $metric['value'] }}</p>
                        </div>
                        <p class="mt-1 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">{{ __($metric['hint']) }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="grid gap-5 xl:grid-cols-[minmax(0,1.7fr)_minmax(17rem,.8fr)]" aria-label="{{ __('Workspace insights') }}">
            <x-dashboard-line-chart :chart="$chart" />

            <article class="rounded-3xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 sm:p-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[.14em] text-emerald-800 dark:text-emerald-300">{{ __('Workspace insights') }}</p>
                    <h2 class="mt-1 text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __($breakdown['title']) }}</h2>
                </div>
                <div class="mt-6 space-y-5">
                    @foreach ($breakdown['rows'] as $row)
                        @php
                            $share = (int) round(((float) $row['value'] / $maxBreakdown) * 100);
                        @endphp
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-3 text-sm">
                                <span class="min-w-0 truncate font-medium text-zinc-700 dark:text-zinc-200">{{ __($row['label']) }}</span>
                                <span class="shrink-0 font-semibold tabular-nums text-zinc-950 dark:text-white">{{ number_format((float) $row['value'], 0, ',', '.') }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-full rounded-full transition-all" style="width: {{ $share }}%; background-color: {{ $row['color'] }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-7 rounded-2xl bg-[#f5f7f3] p-4 dark:bg-zinc-800/70">
                    <div class="flex items-center gap-2 text-sm font-semibold text-[#174737] dark:text-[#ddedbf]">
                        <flux:icon name="sparkles" class="size-4" />
                        {{ __('Your next step') }}
                    </div>
                    <p class="mt-1.5 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">{{ __($overview['description']) }}</p>
                    @if (isset($links[0]))
                        <a class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 hover:underline dark:text-emerald-200" href="{{ route($links[0]['route']) }}">
                            {{ __($links[0]['title']) }} <flux:icon.arrow-up-right class="size-4" />
                        </a>
                    @endif
                </div>
            </article>
        </section>

        <section aria-labelledby="workspace-actions">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[.14em] text-emerald-800 dark:text-emerald-300">{{ __('Your next step') }}</p>
                    <h2 id="workspace-actions" class="mt-1 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Continue working') }}</h2>
                </div>
            </div>
            @if ($links !== [])
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($links as $link)
                        <a href="{{ route($link['route']) }}" class="group flex min-h-32 items-start gap-4 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-800/45 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:border-zinc-700 dark:bg-zinc-900 dark:focus-visible:outline-emerald-300">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-[#e7f0e7] text-[#174737] dark:bg-[#153b30] dark:text-[#ddedbf]">
                                <flux:icon :name="$link['icon']" class="size-5" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-base font-semibold text-zinc-950 dark:text-white">{{ __($link['title']) }}</span>
                                <span class="mt-1.5 block text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">{{ __($link['description']) }}</span>
                            </span>
                            <flux:icon.arrow-up-right class="mt-1 size-4 shrink-0 text-zinc-500 transition group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-emerald-800 dark:group-hover:text-emerald-200" />
                        </a>
                    @endforeach
                </div>
            @else
                <p class="rounded-2xl border border-dashed border-zinc-300 bg-white px-5 py-6 text-sm text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">{{ __('Explore the destination catalog to start planning your next visit.') }}</p>
            @endif
        </section>

        @if ($destinations->isNotEmpty())
            <section aria-labelledby="workspace-destinations">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[.14em] text-emerald-800 dark:text-emerald-300">{{ __('Explore Indonesia') }}</p>
                        <h2 id="workspace-destinations" class="mt-1 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Destination spotlight') }}</h2>
                    </div>
                    <a class="text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-200" href="{{ route('destinations.index') }}">{{ __('See all destinations') }} <span aria-hidden="true">↗</span></a>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($destinations as $destination)
                        @php
                            $destinationUrl = route('destinations.show', $destination);
                        @endphp
                        <a href="{{ $destinationUrl }}" class="group relative isolate min-h-64 overflow-hidden rounded-3xl bg-zinc-200 shadow-sm dark:bg-zinc-800">
                            <div class="absolute inset-0 -z-20 [&>img]:size-full [&>img]:object-cover [&>img]:transition [&>img]:duration-700 group-hover:[&>img]:scale-105">
                                @include('tourism.destination-photo', ['destination' => $destination])
                            </div>
                            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-black/80 via-black/10 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 p-5 text-white sm:p-6">
                                <span class="inline-flex items-center rounded-full border border-white/25 bg-black/20 px-3 py-1 text-xs font-semibold backdrop-blur">{{ $destination->localized('category') }}</span>
                                <span class="mt-3 flex items-end justify-between gap-3">
                                    <span class="min-w-0">
                                        <span class="block truncate text-xl font-semibold tracking-tight">{{ $destination->localized('name') }}</span>
                                        <span class="mt-1 block text-sm text-white/80">{{ $destination->localized('province') }}</span>
                                    </span>
                                    <span class="grid size-10 shrink-0 place-items-center rounded-full border border-white/30 bg-white/10 backdrop-blur transition group-hover:bg-white group-hover:text-emerald-900">
                                        <flux:icon.arrow-up-right class="size-4" />
                                    </span>
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts::app>
