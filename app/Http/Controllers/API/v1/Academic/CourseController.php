<?php

namespace App\Http\Controllers\API\v1\Academic;

use App\Actions\v1\Course\CreateCourseAction;
use App\Actions\v1\Course\UpdateCourseAction;
use App\DTOs\v1\Course\CourseDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Course\CourseRequest;
use App\Http\Resources\v1\CourseResource;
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
        return CourseResource::collection(Course::withCount('classrooms')->orderBy('name')->get());
    }

    public function show(Course $course): CourseResource
    {
        return new CourseResource($course->loadCount('classrooms'));
    }

    public function store(CourseRequest $request, CreateCourseAction $action): CourseResource
    {
        return new CourseResource($action->execute(CourseDto::fromRequest($request)));
    }

    public function update(CourseRequest $request, Course $course, UpdateCourseAction $action): CourseResource
    {
        return new CourseResource($action->execute($course, CourseDto::fromRequest($request)));
    }
}
