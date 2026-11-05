<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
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

    public function store(Request $request)
    {
        Teacher::create($this->data($request));

        return redirect()->route('teachers.index')->with('success', 'Docente registrado.');
    }

    public function update(Request $request, Teacher $teacher)
    {
        $teacher->update($this->data($request, $teacher));

        return redirect()->route('teachers.index')->with('success', 'Docente actualizado.');
    }

    private function data(Request $request, ?Teacher $teacher = null): array
    {
        return $request->validate(['document' => ['required', 'string', 'max:20', Rule::unique('teachers')->ignore($teacher)], 'name' => ['required', 'string', 'max:150'], 'email' => ['nullable', 'email', 'max:255'], 'phone' => ['nullable', 'string', 'max:30'], 'specialty' => ['nullable', 'string', 'max:150'], 'active' => ['required', 'boolean']]);
    }
}
