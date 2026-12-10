<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\Destination;
use App\Models\User;
use App\Services\Intelligence\OperationalAnalytics;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type Metric array{label: string, value: int|float|string, hint: string, icon: string, color: string}
 * @phpstan-type ChartSeries array{label: string, values: list<int|float>, color: string}
 * @phpstan-type DashboardChart array{title: string, subtitle: string, labels: list<string>, series: list<ChartSeries>}
 * @phpstan-type BreakdownRow array{label: string, value: int|float, color: string}
 * @phpstan-type DashboardBreakdown array{title: string, rows: list<BreakdownRow>}
 * @phpstan-type DashboardPart array{metrics: list<Metric>, chart: DashboardChart, breakdown: DashboardBreakdown}
 * @phpstan-type DashboardData array{metrics: list<Metric>, chart: DashboardChart, breakdown: DashboardBreakdown, destinations: EloquentCollection<int, Destination>}
 */
class DashboardOverview
{
    private const TIMEZONE = 'Asia/Jakarta';

    public function __construct(private readonly OperationalAnalytics $analytics) {}

    /**
     * @return array{
     *     metrics: list<array{label: string, value: int|float|string, hint: string, icon: string, color: string}>,
     *     chart: array{title: string, subtitle: string, labels: list<string>, series: list<array{label: string, values: list<int|float>, color: string}>},
     *     breakdown: array{title: string, rows: list<array{label: string, value: int|float, color: string}>},
     *     destinations: EloquentCollection<int, Destination>
     * }
     */
    public function build(User $user, RoleName $role): array
    {
        [$dates, $startUtc, $endUtc] = $this->period();

        $overview = match ($role) {
            RoleName::Tourist => $this->tourist($user, $dates, $startUtc, $endUtc),
            RoleName::BusinessOwner => $this->business($user, $dates, $startUtc, $endUtc),
            RoleName::DestinationManager => $this->destinationManager($user, $dates, $startUtc, $endUtc),
            RoleName::DataAnalyst => $this->analyst($user, $dates),
            RoleName::Lecturer => $this->lecturer($user, $dates, $startUtc, $endUtc),
            RoleName::Student => $this->student($user, $dates, $startUtc, $endUtc),
            RoleName::SuperAdmin => $this->administrator($dates, $startUtc, $endUtc),
        };

        return [
            'metrics' => $overview['metrics'],
            'chart' => $overview['chart'],
            'breakdown' => $overview['breakdown'],
            'destinations' => $this->destinations($user, $role),
        ];
    }

    /**
     * @param  list<string>  $dates
     * @return DashboardPart
     */
    private function tourist(User $user, array $dates, CarbonImmutable $startUtc, CarbonImmutable $endUtc): array
    {
        $bookings = DB::table('bookings')->where('user_id', $user->id);
        $itineraries = DB::table('itineraries')->where('user_id', $user->id);
        $bookingCounts = $this->statusCounts(clone $bookings, 'status', ['pending', 'confirmed', 'completed', 'cancelled']);
        $upcomingTrips = (clone $itineraries)->whereDate('travel_date', '>=', CarbonImmutable::now(self::TIMEZONE)->toDateString())->count();
        $savedDestinations = DB::table('itinerary_items')
            ->join('itineraries', 'itineraries.id', '=', 'itinerary_items.itinerary_id')
            ->where('itineraries.user_id', $user->id)->distinct()->count('itinerary_items.destination_id');
        $series = [
            $this->series('Reservasi', $this->dailyCounts(clone $bookings, 'bookings.created_at', $startUtc, $endUtc, $dates), '#1f684f'),
            $this->series('Rencana dibuat', $this->dailyCounts(clone $itineraries, 'itineraries.created_at', $startUtc, $endUtc, $dates), '#d4a84f'),
        ];

        return [
            'metrics' => [
                $this->metric('Perjalanan mendatang', $upcomingTrips, 'Jadwal yang sudah Anda simpan', 'calendar-days', '#1f684f'),
                $this->metric('Reservasi', (clone $bookings)->count(), 'Semua status reservasi', 'ticket', '#d4a84f'),
                $this->metric('Destinasi tersimpan', $savedDestinations, 'Di dalam rencana perjalanan', 'bookmark', '#4d8d79'),
                $this->metric('Destinasi tersedia', Destination::query()->where('status', 'published')->count(), 'Panduan lengkap dan akses', 'map-pin', '#557b9d'),
            ],
            'chart' => $this->chart('Aktivitas perjalanan', 'Reservasi dan rencana perjalanan selama 90 hari terakhir', $dates, $series),
            'breakdown' => $this->breakdown('Status reservasi', [
                ['label' => 'Menunggu pembayaran', 'value' => $bookingCounts['pending'], 'color' => '#d4a84f'],
                ['label' => 'Terkonfirmasi', 'value' => $bookingCounts['confirmed'], 'color' => '#1f684f'],
                ['label' => 'Selesai', 'value' => $bookingCounts['completed'], 'color' => '#557b9d'],
                ['label' => 'Dibatalkan', 'value' => $bookingCounts['cancelled'], 'color' => '#9a6d63'],
            ]),
        ];
    }

