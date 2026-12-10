<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\User;
use App\Services\Learning\Simulation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LearningDemoSeeder extends Seeder
{
    public function run(Simulation $simulation): void
    {
        if (! app()->isLocal()) {
            return;
        }

        $lecturer = User::query()->where('email', 'sandbox-lecturer@tourism360.example')->first();
        $student = User::query()->where('email', 'sandbox-student@tourism360.example')->first();
        $destination = Destination::query()->where('slug', 'ubud')->first();

        if (! $lecturer?->hasRole('lecturer') || ! $student?->hasRole('student') || $destination === null) {
            return;
        }

        DB::transaction(function () use ($lecturer, $student, $destination, $simulation): void {
            $now = now('UTC');
            $timestamps = ['created_at' => $now, 'updated_at' => $now];
            $case = [
                'lecturer_id' => $lecturer->id,
                'destination_id' => $destination->id,
                'title' => 'Mengelola tekanan kunjungan akhir pekan di Ubud',
            ];
            $caseId = DB::table('cases')->where($case)->value('id')
                ?? DB::table('cases')->insertGetId($case + [
                    'meeting_no' => 1,
                    'status' => 'published',
                    'published_at' => $now,
                ] + $timestamps);

            foreach ([
                1 => ['Lonjakan permintaan saat akhir pekan', 20, 0, 'submitted'],
                2 => ['Penyebaran kunjungan lewat jadwal bergilir', 15, 15, 'assessed'],
            ] as $version => [$name, $demandChange, $capacityChange, $status]) {
                $baseline = Simulation::DATASET_DEFAULTS;
                $parameters = [
                    'demand_change_pct' => $demandChange,
                    'capacity_change_pct' => $capacityChange,
                ] + Simulation::PARAMETERS_DEFAULTS;
                $dataset = ['case_id' => $caseId, 'version' => $version];
                $datasetId = DB::table('datasets')->where($dataset)->value('id')
                    ?? DB::table('datasets')->insertGetId($dataset + [
                        'payload_json' => json_encode($baseline, JSON_THROW_ON_ERROR),
                        'synthetic' => true,
                    ] + $timestamps);
                $scenario = ['dataset_id' => $datasetId, 'name' => $name];
                $scenarioId = DB::table('scenarios')->where($scenario)->value('id')
                    ?? DB::table('scenarios')->insertGetId($scenario + [
                        'parameters_json' => json_encode($parameters, JSON_THROW_ON_ERROR),
                    ] + $timestamps);

                $run = ['scenario_id' => $scenarioId, 'student_id' => $student->id];
                $runId = DB::table('simulation_runs')->where($run)->where('inputs_json->seed', 'learning-demo')->value('id')
                    ?? DB::table('simulation_runs')->insertGetId($run + [
                        'inputs_json' => json_encode($parameters + [
                            'baseline' => $baseline,
                            'dataset_version' => $version,
                            'seed' => 'learning-demo',
                        ], JSON_THROW_ON_ERROR),
                        'results_json' => json_encode($simulation->calculate($baseline, $parameters), JSON_THROW_ON_ERROR),
                    ] + $timestamps);

                if (DB::table('submissions')->where('simulation_run_id', $runId)->exists()) {
                    continue;
                }

                $submissionId = DB::table('submissions')->insertGetId([
                    'simulation_run_id' => $runId,
                    'problem' => 'Kunjungan terkonsentrasi pada jadwal tertentu. Kapasitas perlu dibagi agar antrean dan tekanan pada ruang publik berkurang.',
                    'requirements_json' => json_encode(['Sediakan waktu kunjungan yang berbeda', 'Tampilkan sisa kuota per jadwal'], JSON_THROW_ON_ERROR),
                    'status' => $status,
                ] + $timestamps);
                DB::table('roadmap_items')->insert([
                    'submission_id' => $submissionId,
                    'priority' => 1,
                    'action' => 'Uji pembagian jadwal selama dua akhir pekan dan tinjau okupansi.',
                ] + $timestamps);

                if ($status === 'assessed') {
                    DB::table('assessments')->insert([
                        'submission_id' => $submissionId,
                        'lecturer_id' => $lecturer->id,
                        'score' => 88.50,
                        'feedback' => 'Kaitkan pembagian jadwal dengan perubahan tekanan permintaan dan tambahkan ukuran waktu tunggu untuk evaluasi.',
                    ] + $timestamps);
                }
            }
        });
    }
}
