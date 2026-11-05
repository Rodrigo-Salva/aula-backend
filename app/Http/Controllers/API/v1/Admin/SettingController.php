<?php

namespace App\Http\Controllers\API\v1\Admin;

use App\Actions\v1\Setting\UpdateSchoolSettingsAction;
use App\DTOs\v1\Setting\UpdateSchoolSettingsDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Setting\UpdateSchoolSettingsRequest;
use App\Models\SchoolSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /** Datos públicos para la pantalla de ingreso: nombre, color y logo. */
    public function branding(): JsonResponse
    {
        $school = SchoolSetting::find(1);

        return response()->json(['data' => [
            'name' => $school?->name ?? 'Colegio',
            'accent' => $school?->accent ?? '#25765b',
            'logo_url' => $school?->logo_path ? url('/api/v1/school/logo') : null,
        ]]);
    }

    /** Configuración completa (solo administración). */
    public function show(): JsonResponse
    {
        $school = SchoolSetting::find(1) ?? new SchoolSetting(['name' => 'Colegio', 'accent' => '#25765b']);

        return response()->json(['data' => $this->payload($school)]);
    }

    /** Se envía como multipart/form-data cuando incluye `logo`. */
    public function update(UpdateSchoolSettingsRequest $request, UpdateSchoolSettingsAction $action): JsonResponse
    {
        return response()->json(['data' => $this->payload($action->execute(UpdateSchoolSettingsDto::fromRequest($request)))]);
    }

    public function logo()
    {
        $school = SchoolSetting::find(1);
        abort_unless($school?->logo_path && Storage::disk('local')->exists($school->logo_path), 404);

        return Storage::disk('local')->response($school->logo_path, null, ['Cache-Control' => 'no-cache', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function payload(SchoolSetting $school): array
    {
        return [
            'name' => $school->name, 'address' => $school->address, 'phone' => $school->phone, 'accent' => $school->accent,
            'document_policy' => $school->document_policy ?? 'provisional', 'provisional_days' => $school->provisional_days ?? 30,
            'logo_url' => $school->logo_path ? url('/api/v1/school/logo') : null,
        ];
    }
}
