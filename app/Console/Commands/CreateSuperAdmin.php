<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateSuperAdmin extends Command
{
    use PasswordValidationRules;

    protected $signature = 'agsync:create-admin';

    protected $description = 'Create a Super Admin account';

    public function handle(): int
    {
        $data = [
            'name' => text('Name', required: true),
            'email' => Str::lower(text('Email', required: true)),
            'password' => password('Password', required: true),
        ];
        $data['password_confirmation'] = password('Confirm password', required: true);

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $this->callSilently('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);

        $user = User::create($data);
        $user->markEmailAsVerified();
        $user->assignRole(RoleName::SuperAdmin->value);

        $this->info('Super Admin created.');

        return self::SUCCESS;
    }
}
