<?php

namespace App\Http\Controllers\Intelligence;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Services\Intelligence\CapacityMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CapacityController extends Controller
{
    public function __construct(private readonly CapacityMonitor $monitor) {}

    public function index(Request $request): View
    {
        $destinations = $this->monitor->destinations((int) $request->user()?->getAuthIdentifier())
            ->orderBy('name')
            ->paginate(12);

        $latestReading = DB::table('sensor_readings')
            ->whereColumn('sensor_readings.sensor_id', 'sensors.id')
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->limit(1);

        $sensors = $this->monitor->sensors()
            ->whereIn('destination_id', $destinations->getCollection()->pluck('id'))
            ->select(['destination_id', 'status'])
            ->selectSub((clone $latestReading)->select('value'), 'latest_value')
            ->selectSub($latestReading->select('recorded_at'), 'latest_recorded_at')
            ->orderByDesc('id')
            ->get()
            ->keyBy('destination_id');

        return view('intelligence.capacity.index', compact('destinations', 'sensors'));
    }

    public function show(Request $request, Destination $destination): View
    {
        abort_unless($this->monitor->destinations((int) $request->user()?->getAuthIdentifier())
            ->where('id', $destination->getKey())->exists(), 404);

        $sensor = $this->monitor->sensors()->where('destination_id', $destination->getKey())->orderBy('id')->first();
        $readings = $sensor === null ? collect() : DB::table('sensor_readings')
            ->where('sensor_id', $sensor->id)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->limit(12)->get();
        $alerts = $sensor === null ? collect() : DB::table('alerts')
            ->where('sensor_id', $sensor->id)
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'acknowledged' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->limit(15)->get();
        $canRecord = $destination->capacity > 0
            && $destination->status !== 'archived'
            && ($sensor === null || $sensor->status === 'active');

        return view('intelligence.capacity.show', compact('destination', 'readings', 'alerts', 'canRecord'));
    }

    public function store(Request $request, Destination $destination): RedirectResponse
    {
        $data = $request->validate(['value' => ['required', 'integer', 'min:0', 'max:10000000']], [
            'value.required' => 'Masukkan jumlah pengunjung.',
            'value.integer' => 'Jumlah pengunjung harus berupa bilangan bulat.',
            'value.min' => 'Jumlah pengunjung tidak boleh negatif.',
            'value.max' => 'Jumlah pengunjung maksimal 10 juta.',
        ]);

        $this->monitor->record((int) $request->user()?->getAuthIdentifier(), (int) $destination->getKey(), (int) $data['value']);

        return to_route('capacity.show', $destination)->with('status', 'Pembacaan simulasi tersimpan.');
    }

    public function updateAlert(Request $request, Destination $destination, int $alert): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['acknowledged', 'resolved'])]]);
        $this->monitor->updateAlert((int) $request->user()?->getAuthIdentifier(), (int) $destination->getKey(), $alert, $data['status']);

        return to_route('capacity.show', $destination)->with('status', 'Status peringatan diperbarui.');
    }
}
