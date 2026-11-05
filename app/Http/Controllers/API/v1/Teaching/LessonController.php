<?php

namespace App\Http\Controllers\API\v1\Teaching;

use App\Actions\v1\Lesson\ScheduleLessonAction;
use App\DTOs\v1\Lesson\ScheduleLessonDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Lesson\ScheduleLessonRequest;
use App\Http\Resources\v1\LessonResource;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LessonController extends Controller
{
    /** Horarios. Un docente solo ve sus clases. */
    public function index(Request $request)
    {
        $lessons = Lesson::with(['teacher', 'course', 'classroom.academicYear'])
            ->when($request->user()->role === 'docente', fn ($q) => $q->where('teacher_id', $request->user()->teacher_id))
            ->when($request->filled('classroom_id'), fn ($q) => $q->where('classroom_id', $request->query('classroom_id')))
            ->orderBy('weekday')->orderBy('starts_at')->paginate($this->perPage($request, 30))->withQueryString();

        return LessonResource::collection($lessons);
    }

    public function store(ScheduleLessonRequest $request, ScheduleLessonAction $action): LessonResource
    {
        return new LessonResource($action->execute(ScheduleLessonDto::fromRequest($request))->load(['teacher', 'course', 'classroom']));
    }

    public function destroy(Lesson $lesson): JsonResponse
    {
        DB::transaction(fn () => $lesson->delete());

        return ApiResponse::createResponse()->withMessage('Clase retirada del horario.')->build();
    }
}
