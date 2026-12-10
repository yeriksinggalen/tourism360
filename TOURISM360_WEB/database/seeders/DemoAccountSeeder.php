<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoAccountSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        DB::transaction(function (): void {
            foreach (RoleName::cases() as $role) {
                $isBusiness = $role === RoleName::BusinessOwner;
                $username = $isBusiness ? 'business' : str_replace('_', '-', $role->value);
                $email = "sandbox-{$username}@tourism360.example";
                $name = $isBusiness ? 'Operator Demo Tourism360' : $role->label().' Demo';
                $record = Role::query()->where('name', $role->value)->firstOrFail();
                $user = User::query()->firstOrNew(['email' => $email]);

                // Activate the existing synthetic operator so it keeps its services and slots.
                $isInactiveOperator = $isBusiness && $user->name === $name
                    && $user->role_id === $record->id && $user->status === 'inactive';

                if ($user->exists && ! $isInactiveOperator) {
                    continue;
                }

                $user->name = $name;
                $user->password = '1234567890';
                $user->status = 'active';
                $user->is_demo = true;
                $user->role()->associate($record);
                $user->save();
            }
        });
    }
}
