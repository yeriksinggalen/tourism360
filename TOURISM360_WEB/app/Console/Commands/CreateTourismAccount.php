<?php

namespace App\Console\Commands;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateTourismAccount extends Command
{
    protected $signature = 'tourism:create-account';

    protected $description = 'Buat akun Tourism360 dan tetapkan perannya melalui terminal';

    public function handle(): int
    {
        $name = trim(text('Nama lengkap', required: true));
        $email = Str::lower(trim(text('Alamat email', required: true)));
        $roles = [];

        foreach (RoleName::cases() as $role) {
            $roles[$role->value] = $role->label();
        }

        $roleName = select('Peran', $roles, default: RoleName::Tourist->value);
        $password = password('Kata sandi', required: true);
        $confirmation = password('Ulangi kata sandi', required: true);

        $validation = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::min(12)],
            ],
        );

        if ($validation->fails()) {
            $this->components->error($validation->errors()->first());

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role()->associate(Role::query()->firstOrCreate(['name' => $roleName]));
        $user->save();

        $this->components->info('Akun telah dibuat.');

        return self::SUCCESS;
    }
}
