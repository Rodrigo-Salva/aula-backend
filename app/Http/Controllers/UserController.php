<?php

namespace App\Http\Controllers;

use App\Actions\User\CreateUserAction;
use App\Actions\User\LinkGuardianStudentsAction;
use App\Actions\User\UpdateUserAction;
use App\DTOs\User\CreateUserDto;
use App\DTOs\User\LinkGuardianStudentsDto;
use App\DTOs\User\UpdateUserDto;
use App\Http\Requests\User\LinkGuardianStudentsRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Routing\Controllers\HasMiddleware;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return self::authorizeResource(User::class, 'user');
    }

    public function index()
    {
        return view('users.index', ['users' => User::with(['students', 'teacher'])->orderBy('name')->get(), 'students' => Student::orderBy('last_name')->get(), 'teachers' => Teacher::where('active', true)->orderBy('name')->get()]);
    }

    public function store(StoreUserRequest $request, CreateUserAction $action)
    {
        $action->execute(CreateUserDto::fromRequest($request));

        return back()->with('success', 'Usuario creado.');
    }

    public function edit(User $user)
    {
        return view('users.edit', ['user' => $user, 'teachers' => Teacher::where('active', true)->orWhere('id', $user->teacher_id)->orderBy('name')->get()]);
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUserAction $action)
    {
        $dto = UpdateUserDto::fromRequest($request);
        $action->execute($request->user(), $user, $dto);

        return redirect()->route($request->user()->id === $user->id && $dto->role !== 'admin' ? 'dashboard' : 'users.index')->with('success', 'Cuenta actualizada.');
    }

    public function students(LinkGuardianStudentsRequest $request, User $user, LinkGuardianStudentsAction $action)
    {
        abort_unless($user->role === 'apoderado', 422, 'Solo los apoderados pueden vincular alumnos.');
        $action->execute($user, LinkGuardianStudentsDto::fromRequest($request));

        return back()->with('success', 'Alumnos vinculados actualizados.');
    }
}
