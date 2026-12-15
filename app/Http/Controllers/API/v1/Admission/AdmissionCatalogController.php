<?php

namespace App\Http\Controllers\API\v1\Admission;

use App\Http\Controllers\Controller;
use App\Http\Resources\v1\AcademicYearResource;
use App\Http\Resources\v1\ClassroomResource;
use App\Models\AcademicYear;
use App\Models\Classroom;
use Illuminate\Http\Request;

class AdmissionCatalogController extends Controller
{
    public function years()
    {
        return AcademicYearResource::collection(
            AcademicYear::query()->where('is_open', true)->orderByDesc('name')->get()
        );
    }

    public function classrooms(Request $request)
    {
        $classrooms = Classroom::query()
            ->with('academicYear')
            ->withCount(['enrollments as occupied' => fn ($query) => $query->where('status', 'active')])
            ->when($request->integer('academic_year_id'), fn ($query, $year) => $query->where('academic_year_id', $year))
            ->when($request->string('level')->toString(), fn ($query, $level) => $query->where('level', $level))
            ->when($request->integer('grade'), fn ($query, $grade) => $query->where('grade', $grade))
            ->orderBy('level')->orderBy('grade')->orderBy('section')->get();

        return ClassroomResource::collection($classrooms);
    }
}
