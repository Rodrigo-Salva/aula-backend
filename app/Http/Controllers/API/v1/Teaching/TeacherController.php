<?php

namespace App\Http\Controllers\API\v1\Teaching;

use App\Actions\Teacher\CreateTeacherAction;
use App\Actions\Teacher\UpdateTeacherAction;
use App\DTOs\Teacher\TeacherDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\TeacherRequest;
use App\Http\Resources\TeacherResource;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

class TeacherController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return self::authorizeResource(Teacher::class, 'teacher');
    }

    public function index(Request $request)
    {
        return TeacherResource::collection(Teacher::withCount('lessons')->orderBy('name')->paginate($this->perPage($request))->withQueryString());
    }

    public function show(Teacher $teacher): TeacherResource
    {
        return new TeacherResource($teacher->loadCount('lessons'));
    }

    public function store(TeacherRequest $request, CreateTeacherAction $action): TeacherResource
    {
        return new TeacherResource($action->execute(TeacherDto::fromRequest($request)));
    }

    public function update(TeacherRequest $request, Teacher $teacher, UpdateTeacherAction $action): TeacherResource
    {
        return new TeacherResource($action->execute($teacher, TeacherDto::fromRequest($request)));
    }
}
