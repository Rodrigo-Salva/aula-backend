<?php

declare(strict_types=1);

namespace App\Actions\v1\Setting;

use App\DTOs\v1\Setting\UpdateSchoolSettingsDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\SchoolSettingResource;
use App\Models\SchoolSetting;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Actualiza la identidad del colegio y su política documental; reemplaza el logo si se envía uno. */
class UpdateSchoolSettingsAction
{
    protected $element;

    public function __construct(SchoolSetting $element)
    {
        $this->element = $element;
    }

    public function execute(UpdateSchoolSettingsDto $dto): JsonResponse
    {
        return $this
            ->updateSettings($dto)
            ->buildResponse();
    }

    protected function updateSettings(UpdateSchoolSettingsDto $dto): self
    {
        $tenant = app(TenantContext::class)->requireSchool();
        $current = SchoolSetting::query()->first();
        $data = [
            'name' => $dto->name, 'address' => $dto->address, 'phone' => $dto->phone, 'accent' => $dto->accent,
            'document_policy' => $dto->documentPolicy ?? $current?->document_policy ?? 'provisional',
            'provisional_days' => $dto->provisionalDays ?? $current?->provisional_days ?? 30,
        ];
        $path = null;
        if ($dto->logo) {
            $path = $dto->logo->store('schools/'.$tenant->id.'/branding', 'local');
            abort_unless($path, 500, 'No se pudo guardar el logo.');
            $data['logo_path'] = $path;
        }
        try {
            $this->element = DB::transaction(function () use ($data, $tenant) {
                $settings = SchoolSetting::query()->updateOrCreate([], $data);
                $tenant->update(['name' => $data['name'], 'accent' => $data['accent'], 'logo_path' => $settings->logo_path]);

                return $settings;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new SchoolSettingResource($this->element))
            ->withMessage(trans('custom.message.update.success', ['name' => trans('custom.attribute.settings')]))
            ->build();
    }
}
