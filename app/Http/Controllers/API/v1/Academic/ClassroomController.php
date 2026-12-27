<?php

namespace App\Http\Controllers\API\v1\Academic;

use App\Actions\v1\Classroom\CreateClassroomAction;
use App\Actions\v1\Classroom\UpdateClassroomAction;
use App\DTOs\v1\Classroom\CreateClassroomDto;
use App\DTOs\v1\Classroom\UpdateClassroomDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Classroom\ClassroomRequest;
use App\Http\Resources\v1\ClassroomResource;
use App\Models\Classroom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

class ClassroomController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return self::authorizeResource(Classroom::class, 'classroom');
    }

    public function index(Request $request)
    {
        $classrooms = Classroom::with(['academicYear', 'courses'])->withCount(['enrollments as occupied' => fn ($q) => $q->where('status', 'active')])
            ->when($request->filled('year'), fn ($q) => $q->where('academic_year_id', $request->integer('year')))
            ->orderByDesc('academic_year_id')->orderBy('level')->orderBy('grade')->orderBy('section')
            ->paginate($this->perPage($request, 12))->withQueryString();

        return ClassroomResource::collection($classrooms);
    }

    public function show(Classroom $classroom): ClassroomResource
    {
        return new ClassroomResource($classroom->loadCount(['enrollments as occupied' => fn ($q) => $q->where('status', 'active')])->load(['academicYear', 'courses']));
    }

    public function store(ClassroomRequest $request): JsonResponse
    {
        return (new CreateClassroomAction(new Classroom))->execute(CreateClassroomDto::fromRequest($request));
    }

    public function update(ClassroomRequest $request, Classroom $classroom): JsonResponse
    {
        return (new UpdateClassroomAction($classroom))->execute(UpdateClassroomDto::fromRequest($request));
    }
}
