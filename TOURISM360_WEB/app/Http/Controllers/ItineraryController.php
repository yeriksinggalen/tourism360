<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use stdClass;

class ItineraryController extends Controller
{
    public function index(Request $request): View
    {
        $slug = $request->query('destination');
        $destination = is_string($slug)
            ? Destination::query()->where('status', 'published')->where('slug', $slug)->first()
            : null;

        $itineraries = $this->owned($request)->select('itineraries.*')
            ->selectSub(DB::table('itinerary_items')->selectRaw('count(*)')
                ->whereColumn('itinerary_id', 'itineraries.id'), 'stop_count')
            ->orderByDesc('travel_date')->orderByDesc('id')->paginate(12)->withQueryString();

        return view('itineraries.index', compact('destination', 'itineraries'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'travel_date' => ['required', 'date_format:Y-m-d'],
            'destination_id' => ['nullable', 'integer', Rule::exists('destinations', 'id')->where('status', 'published')],
        ]);

        $id = DB::transaction(function () use ($data, $request): int {
            $now = now();
            $id = (int) DB::table('itineraries')->insertGetId([
                'user_id' => $request->user()->id,
                'title' => $data['title'],
                'travel_date' => $data['travel_date'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if (isset($data['destination_id'])) {
                DB::table('itinerary_items')->insert([
                    'itinerary_id' => $id,
                    'destination_id' => $data['destination_id'],
                    'sequence' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return $id;
        });

        return to_route('itineraries.show', $id)->with('workspace_status', 'Rencana perjalanan dibuat.');
    }

    public function show(Request $request, int $itinerary): View
    {
        $trip = $this->findOwned($request, $itinerary);
        $items = DB::table('itinerary_items')->join('destinations', 'destinations.id', '=', 'itinerary_items.destination_id')
            ->where('itinerary_id', $trip->id)->orderBy('sequence')
            ->get([
                'itinerary_items.*', 'destinations.name', 'destinations.name_en', 'destinations.slug',
                'destinations.province', 'destinations.province_en', 'destinations.timezone', 'destinations.status',
            ]);

        $published = Destination::query()->where('status', 'published')
            ->orderByRaw(app()->isLocale('en') ? 'COALESCE(name_en, name)' : 'name')->get(['id', 'name', 'name_en']);
        $requested = $request->query('destination');
        $selected = is_string($requested)
            ? Destination::query()->where('status', 'published')->where('slug', $requested)->value('id')
            : null;

        return view('itineraries.show', compact('trip', 'items', 'published', 'selected'));
    }

    public function addStop(Request $request, int $itinerary): RedirectResponse
    {
        $this->findOwned($request, $itinerary);

        $data = $request->validate([
            'destination_id' => ['required', 'integer', Rule::exists('destinations', 'id')->where('status', 'published')],
            'visit_time' => ['nullable', 'date_format:H:i'],
        ]);

        $destination = Destination::query()->where('status', 'published')->findOrFail((int) $data['destination_id']);

        DB::transaction(function () use ($request, $itinerary, $data, $destination): void {
            $trip = $this->owned($request)->where('id', $itinerary)->lockForUpdate()->first();
            abort_if($trip === null, 404);

            $items = DB::table('itinerary_items')->where('itinerary_id', $itinerary);
            $sequence = (int) $items->max('sequence') + 1;
            $planned = isset($data['visit_time'])
                ? CarbonImmutable::parse($trip->travel_date.' '.$data['visit_time'], $destination->timezone ?: 'Asia/Jakarta')->utc()
                : null;

            $now = now();
            DB::table('itinerary_items')->insert([
                'itinerary_id' => $itinerary,
                'destination_id' => $data['destination_id'],
                'sequence' => $sequence,
                'planned_at' => $planned,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, attempts: 3);

        return to_route('itineraries.show', $itinerary)->with('workspace_status', 'Destinasi ditambahkan ke rencana.');
    }

    public function removeStop(Request $request, int $itinerary, int $stop): RedirectResponse
    {
        $this->findOwned($request, $itinerary);
        $removed = DB::table('itinerary_items')->where('itinerary_id', $itinerary)->where('id', $stop)->delete();
        abort_if($removed === 0, 404);

        return to_route('itineraries.show', $itinerary)->with('workspace_status', 'Destinasi dikeluarkan dari rencana.');
    }

    private function findOwned(Request $request, int $itinerary): stdClass
    {
        $trip = $this->owned($request)->where('id', $itinerary)->first();
        abort_if($trip === null, 404);

        return $trip;
    }

    private function owned(Request $request): Builder
    {
        return DB::table('itineraries')->where('user_id', $request->user()->id);
    }
}
