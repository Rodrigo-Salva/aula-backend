@extends('layouts.app')
@section('title', 'Mi cuenta')
@section('content')
<div class="page-heading"><div><p class="eyebrow">MI CUENTA</p><h1>Cambiar contraseña</h1><p>Actualiza la clave de acceso a tu cuenta.</p></div></div>
<form class="panel form-panel narrow" method="post" action="{{ route('password.update') }}">@csrf @method('PUT')<x-field name="current_password" label="Contraseña actual" type="password" required autocomplete="current-password"/><x-field name="password" label="Nueva contraseña" type="password" required minlength="10" autocomplete="new-password"/><x-field name="password_confirmation" label="Repetir nueva contraseña" type="password" required autocomplete="new-password"/><p class="muted">Usa al menos 10 caracteres, con letras y números.</p><button class="btn primary">Guardar contraseña</button></form>
@endsection
