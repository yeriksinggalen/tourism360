<?php

namespace App\Services\Intelligence;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CapacityMonitor
{
    public const SENSOR_TYPE = 'occupancy_virtual';

    public const WARNING_PERCENT = 80;

    public const CRITICAL_PERCENT = 100;

    public function destinations(int $managerId): Builder
    {
        return DB::table('destinations')->whereExists(function (Builder $query) use ($managerId): void {
            $query->selectRaw('1')
                ->from('stakeholders')
                ->whereColumn('stakeholders.destination_id', 'destinations.id')
                ->where('stakeholders.user_id', $managerId)
                ->where('stakeholders.type', 'destination_manager');
        });
    }

    public function sensors(): Builder
    {
        return DB::table('sensors')->where('type', self::SENSOR_TYPE);
    }

    public function record(int $managerId, int $destinationId, int $value, ?CarbonImmutable $fixtureTime = null): void
    {
        DB::transaction(function () use ($managerId, $destinationId, $value, $fixtureTime): void {
            $destination = $this->destinations($managerId)->where('id', $destinationId)->lockForUpdate()->first();
            abort_if($destination === null, 404);

            if ($destination->status === 'archived' || (int) $destination->capacity <= 0) {
                throw ValidationException::withMessages(['value' => 'Tetapkan kapasitas untuk destinasi yang masih dikelola sebelum mencatat pembacaan.']);
            }

            $recordedAt = $fixtureTime ?? CarbonImmutable::now('UTC');
            $sensor = $this->sensors()->where('destination_id', $destinationId)->orderBy('id')->first();

            if ($sensor !== null && $sensor->status !== 'active') {
                throw ValidationException::withMessages(['value' => 'Sensor sedang tidak aktif.']);
            }

            $sensorId = $sensor->id ?? DB::table('sensors')->insertGetId([
                'destination_id' => $destinationId,
                'type' => self::SENSOR_TYPE,
                'unit' => 'orang',
                'status' => 'active',
                'created_at' => $recordedAt,
                'updated_at' => $recordedAt,
            ]);

            $readingId = DB::table('sensor_readings')->insertGetId([
                'sensor_id' => $sensorId,
                'value' => $value,
                'recorded_at' => $recordedAt,
                'created_at' => $recordedAt,
                'updated_at' => $recordedAt,
            ]);

            $percentage = $value * 100 / (int) $destination->capacity;
            $severity = match (true) {
                $percentage >= self::CRITICAL_PERCENT => 'critical',
                $percentage >= self::WARNING_PERCENT => 'warning',
                default => null,
            };

            $this->refreshAlert((int) $sensorId, $severity, $recordedAt);

            if ($fixtureTime === null) {
                $this->audit($managerId, 'virtual_reading_recorded', 'sensor_readings', $readingId);
            }
        }, 3);
    }

    public function updateAlert(int $managerId, int $destinationId, int $alertId, string $status): void
    {
        DB::transaction(function () use ($managerId, $destinationId, $alertId, $status): void {
            $destination = $this->destinations($managerId)->where('id', $destinationId)->lockForUpdate()->first();
            abort_if($destination === null, 404);

            $alert = DB::table('alerts')
                ->join('sensors', 'sensors.id', '=', 'alerts.sensor_id')
                ->where('sensors.type', self::SENSOR_TYPE)
                ->where('sensors.destination_id', $destinationId)
                ->where('alerts.id', $alertId)
                ->first(['alerts.status']);

            abort_if($alert === null, 404);

            if ($alert->status === $status) {
                return;
            }

            $allowed = $alert->status === 'open' && $status === 'acknowledged'
                || $alert->status === 'acknowledged' && $status === 'resolved';

            if (! $allowed) {
                throw ValidationException::withMessages(['status' => 'Peringatan ini telah diperbarui. Muat ulang halaman untuk melihat status terakhir.']);
            }

            DB::table('alerts')->where('id', $alertId)->update(['status' => $status, 'updated_at' => now('UTC')]);
            $this->audit($managerId, 'capacity_alert_'.$status, 'alerts', $alertId);
        }, 3);
    }

    private function refreshAlert(int $sensorId, ?string $severity, CarbonImmutable $recordedAt): void
    {
        $active = DB::table('alerts')->where('sensor_id', $sensorId)->whereIn('status', ['open', 'acknowledged']);
        $current = (clone $active)->orderByDesc('id')->first();

        if ($current !== null && $current->severity === $severity) {
            return;
        }

        $active->update(['status' => 'resolved', 'updated_at' => $recordedAt]);

        if ($severity !== null) {
            DB::table('alerts')->insert([
                'sensor_id' => $sensorId,
                'severity' => $severity,
                'status' => 'open',
                'created_at' => $recordedAt,
                'updated_at' => $recordedAt,
            ]);
        }
    }

    private function audit(int $managerId, string $action, string $entity, int $entityId): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $managerId,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'created_at' => now('UTC'),
        ]);
    }
}
