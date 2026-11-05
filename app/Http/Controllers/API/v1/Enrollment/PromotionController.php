<?php

namespace App\Http\Controllers\API\v1\Enrollment;

use App\Actions\v1\Promotion\RenewEnrollmentsAction;
use App\DTOs\v1\Promotion\RenewEnrollmentsDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Promotion\RenewEnrollmentsRequest;
use App\Http\Resources\v1\ClassroomResource;
use App\Http\Resources\v1\EnrollmentResource;
use App\Models\Classroom;
use App\Services\PromotionRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    /** Vista previa de una renovación: alumnos de origen, secciones destino compatibles y vacantes. */
    public function preview(Request $request, PromotionRules $rules): JsonResponse
    {
        $data = $request->validate(['source_id' => ['nullable', 'integer', 'exists:classrooms,id'], 'target_id' => ['nullable', 'integer', 'exists:classrooms,id']]);
        $classrooms = Classroom::with('academicYear')->withCount(['enrollments as occupied' => fn ($query) => $query->where('status', 'active')])
            ->orderByDesc('academic_year_id')->orderBy('level')->orderBy('grade')->orderBy('section')->get();
        $source = isset($data['source_id']) ? $classrooms->firstWhere('id', (int) $data['source_id']) : null;
        $target = isset($data['target_id']) ? $classrooms->firstWhere('id', (int) $data['target_id']) : null;
        $students = $source ? $source->enrollments()->where('status', 'active')->with('student')->get()->sortBy('student.last_name')->values() : collect();
        $compatible = $source ? $classrooms->filter(fn (Classroom $room) => $rules->isNext($source, $room))->values() : collect();

        return response()->json(['data' => [
            'source' => $source ? new ClassroomResource($source) : null,
            'target' => $target ? new ClassroomResource($target) : null,
            'students' => EnrollmentResource::collection($students),
            'compatible_targets' => ClassroomResource::collection($compatible),
            'available' => $target ? max(0, $target->capacity - $target->occupied) : 0,
        ]]);
    }

    public function store(RenewEnrollmentsRequest $request, RenewEnrollmentsAction $action): JsonResponse
    {
        $count = $action->execute(RenewEnrollmentsDto::fromRequest($request));

        return ApiResponse::createResponse()->withStatusCode(201)->withMessage($count.' matrículas renovadas correctamente.')->withData(['renewed' => $count])->build();
    }
}
