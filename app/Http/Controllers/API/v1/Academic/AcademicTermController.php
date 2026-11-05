<?php

namespace App\Http\Controllers\API\v1\Academic;

use App\Actions\v1\Term\ChangeTermStatusAction;
use App\Actions\v1\Term\UpdateTermDatesAction;
use App\DTOs\v1\Term\ChangeTermStatusDto;
use App\DTOs\v1\Term\UpdateTermDatesDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Term\ChangeTermStatusRequest;
use App\Http\Requests\API\v1\Term\UpdateTermDatesRequest;
use App\Http\Resources\v1\AcademicTermResource;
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
