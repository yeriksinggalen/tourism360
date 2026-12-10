<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\User;
use App\Services\Intelligence\CapacityMonitor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SmartDataSeeder extends Seeder
{
    public function run(CapacityMonitor $monitor): void
    {
        if (! app()->isLocal()) {
            return;
        }

        $manager = User::query()->where('email', 'sandbox-destination-manager@tourism360.example')->first();

        if ($manager === null || ! $manager->hasRole('destination_manager')) {
            return;
        }

        $percentages = [
            'ubud' => [42, 56, 68, 85, 78, 72],
            'borobudur' => [48, 58, 73, 98, 106, 92],
            'labuan-bajo' => [44, 61, 77, 79, 94, 105],
        ];
        $now = CarbonImmutable::now('UTC')->minute(0)->second(0)->subHour();

        DB::transaction(function () use ($monitor, $manager, $percentages, $now): void {
            foreach (Destination::query()->whereIn('slug', array_keys($percentages))->get() as $destination) {
                $assignment = [
                    'user_id' => $manager->id,
                    'destination_id' => $destination->id,
                    'type' => 'destination_manager',
                ];

                if (! DB::table('stakeholders')->where($assignment)->exists()) {
                    DB::table('stakeholders')->insert($assignment + [
                        'name' => 'Pengelola Destinasi Demo',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                if ($destination->status === 'archived' || $destination->capacity <= 0
                    || $monitor->sensors()->where('destination_id', $destination->id)->exists()) {
                    continue;
                }

                foreach ($percentages[$destination->slug] as $day => $percentage) {
                    $monitor->record(
                        $manager->id,
                        $destination->id,
                        (int) round($destination->capacity * $percentage / 100),
                        $now->subDays(5 - $day),
                    );
                }
            }
        });
    }
}