    /**
     * @param  list<string>  $dates
     * @return DashboardPart
     */
    private function business(User $user, array $dates, CarbonImmutable $startUtc, CarbonImmutable $endUtc): array
    {
        $assignments = DB::table('stakeholders')->where('user_id', $user->id)->where('type', 'business');
        $stakeholderIds = (clone $assignments)->select('id');
        $products = DB::table('products')->whereIn('stakeholder_id', $stakeholderIds);
        $bookings = DB::table('bookings')->join('service_slots', 'service_slots.id', '=', 'bookings.service_slot_id')
            ->join('products', 'products.id', '=', 'service_slots.product_id')->whereIn('products.stakeholder_id', $stakeholderIds);
        $bookingCounts = $this->statusCounts(clone $bookings, 'bookings.status', ['pending', 'confirmed', 'completed', 'cancelled']);
        $activeProducts = (clone $products)->where('active', true)->count();
        $futureSlots = DB::table('service_slots')->join('products', 'products.id', '=', 'service_slots.product_id')
            ->whereIn('products.stakeholder_id', $stakeholderIds)->where('service_slots.start_at', '>', now('UTC'))->count();
        $successfulRevenue = DB::table('payments')->join('bookings', 'bookings.id', '=', 'payments.booking_id')
            ->join('service_slots', 'service_slots.id', '=', 'bookings.service_slot_id')->join('products', 'products.id', '=', 'service_slots.product_id')
            ->whereIn('products.stakeholder_id', $stakeholderIds)->where('payments.status', 'succeeded')->sum('payments.amount');
        $reviewAverage = DB::table('reviews')->join('bookings', 'bookings.id', '=', 'reviews.booking_id')
            ->join('service_slots', 'service_slots.id', '=', 'bookings.service_slot_id')->join('products', 'products.id', '=', 'service_slots.product_id')
            ->whereIn('products.stakeholder_id', $stakeholderIds)->avg('reviews.rating');
        $reviewQuery = DB::table('reviews')->join('bookings', 'bookings.id', '=', 'reviews.booking_id')
            ->join('service_slots', 'service_slots.id', '=', 'bookings.service_slot_id')->join('products', 'products.id', '=', 'service_slots.product_id')
            ->whereIn('products.stakeholder_id', $stakeholderIds);

        return [
            'metrics' => [
                $this->metric('Layanan aktif', $activeProducts, 'Siap dipesan pengunjung', 'building-storefront', '#1f684f'),
                $this->metric('Jadwal mendatang', $futureSlots, 'Jadwal yang masih tersedia', 'calendar-days', '#d4a84f'),
                $this->metric('Pesanan terkonfirmasi', $bookingCounts['confirmed'] + $bookingCounts['completed'], 'Termasuk layanan selesai', 'ticket', '#557b9d'),
                $this->metric('Nilai pembayaran simulasi', 'Rp'.number_format((float) $successfulRevenue, 0, ',', '.'), ($reviewAverage === null ? '-' : number_format((float) $reviewAverage, 1, ',', '.')).' / 5 · '.$reviewQuery->count().' ulasan', 'banknotes', '#4d8d79'),
            ],
            'chart' => $this->chart('Kinerja layanan', 'Pesanan dan ulasan yang masuk selama 90 hari terakhir', $dates, [
                $this->series('Pesanan', $this->dailyCounts(clone $bookings, 'bookings.created_at', $startUtc, $endUtc, $dates), '#1f684f'),
                $this->series('Ulasan', $this->dailyCounts(clone $reviewQuery, 'reviews.created_at', $startUtc, $endUtc, $dates), '#d4a84f'),
            ]),
            'breakdown' => $this->breakdown('Status pesanan', [
                ['label' => 'Menunggu pembayaran', 'value' => $bookingCounts['pending'], 'color' => '#d4a84f'],
                ['label' => 'Terkonfirmasi', 'value' => $bookingCounts['confirmed'], 'color' => '#1f684f'],
                ['label' => 'Selesai', 'value' => $bookingCounts['completed'], 'color' => '#557b9d'],
                ['label' => 'Dibatalkan', 'value' => $bookingCounts['cancelled'], 'color' => '#9a6d63'],
            ]),
        ];
    }

