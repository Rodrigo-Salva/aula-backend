<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateSchoolAdmin extends Command
{
    protected $signature = 'school:admin {email} {name}';

    protected $description = 'Crea un administrador con contraseña oculta solicitada por consola';

    public function handle(): int
    {
        $data = ['email' => $this->argument('email'), 'name' => $this->argument('name'), 'password' => $this->secret('Contraseña (mínimo 10 caracteres, letras y números)'), 'password_confirmation' => $this->secret('Repite la contraseña')];
        $validator = Validator::make($data, ['email' => ['required', 'email', 'max:255', 'unique:users'], 'name' => ['required', 'string', 'max:100'], 'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()]]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        User::create(collect($data)->except('password_confirmation')->all() + ['role' => 'admin', 'active' => true]);
        $this->info('Administrador creado.');

        return self::SUCCESS;
    }
}
