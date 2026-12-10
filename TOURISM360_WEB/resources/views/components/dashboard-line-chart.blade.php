@props(['chart'])

@php
    $chartValues = array_merge(...array_map(static fn (array $series): array => $series['values'], $chart['series']));
    $maximum = max(1, (float) max($chartValues ?: [1]));
    $left = 44;
    $top = 14;
    $plotWidth = 650;
    $plotHeight = 174;
    $bottom = $top + $plotHeight;
    $paths = [];

    foreach ($chart['series'] as $series) {
        $points = [];
        foreach ($series['values'] as $index => $value) {
            $x = $left + ($plotWidth * $index / max(1, count($chart['labels']) - 1));
            $y = $bottom - ($plotHeight * (float) $value / $maximum);
            $points[] = ['x' => round($x, 2), 'y' => round($y, 2), 'value' => $value];
        }
        $line = implode(' ', array_map(static fn (array $point, int $index): string => ($index === 0 ? 'M' : 'L').' '.$point['x'].' '.$point['y'], $points, array_keys($points)));
        $first = $points[0] ?? ['x' => $left, 'y' => $bottom];
        $last = $points[array_key_last($points)] ?? ['x' => $left, 'y' => $bottom];
        $area = $line.' L '.$last['x'].' '.$bottom.' L '.$first['x'].' '.$bottom.' Z';
        $paths[] = ['label' => $series['label'], 'color' => $series['color'], 'points' => $points, 'line' => $line, 'area' => $area];
    }
@endphp

<section class="rounded-3xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 sm:p-6" aria-labelledby="dashboard-chart-title">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[.14em] text-emerald-800 dark:text-emerald-300">{{ __('Performance trend') }}</p>
            <h2 id="dashboard-chart-title" class="mt-1 text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __($chart['title']) }}</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ __($chart['subtitle']) }}</p>
        </div>
        <span class="rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100">{{ __('Last 90 days') }}</span>
    </div>

    <div class="mt-5 overflow-x-auto" role="img" aria-label="{{ __($chart['title']) }}">
        <svg class="h-56 w-full min-w-[34rem]" viewBox="0 0 720 238" preserveAspectRatio="none" aria-hidden="true">
            @foreach ([0, 1, 2, 3, 4] as $tick)
                @php
                    $y = $top + ($plotHeight * $tick / 4);
                    $tickValue = round($maximum * (4 - $tick) / 4);
                @endphp
                <line x1="{{ $left }}" y1="{{ $y }}" x2="{{ $left + $plotWidth }}" y2="{{ $y }}" stroke="currentColor" stroke-opacity=".09" stroke-dasharray="3 5" />
                <text x="{{ $left - 9 }}" y="{{ $y + 4 }}" text-anchor="end" fill="currentColor" fill-opacity=".48" font-size="10">{{ $tickValue }}</text>
            @endforeach

            @foreach ($paths as $path)
                <path d="{{ $path['area'] }}" fill="{{ $path['color'] }}" fill-opacity=".07" />
                <path d="{{ $path['line'] }}" fill="none" stroke="{{ $path['color'] }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                @foreach ($path['points'] as $point)
                    <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="3.5" fill="{{ $path['color'] }}" stroke="white" stroke-width="2" vector-effect="non-scaling-stroke">
                        <title>{{ __($path['label']) }}: {{ $point['value'] }}</title>
                    </circle>
                @endforeach
            @endforeach

            @foreach ($chart['labels'] as $index => $label)
                @php($x = $left + ($plotWidth * $index / max(1, count($chart['labels']) - 1)))
                <text x="{{ $x }}" y="{{ $bottom + 23 }}" text-anchor="middle" fill="currentColor" fill-opacity=".62" font-size="10">{{ $label }}</text>
            @endforeach
        </svg>
    </div>

    <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2 border-t border-zinc-100 pt-4 dark:border-zinc-800">
        @foreach ($chart['series'] as $series)
            <span class="inline-flex items-center gap-2 text-xs font-medium text-zinc-600 dark:text-zinc-300">
                <span class="size-2.5 rounded-full" style="background-color: {{ $series['color'] }}"></span>
                {{ __($series['label']) }}
            </span>
        @endforeach
    </div>
</section>
