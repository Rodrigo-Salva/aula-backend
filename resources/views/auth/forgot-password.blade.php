@extends('auth.recovery-layout')
@section('title', 'Recuperar contraseña')
@section('form')
<p>Escribe el correo de tu cuenta. El enlace vence en 60 minutos.</p>
<form method="post" action="{{ route('password.email') }}">@csrf
<x-field name="email" label="Correo electrónico" type="email" required autocomplete="email" maxlength="255"/>
<button class="btn primary full-width">Enviar enlace</button>
</form>
@endsection
