<?php

namespace App\Http\Controllers\API\Platform;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\SchoolProvisioner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SchoolController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => School::query()->withCount(['users'])->orderBy('name')->paginate(25)]);
    }

    public function show(School $school): JsonResponse
    {
        return response()->json(['data' => $school->loadCount('users')]);
    }

    public function store(Request $request, SchoolProvisioner $provisioner): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:80', 'unique:schools,slug'],
            'timezone' => ['nullable', 'timezone'], 'accent' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'admin_name' => ['required', 'string', 'max:120'], 'admin_email' => ['required', 'email', 'max:255'],
            'admin_password' => ['required', Password::min(10)->letters()->numbers()],
        ]);
        $school = $provisioner->create(
            array_filter(['name' => $data['name'], 'slug' => $data['slug'], 'timezone' => $data['timezone'] ?? null, 'accent' => $data['accent'] ?? null], fn ($value) => $value !== null),
            ['name' => $data['admin_name'], 'email' => $data['admin_email'], 'password' => $data['admin_password']],
        );

        return response()->json(['message' => 'Colegio creado correctamente.', 'data' => $school], 201);
    }

    public function update(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:80', Rule::unique('schools')->ignore($school)],
            'timezone' => ['required', 'timezone'], 'accent' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'limits' => ['nullable', 'array'],
        ]);
        $school->update($data);

        return response()->json(['message' => 'Colegio actualizado.', 'data' => $school->refresh()]);
    }

    public function status(Request $request, School $school): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(School::STATUSES)]]);
        $school->update($data);
        if ($data['status'] === 'suspended') {
            $school->users()->each(fn ($user) => $user->tokens()->delete());
        }

        return response()->json(['message' => 'Estado actualizado.', 'data' => $school->refresh()]);
    }
}
