@extends('layouts.app')
@section('title', 'Nueva matrícula')
@section('content')
<div class="page-heading"><div><a class="back-link" href="{{ route('enrollments.index') }}">← Matrículas</a><h1>Un lugar en el aula</h1><p>Selecciona al alumno y la sección para confirmar su matrícula.</p></div></div>
<div class="dashboard-grid">
<form class="panel form-panel" method="post" action="{{ route('enrollments.store') }}">
    @csrf
    <h2>01 · Selecciona al alumno</h2>
    <label class="field"><span>Alumno *</span><select name="student_id" required><option value="">Selecciona un alumno activo</option>@foreach($students as $student)<option value="{{ $student->id }}" @selected(old('student_id', request('student')) == $student->id)>{{ $student->full_name }} · {{ $student->document }}</option>@endforeach</select></label>
    <a class="link" href="{{ route('students.create') }}">＋ Registrar un alumno nuevo</a>
    <h2 class="section-divider">02 · Elige su sección</h2>
    <label class="field"><span>Año escolar y sección *</span><select name="classroom_id" required><option value="">Selecciona una sección disponible</option>@foreach($classrooms as $classroom)<option value="{{ $classroom->id }}" @selected(old('classroom_id') == $classroom->id) @disabled($classroom->occupied >= $classroom->capacity)>{{ $classroom->academicYear->name }} · {{ $classroom->label }} · {{ max(0, $classroom->capacity - $classroom->occupied) }} vacantes</option>@endforeach</select></label>
    <x-field name="enrolled_on" label="Fecha efectiva de matrícula" type="date" :value="old('enrolled_on', now()->toDateString())" required max="{{ now()->toDateString() }}"/>
    <label class="field"><span>Observaciones (opcional)</span><textarea name="notes" rows="3" maxlength="2000" placeholder="Información adicional de la matrícula">{{ old('notes') }}</textarea></label>
    <div class="form-actions"><a class="btn" href="{{ route('enrollments.index') }}">Cancelar</a><button class="btn primary">Confirmar matrícula →</button></div>
</form>
<aside class="info-card"><x-icon name="book"/><h2>Antes de confirmar</h2><p>Verifica el documento del alumno y sus datos de contacto.</p><p>Solo se permite una matrícula por alumno en cada año escolar.</p><p>Si faltan documentos, se aplicará la política configurada por el colegio.</p></aside>
</div>
@endsection

