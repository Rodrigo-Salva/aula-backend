<?php

namespace App\Http\Controllers;

use App\Actions\Student\CreateStudentAction;
use App\Actions\Student\UpdateStudentAction;
use App\DTOs\Student\StudentDto;
use App\Http\Requests\Student\StudentRequest;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

class StudentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return self::authorizeResource(Student::class, 'student');
    }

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

    public function store(StudentRequest $request, CreateStudentAction $action)
    {
        $action->execute(StudentDto::fromRequest($request));

        return redirect()->route('students.index')->with('success', 'Alumno registrado.');
    }

    public function edit(Student $student)
    {
        return view('students.form', compact('student'));
    }

    public function update(StudentRequest $request, Student $student, UpdateStudentAction $action)
    {
        $action->execute($student, StudentDto::fromRequest($request));

        return redirect()->route('students.index')->with('success', 'Ficha del alumno actualizada.');
    }
}
