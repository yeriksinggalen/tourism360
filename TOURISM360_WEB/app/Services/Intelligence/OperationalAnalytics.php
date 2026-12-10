<?php

namespace App\Services\Intelligence;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class OperationalAnalytics
{
    public const TIMEZONE = 'Asia/Jakarta';

    public const METRIC = 'operational_overview';

    private const BOOKING_METRICS = '
        COUNT(bookings.id) AS bookings,
        SUM(CASE WHEN bookings.status IN (\'confirmed\', \'completed\') THEN bookings.quantity ELSE 0 END) AS tickets,
        ROUND(COALESCE(SUM(payments.amount), 0) * 100, 0) AS amount_cents';

    /**
     * @return array{
     *     start: string, end: string,
     *     totals: array{bookings: int, tickets: int, amount_cents: int},
     *     trend: list<array{date: string, bookings: int, tickets: int, amount_cents: int}>,
     *     destinations: list<array{name: string, bookings: int, tickets: int, amount_cents: int}>,
     *     virtual_observations: int, virtual_peak: int|null,
     *     virtual_trend: list<array{date: string, observations: int, peak: int}>,
     *     forecast: float|null, forecast_days: int
     * }
     */
    public function report(int $days, ?int $destinationId): array
    {
        $today = CarbonImmutable::now(self::TIMEZONE)->startOfDay();
        $firstDay = $today->subDays($days - 1);
        $firstUtc = $firstDay->utc();
        $endUtc = $today->addDay()->utc();

        $bookings = DB::table('bookings')
            ->join('service_slots', 'service_slots.id', '=', 'bookings.service_slot_id')
            ->join('products', 'products.id', '=', 'service_slots.product_id')
            ->leftJoin('payments', function (JoinClause $join): void {
                $join->on('payments.booking_id', '=', 'bookings.id')->where('payments.status', 'succeeded');
            })
            ->where('bookings.created_at', '>=', $firstUtc)
            ->where('bookings.created_at', '<', $endUtc);

        $observations = DB::table('sensor_readings')
            ->join('sensors', 'sensors.id', '=', 'sensor_readings.sensor_id')
            ->where('sensors.type', CapacityMonitor::SENSOR_TYPE)
            ->where('sensor_readings.recorded_at', '>=', $firstUtc)
            ->where('sensor_readings.recorded_at', '<', $endUtc);

        if ($destinationId !== null) {
            $bookings->where('products.destination_id', $destinationId);
            $observations->where('sensors.destination_id', $destinationId);
        }

        $bookingDate = $this->localDateExpression('bookings.created_at');
        $readingDate = $this->localDateExpression('sensor_readings.recorded_at');

        // Capture the figures from one read transaction so a report can be saved as a coherent snapshot.
        [$daily, $benchmarks, $virtualDaily] = DB::transaction(static fn (): array => [
            (clone $bookings)
                ->selectRaw($bookingDate.' AS report_date, '.self::BOOKING_METRICS)
                ->groupByRaw($bookingDate)
                ->get()->keyBy('report_date'),
            $bookings
                ->join('destinations', 'destinations.id', '=', 'products.destination_id')
                ->select('destinations.name')
                ->selectRaw(self::BOOKING_METRICS)
                ->groupBy('destinations.id', 'destinations.name')
                ->orderByDesc('bookings')
                ->orderBy('destinations.name')
                ->limit(10)
                ->get(),
            $observations
                ->selectRaw($readingDate.' AS report_date, COUNT(*) AS observations, MAX(sensor_readings.value) AS peak')
                ->groupByRaw($readingDate)
                ->orderBy('report_date')
                ->get(),
        ]);

        $totals = ['bookings' => 0, 'tickets' => 0, 'amount_cents' => 0];
        $trend = [];

        for ($day = $firstDay; $day->lte($today); $day = $day->addDay()) {
            $date = $day->toDateString();
            $row = $daily->get($date);
            $metrics = [
                'bookings' => (int) ($row->bookings ?? 0),
                'tickets' => (int) ($row->tickets ?? 0),
                'amount_cents' => (int) ($row->amount_cents ?? 0),
            ];

            foreach ($metrics as $key => $value) {
                $totals[$key] += $value;
            }

            $trend[] = ['date' => $date, ...$metrics];
        }

        $destinationMetrics = array_values($benchmarks
            ->map(fn (object $row): array => [
                'name' => (string) $row->name,
                'bookings' => (int) $row->bookings,
                'tickets' => (int) $row->tickets,
                'amount_cents' => (int) $row->amount_cents,
            ])->all());

        $virtualTrend = array_values($virtualDaily->map(fn (object $row): array => [
            'date' => (string) $row->report_date,
            'observations' => (int) $row->observations,
            'peak' => (int) $row->peak,
        ])->all());
        $forecastDays = min(7, count($trend) - 1);
        $baseline = array_slice($trend, -$forecastDays - 1, $forecastDays);
        $recentBookings = array_sum(array_column($baseline, 'bookings'));

        return [
            'start' => $firstDay->toDateString(),
            'end' => $today->toDateString(),
            'totals' => $totals,
            'trend' => $trend,
            'destinations' => $destinationMetrics,
            'virtual_observations' => array_sum(array_column($virtualTrend, 'observations')),
            'virtual_peak' => $virtualTrend === [] ? null : max(array_column($virtualTrend, 'peak')),
            'virtual_trend' => $virtualTrend,
            'forecast' => $recentBookings > 0 ? round($recentBookings / $forecastDays, 1) : null,
            'forecast_days' => $forecastDays,
        ];
    }

    /**
     * @param  literal-string  $column
     * @return literal-string
     */
    private function localDateExpression(string $column): string
    {
        return match (DB::getDriverName()) {
            'mariadb', 'mysql' => "DATE(DATE_ADD($column, INTERVAL 7 HOUR))",
            'pgsql' => "DATE($column + INTERVAL '7 hours')",
            'sqlsrv' => "CAST(DATEADD(HOUR, 7, $column) AS DATE)",
            default => "DATE($column, '+7 hours')",
        };
    }
}
