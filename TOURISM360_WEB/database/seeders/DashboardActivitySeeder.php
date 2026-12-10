<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Intelligence\OperationalAnalytics;
use App\Services\Learning\Simulation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardActivitySeeder extends Seeder
{
    public function run(Simulation $simulation, OperationalAnalytics $analytics): void
    {
        if (! app()->isLocal()) {
            return;
        }

        $tourist = $this->demoUser('sandbox-tourist@tourism360.example', 'tourist');
        $business = $this->demoUser('sandbox-business@tourism360.example', 'business_owner');
        $manager = $this->demoUser('sandbox-destination-manager@tourism360.example', 'destination_manager');
        $analyst = $this->demoUser('sandbox-data-analyst@tourism360.example', 'data_analyst');
        $lecturer = $this->demoUser('sandbox-lecturer@tourism360.example', 'lecturer');
        $student = $this->demoUser('sandbox-student@tourism360.example', 'student');
        $administrator = $this->demoUser('sandbox-super-admin@tourism360.example', 'super_admin');

        if ($tourist === null || $business === null || $manager === null || $analyst === null
            || $lecturer === null || $student === null || $administrator === null) {
            return;
        }

        $destinations = DB::table('destinations')->where('status', 'published')->get(['id', 'slug', 'capacity', 'timezone'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'slug' => (string) $row->slug,
                'capacity' => (int) $row->capacity,
                'timezone' => $row->timezone === null ? null : (string) $row->timezone,
            ]);
        $products = DB::table('products')
            ->join('stakeholders', 'stakeholders.id', '=', 'products.stakeholder_id')
            ->join('destinations', 'destinations.id', '=', 'products.destination_id')
            ->where('stakeholders.user_id', $business->id)
            ->where('stakeholders.type', 'business')
            ->orderBy('products.id')
            ->get(['products.id', 'products.price', 'products.destination_id', 'destinations.timezone'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'price' => (float) $row->price,
                'destination_id' => (int) $row->destination_id,
                'timezone' => $row->timezone === null ? 'Asia/Jakarta' : (string) $row->timezone,
            ]);

        if ($destinations->isEmpty() || $products->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($tourist, $manager, $analyst, $lecturer, $student, $administrator, $destinations, $products, $simulation, $analytics): void {
            $this->seedTouristActivity($tourist, $destinations, $products);
            $this->seedCapacityActivity($manager, $tourist);
            $this->seedLearningActivity($lecturer, $student, $simulation);
            $this->seedAdminActivity($administrator);
            $this->seedAnalystReport($analyst, $analytics);
        });
    }

    private function demoUser(string $email, string $role): ?User
    {
        $user = User::query()->with('role')->where('email', $email)->where('is_demo', true)->first();

        return $user !== null && $user->hasRole($role) ? $user : null;
    }

    /**
     * @param  Collection<int, array{id: int, slug: string, capacity: int, timezone: string|null}>  $destinations
     * @param  Collection<int, array{id: int, price: float, destination_id: int, timezone: string}>  $products
     */
    private function seedTouristActivity(User $tourist, Collection $destinations, Collection $products): void
    {
        $today = CarbonImmutable::now('UTC')->startOfDay();
        $destinationIds = $destinations->pluck('id')->all();

        for ($index = 0; $index < 18; $index++) {
            $eventAt = $today->subDays(89 - (5 * $index))->addHours(8 + ($index % 3));
            $title = 'Rencana demo 90 hari · Perjalanan '.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            $itineraryId = DB::table('itineraries')->where('user_id', $tourist->id)->where('title', $title)->value('id');

            if ($itineraryId === null) {
                $itineraryId = DB::table('itineraries')->insertGetId([
                    'user_id' => $tourist->id,
                    'title' => $title,
                    'travel_date' => $eventAt->setTimezone('Asia/Jakarta')->addDays(12)->toDateString(),
                    'created_at' => $eventAt,
                    'updated_at' => $eventAt,
                ]);
            }

            foreach ([0, 1, 2] as $offset) {
                $destinationId = $destinationIds[($index + $offset) % count($destinationIds)];
                $exists = DB::table('itinerary_items')->where('itinerary_id', $itineraryId)->where('sequence', $offset + 1)->exists();

                if (! $exists) {
                    DB::table('itinerary_items')->insert([
                        'itinerary_id' => $itineraryId,
                        'destination_id' => $destinationId,
                        'sequence' => $offset + 1,
                        'planned_at' => $eventAt->addHours($offset * 2),
                        'created_at' => $eventAt,
                        'updated_at' => $eventAt,
                    ]);
                }
            }
        }

        for ($index = 0; $index < 45; $index++) {
            $daysAgo = 89 - (2 * $index);
            $createdAt = $today->subDays($daysAgo)->addHours(8 + ($index % 9));
            $product = $products[$index % $products->count()];
            $timezone = $product['timezone'];
            $startAt = $createdAt->setTimezone($timezone)->addDays(2)->setTime(9, 0)->utc();
            $slotId = DB::table('service_slots')->where('product_id', $product['id'])->where('start_at', $startAt)->value('id');

            if ($slotId === null) {
                $slotId = DB::table('service_slots')->insertGetId([
                    'product_id' => $product['id'],
                    'start_at' => $startAt,
                    'quota' => 24,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }

            $requestKey = $this->uuid('dashboard-demo-booking-'.$index);
            $booking = DB::table('bookings')->where('user_id', $tourist->id)->where('request_key', $requestKey)->first(['id']);

            if ($booking !== null) {
                continue;
            }

            $quantity = 1 + ($index % 4);
            $total = $product['price'] * $quantity;
            $status = match ($index % 10) {
                0 => 'pending',
                1 => 'cancelled',
                2, 3, 4, 5 => 'confirmed',
                default => 'completed',
            };
            $bookingId = DB::table('bookings')->insertGetId([
                'user_id' => $tourist->id,
                'service_slot_id' => $slotId,
                'request_key' => $requestKey,
                'quantity' => $quantity,
                'total' => number_format($total, 2, '.', ''),
                'status' => $status,
                'created_at' => $createdAt,
                'updated_at' => $createdAt->addHours(1),
            ]);

            if (! in_array($status, ['confirmed', 'completed'], true)) {
                continue;
            }

            $paidAt = $createdAt->addHours(1);
            DB::table('payments')->insert([
                'booking_id' => $bookingId,
                'amount' => number_format($total, 2, '.', ''),
                'status' => 'succeeded',
                'simulated_at' => $paidAt,
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);

            for ($ticket = 0; $ticket < $quantity; $ticket++) {
                $checkedIn = $status === 'completed';
                DB::table('tickets')->insert([
                    'booking_id' => $bookingId,
                    'token_hash' => hash('sha256', 'dashboard-demo-ticket-'.$index.'-'.$ticket),
                    'token_ciphertext' => null,
                    'status' => $checkedIn ? 'checked_in' : 'issued',
                    'checked_in_at' => $checkedIn ? $startAt->addHours(2) : null,
                    'created_at' => $paidAt,
                    'updated_at' => $paidAt,
                ]);
            }

            if ($status === 'completed' && $index % 3 === 0) {
                DB::table('reviews')->insert([
                    'booking_id' => $bookingId,
                    'rating' => 4 + ($index % 2),
                    'comment' => 'Ulasan demo: informasi layanan dan jadwal membantu perjalanan.',
                    'created_at' => $startAt->addDay(),
                    'updated_at' => $startAt->addDay(),
                ]);
            }
        }
    }

    private function seedCapacityActivity(User $manager, User $tourist): void
    {
        $assigned = DB::table('stakeholders')->join('destinations', 'destinations.id', '=', 'stakeholders.destination_id')
            ->where('stakeholders.user_id', $manager->id)->where('stakeholders.type', 'destination_manager')
            ->where('destinations.status', 'published')->get(['destinations.id', 'destinations.capacity']);
        $today = CarbonImmutable::now('UTC')->startOfDay();

        foreach ($assigned as $destination) {
            $sensorId = DB::table('sensors')->where('destination_id', $destination->id)->where('type', 'occupancy_virtual')->value('id');

            if ($sensorId === null) {
                $sensorId = DB::table('sensors')->insertGetId([
                    'destination_id' => $destination->id,
                    'type' => 'occupancy_virtual',
                    'unit' => 'orang',
                    'status' => 'active',
                    'created_at' => $today,
                    'updated_at' => $today,
                ]);
            }

            for ($week = 0; $week < 13; $week++) {
                foreach ([0, 3] as $readingOffset) {
                    $daysAgo = 89 - (7 * $week) - $readingOffset;
                    if ($daysAgo < 0) {
                        continue;
                    }

                    $recordedAt = $today->subDays($daysAgo)->addHours(3 + ($readingOffset * 2));
                    $exists = DB::table('sensor_readings')->where('sensor_id', $sensorId)->where('recorded_at', $recordedAt)->exists();

                    if (! $exists) {
                        $percent = 46 + (($week * 9 + $readingOffset * 5 + (int) $destination->id) % 58);
                        DB::table('sensor_readings')->insert([
                            'sensor_id' => $sensorId,
                            'value' => (int) round((int) $destination->capacity * $percent / 100),
                            'recorded_at' => $recordedAt,
                            'created_at' => $recordedAt,
                            'updated_at' => $recordedAt,
                        ]);
                    }
                }
            }
        }

        $destinationIds = $assigned->pluck('id')->all();
        $complaintText = [
            'Mohon perjelas informasi titik turun kendaraan umum menuju pintu masuk.',
            'Papan arah di jalur pejalan kaki perlu diperbarui.',
            'Mohon tampilkan jam layanan fasilitas pada informasi kunjungan.',
            'Area antrean perlu peneduh pada jam ramai.',
        ];

        for ($week = 0; $week < 13; $week++) {
            $daysAgo = 88 - (7 * $week);
            $createdAt = $today->subDays($daysAgo)->addHours(5 + ($week % 8));
            $description = '[DashboardDemo90] '.$complaintText[$week % count($complaintText)].' #'.str_pad((string) $week, 2, '0', STR_PAD_LEFT);

            if (DB::table('complaints')->where('description', $description)->exists() || $destinationIds === []) {
                continue;
            }

            DB::table('complaints')->insert([
                'user_id' => $tourist->id,
                'destination_id' => $destinationIds[$week % count($destinationIds)],
                'description' => $description,
                'status' => match ($week % 4) {
                    0 => 'open',
                    1 => 'in_review',
                    2 => 'resolved',
                    default => 'dismissed',
                },
                'created_at' => $createdAt,
                'updated_at' => $createdAt->addDay(),
            ]);
        }
    }

    private function seedLearningActivity(User $lecturer, User $student, Simulation $simulation): void
    {
        $scenarios = DB::table('scenarios')->join('datasets', 'datasets.id', '=', 'scenarios.dataset_id')
            ->join('cases', 'cases.id', '=', 'datasets.case_id')->where('cases.lecturer_id', $lecturer->id)
            ->where('cases.status', 'published')->orderBy('scenarios.id')->get([
                'scenarios.id', 'datasets.payload_json', 'datasets.version', 'scenarios.parameters_json', 'cases.id as case_id',
            ]);

        if ($scenarios->isEmpty()) {
            return;
        }

        $today = CarbonImmutable::now('UTC')->startOfDay();
        for ($index = 0; $index < 30; $index++) {
            $seedKey = 'dashboard-activity-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT);
            $exists = DB::table('simulation_runs')->where('student_id', $student->id)->where('inputs_json->dashboard_demo_key', $seedKey)->first(['id']);

            if ($exists !== null) {
                continue;
            }

            $scenario = $scenarios[$index % $scenarios->count()];
            $baseline = Simulation::DATASET_DEFAULTS;
            $parameters = Simulation::PARAMETERS_DEFAULTS;
            $parameters['demand_change_pct'] = min(70, 10 + (($index * 7) % 60));
            $parameters['capacity_change_pct'] = ($index % 3) * 10;
            $results = $simulation->calculate($baseline, $parameters);
            $createdAt = $today->subDays(89 - (3 * $index))->addHours(9 + ($index % 8));
            $runId = DB::table('simulation_runs')->insertGetId([
                'scenario_id' => $scenario->id,
                'student_id' => $student->id,
                'inputs_json' => json_encode($parameters + [
                    'baseline' => $baseline,
                    'dataset_version' => $scenario->version,
                    'dashboard_demo_key' => $seedKey,
                ], JSON_THROW_ON_ERROR),
                'results_json' => json_encode($results, JSON_THROW_ON_ERROR),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $status = match ($index % 6) {
                0 => 'draft',
                1, 2 => 'submitted',
                default => 'assessed',
            };
            $submissionId = DB::table('submissions')->insertGetId([
                'simulation_run_id' => $runId,
                'problem' => 'Data kunjungan terkonsentrasi pada waktu tertentu. Susun strategi yang membagi arus tanpa menurunkan kualitas pengalaman.',
                'requirements_json' => json_encode(['Jaga batas daya dukung', 'Ukur perubahan antrean', 'Sertakan dampak bagi warga'], JSON_THROW_ON_ERROR),
                'prototype_url' => null,
                'status' => $status,
                'created_at' => $createdAt->addHours(2),
                'updated_at' => $createdAt->addHours(2),
            ]);
            DB::table('roadmap_items')->insert([
                'submission_id' => $submissionId,
                'priority' => 1,
                'action' => 'Bandingkan hasil simulasi dengan kapasitas destinasi dan dokumentasikan indikator keberhasilan.',
                'target_date' => $createdAt->addDays(14)->toDateString(),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            if ($status === 'assessed') {
                DB::table('assessments')->insert([
                    'submission_id' => $submissionId,
                    'lecturer_id' => $lecturer->id,
                    'score' => 72 + (($index * 3) % 27),
                    'feedback' => 'Analisis sudah menghubungkan kapasitas dan pengalaman wisatawan. Perjelas asumsi data dan metrik untuk mengukur dampaknya.',
                    'created_at' => $createdAt->addDays(2),
                    'updated_at' => $createdAt->addDays(2),
                ]);
            }
        }
    }

    private function seedAdminActivity(User $administrator): void
    {
        $today = CarbonImmutable::now('UTC')->startOfDay();
        for ($week = 0; $week < 13; $week++) {
            $eventId = $week + 1;
            $createdAt = $today->subDays(88 - (7 * $week))->addHours(2 + ($week % 12));
            $exists = DB::table('audit_logs')->where('user_id', $administrator->id)
                ->where('action', 'demo_performance_sample')->where('entity', 'dashboard_sample')->where('entity_id', $eventId)->exists();

            if (! $exists) {
                DB::table('audit_logs')->insert([
                    'user_id' => $administrator->id,
                    'action' => 'demo_performance_sample',
                    'entity' => 'dashboard_sample',
                    'entity_id' => $eventId,
                    'created_at' => $createdAt,
                ]);
            }
        }
    }

    private function seedAnalystReport(User $analyst, OperationalAnalytics $analytics): void
    {
        $alreadySeeded = DB::table('analytics_runs')->where('user_id', $analyst->id)
            ->where('metric', OperationalAnalytics::METRIC)
            ->where('parameters_json->seed', 'dashboard-90-day')->exists();

        if ($alreadySeeded) {
            return;
        }

        $now = CarbonImmutable::now('UTC');
        DB::table('analytics_runs')->insert([
            'user_id' => $analyst->id,
            'destination_id' => null,
            'metric' => OperationalAnalytics::METRIC,
            'parameters_json' => json_encode(['days' => 90, 'destination' => null, 'timezone' => OperationalAnalytics::TIMEZONE, 'seed' => 'dashboard-90-day'], JSON_THROW_ON_ERROR),
            'result_json' => json_encode($analytics->report(90, null), JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function uuid(string $seed): string
    {
        $hex = substr(hash('sha256', $seed), 0, 32);
        $hex[12] = '5';
        $hex[16] = 'a';

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20, 12);
    }
}
