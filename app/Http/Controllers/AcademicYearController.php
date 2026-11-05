<?php

namespace App\Http\Controllers;

use App\Actions\Year\CreateAcademicYearAction;
use App\Actions\Year\UpdateAcademicYearAction;
use App\DTOs\Year\AcademicYearDto;
use App\Http\Requests\Year\AcademicYearRequest;
use App\Models\AcademicYear;
use Illuminate\Routing\Controllers\HasMiddleware;

class AcademicYearController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return self::authorizeResource(AcademicYear::class, 'year');
    }

    public function index()
    {
        return view('years.index', ['years' => AcademicYear::withCount('classrooms')->orderByDesc('name')->get()]);
    }

    public function create()
    {
        return view('years.form', ['year' => new AcademicYear(['is_open' => true])]);
    }

    public function store(AcademicYearRequest $request, CreateAcademicYearAction $action)
    {
        $action->execute(AcademicYearDto::fromRequest($request));

        return redirect()->route('years.index')->with('success', 'Año escolar creado con cuatro bimestres.');
    }

    public function edit(AcademicYear $year)
    {
        return view('years.form', compact('year'));
    }

    public function update(AcademicYearRequest $request, AcademicYear $year, UpdateAcademicYearAction $action)
    {
        $action->execute($year, AcademicYearDto::fromRequest($request));

        return redirect()->route('years.index')->with('success', 'Año escolar actualizado.');
    }
}