    /**
     * @param  list<string>  $dates
     * @return DashboardPart
     */
    private function destinationManager(User $user, array $dates, CarbonImmutable $startUtc, CarbonImmutable $endUtc): array
    {
        $destinationIds = DB::table('stakeholders')->where('user_id', $user->id)->where('type', 'destination_manager')->select('destination_id');
        $destinations = DB::table('destinations')->whereIn('id', $destinationIds);
        $complaints = DB::table('complaints')->whereIn('destination_id', $destinationIds);
        $readings = DB::table('sensor_readings')->join('sensors', 'sensors.id', '=', 'sensor_readings.sensor_id')
            ->where('sensors.type', 'occupancy_virtual')->whereIn('sensors.destination_id', $destinationIds);
        $alertCounts = DB::table('alerts')->join('sensors', 'sensors.id', '=', 'alerts.sensor_id')
            ->where('sensors.type', 'occupancy_virtual')->whereIn('sensors.destination_id', $destinationIds)->whereIn('alerts.status', ['open', 'acknowledged'])->count();

        return [
            'metrics' => [
                $this->metric('Destinasi dikelola', (clone $destinations)->count(), 'Penugasan aktif Anda', 'map-pin', '#1f684f'),
                $this->metric('Tayang di katalog', (clone $destinations)->where('status', 'published')->count(), 'Informasi dapat dilihat wisatawan', 'eye', '#557b9d'),
                $this->metric('Keluhan terbuka', (clone $complaints)->whereIn('status', ['open', 'in_review'])->count(), 'Perlu tindak lanjut tim', 'chat-bubble-left-right', '#d4a84f'),
                $this->metric('Peringatan kapasitas', $alertCounts, 'Belum selesai ditangani', 'exclamation-triangle', '#9a6d63'),
            ],
            'chart' => $this->chart('Aktivitas destinasi', 'Pembacaan kapasitas dan masukan pengunjung · 90 hari terakhir', $dates, [
                $this->series('Pembacaan sensor', $this->dailyCounts(clone $readings, 'sensor_readings.recorded_at', $startUtc, $endUtc, $dates), '#1f684f'),
                $this->series('Keluhan masuk', $this->dailyCounts(clone $complaints, 'complaints.created_at', $startUtc, $endUtc, $dates), '#d4a84f'),
            ]),
            'breakdown' => $this->breakdown('Tindak lanjut keluhan', [
                ['label' => 'Baru', 'value' => (clone $complaints)->where('status', 'open')->count(), 'color' => '#d4a84f'],
                ['label' => 'Dalam peninjauan', 'value' => (clone $complaints)->where('status', 'in_review')->count(), 'color' => '#557b9d'],
                ['label' => 'Ditangani', 'value' => (clone $complaints)->where('status', 'resolved')->count(), 'color' => '#1f684f'],
            ]),
        ];
    }

