<?php

namespace App\Actions\v1\Setting;

use App\DTOs\v1\Setting\UpdateSchoolSettingsDto;
use App\Models\SchoolSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Actualiza la identidad del colegio y su política documental; reemplaza el logo si se envía uno. */
class UpdateSchoolSettingsAction
{
    public function execute(UpdateSchoolSettingsDto $dto): SchoolSetting
    {
        $current = SchoolSetting::find(1);
        $data = [
            'name' => $dto->name, 'address' => $dto->address, 'phone' => $dto->phone, 'accent' => $dto->accent,
            'document_policy' => $dto->documentPolicy ?? $current?->document_policy ?? 'provisional',
            'provisional_days' => $dto->provisionalDays ?? $current?->provisional_days ?? 30,
        ];
        $path = null;
        if ($dto->logo) {
            $path = $dto->logo->store('branding', 'local');
            abort_unless($path, 500, 'No se pudo guardar el logo.');
            $data['logo_path'] = $path;
        }
        try {
            return DB::transaction(fn () => SchoolSetting::updateOrCreate(['id' => 1], $data));
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }
}
