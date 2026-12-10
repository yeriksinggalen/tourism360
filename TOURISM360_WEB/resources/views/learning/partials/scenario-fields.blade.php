<fieldset class="space-y-4">
    <legend class="text-base font-semibold text-zinc-950 dark:text-white">Dataset sintetis</legend>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <flux:input name="daily_visitors" label="Pengunjung per hari" type="number" min="0" max="1000000" required
            :value="old('daily_visitors', \App\Services\Learning\Simulation::DATASET_DEFAULTS['daily_visitors'])" />
        <flux:input name="daily_capacity" label="Kapasitas per hari" type="number" min="1" max="1000000" required
            :value="old('daily_capacity', \App\Services\Learning\Simulation::DATASET_DEFAULTS['daily_capacity'])" />
        <flux:input name="spend_per_visitor" label="Belanja/orang (Rp)" type="number" min="0" max="10000000" required
            :value="old('spend_per_visitor', \App\Services\Learning\Simulation::DATASET_DEFAULTS['spend_per_visitor'])" />
        <flux:input name="cost_per_visitor" label="Biaya/orang (Rp)" type="number" min="0" max="10000000" required
            :value="old('cost_per_visitor', \App\Services\Learning\Simulation::DATASET_DEFAULTS['cost_per_visitor'])" />
    </div>
</fieldset>

<fieldset class="space-y-4">
    <legend class="text-base font-semibold text-zinc-950 dark:text-white">Skenario</legend>
    <flux:input name="scenario_name" label="Nama skenario" placeholder="Contoh: Kenaikan kunjungan akhir pekan" :value="old('scenario_name')" maxlength="160" required />
    @include('learning.partials.parameter-fields', ['parameters' => \App\Services\Learning\Simulation::PARAMETERS_DEFAULTS])
</fieldset>
