@extends('auth.recovery-layout')
@section('title', 'Nueva contraseña')
@section('form')
<form method="post" action="{{ route('password.reset.store') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<x-field name="email" label="Correo electrónico" type="email" :value="$email" required autocomplete="email"/>
<x-field name="password" label="Nueva contraseña" type="password" required minlength="10" autocomplete="new-password"/>
<x-field name="password_confirmation" label="Repetir contraseña" type="password" required autocomplete="new-password"/>
<p class="muted">Mínimo 10 caracteres, con letras y números.</p>
<button class="btn primary full-width">Guardar contraseña</button>
</form>
@endsection
