@extends('layouts.app')
@section('title', 'Constancia de matrícula')
@section('content')
<div class="page-heading no-print">
    <div><a class="back-link" href="{{ route('enrollments.index') }}">← Matrículas</a><h1>Constancia de matrícula</h1><p>La información del alumno y su lugar en el colegio.</p></div>
    <button type="button" class="btn primary" data-print>Imprimir / Guardar PDF ↗</button>
</div>
<article class="panel receipt">
    <div class="receipt-header">
        <div><p class="eyebrow">AULA · GESTIÓN ESCOLAR</p><h2>Constancia de matrícula</h2><p>Año escolar {{ $enrollment->academicYear->name }}</p></div>
        <div><strong class="code">{{ $enrollment->code }}</strong><p><span class="badge {{ $enrollment->status === 'active' ? 'green-badge' : 'gray-badge' }}">{{ $enrollment->status === 'active' ? 'Matrícula activa' : 'Matrícula anulada' }}</span></p></div>
    </div>
    <dl class="details-grid">
        <div><dt>Alumno</dt><dd>{{ $enrollment->student->full_name }}</dd></div>
        <div><dt>Documento</dt><dd>{{ $enrollment->student->document }}</dd></div>
        <div><dt>Nivel, grado y sección</dt><dd>{{ $enrollment->classroom->label }}</dd></div>
        <div><dt>Tutor</dt><dd>{{ $enrollment->classroom->tutor ?: 'Por asignar' }}</dd></div>
        <div><dt>Apoderado</dt><dd>{{ $enrollment->student->guardian_name }}</dd></div>
        <div><dt>Teléfono de contacto</dt><dd>{{ $enrollment->student->guardian_phone }}</dd></div>
        <div><dt>Fecha efectiva</dt><dd>{{ $enrollment->enrolled_on?->format('d/m/Y') }}</dd></div>
        <div><dt>Registrado por</dt><dd>{{ $enrollment->user->name }}</dd></div>
    </dl>
    @if($enrollment->admission_status === 'provisional')
        <div class="alert error"><strong>Expediente provisional.</strong> Faltan: {{ $missingDocuments->map(fn($kind) => App\Models\StudentDocument::KINDS[$kind])->join(', ') ?: 'documentos por validar' }}. Plazo: {{ $enrollment->provisional_until?->format('d/m/Y') }}.</div>
    @else
        <div class="alert success">✓ Expediente documental completo.</div>
    @endif
    <h3>Cursos de la sección</h3>
    <div class="course-tags">@forelse($enrollment->classroom->courses as $course)<span>{{ $course->name }}</span>@empty<p>Sin cursos asignados.</p>@endforelse</div>
    @if($enrollment->notes)<h3>Observaciones</h3><p class="preserve-lines">{{ $enrollment->notes }}</p>@endif
    @if($enrollment->status === 'cancelled')<div class="alert error">Anulada el {{ $enrollment->cancelled_at?->format('d/m/Y H:i') }}. Motivo: {{ $enrollment->cancellation_reason }}</div>@endif
    <div class="signatures"><span>Firma del apoderado</span><span>Secretaría del colegio</span></div>
</article>
<section class="panel form-panel no-print status-panel">
    <h2>{{ $enrollment->status === 'active' ? 'Anular matrícula' : 'Reactivar matrícula' }}</h2>
    <p class="muted">{{ $enrollment->status === 'active' ? 'La anulación libera la vacante y conserva el registro.' : 'La reactivación comprueba que aún existan vacantes y que el año esté abierto.' }}</p>
    <form method="post" action="{{ route('enrollments.update', $enrollment) }}" data-confirm="¿Confirmas el cambio de estado de esta matrícula?">
        @csrf @method('PUT')
        <input type="hidden" name="status" value="{{ $enrollment->status === 'active' ? 'cancelled' : 'active' }}">
        @if($enrollment->status === 'active')<x-field name="reason" label="Motivo de anulación" required maxlength="1000"/>@endif
        <button class="btn {{ $enrollment->status === 'active' ? 'danger' : 'primary' }}">{{ $enrollment->status === 'active' ? 'Anular matrícula' : 'Reactivar matrícula' }}</button>
    </form>
</section>
<div class="actions module-actions no-print">
    <a class="btn" href="{{ route('billing.show', $enrollment) }}">Pagos y pensiones</a>
    <a class="btn" href="{{ route('transfers.create', $enrollment) }}">Trasladar / ver historial</a>
    <a class="btn" href="{{ route('grades.report', $enrollment) }}">Libreta de notas</a>
    <a class="btn" href="{{ route('documents.index', $enrollment->student) }}">Documentos</a>
</div>
@endsection

