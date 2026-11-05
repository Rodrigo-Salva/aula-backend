<?php

namespace App\Http\Controllers;

use App\Models\SchoolSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function edit()
    {
        return view('settings.edit', ['settings' => SchoolSetting::find(1) ?? new SchoolSetting(['name' => 'Colegio', 'accent' => '#25765b'])]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'], 'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'], 'accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'document_policy' => ['nullable', Rule::in(['provisional', 'block'])],
            'provisional_days' => ['nullable', 'integer', 'between:1,180'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ]);
        unset($data['logo']);
        $current = SchoolSetting::find(1);
        $data['document_policy'] ??= $current?->document_policy ?? 'provisional';
        $data['provisional_days'] ??= $current?->provisional_days ?? 30;
        $path = null;
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('branding', 'local');
            abort_unless($path, 500, 'No se pudo guardar el logo.');
            $data['logo_path'] = $path;
        }
        try {
            DB::transaction(fn () => SchoolSetting::updateOrCreate(['id' => 1], $data));
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            } throw $e;
        }

        return back()->with('success', 'Identidad del colegio actualizada.');
    }

    public function logo()
    {
        $school = SchoolSetting::find(1);
        abort_unless($school?->logo_path && Storage::disk('local')->exists($school->logo_path), 404);

        return Storage::disk('local')->response($school->logo_path, null, ['Cache-Control' => 'no-cache', 'X-Content-Type-Options' => 'nosniff']);
    }
}
