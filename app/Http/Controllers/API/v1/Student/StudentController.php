<?php

namespace App\Http\Controllers\API\v1\Student;

use App\Actions\v1\Student\CreateStudentAction;
use App\Actions\v1\Student\UpdateStudentAction;
use App\DTOs\v1\Student\CreateStudentDto;
use App\DTOs\v1\Student\UpdateStudentDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Student\StudentRequest;
use App\Http\Resources\v1\StudentResource;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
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
        $students = Student::when($q !== '', fn ($query) => $query->where(fn ($query) => $query->where('document', 'like', "%{$q}%")->orWhere('first_name', 'like', "%{$q}%")->orWhere('last_name', 'like', "%{$q}%")))
            ->when($request->filled('active'), fn ($query) => $query->where('active', $request->boolean('active')))
            ->orderBy('last_name')->paginate($this->perPage($request, 12))->withQueryString();

        return StudentResource::collection($students);
    }

    public function show(Student $student): StudentResource
    {
        return new StudentResource($student->load(['documents', 'enrollments.academicYear', 'enrollments.classroom']));
    }

    public function store(StudentRequest $request): JsonResponse
    {
        return (new CreateStudentAction(new Student))->execute(CreateStudentDto::fromRequest($request));
    }

    public function update(StudentRequest $request, Student $student): JsonResponse
    {
        return (new UpdateStudentAction($student))->execute(UpdateStudentDto::fromRequest($request));
    }
}
