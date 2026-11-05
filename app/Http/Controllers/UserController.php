<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::with(['students', 'teacher'])->orderBy('name')->get(), 'students' => Student::orderBy('last_name')->get(), 'teachers' => Teacher::where('active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + ['password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()], 'student_ids' => ['required_if:role,apoderado', 'nullable', 'array'], 'student_ids.*' => ['integer', 'distinct', 'exists:students,id']]);
        $data['teacher_id'] = $data['role'] === 'docente' ? $data['teacher_id'] : null;
        DB::transaction(function () use ($data) {
            $user = User::create(collect($data)->except('student_ids')->all());
            if ($user->role === 'apoderado') {
                $user->students()->sync($data['student_ids'] ?? []);
                Audit::record('students_linked', $user, [], ['student_ids' => $data['student_ids'] ?? []]);
            }
        });

        return back()->with('success', 'Usuario creado.');
    }

    public function edit(User $user)
    {
        return view('users.edit', ['user' => $user, 'teachers' => Teacher::where('active', true)->orWhere('id', $user->teacher_id)->orderBy('name')->get()]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate($this->rules($user) + ['active' => ['required', 'boolean']]);
        $data['teacher_id'] = $data['role'] === 'docente' ? $data['teacher_id'] : null;
        DB::transaction(function () use ($request, $user, $data) {
            // Lock in a consistent order so concurrent changes cannot remove every administrator.
            $users = User::orderBy('id')->lockForUpdate()->get();
            $target = $users->firstWhere('id', $user->id);
            if ($target->id === $request->user()->id && ! $data['active']) {
                throw ValidationException::withMessages(['active' => 'No puedes desactivar tu propia cuenta.']);
            }
            if ($target->role === 'admin' && $target->active && ($data['role'] !== 'admin' || ! $data['active']) && $users->where('role', 'admin')->where('active', true)->count() <= 1) {
                throw ValidationException::withMessages(['role' => 'Debe quedar al menos un administrador activo.']);
            }
            $oldEmail = $target->email;
            if ($oldEmail !== $data['email']) {
                $target->email_verified_at = null;
            }
            $target->fill($data)->save();
            if ($oldEmail !== $data['email'] || ! $target->active) {
                DB::table('password_reset_tokens')->whereIn('email', [$oldEmail, $data['email']])->delete();
            }
            if ($target->role !== 'apoderado') {
                $before = $target->students()->pluck('students.id')->all();
                $target->students()->detach();
                if ($before) {
                    Audit::record('students_linked', $target, ['student_ids' => $before], ['student_ids' => []]);
                }
            }
        }, 3);

        return redirect()->route($request->user()->id === $user->id && $data['role'] !== 'admin' ? 'dashboard' : 'users.index')->with('success', 'Cuenta actualizada.');
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'role' => ['required', Rule::in(['admin', 'secretaria', 'apoderado', 'docente'])],
            'teacher_id' => ['exclude_unless:role,docente', 'required', 'integer', Rule::exists('teachers', 'id')->where(fn ($q) => $q->where(fn ($q) => $q->where('active', true)->when($user?->teacher_id, fn ($q) => $q->orWhere('id', $user->teacher_id)))), Rule::unique('users', 'teacher_id')->ignore($user?->id)],
        ];
    }

    public function students(Request $request, User $user)
    {
        abort_unless($user->role === 'apoderado', 422, 'Solo los apoderados pueden vincular alumnos.');
        $data = $request->validate(['student_ids' => ['nullable', 'array'], 'student_ids.*' => ['integer', 'distinct', 'exists:students,id']]);
        DB::transaction(function () use ($data, $user) {
            $before = $user->students()->pluck('students.id')->all();
            $user->students()->sync($data['student_ids'] ?? []);
            Audit::record('students_linked', $user, ['student_ids' => $before], ['student_ids' => $data['student_ids'] ?? []]);
        });

        return back()->with('success', 'Alumnos vinculados actualizados.');
    }
}
