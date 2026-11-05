<?php

namespace App\Http\Controllers;

use App\Http\Requests\Authentication\ForgotPasswordRequest;
use App\Http\Requests\Authentication\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    public function email(ForgotPasswordRequest $request)
    {
        Password::sendResetLink($request->validated() + ['active' => true]);

        return back()->with('success', 'Si el correo corresponde a una cuenta activa, recibirás un enlace para restablecer tu contraseña.');
    }

    public function edit(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function update(ResetPasswordRequest $request)
    {
        $status = Password::reset($request->validated() + ['active' => true], function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'El enlace no es válido o ha vencido. Solicita uno nuevo.'])->withInput($request->only('email'));
        }

        return redirect()->route('login')->with('success', 'Contraseña restablecida. Ya puedes iniciar sesión.');
    }
}
