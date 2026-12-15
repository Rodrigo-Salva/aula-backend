<?php

namespace App\Console\Commands;

use App\Models\PlatformAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreatePlatformAdmin extends Command
{
    protected $signature = 'platform:admin {email} {name}';

    protected $description = 'Crea un administrador de la plataforma central';

    public function handle(): int
    {
        $data = ['email' => $this->argument('email'), 'name' => $this->argument('name'), 'password' => $this->secret('Contraseña'), 'password_confirmation' => $this->secret('Repite la contraseña')];
        $validator = Validator::make($data, ['email' => ['required', 'email', 'unique:platform_admins,email'], 'name' => ['required', 'string', 'max:120'], 'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()->symbols()]]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        PlatformAdmin::create(collect($data)->except('password_confirmation')->all() + ['active' => true]);
        $this->info('Administrador de plataforma creado.');

        return self::SUCCESS;
    }
}
