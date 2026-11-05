@extends('layouts.app')
@section('title', 'Libreta de notas')
@section('content')
<div class="page-heading no-print"><div><h1>Libreta de notas</h1><p>Resumen por bimestre y asistencia registrada.</p></div><button class="btn primary" data-print>Imprimir / Guardar PDF</button></div>
<article class="panel receipt"><div class="receipt-header"><div><p class="eyebrow">{{ $school?->name ?? 'Colegio' }}</p><h2>{{ $enrollment->student->full_name }}</h2><p>{{ $enrollment->academicYear->name }} · {{ $enrollment->classroom->label }}</p></div><strong>{{ $enrollment->code }}</strong></div>
@php($courses = $enrollment->classroom->courses->merge($enrollment->grades->pluck('course'))->unique('id')->sortBy('name'))
<div class="table-wrap module-section"><table><thead><tr><th>Curso</th>@foreach($visibleTerms as $visibleTerm)<th>{{ $visibleTerm->number }}.º bim.</th>@endforeach</tr></thead><tbody>@forelse($courses as $course)<tr><td><strong>{{ $course->name }}</strong></td>@foreach($visibleTerms as $visibleTerm)<td>{{ $enrollment->grades->where('course_id', $course->id)->where('term', $visibleTerm->number)->first()?->mark ?? '—' }}</td>@endforeach</tr>@empty<tr><td colspan="{{ $visibleTerms->count() + 1 }}" class="empty">Sin cursos ni notas publicadas.</td></tr>@endforelse</tbody></table></div>
<p class="muted module-section">AD: logro destacado · A: logro esperado · B: en proceso · C: en inicio. —: sin calificación. No se promedian valores cualitativos.</p>
<h3>Comentarios del período</h3>@forelse($enrollment->grades->whereIn('term', $visibleTerms->pluck('number'))->filter(fn($g) => filled($g->comment)) as $grade)<p><strong>{{ $grade->course->name }} · {{ $grade->term }}.º bimestre:</strong> {{ $grade->comment }}</p>@empty<p class="muted">Sin comentarios publicados.</p>@endforelse
<h3>Asistencia registrada</h3><div class="course-tags">@foreach(App\Models\Attendance::STATUSES as $key => $label)<span>{{ $label }}: {{ $enrollment->attendances->where('status', $key)->count() }}</span>@endforeach</div><p class="muted module-section">Conteos sobre {{ $enrollment->attendances->count() }} días registrados; los días sin registro no se consideran faltas.</p><div class="signatures"><span>Apoderado</span><span>Coordinación académica</span></div></article>
@endsection

