<?php

namespace App\Http\Controllers\Learning;

use App\Http\Controllers\Controller;
use App\Services\Learning\Simulation;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $studentId = (int) $request->user()->id;

        return view('learning.student.index', [
            'scenarios' => $this->publishedScenarios()->orderByDesc('cases.published_at')->orderByDesc('datasets.version')->orderByDesc('scenarios.id')
                ->paginate(9, ['scenarios.id', 'scenarios.name', 'datasets.version', 'cases.title', 'cases.meeting_no', 'destinations.name as destination_name']),
            'runs' => $this->ownedRuns($studentId)->leftJoin('submissions', 'submissions.simulation_run_id', '=', 'simulation_runs.id')
                ->orderByDesc('simulation_runs.id')->paginate(8, ['simulation_runs.id', 'simulation_runs.created_at', 'scenarios.name as scenario_name', 'cases.title as case_title', 'submissions.status as submission_status'], 'riwayat')
                ->withQueryString(),
        ]);
    }

    public function scenario(int $scenarioId): View
    {
        $scenario = $this->publishedScenarios()->where('scenarios.id', $scenarioId)
            ->first(['scenarios.id', 'scenarios.name', 'scenarios.parameters_json', 'datasets.version', 'datasets.payload_json', 'cases.title', 'cases.meeting_no', 'destinations.name as destination_name']);
        abort_if($scenario === null, 404);

        return view('learning.student.scenario', [
            'scenario' => $scenario,
            'baseline' => Simulation::decode($scenario->payload_json),
            'parameters' => array_replace(Simulation::PARAMETERS_DEFAULTS, array_intersect_key(Simulation::decode($scenario->parameters_json), Simulation::PARAMETERS_DEFAULTS)),
        ]);
    }

    public function run(Request $request, Simulation $simulation, int $scenarioId): RedirectResponse
    {
        $scenarioQuery = $this->publishedScenarios()->where('scenarios.id', $scenarioId);
        abort_unless((clone $scenarioQuery)->exists(), 404);
        $parameters = array_map('intval', $request->validate(Simulation::parameterRules()));
        $studentId = (int) $request->user()->id;

        $runId = DB::transaction(function () use ($scenarioQuery, $scenarioId, $studentId, $parameters, $simulation): int {
            $scenario = $scenarioQuery->lockForUpdate()->first(['datasets.payload_json', 'datasets.version']);
            abort_if($scenario === null, 404);
            $baseline = Simulation::decode($scenario->payload_json);
            $results = $simulation->calculate($baseline, $parameters);

            return (int) DB::table('simulation_runs')->insertGetId([
                'scenario_id' => $scenarioId,
                'student_id' => $studentId,
                'inputs_json' => json_encode([
                    ...$parameters,
                    'baseline' => $baseline,
                    'dataset_version' => $scenario->version,
                ], JSON_THROW_ON_ERROR),
                'results_json' => json_encode($results, JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, attempts: 3);

        return to_route('learning.student.show', $runId)->with('learning_status', 'Simulasi selesai dan hasilnya sudah tersimpan.');
    }

    public function show(Request $request, int $runId): View
    {
        $run = $this->ownedRuns((int) $request->user()->id)->where('simulation_runs.id', $runId)
            ->first(['simulation_runs.*', 'cases.title as case_title', 'cases.lecturer_id', 'scenarios.name as scenario_name', 'datasets.version']);
        abort_if($run === null, 404);
        $submission = DB::table('submissions')->where('simulation_run_id', $runId)->first();

        return view('learning.student.show', [
            'run' => $run,
            'submission' => $submission,
            'requirements' => Simulation::decode($submission?->requirements_json),
            'results' => Simulation::decode($run->results_json),
            'inputs' => Simulation::decode($run->inputs_json),
            'roadmap' => $submission === null ? collect() : DB::table('roadmap_items')
                ->where('submission_id', $submission->id)->orderBy('priority')->get(),
            'assessment' => $submission === null ? null : DB::table('assessments')
                ->where('submission_id', $submission->id)->where('lecturer_id', $run->lecturer_id)->first(),
        ]);
    }

    public function submit(Request $request, int $runId): RedirectResponse
    {
        $studentId = (int) $request->user()->id;
        $run = DB::table('simulation_runs')->where('id', $runId)->where('student_id', $studentId);
        abort_unless((clone $run)->exists(), 404);
        $publishing = $request->input('intent') === 'submit';
        $data = $request->validate([
            'intent' => ['required', Rule::in(['draft', 'submit'])],
            'problem' => [Rule::requiredIf($publishing), 'nullable', 'string', 'max:5000'],
            'requirements' => [Rule::requiredIf($publishing), 'nullable', 'string', 'max:5000'],
            'prototype_url' => ['nullable', 'url:http,https', 'max:1000'],
            'roadmap' => ['nullable', 'array', 'max:3'],
            'roadmap.*' => ['array:action,target_date'],
            'roadmap.*.action' => ['required_with:roadmap.*.target_date', 'nullable', 'string', 'max:800'],
            'roadmap.*.target_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        DB::transaction(function () use ($run, $runId, $data, $publishing): void {
            abort_if($run->lockForUpdate()->first(['id']) === null, 404);

            $current = DB::table('submissions')->where('simulation_run_id', $runId)->first(['id', 'status']);
            if ($current !== null && $current->status !== 'draft') {
                throw ValidationException::withMessages(['intent' => 'Solusi sudah dikirim.']);
            }

            $requirements = preg_split('/\R/u', $data['requirements'] ?? '') ?: [];
            $requirements = array_values(array_filter(array_map('trim', $requirements), static fn (string $item): bool => $item !== ''));
            $values = [
                'problem' => $data['problem'] ?? null,
                'requirements_json' => json_encode($requirements, JSON_THROW_ON_ERROR),
                'prototype_url' => $data['prototype_url'] ?? null,
                'status' => $publishing ? 'submitted' : 'draft',
                'updated_at' => now(),
            ];

            if ($current === null) {
                $submissionId = DB::table('submissions')->insertGetId([
                    ...$values, 'simulation_run_id' => $runId, 'created_at' => now(),
                ]);
            } else {
                $submissionId = $current->id;
                DB::table('submissions')->where('id', $submissionId)->update($values);
                DB::table('roadmap_items')->where('submission_id', $submissionId)->delete();
            }

            $priority = 1;
            foreach ($data['roadmap'] ?? [] as $item) {
                if (blank($item['action'] ?? null)) {
                    continue;
                }

                DB::table('roadmap_items')->insert([
                    'submission_id' => $submissionId,
                    'priority' => $priority++,
                    'action' => $item['action'],
                    'target_date' => $item['target_date'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }, attempts: 3);

        return to_route('learning.student.show', $runId)->with('learning_status', $publishing
            ? 'Solusi sudah dikirim kepada dosen.'
            : 'Draf solusi sudah tersimpan.');
    }

    private function publishedScenarios(): Builder
    {
        return DB::table('scenarios')
            ->join('datasets', 'datasets.id', '=', 'scenarios.dataset_id')
            ->join('cases', 'cases.id', '=', 'datasets.case_id')
            ->join('destinations', 'destinations.id', '=', 'cases.destination_id')
            ->where('cases.status', 'published')
            ->where('datasets.synthetic', true);
    }

    private function ownedRuns(int $studentId): Builder
    {
        return DB::table('simulation_runs')
            ->join('scenarios', 'scenarios.id', '=', 'simulation_runs.scenario_id')
            ->join('datasets', 'datasets.id', '=', 'scenarios.dataset_id')
            ->join('cases', 'cases.id', '=', 'datasets.case_id')
            ->where('simulation_runs.student_id', $studentId);
    }
}
