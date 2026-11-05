<?php

namespace App\Http\Controllers;

use App\Actions\Term\ChangeTermStatusAction;
use App\Actions\Term\UpdateTermDatesAction;
use App\DTOs\Term\ChangeTermStatusDto;
use App\DTOs\Term\UpdateTermDatesDto;
use App\Http\Requests\Term\ChangeTermStatusRequest;
use App\Http\Requests\Term\UpdateTermDatesRequest;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;

class AcademicTermController extends Controller
{
    public function index(AcademicYear $year)
    {
        return view('terms.index', ['year' => $year->load(['terms', 'documentRequirements'])]);
    }

    public function updateDates(UpdateTermDatesRequest $request, AcademicTerm $term, UpdateTermDatesAction $action)
    {
        $action->execute($term, UpdateTermDatesDto::fromRequest($request));

        return back()->with('success', 'Fechas del bimestre actualizadas.');
    }

    public function status(ChangeTermStatusRequest $request, AcademicTerm $term, ChangeTermStatusAction $action)
    {
        $action->execute($term, ChangeTermStatusDto::fromRequest($request));

        return back()->with('success', 'Estado del bimestre actualizado.');
    }
}
