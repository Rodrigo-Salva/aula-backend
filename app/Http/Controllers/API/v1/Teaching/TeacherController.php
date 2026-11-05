<?php

namespace App\Http\Controllers\API\v1\Teaching;

use App\Actions\v1\Teacher\CreateTeacherAction;
use App\Actions\v1\Teacher\UpdateTeacherAction;
use App\DTOs\v1\Teacher\CreateTeacherDto;
use App\DTOs\v1\Teacher\UpdateTeacherDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Teacher\TeacherRequest;
use App\Http\Resources\v1\TeacherResource;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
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

    public function store(TeacherRequest $request): JsonResponse
    {
        return (new CreateTeacherAction(new Teacher))->execute(CreateTeacherDto::fromRequest($request));
    }

    public function update(TeacherRequest $request, Teacher $teacher): JsonResponse
    {
        return (new UpdateTeacherAction($teacher))->execute(UpdateTeacherDto::fromRequest($request));
    }
}
