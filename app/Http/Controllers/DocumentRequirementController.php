<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\DocumentRequirement;
use App\Models\StudentDocument;
use App\Services\DocumentCompliance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DocumentRequirementController extends Controller
{
    public function update(Request $request, AcademicYear $year, DocumentCompliance $compliance)
    {
        $levels = ['Inicial', 'Primaria', 'Secundaria'];
        $kinds = array_keys(StudentDocument::KINDS);
        $data = $request->validate([
            'requirements' => ['nullable', 'array'],
            'requirements.*' => ['nullable', 'array'],
            'requirements.*.*' => ['string', Rule::in($kinds)],
        ]);
        DB::transaction(function () use ($data, $year, $levels, $compliance) {
            $year->documentRequirements()->delete();
            foreach ($levels as $level) {
                foreach (array_unique($data['requirements'][$level] ?? []) as $kind) {
                    DocumentRequirement::create(['academic_year_id' => $year->id, 'level' => $level, 'kind' => $kind]);
                }
            }
            $year->load('documentRequirements');
            $year->classrooms()->with('enrollments.student')->get()->each(function ($classroom) use ($compliance) {
                $classroom->enrollments->each(fn ($enrollment) => $compliance->apply($enrollment->load('student', 'academicYear', 'classroom')));
            });
        }, 3);

        return back()->with('success', 'Requisitos documentales actualizados.');
    }
}
