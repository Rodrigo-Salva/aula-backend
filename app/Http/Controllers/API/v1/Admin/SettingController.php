<?php

namespace App\Http\Controllers\API\v1\Admin;

use App\Actions\v1\Setting\UpdateSchoolSettingsAction;
use App\DTOs\v1\Setting\UpdateSchoolSettingsDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Setting\UpdateSchoolSettingsRequest;
use App\Http\Resources\v1\SchoolSettingResource;
use App\Models\SchoolSetting;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /** Datos públicos para la pantalla de ingreso: nombre, color y logo. */
    public function branding(): JsonResponse
    {
        $tenant = app(TenantContext::class)->requireSchool();
        $school = SchoolSetting::query()->first();

        return response()->json(['data' => [
            'name' => $school?->name ?? $tenant->name,
            'accent' => $school?->accent ?? $tenant->accent,
            'logo_url' => $school?->logo_path ? url('/api/v1/school/logo') : null,
        ]]);
    }

    /** Configuración completa (solo administración). */
    public function show(): SchoolSettingResource
    {
        $tenant = app(TenantContext::class)->requireSchool();

        return new SchoolSettingResource(SchoolSetting::query()->first() ?? new SchoolSetting(['name' => $tenant->name, 'accent' => $tenant->accent]));
    }

    /** Se envía como multipart/form-data cuando incluye `logo`. */
    public function update(UpdateSchoolSettingsRequest $request): JsonResponse
    {
        return (new UpdateSchoolSettingsAction(SchoolSetting::query()->firstOrNew()))->execute(UpdateSchoolSettingsDto::fromRequest($request));
    }

    public function logo()
    {
        $school = SchoolSetting::query()->first();
        abort_unless($school?->logo_path && Storage::disk('local')->exists($school->logo_path), 404);

        return Storage::disk('local')->response($school->logo_path, null, ['Cache-Control' => 'no-cache', 'X-Content-Type-Options' => 'nosniff']);
    }
}
