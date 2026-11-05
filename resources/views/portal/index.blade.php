@extends('layouts.app')
@section('title', 'Portal de familias')
@section('content')
<div class="page-heading"><div><p class="eyebrow">COLEGIO Y FAMILIA, CONECTADOS</p><h1>Bienvenido, {{ auth()->user()->name }}</h1><p>Consulta la información de los alumnos vinculados a tu cuenta.</p></div></div>
<div class="cards-grid">@forelse($students as $student)<article class="panel classroom-card"><span class="badge">ALUMNO</span><h2>{{ $student->full_name }}</h2><p class="muted">{{ $student->document }}</p>@foreach($student->enrollments->sortByDesc('id')->take(1) as $item)<p>{{ $item->academicYear->name }} · {{ $item->classroom->label }}</p>@endforeach<a class="btn primary" href="{{ route('portal.show', $student) }}">Consultar información →</a></article>@empty<div class="panel empty">Todavía no tienes alumnos vinculados. Solicita al administrador del colegio que configure tu acceso.</div>@endforelse</div>
@endsection

