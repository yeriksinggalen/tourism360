<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = ['tourist', 'business_owner', 'destination_manager', 'data_analyst', 'lecturer', 'student', 'super_admin'];

        foreach ($roles as $name) {
            Role::query()->firstOrCreate(['name' => $name]);
        }
    }
}
