<?php

namespace App\Http\Controllers;

use App\Actions\Course\CreateCourseAction;
use App\Actions\Course\UpdateCourseAction;
use App\DTOs\Course\CourseDto;
use App\Http\Requests\Course\CourseRequest;
use App\Models\Course;
use Illuminate\Routing\Controllers\HasMiddleware;

class CourseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return self::authorizeResource(Course::class, 'course');
    }

    public function index()
    {
        return view('courses.index', ['courses' => Course::withCount('classrooms')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('courses.form', ['course' => new Course]);
    }

    public function store(CourseRequest $request, CreateCourseAction $action)
    {
        $action->execute(CourseDto::fromRequest($request));

        return redirect()->route('courses.index')->with('success', 'Curso creado.');
    }

    public function edit(Course $course)
    {
        return view('courses.form', compact('course'));
    }

    public function update(CourseRequest $request, Course $course, UpdateCourseAction $action)
    {
        $action->execute($course, CourseDto::fromRequest($request));

        return redirect()->route('courses.index')->with('success', 'Curso actualizado.');
    }
}
