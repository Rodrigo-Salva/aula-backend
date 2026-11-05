@extends('layouts.app')
@section('title', 'Editar usuario')
@section('content')
<div class="page-heading"><div><p class="eyebrow">USUARIOS Y ACCESOS</p><h1>Editar usuario</h1><p>Los cambios de permisos se aplican en la siguiente solicitud.</p></div><a class="btn" href="{{ route('users.index') }}">Volver</a></div>
<form class="panel form-panel" method="post" action="{{ route('users.update', $user) }}">@csrf @method('PUT')
<x-field name="name" label="Nombre completo" :value="$user->name" required maxlength="100"/>
<x-field name="email" label="Correo electrónico" type="email" :value="$user->email" required maxlength="255"/>
<label class="field"><span>Rol</span><select name="role" required>@foreach(['admin'=>'Administrador','secretaria'=>'Secretaría','docente'=>'Docente','apoderado'=>'Apoderado'] as $value=>$label)<option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>@endforeach</select></label>
@include('users.teacher-field', ['editingTeacherId' => $user->teacher_id])
<label class="field"><span>Estado de acceso</span><select name="active"><option value="1" @selected(old('active', $user->active) == 1)>Activo</option><option value="0" @selected(old('active', $user->active) == 0)>Desactivado</option></select></label>
<p class="muted">Desactivar impide iniciar sesión y bloquea las sesiones abiertas. Si cambias el rol de un apoderado, se eliminan sus vínculos con alumnos. Las contraseñas se recuperan desde el inicio de sesión.</p>
<button class="btn primary">Guardar cambios</button>
</form>
@endsection
