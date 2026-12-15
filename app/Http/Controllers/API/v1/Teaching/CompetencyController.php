<?php

namespace App\Http\Controllers\API\v1\Teaching;

use App\Http\Controllers\Controller;
use App\Http\Resources\v1\CompetencyResource;
use App\Models\Competency;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompetencyController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'academic_year_id' => ['nullable', Rule::exists('academic_years', 'id')->where('school_id', app(TenantContext::class)->id())],
            'course_id' => ['nullable', Rule::exists('courses', 'id')->where('school_id', app(TenantContext::class)->id())],
            'active' => ['nullable', 'boolean'],
        ]);
        $competencies = Competency::query()->with('criteria')
            ->when($data['academic_year_id'] ?? null, fn ($query, $year) => $query->where('academic_year_id', $year))
            ->when($data['course_id'] ?? null, fn ($query, $course) => $query->where('course_id', $course))
            ->when(array_key_exists('active', $data), fn ($query) => $query->where('active', $data['active']))
            ->orderBy('position')->orderBy('name')->get();

        return CompetencyResource::collection($competencies);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeManage($request);
        $data = $this->validated($request);
        $competency = Competency::create($data);
        $this->syncCriteria($competency, $data['criteria'] ?? []);

        return response()->json(['message' => 'Competencia registrada.', 'data' => new CompetencyResource($competency->load('criteria'))], 201);
    }

    public function update(Request $request, Competency $competency): JsonResponse
    {
        $this->authorizeManage($request);
        $data = $this->validated($request, $competency);
        $competency->update($data);
        $this->syncCriteria($competency, $data['criteria'] ?? []);

        return response()->json(['message' => 'Competencia actualizada.', 'data' => new CompetencyResource($competency->refresh()->load('criteria'))]);
    }

    public function destroy(Request $request, Competency $competency): JsonResponse
    {
        $this->authorizeManage($request);
        if ($competency->scores()->exists()) {
            return response()->json(['message' => 'La competencia tiene calificaciones; desactívala en lugar de eliminarla.'], 422);
        }
        $competency->delete();

        return response()->json(['message' => 'Competencia eliminada.']);
    }

    private function validated(Request $request, ?Competency $competency = null): array
    {
        $schoolId = app(TenantContext::class)->id();

        return $request->validate([
            'academic_year_id' => ['required', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'course_id' => ['required', Rule::exists('courses', 'id')->where('school_id', $schoolId)],
            'code' => ['required', 'string', 'max:30', Rule::unique('competencies')->where(fn ($query) => $query->where('school_id', $schoolId)->where('academic_year_id', $request->integer('academic_year_id'))->where('course_id', $request->integer('course_id')))->ignore($competency)],
            'name' => ['required', 'string', 'max:180'], 'description' => ['nullable', 'string', 'max:500'],
            'weight' => ['required', 'numeric', 'gt:0', 'max:100'], 'position' => ['required', 'integer', 'min:1', 'max:999'], 'active' => ['required', 'boolean'],
            'criteria' => ['present', 'array', 'max:20'], 'criteria.*.name' => ['required', 'string', 'max:220'],
            'criteria.*.description' => ['nullable', 'string', 'max:500'], 'criteria.*.position' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);
    }

    private function syncCriteria(Competency $competency, array $criteria): void
    {
        $competency->criteria()->delete();
        foreach ($criteria as $index => $criterion) {
            $competency->criteria()->create($criterion + ['position' => $criterion['position'] ?? $index + 1]);
        }
    }

    private function authorizeManage(Request $request): void
    {
        abort_unless($request->user()->hasPermission('academic.manage'), 403);
    }
}
