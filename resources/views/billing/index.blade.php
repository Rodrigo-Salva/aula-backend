@extends('layouts.app')
@section('title', 'Pagos y pensiones')
@section('content')
<div class="page-heading"><div><p class="eyebrow">CAJA DEL COLEGIO</p><h1>Pagos y pensiones</h1><p>Cuotas, abonos y saldos por alumno. Todos los importes están en soles.</p></div><a class="btn primary" href="{{ route('billing.report') }}">Reporte y cierre de caja</a></div>
<section class="panel"><form class="filters"><label class="search"><span class="sr-only">Buscar alumno</span><input name="q" value="{{ $q }}" placeholder="Nombre o documento del alumno"></label><button class="btn">Buscar</button><a class="link" href="{{ route('billing.index') }}">Limpiar</a></form>
<div class="table-wrap"><table><thead><tr><th>Alumno</th><th>Año / matrícula</th><th>Saldo pendiente</th><th>Saldo vencido</th><th></th></tr></thead><tbody>
@forelse($enrollments as $item)<tr><td><strong>{{ $item->student->full_name }}</strong><small>{{ $item->student->document }}</small></td><td>{{ $item->academicYear->name }}<small>{{ $item->code }} · {{ $item->status === 'active' ? 'Activa' : 'Anulada' }}</small></td><td>S/ {{ number_format($item->charges->sum('balance_cents') / 100, 2) }}</td><td>S/ {{ number_format($item->charges->filter(fn($c) => $c->due_on->lt(today()))->sum('balance_cents') / 100, 2) }}</td><td><a class="link" href="{{ route('billing.show', $item) }}">Ver cuenta →</a></td></tr>
@empty<tr><td class="empty" colspan="5">No hay matrículas para esta búsqueda.</td></tr>@endforelse
</tbody></table></div>{{ $enrollments->links() }}</section>
@endsection

