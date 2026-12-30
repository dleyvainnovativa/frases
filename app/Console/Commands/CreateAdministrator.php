<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('app:create-admin')]
#[Description('Create the first administrator')]
class CreateAdministrator extends Command
{
    public function handle(): int
    {
        $data = [
            'name' => $this->ask('Nombre'),
            'email' => mb_strtolower(trim((string) $this->ask('Correo electrónico'))),
            'password' => $this->secret('Contraseña'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', Password::default()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        User::forceCreate([...$data, 'role' => UserRole::Administrator, 'email_verified_at' => now()]);

        $this->components->info('Administrador creado.');

        return self::SUCCESS;
    }
}
