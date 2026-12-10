<?php

namespace App\Services\Learning;

use Illuminate\Validation\ValidationException;

class Simulation
{
    public const DATASET_DEFAULTS = [
        'daily_visitors' => 420,
        'daily_capacity' => 500,
        'spend_per_visitor' => 150_000,
        'cost_per_visitor' => 85_000,
    ];

    public const PARAMETERS_DEFAULTS = [
        'duration_days' => 7,
        'demand_change_pct' => 20,
        'capacity_change_pct' => 0,
        'warning_pct' => 85,
    ];

    /** @return array<string, list<string>> */
    public static function datasetRules(): array
    {
        return [
            'daily_visitors' => ['required', 'integer', 'between:0,1000000'],
            'daily_capacity' => ['required', 'integer', 'between:1,1000000'],
            'spend_per_visitor' => ['required', 'integer', 'between:0,10000000'],
            'cost_per_visitor' => ['required', 'integer', 'between:0,10000000'],
        ];
    }

    /** @return array<string, list<string>> */
    public static function parameterRules(): array
    {
        return [
            'duration_days' => ['required', 'integer', 'between:1,90'],
            'demand_change_pct' => ['required', 'integer', 'between:-80,200'],
            'capacity_change_pct' => ['required', 'integer', 'between:-80,200'],
            'warning_pct' => ['required', 'integer', 'between:1,100'],
        ];
    }

    /** @return array<string, mixed> */
    public static function decode(?string $json): array
    {
        $value = json_decode($json ?? '', associative: true);

        return is_array($value) ? $value : [];
    }

    /**
     * @param  array<string, mixed>  $baseline
     * @param  array<string, int>  $parameters
     * @return array<string, int|float|string>
     */
    public function calculate(array $baseline, array $parameters): array
    {
        foreach (array_keys(self::DATASET_DEFAULTS) as $field) {
            $value = $baseline[$field] ?? null;
            if (! is_int($value) || $value < 0 || $value > 10_000_000 || ($field === 'daily_capacity' && $value === 0)) {
                throw ValidationException::withMessages(['scenario' => 'Dataset ini belum memiliki angka dasar yang valid. Pilih versi dataset lain.']);
            }
        }

        $duration = $parameters['duration_days'];
        $dailyDemand = (int) round($baseline['daily_visitors'] * (100 + $parameters['demand_change_pct']) / 100);
        $dailyCapacity = max(1, (int) round($baseline['daily_capacity'] * (100 + $parameters['capacity_change_pct']) / 100));
        $dailyAdmitted = min($dailyDemand, $dailyCapacity);
        $totalAdmitted = $dailyAdmitted * $duration;
        $demandPressure = round(100 * $dailyDemand / $dailyCapacity, 1);
        $revenue = $totalAdmitted * $baseline['spend_per_visitor'];
        $variableCost = $totalAdmitted * $baseline['cost_per_visitor'];

        return [
            'duration_days' => $duration,
            'daily_demand' => $dailyDemand,
            'daily_capacity' => $dailyCapacity,
            'total_admitted' => $totalAdmitted,
            'unserved_demand' => ($dailyDemand - $dailyAdmitted) * $duration,
            'occupancy_pct' => round(100 * $dailyAdmitted / $dailyCapacity, 1),
            'demand_pressure_pct' => $demandPressure,
            'capacity_status' => match (true) {
                $dailyDemand > $dailyCapacity => 'Melebihi kapasitas',
                $dailyDemand * 100 >= $dailyCapacity * $parameters['warning_pct'] => 'Mendekati kapasitas',
                default => 'Dalam kapasitas',
            },
            'estimated_revenue' => $revenue,
            'estimated_variable_cost' => $variableCost,
            'estimated_margin' => $revenue - $variableCost,
        ];
    }
}
