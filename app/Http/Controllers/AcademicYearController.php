<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicYearController extends Controller
{
    public function index()
    {
        return view('years.index', ['years' => AcademicYear::withCount('classrooms')->orderByDesc('name')->get()]);
    }

    public function create()
    {
        return view('years.form', ['year' => new AcademicYear(['is_open' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::transaction(fn () => AcademicYear::create($data));

        return redirect()->route('years.index')->with('success', 'Año escolar creado con cuatro bimestres.');
    }

    public function edit(AcademicYear $year)
    {
        return view('years.form', compact('year'));
    }

    public function update(Request $request, AcademicYear $year)
    {
        $data = $this->validated($request, $year);
        if ($year->terms()->where(fn ($q) => $q->whereDate('starts_on', '<', $data['starts_on'])->orWhereDate('ends_on', '>', $data['ends_on']))->exists()) {
            throw ValidationException::withMessages(['starts_on' => 'Ajusta primero los bimestres para que queden dentro del nuevo calendario.']);
        }
        $year->update($data);

        return redirect()->route('years.index')->with('success', 'Año escolar actualizado.');
    }

    private function validated(Request $request, ?AcademicYear $year = null): array
    {
        return $request->validate(['name' => ['required', 'digits:4', Rule::unique('academic_years')->ignore($year)], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after:starts_on'], 'is_open' => ['required', 'boolean']]);
    }
}
