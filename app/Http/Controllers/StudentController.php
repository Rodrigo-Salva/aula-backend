<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $q = mb_substr((string) $request->query('q', ''), 0, 100);
        $students = Student::when($q !== '', fn ($query) => $query->where(fn ($query) => $query->where('document', 'like', "%{$q}%")->orWhere('first_name', 'like', "%{$q}%")->orWhere('last_name', 'like', "%{$q}%")))->orderBy('last_name')->paginate(12)->withQueryString();

        return view('students.index', compact('students', 'q'));
    }

    public function create()
    {
        return view('students.form', ['student' => new Student(['active' => true])]);
    }

    public function store(Request $request)
    {
        Student::create($this->validated($request));

        return redirect()->route('students.index')->with('success', 'Alumno registrado.');
    }

    public function edit(Student $student)
    {
        return view('students.form', compact('student'));
    }

    public function update(Request $request, Student $student)
    {
        $student->update($this->validated($request, $student));

        return redirect()->route('students.index')->with('success', 'Ficha del alumno actualizada.');
    }

    private function validated(Request $request, ?Student $student = null): array
    {
        return $request->validate([
            'document' => ['required', 'regex:/^[A-Za-z0-9-]{6,20}$/', Rule::unique('students')->ignore($student)],
            'first_name' => ['required', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'], 'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_phone' => ['required', 'string', 'max:30'], 'guardian_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'], 'active' => ['required', 'boolean'],
        ]);
    }
}