    /**
     * @param  list<string>  $dates
     * @return DashboardPart
     */
    private function analyst(User $user, array $dates): array
    {
        $report = $this->analytics->report(90, null);
        $runs = DB::table('analytics_runs')->where('user_id', $user->id)->where('metric', OperationalAnalytics::METRIC);
        $bookings = $this->weeklyReportValues($report['trend'], 'bookings', $dates);
        $tickets = $this->weeklyReportValues($report['trend'], 'tickets', $dates);
        $topDestinations = array_slice($report['destinations'], 0, 4);
        $rankRows = array_map(static fn (array $row): array => ['label' => $row['name'], 'value' => $row['bookings'], 'color' => '#1f684f'], $topDestinations);

        return [
            'metrics' => [
                $this->metric('Laporan tersimpan', $runs->count(), 'Snapshot analisis milik Anda', 'document-chart-bar', '#1f684f'),
                $this->metric('Reservasi 90 hari', array_sum($bookings), 'Semua destinasi di katalog', 'ticket', '#557b9d'),
                $this->metric('Tiket terkonfirmasi', array_sum($tickets), 'Dalam 90 hari terakhir', 'check-badge', '#4d8d79'),
                $this->metric('Nilai simulasi', 'Rp'.number_format(array_sum(array_column($report['trend'], 'amount_cents')) / 100, 0, ',', '.'), 'Pembayaran simulasi berhasil · 90 hari', 'banknotes', '#d4a84f'),
            ],
            'chart' => $this->chart('Tren pariwisata', 'Reservasi dan tiket terkonfirmasi · 90 hari terakhir', $dates, [
                $this->series('Reservasi', $bookings, '#1f684f'),
                $this->series('Tiket', $tickets, '#d4a84f'),
            ]),
            'breakdown' => $this->breakdown('Destinasi dengan aktivitas tertinggi', $rankRows ?: [
                ['label' => 'Belum ada aktivitas', 'value' => 0, 'color' => '#1f684f'],
            ]),
        ];
    }

    /**
     * @param  list<string>  $dates
     * @return DashboardPart
     */
    private function lecturer(User $user, array $dates, CarbonImmutable $startUtc, CarbonImmutable $endUtc): array
    {
        $cases = DB::table('cases')->where('lecturer_id', $user->id);
        $submissions = DB::table('submissions')->join('simulation_runs', 'simulation_runs.id', '=', 'submissions.simulation_run_id')
            ->join('scenarios', 'scenarios.id', '=', 'simulation_runs.scenario_id')->join('datasets', 'datasets.id', '=', 'scenarios.dataset_id')
            ->join('cases', 'cases.id', '=', 'datasets.case_id')->where('cases.lecturer_id', $user->id);
        $caseStatus = $this->statusCounts(clone $cases, 'status', ['draft', 'published', 'archived']);
        $studentCount = DB::table('simulation_runs')->join('scenarios', 'scenarios.id', '=', 'simulation_runs.scenario_id')
            ->join('datasets', 'datasets.id', '=', 'scenarios.dataset_id')->join('cases', 'cases.id', '=', 'datasets.case_id')
            ->where('cases.lecturer_id', $user->id)->distinct()->count('simulation_runs.student_id');
        $pending = (clone $submissions)->where('submissions.status', 'submitted')->count();
        $assessed = (clone $submissions)->where('submissions.status', 'assessed')->count();
        $assessmentQuery = DB::table('assessments')->where('lecturer_id', $user->id);
        $destinationIds = (clone $cases)->distinct()->select('destination_id');

        return [
            'metrics' => [
                $this->metric('Studi kasus', (clone $cases)->count(), 'Semua status dan pertemuan', 'academic-cap', '#1f684f'),
                $this->metric('Kasus terbit', $caseStatus['published'], 'Siap digunakan mahasiswa', 'book-open', '#557b9d'),
                $this->metric('Menunggu penilaian', $pending, 'Solusi telah dikirim mahasiswa', 'clipboard-document-check', '#d4a84f'),
                $this->metric('Rata-rata nilai', $assessmentQuery->count() > 0 ? number_format((float) $assessmentQuery->avg('score'), 1, ',', '.') : '-', $assessed.' solusi sudah dinilai', 'chart-bar', '#4d8d79'),
            ],
            'chart' => $this->chart('Aktivitas pembelajaran', 'Solusi yang masuk dan penilaian yang selesai · 90 hari terakhir', $dates, [
                $this->series('Solusi masuk', $this->dailyCounts(clone $submissions, 'submissions.created_at', $startUtc, $endUtc, $dates), '#1f684f'),
                $this->series('Penilaian selesai', $this->dailyCounts(clone $assessmentQuery, 'assessments.created_at', $startUtc, $endUtc, $dates), '#d4a84f'),
            ]),
            'breakdown' => $this->breakdown('Status studi kasus', [
                ['label' => 'Draf', 'value' => $caseStatus['draft'], 'color' => '#d4a84f'],
                ['label' => 'Terbit', 'value' => $caseStatus['published'], 'color' => '#1f684f'],
                ['label' => 'Diarsipkan', 'value' => $caseStatus['archived'], 'color' => '#557b9d'],
                ['label' => 'Mahasiswa aktif', 'value' => $studentCount, 'color' => '#4d8d79'],
            ]),
        ];
    }

