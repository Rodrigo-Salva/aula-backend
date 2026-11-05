<?php

namespace App\Http\Controllers;

use App\Actions\Teacher\CreateTeacherAction;
use App\Actions\Teacher\UpdateTeacherAction;
use App\DTOs\Teacher\TeacherDto;
use App\Http\Requests\Teacher\TeacherRequest;
use App\Models\Teacher;
use Illuminate\Routing\Controllers\HasMiddleware;

class TeacherController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return self::authorizeResource(Teacher::class, 'teacher');
    }

    public function index()
    {
        return view('teachers.index', ['teachers' => Teacher::withCount('lessons')->orderBy('name')->paginate(15)]);
    }

    public function create()
    {
        return view('teachers.form', ['teacher' => new Teacher(['active' => true])]);
    }

    public function edit(Teacher $teacher)
    {
        return view('teachers.form', compact('teacher'));
    }

    public function store(TeacherRequest $request, CreateTeacherAction $action)
    {
        $action->execute(TeacherDto::fromRequest($request));

        return redirect()->route('teachers.index')->with('success', 'Docente registrado.');
    }

    public function update(TeacherRequest $request, Teacher $teacher, UpdateTeacherAction $action)
    {
        $action->execute($teacher, TeacherDto::fromRequest($request));

        return redirect()->route('teachers.index')->with('success', 'Docente actualizado.');
    }
}
