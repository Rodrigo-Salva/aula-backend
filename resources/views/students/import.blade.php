@extends('layouts.app')
@section('title', 'Importar alumnos')
@section('content')
<div class="page-heading"><div><a class="back-link" href="{{ route('students.index') }}">← Alumnos</a><h1>Importar alumnos desde CSV</h1><p>Hasta 1000 filas. La operación es completa: si una fila falla, no se registra ninguna.</p></div><a class="btn" href="{{ route('students.import.template') }}">Descargar plantilla</a></div>
<form class="panel form-panel" method="post" enctype="multipart/form-data" action="{{ route('students.import.store') }}">@csrf<label class="field"><span>Archivo CSV *</span><input type="file" name="file" accept=".csv,.txt" required></label><div class="alert">Usa fechas AAAA-MM-DD y no cambies los encabezados. Se aceptan separadores punto y coma o coma.</div><button class="btn primary">Validar e importar</button></form>
@endsection
