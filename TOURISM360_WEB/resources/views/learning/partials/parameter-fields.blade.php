@php
    $fields = [
        'duration_days' => ['Durasi (hari)', 1, 90],
        'demand_change_pct' => ['Perubahan permintaan (%)', -80, 200],
        'capacity_change_pct' => ['Perubahan kapasitas (%)', -80, 200],
        'warning_pct' => ['Ambang kepadatan (%)', 1, 100],
    ];
@endphp
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ($fields as $field => [$label, $min, $max])
        <flux:input :name="$field" :label="$label" type="number" :min="$min" :max="$max" step="1" required
            :value="old($field, $parameters[$field] ?? \App\Services\Learning\Simulation::PARAMETERS_DEFAULTS[$field])" />
    @endforeach
</div>
