<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index()
    {
        return view('courses.index', ['courses' => Course::withCount('classrooms')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('courses.form', ['course' => new Course]);
    }

    public function store(Request $request)
    {
        Course::create($this->validated($request));

        return redirect()->route('courses.index')->with('success', 'Curso creado.');
    }

    public function edit(Course $course)
    {
        return view('courses.form', compact('course'));
    }

    public function update(Request $request, Course $course)
    {
        $course->update($this->validated($request, $course));

        return redirect()->route('courses.index')->with('success', 'Curso actualizado.');
    }

    private function validated(Request $request, ?Course $course = null): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('courses')->ignore($course)], 'description' => ['nullable', 'string', 'max:255']]);
    }
}
