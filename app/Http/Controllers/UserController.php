<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index()
    {
        return view('users.index', ['users' => User::with(['students', 'teacher'])->orderBy('name')->get(), 'students' => Student::orderBy('last_name')->get(), 'teachers' => Teacher::where('active', true)->orderBy('name')->get()]);
    }

    public function store(StoreUserRequest $request)
    {
        $this->users->create($request->validated());

        return back()->with('success', 'Usuario creado.');
    }

    public function edit(User $user)
    {
        return view('users.edit', ['user' => $user, 'teachers' => Teacher::where('active', true)->orWhere('id', $user->teacher_id)->orderBy('name')->get()]);
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $data = $request->validated();
        $this->users->update($request->user(), $user, $data);

        return redirect()->route($request->user()->id === $user->id && $data['role'] !== 'admin' ? 'dashboard' : 'users.index')->with('success', 'Cuenta actualizada.');
    }

    public function students(Request $request, User $user)
    {
        abort_unless($user->role === 'apoderado', 422, 'Solo los apoderados pueden vincular alumnos.');
        $data = $request->validate(['student_ids' => ['nullable', 'array'], 'student_ids.*' => ['integer', 'distinct', 'exists:students,id']]);
        $this->users->linkStudents($user, $data['student_ids'] ?? []);

        return back()->with('success', 'Alumnos vinculados actualizados.');
    }
}