    /**
     * @param  list<string>  $dates
     * @return DashboardPart
     */
    private function student(User $user, array $dates, CarbonImmutable $startUtc, CarbonImmutable $endUtc): array
    {
        $runs = DB::table('simulation_runs')->where('student_id', $user->id);
        $submissions = DB::table('submissions')->join('simulation_runs', 'simulation_runs.id', '=', 'submissions.simulation_run_id')
            ->where('simulation_runs.student_id', $user->id);
        $submissionCounts = $this->statusCounts(clone $submissions, 'submissions.status', ['draft', 'submitted', 'assessed']);
        $scores = DB::table('assessments')->join('submissions', 'submissions.id', '=', 'assessments.submission_id')
            ->join('simulation_runs', 'simulation_runs.id', '=', 'submissions.simulation_run_id')->where('simulation_runs.student_id', $user->id);
        $scoreCount = (clone $scores)->count();
        $destinationIds = DB::table('simulation_runs')->join('scenarios', 'scenarios.id', '=', 'simulation_runs.scenario_id')
            ->join('datasets', 'datasets.id', '=', 'scenarios.dataset_id')->join('cases', 'cases.id', '=', 'datasets.case_id')
            ->where('simulation_runs.student_id', $user->id)->distinct()->select('cases.destination_id');

        return [
            'metrics' => [
                $this->metric('Simulasi selesai', $runs->count(), 'Riwayat latihan tersimpan', 'beaker', '#1f684f'),
                $this->metric('Draf solusi', $submissionCounts['draft'], 'Masih dapat Anda lanjutkan', 'pencil-square', '#d4a84f'),
                $this->metric('Menunggu penilaian', $submissionCounts['submitted'], 'Sudah dikirim ke dosen', 'paper-airplane', '#557b9d'),
                $this->metric('Rata-rata nilai', $scoreCount > 0 ? number_format((float) $scores->avg('assessments.score'), 1, ',', '.') : '-', $submissionCounts['assessed'].' solusi dinilai', 'chart-bar', '#4d8d79'),
            ],
            'chart' => $this->chart('Progres belajar', 'Simulasi dan solusi yang Anda buat · 90 hari terakhir', $dates, [
                $this->series('Simulasi', $this->dailyCounts(clone $runs, 'simulation_runs.created_at', $startUtc, $endUtc, $dates), '#1f684f'),
                $this->series('Solusi dibuat', $this->dailyCounts(clone $submissions, 'submissions.created_at', $startUtc, $endUtc, $dates), '#d4a84f'),
            ]),
            'breakdown' => $this->breakdown('Status solusi', [
                ['label' => 'Draf', 'value' => $submissionCounts['draft'], 'color' => '#d4a84f'],
                ['label' => 'Terkirim', 'value' => $submissionCounts['submitted'], 'color' => '#557b9d'],
                ['label' => 'Sudah dinilai', 'value' => $submissionCounts['assessed'], 'color' => '#1f684f'],
            ]),
        ];
    }

