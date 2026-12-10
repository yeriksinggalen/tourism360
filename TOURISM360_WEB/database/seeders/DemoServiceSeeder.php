<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            'ubud' => ['name' => 'Tur budaya Ubud (demo)', 'timezone' => 'Asia/Makassar', 'price' => '55000.00'],
            'borobudur' => ['name' => 'Tur interpretasi Borobudur (demo)', 'timezone' => 'Asia/Jakarta', 'price' => '65000.00'],
            'labuan-bajo' => ['name' => 'Jelajah pesisir Labuan Bajo (demo)', 'timezone' => 'Asia/Makassar', 'price' => '75000.00'],
        ];

        // The fixture owns the synthetic services and is enabled by DemoAccountSeeder locally.
        $owner = User::query()->firstOrCreate(['email' => 'sandbox-business@tourism360.example'], [
            'name' => 'Operator Demo Tourism360',
            'role_id' => Role::query()->where('name', 'business_owner')->firstOrFail()->id,
            'status' => 'inactive',
            'password' => Hash::make(Str::random(64)),
        ]);

        $now = now('UTC');
        $timestamps = ['created_at' => $now, 'updated_at' => $now];

        foreach ($services as $slug => $service) {
            $destination = Destination::query()->where('slug', $slug)->firstOrFail();
            $stakeholder = [
                'user_id' => $owner->id,
                'destination_id' => $destination->id,
                'type' => 'business',
                'name' => 'Operator Demo Tourism360',
            ];
            $stakeholderId = DB::table('stakeholders')->where($stakeholder)->value('id')
                ?? DB::table('stakeholders')->insertGetId($stakeholder + $timestamps);

            $product = ['stakeholder_id' => $stakeholderId, 'destination_id' => $destination->id, 'name' => $service['name']];
            $productId = DB::table('products')->where($product)->value('id')
                ?? DB::table('products')->insertGetId($product + ['type' => 'tour', 'price' => $service['price']] + $timestamps);

            if (DB::table('service_slots')->where('product_id', $productId)->where('start_at', '>', $now)->exists()) {
                continue;
            }

            foreach ([2, 5] as $dayOffset) {
                $startAt = $now->copy()->setTimezone($service['timezone'])->addDays($dayOffset)->setTime(9, 0)->utc();
                DB::table('service_slots')->insert([
                    'product_id' => $productId,
                    'start_at' => $startAt,
                    'quota' => 12,
                ] + $timestamps);
            }
        }
    }
}
