<?php

namespace App\Http\Controllers\Learning;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Services\Learning\Simulation;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LecturerController extends Controller
{
    public function index(Request $request): View
    {
        $lecturerId = (int) $request->user()->id;
        $cases = DB::table('cases')->where('lecturer_id', $lecturerId);
        $reviews = $this->ownedReviews($lecturerId);

        return view('learning.lecturer.index', [
            'cases' => (clone $cases)->join('destinations', 'destinations.id', '=', 'cases.destination_id')
                ->orderByDesc('cases.id')->paginate(10, ['cases.*', 'destinations.name as destination_name']),
            'publishedCount' => (clone $cases)->where('cases.status', 'published')->count(),
            'draftCount' => $cases->where('cases.status', 'draft')->count(),
            'pendingReviews' => (clone $reviews)->where('submissions.status', 'submitted')->count(),
            'reviewQueue' => $reviews->where('submissions.status', 'submitted')->orderBy('submissions.updated_at')
                ->limit(6)->get(['submissions.id', 'cases.title', 'students.name as student_name']),
        ]);
    }

    public function create(): View
    {
        return view('learning.lecturer.create', [
            'destinations' => Destination::query()->where('status', 'published')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'meeting_no' => ['required', 'integer', 'between:1,99'],
            'destination_id' => ['required', 'integer', Rule::exists('destinations', 'id')->where('status', 'published')],
            ...$this->scenarioRules(),
        ]);

        $caseId = DB::transaction(function () use ($request, $data): int {
            $caseId = (int) DB::table('cases')->insertGetId([
                'lecturer_id' => $request->user()->id,
                'destination_id' => $data['destination_id'],
                'meeting_no' => $data['meeting_no'],
                'title' => $data['title'],
                'status' => 'draft',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->storeDatasetVersion($caseId, 1, $data);

            return $caseId;
        }, attempts: 3);

        return to_route('learning.lecturer.show', $caseId)->with('learning_status', 'Draf kasus dan dataset pertama sudah tersimpan.');
    }

    public function show(Request $request, int $caseId): View
    {
        $lecturerId = (int) $request->user()->id;
        $case = $this->ownedCase($lecturerId, $caseId)
            ->join('destinations', 'destinations.id', '=', 'cases.destination_id')
            ->first(['cases.*', 'destinations.name as destination_name']);
        abort_if($case === null, 404);

        return view('learning.lecturer.show', [
            'case' => $case,
            'versions' => DB::table('datasets')->join('scenarios', 'scenarios.dataset_id', '=', 'datasets.id')
                ->where('datasets.case_id', $caseId)->orderByDesc('datasets.version')->orderBy('scenarios.id')
                ->paginate(8, ['datasets.version', 'datasets.synthetic', 'datasets.payload_json', 'scenarios.name', 'scenarios.parameters_json'], 'dataset')
                ->withQueryString(),
            'reviews' => $this->ownedReviews($lecturerId)->where('cases.id', $caseId)
                ->orderByDesc('submissions.updated_at')->orderByDesc('submissions.id')
                ->paginate(12, ['submissions.id', 'submissions.status', 'students.name as student_name', 'scenarios.name as scenario_name'], 'solusi')
                ->withQueryString(),
        ]);
    }

    public function addDataset(Request $request, int $caseId): RedirectResponse
    {
        $lecturerId = (int) $request->user()->id;
        $caseQuery = $this->ownedCase($lecturerId, $caseId);
        abort_unless((clone $caseQuery)->exists(), 404);
        $data = $request->validate($this->scenarioRules());

        DB::transaction(function () use ($caseId, $caseQuery, $data): void {
            $case = $caseQuery->lockForUpdate()->first(['status']);
            abort_if($case === null, 404);
            if ($case->status === 'archived') {
                throw ValidationException::withMessages(['scenario_name' => 'Kasus yang diarsipkan tidak dapat diperbarui.']);
            }

            $version = (int) DB::table('datasets')->where('case_id', $caseId)->max('version');
            $this->storeDatasetVersion($caseId, $version + 1, $data);
        }, attempts: 3);

        return to_route('learning.lecturer.show', $caseId)->with('learning_status', 'Versi dataset dan skenario baru sudah tersimpan.');
    }

    public function publish(Request $request, int $caseId): RedirectResponse
    {
        $case = $this->ownedCase((int) $request->user()->id, $caseId);
        abort_unless((clone $case)->exists(), 404);

        $updated = $case->where('status', 'draft')->whereExists(
            DB::table('datasets')->join('scenarios', 'scenarios.dataset_id', '=', 'datasets.id')
                ->whereColumn('datasets.case_id', 'cases.id')->where('datasets.synthetic', true),
        )->update(['status' => 'published', 'published_at' => now(), 'updated_at' => now()]);

        return back()->with('learning_status', $updated
            ? 'Kasus sudah terbit dan tersedia untuk mahasiswa.'
            : 'Publikasi memerlukan kasus berstatus draf dan satu skenario sintetis.');
    }

    public function archive(Request $request, int $caseId): RedirectResponse
    {
        $case = $this->ownedCase((int) $request->user()->id, $caseId);
        abort_unless((clone $case)->exists(), 404);

        $updated = $case->where('status', 'published')->update(['status' => 'archived', 'updated_at' => now()]);

        return back()->with('learning_status', $updated
            ? 'Kasus diarsipkan. Riwayat simulasi tetap dapat dibuka.'
            : 'Pengarsipan tersedia untuk kasus yang sudah terbit.');
    }

    public function review(Request $request, int $submissionId): View
    {
        $lecturerId = (int) $request->user()->id;
        $submission = $this->ownedReviews($lecturerId)->where('submissions.id', $submissionId)
            ->first(['submissions.*', 'simulation_runs.results_json', 'cases.id as case_id', 'cases.title as case_title', 'scenarios.name as scenario_name', 'students.name as student_name']);
        abort_if($submission === null, 404);

        return view('learning.lecturer.review', [
            'submission' => $submission,
            'assessment' => DB::table('assessments')->where('submission_id', $submissionId)->where('lecturer_id', $lecturerId)->first(),
            'roadmap' => DB::table('roadmap_items')->where('submission_id', $submissionId)->orderBy('priority')->get(),
            'requirements' => Simulation::decode($submission->requirements_json),
            'results' => Simulation::decode($submission->results_json),
        ]);
    }

    public function assess(Request $request, int $submissionId): RedirectResponse
    {
        $lecturerId = (int) $request->user()->id;
        $review = $this->ownedReviews($lecturerId)->where('submissions.id', $submissionId);
        abort_unless((clone $review)->exists(), 404);
        $data = $request->validate([
            'score' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'feedback' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($lecturerId, $submissionId, $review, $data): void {
            $submission = $review->lockForUpdate()->first(['submissions.id', 'submissions.status']);
            abort_if($submission === null, 404);
            if ($submission->status !== 'submitted') {
                throw ValidationException::withMessages(['score' => 'Solusi sudah dinilai.']);
            }

            DB::table('assessments')->insert([
                'submission_id' => $submissionId,
                'lecturer_id' => $lecturerId,
                'score' => $data['score'],
                'feedback' => $data['feedback'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('submissions')->where('id', $submissionId)->update(['status' => 'assessed', 'updated_at' => now()]);
        }, attempts: 3);

        return to_route('learning.lecturer.review', $submissionId)->with('learning_status', 'Nilai dan umpan balik sudah tersedia untuk mahasiswa.');
    }

    public function export(Request $request, int $submissionId): StreamedResponse
    {
        $lecturerId = (int) $request->user()->id;
        $result = $this->ownedReviews($lecturerId)->where('submissions.id', $submissionId)
            ->join('assessments', 'assessments.submission_id', '=', 'submissions.id')
            ->where('assessments.lecturer_id', $lecturerId)
            ->first(['cases.title', 'students.name', 'scenarios.name as scenario', 'assessments.score', 'assessments.feedback']);
        abort_if($result === null, 404);

        return response()->streamDownload(static function () use ($result): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                return;
            }

            // Prefix user-entered cells to prevent spreadsheet formula evaluation.
            fputcsv($output, ['Kasus', 'Mahasiswa', 'Skenario', 'Nilai', 'Umpan balik'], escape: '');
            fputcsv($output, ["'".$result->title, "'".$result->name, "'".$result->scenario, $result->score, "'".$result->feedback], escape: '');
            fclose($output);
        }, "penilaian-{$submissionId}.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function ownedCase(int $lecturerId, int $caseId): Builder
    {
        return DB::table('cases')->where('cases.id', $caseId)->where('cases.lecturer_id', $lecturerId);
    }

    private function ownedReviews(int $lecturerId): Builder
    {
        return DB::table('submissions')
            ->join('simulation_runs', 'simulation_runs.id', '=', 'submissions.simulation_run_id')
            ->join('users as students', 'students.id', '=', 'simulation_runs.student_id')
            ->join('scenarios', 'scenarios.id', '=', 'simulation_runs.scenario_id')
            ->join('datasets', 'datasets.id', '=', 'scenarios.dataset_id')
            ->join('cases', 'cases.id', '=', 'datasets.case_id')
            ->where('cases.lecturer_id', $lecturerId)
            ->whereIn('submissions.status', ['submitted', 'assessed']);
    }

    /** @return array<string, list<string>> */
    private function scenarioRules(): array
    {
        return [
            'scenario_name' => ['required', 'string', 'max:160'],
            ...Simulation::datasetRules(),
            ...Simulation::parameterRules(),
        ];
    }

    /** @param array<string, mixed> $data */
    private function storeDatasetVersion(int $caseId, int $version, array $data): void
    {
        $dataset = array_map('intval', array_intersect_key($data, Simulation::DATASET_DEFAULTS));
        $parameters = array_map('intval', array_intersect_key($data, Simulation::PARAMETERS_DEFAULTS));
        $datasetId = DB::table('datasets')->insertGetId([
            'case_id' => $caseId,
            'version' => $version,
            'synthetic' => true,
            'payload_json' => json_encode($dataset, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('scenarios')->insert([
            'dataset_id' => $datasetId,
            'name' => $data['scenario_name'],
            'parameters_json' => json_encode($parameters, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