    /**
     * @param  list<string>  $dates
     * @return DashboardPart
     */
    private function administrator(array $dates, CarbonImmutable $startUtc, CarbonImmutable $endUtc): array
    {
        $userStatus = $this->statusCounts(DB::table('users'), 'status', ['active', 'inactive', 'suspended']);
        $activity = DB::table('audit_logs');

        return [
            'metrics' => [
                $this->metric('Akun aktif', $userStatus['active'], 'Dapat masuk ke ruang kerja', 'users', '#1f684f'),
                $this->metric('Akun nonaktif', $userStatus['inactive'] + $userStatus['suspended'], 'Nonaktif atau ditangguhkan', 'user-minus', '#d4a84f'),
                $this->metric('Peran sistem', DB::table('roles')->count(), 'Pembagian hak akses', 'squares-2x2', '#557b9d'),
                $this->metric('Destinasi terbit', Destination::query()->where('status', 'published')->count(), 'Tersedia untuk wisatawan', 'map-pin', '#4d8d79'),
            ],
            'chart' => $this->chart('Aktivitas sistem', 'Aktivitas audit dan masukan pengunjung · 90 hari terakhir', $dates, [
                $this->series('Peristiwa audit', $this->dailyCounts(clone $activity, 'audit_logs.created_at', $startUtc, $endUtc, $dates), '#d4a84f'),
                $this->series('Keluhan masuk', $this->dailyCounts(DB::table('complaints'), 'complaints.created_at', $startUtc, $endUtc, $dates), '#1f684f'),
            ]),
            'breakdown' => $this->breakdown('Status akun', [
                ['label' => 'Aktif', 'value' => $userStatus['active'], 'color' => '#1f684f'],
                ['label' => 'Nonaktif', 'value' => $userStatus['inactive'], 'color' => '#d4a84f'],
                ['label' => 'Ditangguhkan', 'value' => $userStatus['suspended'], 'color' => '#9a6d63'],
            ]),
        ];
    }

    /** @return array{list<string>, CarbonImmutable, CarbonImmutable} */
    private function period(): array
    {
        $today = CarbonImmutable::now(self::TIMEZONE)->startOfDay();
        $firstDay = $today->subDays(89);
        $firstWeek = $firstDay->startOfWeek(Carbon::MONDAY);
        $lastWeek = $today->startOfWeek(Carbon::MONDAY);
        $dates = [];

        for ($week = $firstWeek; $week->lte($lastWeek); $week = $week->addWeek()) {
            $dates[] = $week->toDateString();
        }

        return [$dates, $firstDay->utc(), $today->addDay()->utc()];
    }

    /**
     * @param  literal-string  $column
     * @param  list<string>  $dates
     * @return list<int>
     */
    private function dailyCounts(Builder $query, string $column, CarbonImmutable $startUtc, CarbonImmutable $endUtc, array $dates): array
    {
        $dateExpression = $this->localDateExpression($column);
        $dailyCounts = $query->where($column, '>=', $startUtc)->where($column, '<', $endUtc)
            ->selectRaw($dateExpression.' AS dashboard_date, COUNT(*) AS dashboard_total')
            ->groupByRaw($dateExpression)->get()->mapWithKeys(static fn (object $row): array => [(string) $row->dashboard_date => (int) $row->dashboard_total]);

        return array_map(static function (string $weekStart) use ($dailyCounts): int {
            $total = 0;
            $week = new CarbonImmutable($weekStart);

            for ($day = 0; $day < 7; $day++) {
                $total += (int) $dailyCounts->get($week->addDays($day)->toDateString(), 0);
            }

            return $total;
        }, $dates);
    }

