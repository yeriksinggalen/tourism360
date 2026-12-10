@props([
    'title',
    'description',
    'eyebrow',
    'icon' => 'sparkles',
])

<header class="relative isolate overflow-hidden rounded-[1.65rem] bg-gradient-to-br from-[#153b30] via-[#174737] to-[#285f4d] px-6 py-7 text-white shadow-sm sm:px-9 sm:py-9">
    <div aria-hidden="true" class="pointer-events-none absolute -right-20 -top-24 -z-10 size-80 rounded-full border border-white/10 bg-white/[0.035]"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 right-1/4 -z-10 size-64 rounded-full border border-white/10"></div>

    <div class="relative grid gap-8 lg:grid-cols-[minmax(0,1.35fr)_minmax(16rem,.65fr)] lg:items-center">
        <div class="min-w-0">
            @isset($back)
                <div class="mb-4">{{ $back }}</div>
            @endisset

            <p class="text-xs font-semibold uppercase tracking-[.16em] text-[#d7e9bd]">{{ __('Your workspace') }} <span class="px-1 text-white/50">·</span> {{ $eyebrow }}</p>
            <h1 class="mt-3 break-words text-3xl font-semibold tracking-tight sm:text-4xl lg:text-[2.65rem]">{{ $title }}</h1>
            <p class="mt-3 max-w-2xl text-sm leading-6 text-emerald-50/85 sm:text-base">{{ $description }}</p>

            @isset($actions)
                <div class="mt-6 flex flex-wrap items-center gap-3">{{ $actions }}</div>
            @endisset
        </div>

        <aside class="hidden rounded-2xl border border-white/15 bg-white/[.08] p-5 shadow-inner shadow-white/[.04] backdrop-blur-sm lg:block">
            <div class="flex items-center gap-3">
                <span class="grid size-12 place-items-center rounded-xl bg-[#f2d28f] text-[#183a2d]">
                    <flux:icon :name="$icon" class="size-6" />
                </span>
                <div>
                    <p class="text-xs font-medium uppercase tracking-[.12em] text-emerald-50/70">{{ __('Workspace overview') }}</p>
                    <p class="mt-1 font-semibold text-white">{{ $eyebrow }}</p>
                </div>
            </div>
            <div class="mt-5 border-t border-white/15 pt-4">
                <p class="text-xs font-medium text-emerald-50/70">{{ __('Primary workspace') }}</p>
                <div class="mt-1 text-sm font-semibold leading-6 text-white">
                    @isset($panel)
                        {{ $panel }}
                    @else
                        {{ $description }}
                    @endisset
                </div>
            </div>
        </aside>
    </div>
</header>
