<?php

namespace App\Http\Controllers;

use App\Actions\Authentication\LoginUserAction;
use App\Actions\Authentication\UpdatePasswordAction;
use App\DTOs\Authentication\LoginDto;
use App\Http\Requests\Authentication\LoginRequest;
use App\Http\Requests\Authentication\UpdatePasswordRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, LoginUserAction $action)
    {
        $action->execute(LoginDto::fromRequest($request));

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function password()
    {
        return view('auth.password');
    }

    public function updatePassword(UpdatePasswordRequest $request, UpdatePasswordAction $action)
    {
        $action->execute($request->user(), $request->validated()['password']);
        $request->session()->regenerate();

        return back()->with('success', 'Contraseña actualizada.');
    }
}
