@extends('layouts.app')
@section('title', 'Configurar curso')
@section('content')
<div class="page-heading"><div><a class="back-link" href="{{ route('courses.index') }}">← Cursos</a><h1>{{ $course->exists ? 'Editar curso' : 'Nuevo curso' }}</h1></div></div><form class="panel form-panel narrow" method="post" action="{{ $course->exists ? route('courses.update', $course) : route('courses.store') }}">@csrf @if($course->exists) @method('PUT') @endif<x-field name="name" label="Nombre del curso" :value="$course->name" required maxlength="100"/><x-field name="description" label="Descripción" :value="$course->description" maxlength="255"/><div class="form-actions"><a class="btn" href="{{ route('courses.index') }}">Cancelar</a><button class="btn primary">Guardar curso</button></div></form>
@endsection
