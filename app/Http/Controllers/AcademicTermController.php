<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Services\AcademicTermService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicTermController extends Controller
{
    public function index(AcademicYear $year)
    {
        return view('terms.index', ['year' => $year->load(['terms', 'documentRequirements'])]);
    }

    public function updateDates(Request $request, AcademicTerm $term)
    {
        $data = $request->validate(['starts_on' => ['required', 'date_format:Y-m-d'], 'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on']]);
        DB::transaction(function () use ($term, $data) {
            $record = AcademicTerm::lockForUpdate()->findOrFail($term->id);
            if ($record->status !== 'open') {
                throw ValidationException::withMessages(['starts_on' => 'Reabre el bimestre antes de modificar sus fechas.']);
            }
            $year = $record->academicYear;
            if ($data['starts_on'] < $year->starts_on->toDateString() || $data['ends_on'] > $year->ends_on->toDateString()) {
                throw ValidationException::withMessages(['starts_on' => 'El bimestre debe estar dentro del año escolar.']);
            }
            $overlap = AcademicTerm::where('academic_year_id', $year->id)->whereKeyNot($record->id)
                ->where('starts_on', '<=', $data['ends_on'])->where('ends_on', '>=', $data['starts_on'])->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['starts_on' => 'Las fechas se cruzan con otro bimestre.']);
            }
            $record->update($data);
        }, 3);

        return back()->with('success', 'Fechas del bimestre actualizadas.');
    }

    public function status(Request $request, AcademicTerm $term, AcademicTermService $service)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(AcademicTerm::STATUSES))], 'reason' => ['nullable', 'string', 'max:500']]);
        $service->changeStatus($term, $data['status'], $request->user()->id, $data['reason'] ?? null);

        return back()->with('success', 'Estado del bimestre actualizado.');
    }
}