    /**
     * @param  list<array{date: string, bookings: int, tickets: int, amount_cents: int}>  $trend
     * @param  'bookings'|'tickets'  $metric
     * @param  list<string>  $weeks
     * @return list<int>
     */
    private function weeklyReportValues(array $trend, string $metric, array $weeks): array
    {
        $daily = [];

        foreach ($trend as $row) {
            $date = new CarbonImmutable($row['date']);
            $week = $date->startOfWeek(Carbon::MONDAY)->toDateString();
            $daily[$week] = ($daily[$week] ?? 0) + $row[$metric];
        }

        return array_map(static fn (string $week): int => (int) ($daily[$week] ?? 0), $weeks);
    }

    /**
     * @param  literal-string  $column
     * @param  list<string>  $statuses
     * @return array<string, int>
     */
    private function statusCounts(Builder $query, string $column, array $statuses): array
    {
        $counts = $query->select($column)->selectRaw('COUNT(*) AS total')->groupBy($column)->pluck('total', $column);

        return array_combine($statuses, array_map(static fn (string $status): int => (int) ($counts[$status] ?? 0), $statuses)) ?: [];
    }

    /**
     * @param  list<string>  $dates
     * @param  list<ChartSeries>  $series
     * @return DashboardChart
     */
    private function chart(string $title, string $subtitle, array $dates, array $series): array
    {
        $periodStart = CarbonImmutable::now(self::TIMEZONE)->startOfDay()->subDays(89);

        return [
            'title' => $title,
            'subtitle' => $subtitle,
            'labels' => array_map(static function (string $date) use ($periodStart): string {
                $label = new CarbonImmutable($date);
                $label = $label->lt($periodStart) ? $periodStart : $label;
                $label->locale(app()->getLocale());

                return $label->translatedFormat('d M');
            }, $dates),
            'series' => $series,
        ];
    }

    /**
     * @param  list<int|float>  $values
     * @return ChartSeries
     */
    private function series(string $label, array $values, string $color): array
    {
        return compact('label', 'values', 'color');
    }

    /** @return Metric */
    private function metric(string $label, int|float|string $value, string $hint, string $icon, string $color): array
    {
        return compact('label', 'value', 'hint', 'icon', 'color');
    }

    /**
     * @param  list<BreakdownRow>  $rows
     * @return DashboardBreakdown
     */
    private function breakdown(string $title, array $rows): array
    {
        return compact('title', 'rows');
    }

    /** @return EloquentCollection<int, Destination> */
    private function destinations(User $user, RoleName $role): EloquentCollection
    {
        $query = Destination::query();

        if ($role === RoleName::BusinessOwner || $role === RoleName::DestinationManager) {
            $type = $role === RoleName::BusinessOwner ? 'business' : 'destination_manager';
            $query->whereExists(function (Builder $subquery) use ($user, $type): void {
                $subquery->selectRaw('1')->from('stakeholders')
                    ->whereColumn('stakeholders.destination_id', 'destinations.id')
                    ->where('stakeholders.user_id', $user->id)->where('stakeholders.type', $type);
            })->orderByRaw("CASE WHEN status = 'published' THEN 0 ELSE 1 END");
        } elseif ($role === RoleName::Lecturer) {
            $query->whereIn('id', DB::table('cases')->where('lecturer_id', $user->id)->select('destination_id'));
        } elseif ($role === RoleName::Student) {
            $query->whereIn('id', DB::table('simulation_runs')->join('scenarios', 'scenarios.id', '=', 'simulation_runs.scenario_id')
                ->join('datasets', 'datasets.id', '=', 'scenarios.dataset_id')->join('cases', 'cases.id', '=', 'datasets.case_id')
                ->where('simulation_runs.student_id', $user->id)->select('cases.destination_id'));
        }

        $destinations = $query->where('status', 'published')->orderByRaw("CASE WHEN slug IN ('borobudur', 'ubud', 'labuan-bajo', 'raja-ampat', 'bromo', 'danau-toba') THEN 0 ELSE 1 END")
            ->orderBy('name')->limit(3)->get();

        return $destinations->isNotEmpty() ? $destinations : Destination::query()->where('status', 'published')
            ->orderByRaw("CASE WHEN slug IN ('borobudur', 'ubud', 'labuan-bajo', 'raja-ampat', 'bromo', 'danau-toba') THEN 0 ELSE 1 END")
            ->orderBy('name')->limit(3)->get();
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
