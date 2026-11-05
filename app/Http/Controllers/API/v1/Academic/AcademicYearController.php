<?php

namespace App\Http\Controllers\API\v1\Academic;

use App\Actions\v1\Year\CreateAcademicYearAction;
use App\Actions\v1\Year\UpdateAcademicYearAction;
use App\DTOs\v1\Year\AcademicYearDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Year\AcademicYearRequest;
use App\Http\Resources\v1\AcademicYearResource;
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
        return AcademicYearResource::collection(AcademicYear::withCount('classrooms')->orderByDesc('name')->get());
    }

    public function show(AcademicYear $year): AcademicYearResource
    {
        return new AcademicYearResource($year->loadCount('classrooms')->load(['terms', 'documentRequirements']));
    }

    public function store(AcademicYearRequest $request, CreateAcademicYearAction $action): AcademicYearResource
    {
        return new AcademicYearResource($action->execute(AcademicYearDto::fromRequest($request))->load('terms'));
    }

    public function update(AcademicYearRequest $request, AcademicYear $year, UpdateAcademicYearAction $action): AcademicYearResource
    {
        return new AcademicYearResource($action->execute($year, AcademicYearDto::fromRequest($request))->load('terms'));
    }
}
