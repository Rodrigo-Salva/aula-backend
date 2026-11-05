<?php

namespace App\Http\Controllers;

use App\Actions\Setting\UpdateSchoolSettingsAction;
use App\DTOs\Setting\UpdateSchoolSettingsDto;
use App\Http\Requests\Setting\UpdateSchoolSettingsRequest;
use App\Models\SchoolSetting;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function edit()
    {
        return view('settings.edit', ['settings' => SchoolSetting::find(1) ?? new SchoolSetting(['name' => 'Colegio', 'accent' => '#25765b'])]);
    }

    public function update(UpdateSchoolSettingsRequest $request, UpdateSchoolSettingsAction $action)
    {
        $action->execute(UpdateSchoolSettingsDto::fromRequest($request));

        return back()->with('success', 'Identidad del colegio actualizada.');
    }

    public function logo()
    {
        $school = SchoolSetting::find(1);
        abort_unless($school?->logo_path && Storage::disk('local')->exists($school->logo_path), 404);

        return Storage::disk('local')->response($school->logo_path, null, ['Cache-Control' => 'no-cache', 'X-Content-Type-Options' => 'nosniff']);
    }
}
