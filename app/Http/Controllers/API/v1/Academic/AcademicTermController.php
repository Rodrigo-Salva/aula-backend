<?php

namespace App\Http\Controllers\API\v1\Academic;

use App\Actions\Term\ChangeTermStatusAction;
use App\Actions\Term\UpdateTermDatesAction;
use App\DTOs\Term\ChangeTermStatusDto;
use App\DTOs\Term\UpdateTermDatesDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Term\ChangeTermStatusRequest;
use App\Http\Requests\Term\UpdateTermDatesRequest;
use App\Http\Resources\AcademicTermResource;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;

class AcademicTermController extends Controller
{
    public function index(AcademicYear $year)
    {
        return AcademicTermResource::collection($year->terms()->get());
    }

    public function updateDates(UpdateTermDatesRequest $request, AcademicTerm $term, UpdateTermDatesAction $action): AcademicTermResource
    {
        $action->execute($term, UpdateTermDatesDto::fromRequest($request));

        return new AcademicTermResource($term->refresh());
    }

    public function status(ChangeTermStatusRequest $request, AcademicTerm $term, ChangeTermStatusAction $action): AcademicTermResource
    {
        $action->execute($term, ChangeTermStatusDto::fromRequest($request));

        return new AcademicTermResource($term->refresh());
    }
}
