<?php

namespace App\Http\Controllers\API\v1\Academic;

use App\Actions\Year\CreateAcademicYearAction;
use App\Actions\Year\UpdateAcademicYearAction;
use App\DTOs\Year\AcademicYearDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Year\AcademicYearRequest;
use App\Http\Resources\AcademicYearResource;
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
