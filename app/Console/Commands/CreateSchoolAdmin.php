<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreateSchoolAdmin extends Command
{
    protected $signature = 'school:admin {email} {name} {--school=demo : Slug del colegio}';

    protected $description = 'Crea un administrador con contraseña oculta solicitada por consola';

    public function handle(): int
    {
        $school = School::where('slug', $this->option('school'))->first();
        if (! $school) {
            $this->error('El colegio indicado no existe.');

            return self::FAILURE;
        }
        app(TenantContext::class)->set($school);
        $data = ['email' => $this->argument('email'), 'name' => $this->argument('name'), 'password' => $this->secret('Contraseña (mínimo 10 caracteres, letras y números)'), 'password_confirmation' => $this->secret('Repite la contraseña')];
        $validator = Validator::make($data, ['email' => ['required', 'email', 'max:255', Rule::unique('users')->where('school_id', $school->id)], 'name' => ['required', 'string', 'max:100'], 'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()]]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        $user = User::create(collect($data)->except('password_confirmation')->all() + ['role' => 'admin', 'active' => true]);
        $user->syncLegacyRole();
        $this->info('Administrador creado.');

        return self::SUCCESS;
    }
}
