<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px 30px 34px; }
        body { color: #24352c; font-family: "DejaVu Sans", sans-serif; font-size: 9px; }
        .brand { color: #1f684f; font-size: 9px; font-weight: bold; letter-spacing: 2px; }
        h1 { color: #183a2d; font-size: 22px; margin: 8px 0 3px; }
        h2 { color: #183a2d; font-size: 12px; margin: 0 0 8px; }
        .meta { color: #637168; font-size: 8px; line-height: 1.65; }
        .demo { background: #fff4d8; border-left: 3px solid #d4a84f; color: #744e16; font-weight: bold; margin: 10px 0; padding: 7px 9px; }
        .section { margin-top: 17px; }
        .section-break { page-break-before: always; }
        table { border-collapse: collapse; width: 100%; }
        .kpis { margin-top: 13px; table-layout: fixed; }
        .kpis td { background: #f2f6f3; border: 1px solid #dde5df; padding: 9px 10px; vertical-align: top; }
        .kpi-label { color: #526158; font-size: 8px; min-height: 24px; }
        .kpi-value { color: #183a2d; font-size: 17px; font-weight: bold; margin: 5px 0 3px; }
        .kpi-hint { color: #68766d; font-size: 7px; }
        .subtle { color: #637168; font-size: 8px; margin: -3px 0 8px; }
        .chart { table-layout: fixed; }
        .chart th { background: #174737; color: #fff; font-size: 8px; font-weight: bold; padding: 6px; text-align: left; }
        .chart td { border-bottom: 1px solid #e5eae6; color: #526158; font-size: 7px; padding: 3px 6px; vertical-align: middle; }
        .chart .week { width: 9%; }
        .bar-track { background: #edf1ed; height: 7px; width: 82%; }
        .bar { height: 7px; }
        .bar-value { color: #24352c; font-size: 7px; padding-left: 4px; white-space: nowrap; }
        .data-table th { background: #174737; color: #fff; font-size: 8px; padding: 7px; text-align: left; }
        .data-table td { border: 1px solid #dde5df; font-size: 8px; padding: 6px 7px; }
        .number { text-align: right; }
        .footer { border-top: 1px solid #dde5df; color: #7a867d; font-size: 7px; margin-top: 20px; padding-top: 7px; }
    </style>
</head>
<body>
    @php
        $seriesValues = array_merge(...array_map(static fn (array $series): array => $series['values'], $report['chart']['series']));
        $chartMax = max(1, ...$seriesValues);
        $breakdownTotal = array_sum(array_column($report['breakdown']['rows'], 'value'));
    @endphp

    <header>
        <div class="brand">TOURISM360</div>
        <h1>{{ __('Performance report') }}</h1>
        <div class="meta"><strong>{{ $context['roleLabel'] }}</strong> · {{ $context['userName'] }}<br>
            {{ __('Reporting period') }}: {{ $context['period'] }}<br>
            {{ __('Generated') }}: {{ $context['generatedAt'] }}</div>
        @if ($context['isDemo'])
            <div class="demo">{{ __('This report contains sample data for a local demo account.') }}</div>
        @endif
    </header>

    <section class="section">
        <h2>{{ __('Key performance indicators') }}</h2>
        <table class="kpis"><tr>
            @foreach ($report['metrics'] as $metric)
                <td>
                    <div class="kpi-label">{{ __($metric['label']) }}</div>
                    <div class="kpi-value">{{ is_numeric($metric['value']) ? number_format((float) $metric['value'], 0, ',', '.') : $metric['value'] }}</div>
                    <div class="kpi-hint">{{ __($metric['hint']) }}</div>
                </td>
            @endforeach
        </tr></table>
    </section>

    <section class="section">
        <h2>{{ __($report['chart']['title']) }}</h2>
        <p class="subtle">{{ __($report['chart']['subtitle']) }}</p>
        <table class="chart">
            <thead><tr><th class="week">{{ __('Week') }}</th>
                @foreach ($report['chart']['series'] as $series)
                    <th>{{ __($series['label']) }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach ($report['chart']['labels'] as $index => $label)
                    <tr><td>{{ $label }}</td>
                        @foreach ($report['chart']['series'] as $series)
                            @php $value = $series['values'][$index] ?? 0; @endphp
                            <td>
                                <table><tr>
                                    <td style="border: 0; padding: 0; width: 85%;">
                                        <div class="bar-track"><div class="bar" style="background: {{ $series['color'] }}; width: {{ max(1, (int) round(($value / $chartMax) * 100)) }}%;"></div></div>
                                    </td>
                                    <td class="bar-value" style="border: 0;">{{ number_format((float) $value, 0, ',', '.') }}</td>
                                </tr></table>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="section section-break">
        <h2>{{ __($report['breakdown']['title']) }}</h2>
        <table class="data-table">
            <thead><tr><th>{{ __('Category') }}</th><th>{{ __('Count') }}</th><th>{{ __('Share') }}</th></tr></thead>
            <tbody>
                @foreach ($report['breakdown']['rows'] as $row)
                    <tr>
                        <td>{{ __($row['label']) }}</td>
                        <td class="number">{{ number_format((float) $row['value'], 0, ',', '.') }}</td>
                        <td>
                            @php $share = $breakdownTotal > 0 ? (int) round(($row['value'] / $breakdownTotal) * 100) : 0; @endphp
                            <div class="bar-track"><div class="bar" style="background: {{ $row['color'] }}; width: {{ $share }}%;"></div></div>
                            <span>{{ $share }}%</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    @if ($report['destinations']->isNotEmpty())
        <section class="section">
            <h2>{{ __('Destination references') }}</h2>
            <table class="data-table">
                <thead><tr><th>{{ __('Destination') }}</th><th>{{ __('Province') }}</th><th>{{ __('Category') }}</th></tr></thead>
                <tbody>
                    @foreach ($report['destinations'] as $destination)
                        <tr><td>{{ $destination->localized('name') }}</td><td>{{ $destination->localized('province') }}</td><td>{{ $destination->localized('category') }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    <div class="footer">Tourism360 · {{ __('Generated') }} {{ $context['generatedAt'] }} · {{ $context['period'] }}</div>
</body>
</html>
