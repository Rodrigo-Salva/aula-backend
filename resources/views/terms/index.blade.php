@extends('layouts.app')
@section('title', 'Bimestres y requisitos')
@section('content')
<div class="page-heading">
    <div>
        <a class="back-link" href="{{ route('years.index') }}">← Años escolares</a>
        <p class="eyebrow">CIERRE ACADÉMICO</p>
        <h1>{{ $year->name }} · Bimestres</h1>
        <p>Las notas solo se editan mientras el bimestre está abierto. Las familias ven únicamente los bimestres publicados.</p>
    </div>
</div>
<div class="cards-grid">
@foreach($year->terms as $term)
    <article class="panel classroom-card">
        <div class="row-between">
            <h2>{{ $term->name }}</h2>
            <span class="badge {{ $term->status === 'published' ? 'green-badge' : ($term->status === 'closed' ? 'gray-badge' : '') }}">{{ App\Models\AcademicTerm::STATUSES[$term->status] }}</span>
        </div>
        <form method="post" action="{{ route('terms.dates', $term) }}" class="module-form">
            @csrf @method('PUT')
            <label class="field"><span>Inicio</span><input type="date" name="starts_on" value="{{ $term->starts_on->format('Y-m-d') }}" required @disabled($term->status !== 'open')></label>
            <label class="field"><span>Fin</span><input type="date" name="ends_on" value="{{ $term->ends_on->format('Y-m-d') }}" required @disabled($term->status !== 'open')></label>
            @if($term->status === 'open')<button class="btn">Guardar fechas</button>@else<p class="muted">Reabre el bimestre para cambiar sus fechas.</p>@endif
        </form>
        <form method="post" action="{{ route('terms.status', $term) }}" class="module-form">
            @csrf @method('PUT')
            <label class="field"><span>Cambiar estado</span><select name="status">@foreach(App\Models\AcademicTerm::STATUSES as $value => $label)<option value="{{ $value }}" @selected($term->status === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="field"><span>Motivo (obligatorio al reabrir)</span><input name="reason" maxlength="500"></label>
            <button class="btn primary">Aplicar estado</button>
        </form>
        @if($term->change_reason)<p class="muted module-section">Último motivo: {{ $term->change_reason }}</p>@endif
    </article>
@endforeach
</div>
<section class="panel form-panel module-section">
    <h2>Documentos obligatorios por nivel</h2>
    <p class="muted">Con política provisional se permite matricular y queda una alerta. Con política de bloqueo, la matrícula exige documentos aprobados.</p>
    <form method="post" action="{{ route('requirements.update', $year) }}">
        @csrf @method('PUT')
        <div class="requirements-grid">
        @foreach(['Inicial','Primaria','Secundaria'] as $level)
            <fieldset class="course-picker"><legend>{{ $level }}</legend>
            @foreach(App\Models\StudentDocument::KINDS as $kind => $label)
                <label class="check-row"><input type="checkbox" name="requirements[{{ $level }}][]" value="{{ $kind }}" @checked($year->documentRequirements->where('level', $level)->pluck('kind')->contains($kind))> {{ $label }}</label>
            @endforeach
            </fieldset>
        @endforeach
        </div>
        <button class="btn primary module-section">Guardar requisitos</button>
    </form>
</section>
@endsection

