<?php

namespace App\Http\Controllers\Intelligence;

use App\Http\Controllers\Controller;
use App\Services\Intelligence\OperationalAnalytics;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function __construct(private readonly OperationalAnalytics $analytics) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $report = $this->analytics->report($filters['days'], $filters['destination']);
        $destinations = DB::table('destinations')->orderBy('name')->get(['id', 'name']);
        $saved = $this->reports($request)
            ->leftJoin('destinations', 'destinations.id', '=', 'analytics_runs.destination_id')
            ->orderByDesc('analytics_runs.id')
            ->limit(8)
            ->get(['analytics_runs.id', 'analytics_runs.created_at', 'destinations.name as destination_name']);

        return view('intelligence.analytics.index', compact('filters', 'report', 'destinations', 'saved'));
    }

    public function store(Request $request): RedirectResponse
    {
        $filters = $this->filters($request);
        $report = $this->analytics->report($filters['days'], $filters['destination']);
        $now = now('UTC');
        $id = DB::table('analytics_runs')->insertGetId([
            'user_id' => $request->user()?->getAuthIdentifier(),
            'destination_id' => $filters['destination'],
            'metric' => OperationalAnalytics::METRIC,
            'parameters_json' => json_encode($filters + ['timezone' => OperationalAnalytics::TIMEZONE], JSON_THROW_ON_ERROR),
            'result_json' => json_encode($report, JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return to_route('analytics.show', $id)->with('status', 'Laporan berhasil disimpan.');
    }

    public function show(Request $request, int $report): View
    {
        $snapshot = $this->reports($request)
            ->leftJoin('destinations', 'destinations.id', '=', 'analytics_runs.destination_id')
            ->where('analytics_runs.id', $report)
            ->first(['analytics_runs.*', 'destinations.name as destination_name']);

        abort_if($snapshot === null, 404);
        $report = json_decode((string) $snapshot->result_json, true);
        abort_unless(is_array($report) && isset($report['totals'], $report['trend'], $report['destinations']), 404);

        return view('intelligence.analytics.show', compact('snapshot', 'report'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $report = $this->analytics->report($filters['days'], $filters['destination']);

        return response()->streamDownload(static function () use ($report): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new RuntimeException('Tidak dapat menulis laporan.');
            }

            fputcsv($output, ['tanggal_wib', 'reservasi', 'tiket_terkonfirmasi', 'nilai_simulasi_idr', 'pembacaan_virtual', 'puncak_virtual_orang'], escape: '');
            $virtual = array_column($report['virtual_trend'], null, 'date');

            foreach ($report['trend'] as $day) {
                fputcsv($output, [
                    $day['date'],
                    $day['bookings'],
                    $day['tickets'],
                    number_format($day['amount_cents'] / 100, 2, '.', ''),
                    $virtual[$day['date']]['observations'] ?? 0,
                    $virtual[$day['date']]['peak'] ?? '',
                ], escape: '');
            }

            fclose($output);
        }, 'tourism360-'.$report['start'].'-'.$report['end'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{days: int, destination: int|null} */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'days' => ['nullable', 'integer', Rule::in([7, 30, 90])],
            'destination' => ['nullable', 'integer', 'exists:destinations,id'],
        ], [
            'days.in' => 'Pilih periode 7, 30, atau 90 hari.',
            'destination.exists' => 'Destinasi yang dipilih tidak ditemukan.',
        ]);

        return [
            'days' => (int) ($data['days'] ?? 30),
            'destination' => isset($data['destination']) ? (int) $data['destination'] : null,
        ];
    }

    private function reports(Request $request): Builder
    {
        return DB::table('analytics_runs')
            ->where('analytics_runs.user_id', $request->user()?->getAuthIdentifier())
            ->where('analytics_runs.metric', OperationalAnalytics::METRIC);
    }
}
