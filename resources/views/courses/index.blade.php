@extends('layouts.app')
@section('title', 'Cursos')
@section('content')
<div class="page-heading"><div><p class="eyebrow">PLAN DE ESTUDIOS</p><h1>Cursos</h1><p>Las áreas que acompañan el aprendizaje de tus alumnos.</p></div><a class="btn primary" href="{{ route('courses.create') }}">＋ Nuevo curso</a></div><section class="panel table-wrap"><table><thead><tr><th>Curso</th><th>Descripción</th><th>Secciones asignadas</th><th></th></tr></thead><tbody>@forelse($courses as $course)<tr><td><strong>{{ $course->name }}</strong></td><td>{{ $course->description ?: '—' }}</td><td>{{ $course->classrooms_count }}</td><td><a class="link" href="{{ route('courses.edit', $course) }}">Editar →</a></td></tr>@empty<tr><td colspan="4" class="empty">Agrega cursos y asígnalos desde Grados y secciones.</td></tr>@endforelse</tbody></table></section>
@endsection
