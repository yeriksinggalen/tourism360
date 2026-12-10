<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\DestinationNotice;
use App\Services\Operations\Audit;
use App\Services\Operations\DestinationProfile;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DestinationController extends Controller
{
    public const COMPLAINT_STATUSES = [
        'open' => 'Baru',
        'in_review' => 'Dalam peninjauan',
        'resolved' => 'Ditangani',
        'dismissed' => 'Ditutup',
    ];

    public const NOTICE_CATEGORIES = [
        'access' => 'Akses dan transportasi',
        'weather' => 'Cuaca dan kondisi alam',
        'safety' => 'Keselamatan',
        'facilities' => 'Fasilitas dan layanan',
        'conservation' => 'Konservasi',
    ];

    public const NOTICE_SEVERITIES = [
        'info' => 'Informasi',
        'caution' => 'Perhatian',
        'critical' => 'Penting',
    ];

    public function index(Request $request): View
    {
        $scope = $this->destinations((int) $request->user()->id);

        return view('operations.destinations.index', [
            'destinations' => (clone $scope)->orderBy('name')->orderBy('id')->paginate(12),
            'published' => (clone $scope)->where('status', 'published')->count(),
            'complaints' => DB::table('complaints')
                ->whereIn('destination_id', (clone $scope)->select('destinations.id'))
                ->whereIn('status', ['open', 'in_review'])->count(),
        ]);
    }

    public function edit(Request $request, Destination $destination): View
    {
        $this->destinations((int) $request->user()->id)->whereKey($destination->id)->firstOrFail();
        $tab = $request->query('tab') === 'operasional' ? 'operasional' : 'profil';

        if ($tab === 'profil') {
            return view('operations.destinations.edit', ['destination' => $destination, 'tab' => $tab]);
        }

        return view('operations.destinations.edit', [
            'destination' => $destination,
            'tab' => $tab,
            'complaints' => DB::table('complaints')->where('destination_id', $destination->id)
                ->orderByRaw("CASE WHEN status IN ('open', 'in_review') THEN 0 ELSE 1 END")
                ->orderByDesc('id')->paginate(8, pageName: 'keluhan')->withQueryString(),
            'tours' => DB::table('virtual_tours')->where('destination_id', $destination->id)
                ->orderByDesc('id')->paginate(8, pageName: 'tur')->withQueryString(),
            'risks' => DB::table('risk_assessments')->where('destination_id', $destination->id)
                ->orderByDesc('id')->paginate(8, pageName: 'risiko')->withQueryString(),
            'notices' => DestinationNotice::query()->where('destination_id', $destination->id)
                ->orderByDesc('is_published')->orderByDesc('ends_at')
                ->paginate(8, pageName: 'pengumuman')->withQueryString(),
        ]);
    }

    public function update(Request $request, Destination $destination): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $data = DestinationProfile::validated($request);

        DB::transaction(function () use ($destination, $userId, $data): void {
            $this->lockAssignment($userId, $destination->id);
            $destination->forceFill($data)->save();
            Audit::record($userId, 'destination_updated', 'destinations', $destination->id);
        }, attempts: 3);

        return to_route('operations.destinations.edit', $destination)->with('operations_status', 'Profil destinasi diperbarui.');
    }

    public function updateComplaint(Request $request, Destination $destination, int $complaint): RedirectResponse
    {
        $status = $request->validate(['complaint_status' => ['required', Rule::in(array_keys(self::COMPLAINT_STATUSES))]])['complaint_status'];
        $userId = (int) $request->user()->id;

        DB::transaction(function () use ($complaint, $destination, $status, $userId): void {
            $this->lockAssignment($userId, $destination->id);
            $scope = DB::table('complaints')->where('id', $complaint)->where('destination_id', $destination->id);
            abort_if((clone $scope)->lockForUpdate()->first(['id']) === null, 404);

            $scope->update(['status' => $status, 'updated_at' => now('UTC')]);
            Audit::record($userId, 'complaint_status_updated', 'complaints', $complaint);
        }, attempts: 3);

        return $this->operationsRedirect($destination, 'Status keluhan diperbarui.');
    }

    public function storeTour(Request $request, Destination $destination): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'panorama_url' => ['required', 'url:https', 'max:2048'],
        ]);

        DB::transaction(function () use ($data, $destination, $userId): void {
            $this->lockAssignment($userId, $destination->id);
            $tourId = (int) DB::table('virtual_tours')->insertGetId($data + [
                'destination_id' => $destination->id,
                'created_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);
            Audit::record($userId, 'virtual_tour_created', 'virtual_tours', $tourId);
        }, attempts: 3);

        return $this->operationsRedirect($destination, 'Tautan tur virtual disimpan.');
    }

    public function deleteTour(Request $request, Destination $destination, int $tour): RedirectResponse
    {
        $userId = (int) $request->user()->id;

        DB::transaction(function () use ($destination, $tour, $userId): void {
            $this->lockAssignment($userId, $destination->id);
            $count = DB::table('virtual_tours')->where('id', $tour)->where('destination_id', $destination->id)->delete();
            abort_unless($count === 1, 404);

            Audit::record($userId, 'virtual_tour_removed', 'virtual_tours', $tour);
        }, attempts: 3);

        return $this->operationsRedirect($destination, 'Tautan tur virtual dihapus.');
    }

    public function storeRisk(Request $request, Destination $destination): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $data = $request->validate([
            'dimension' => ['required', 'string', 'max:80'],
            'score' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'mitigation' => ['required', 'string', 'max:3000'],
        ]);

        DB::transaction(function () use ($data, $destination, $userId): void {
            $this->lockAssignment($userId, $destination->id);
            $riskId = (int) DB::table('risk_assessments')->insertGetId($data + [
                'destination_id' => $destination->id,
                'user_id' => $userId,
                'created_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);
            Audit::record($userId, 'risk_assessment_created', 'risk_assessments', $riskId);
        }, attempts: 3);

        return $this->operationsRedirect($destination, 'Penilaian risiko disimpan.');
    }

    public function storeNotice(Request $request, Destination $destination): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $data = $this->validatedNotice($request);
        $data['is_published'] = $request->boolean('is_published');

        DB::transaction(function () use ($data, $destination, $userId): void {
            $this->lockAssignment($userId, $destination->id);
            $notice = DestinationNotice::query()->create($this->noticeTimestamps($data, $destination) + [
                'destination_id' => $destination->id,
                'user_id' => $userId,
            ]);
            Audit::record($userId, 'destination_notice_created', 'destination_notices', $notice->id);
        }, attempts: 3);

        return $this->operationsRedirect($destination, 'Pengumuman operasional disimpan.');
    }

    public function updateNotice(Request $request, Destination $destination, int $notice): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $data = $this->validatedNotice($request);
        $data['is_published'] = $request->boolean('is_published');

        DB::transaction(function () use ($data, $destination, $notice, $userId): void {
            $this->lockAssignment($userId, $destination->id);
            $record = DestinationNotice::query()->where('destination_id', $destination->id)
                ->lockForUpdate()->findOrFail($notice);
            $record->update($this->noticeTimestamps($data, $destination));
            Audit::record($userId, 'destination_notice_updated', 'destination_notices', $notice);
        }, attempts: 3);

        return $this->operationsRedirect($destination, 'Pengumuman operasional diperbarui.');
    }

    /** @return Builder<Destination> */
    private function destinations(int $userId): Builder
    {
        return Destination::query()->whereIn('destinations.id', DB::table('stakeholders')
            ->where('user_id', $userId)->where('type', 'destination_manager')->select('destination_id'));
    }

    private function lockAssignment(int $userId, int $destinationId): void
    {
        $assignment = DB::table('stakeholders')->where('user_id', $userId)->where('destination_id', $destinationId)
            ->where('type', 'destination_manager')->lockForUpdate()->first(['id']);
        abort_if($assignment === null, 404);
    }

    private function operationsRedirect(Destination $destination, string $message): RedirectResponse
    {
        return to_route('operations.destinations.edit', ['destination' => $destination, 'tab' => 'operasional'])
            ->with('operations_status', $message);
    }

    /** @return array<string, mixed> */
    private function validatedNotice(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'title_en' => ['nullable', 'string', 'max:140'],
            'category' => ['required', Rule::in(array_keys(self::NOTICE_CATEGORIES))],
            'severity' => ['required', Rule::in(array_keys(self::NOTICE_SEVERITIES))],
            'message' => ['required', 'string', 'max:3000'],
            'message_en' => ['nullable', 'string', 'max:3000'],
            'source_label' => ['required', 'string', 'max:120'],
            'source_url' => ['nullable', 'url:https', 'max:2048'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        return $data;
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function noticeTimestamps(array $data, Destination $destination): array
    {
        $timezone = $destination->timezone ?: 'Asia/Jakarta';
        $data['starts_at'] = CarbonImmutable::parse((string) $data['starts_at'], $timezone)->utc();
        $data['ends_at'] = CarbonImmutable::parse((string) $data['ends_at'], $timezone)->utc();

        return $data;
    }
}
