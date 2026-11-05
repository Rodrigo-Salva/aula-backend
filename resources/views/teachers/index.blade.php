@extends('layouts.app')
@section('title', 'Docentes')
@section('content')
<div class="page-heading"><div><p class="eyebrow">EQUIPO ACADÉMICO</p><h1>Docentes</h1><p>Ficha de contacto, especialidad y clases asignadas.</p></div><a class="btn primary" href="{{ route('teachers.create') }}">＋ Registrar docente</a></div><section class="panel table-wrap"><table><thead><tr><th>Docente</th><th>Especialidad</th><th>Contacto</th><th>Clases</th><th>Estado</th><th></th></tr></thead><tbody>@forelse($teachers as $teacher)<tr><td><strong>{{ $teacher->name }}</strong><small>{{ $teacher->document }}</small></td><td>{{ $teacher->specialty ?: '—' }}</td><td>{{ $teacher->phone }}<small>{{ $teacher->email }}</small></td><td>{{ $teacher->lessons_count }}</td><td>{{ $teacher->active ? 'Activo' : 'Inactivo' }}</td><td><a class="link" href="{{ route('teachers.edit', $teacher) }}">Editar →</a></td></tr>@empty<tr><td colspan="6" class="empty">Registra al equipo docente para asignar sus clases.</td></tr>@endforelse</tbody></table>{{ $teachers->links() }}</section>
@endsection

