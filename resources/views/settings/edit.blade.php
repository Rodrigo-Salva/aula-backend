@extends('layouts.app')
@section('title', 'Mi colegio')
@section('content')
<div class="page-heading"><div><p class="eyebrow">IDENTIDAD DEL COLEGIO</p><h1>Mi colegio</h1><p>Personaliza el nombre, los datos de contacto y la apariencia.</p></div></div>
<form class="panel form-panel" method="post" enctype="multipart/form-data" action="{{ route('settings.update') }}">@csrf @method('PUT')
    <div class="form-grid">
        <x-field name="name" label="Nombre del colegio" :value="$settings->name" required maxlength="100"/>
        <x-field name="phone" label="Teléfono" :value="$settings->phone" maxlength="30"/>
        <x-field name="address" label="Dirección" :value="$settings->address" maxlength="255"/>
        <x-field name="accent" label="Color principal" type="color" :value="$settings->accent" required/>
        <label class="field"><span>Política de documentos</span><select name="document_policy" required><option value="provisional" @selected(old('document_policy', $settings->document_policy ?? 'provisional') === 'provisional')>Permitir matrícula provisional</option><option value="block" @selected(old('document_policy', $settings->document_policy) === 'block')>Bloquear si faltan documentos</option></select></label>
        <x-field name="provisional_days" label="Días para regularizar" type="number" :value="$settings->provisional_days ?? 30" min="1" max="180" required/>
        <label class="field"><span>Logo PNG o JPG · máximo 2 MB</span><input name="logo" type="file" accept=".png,.jpg,.jpeg"></label>
        @if($settings->logo_path)<img class="logo-preview" src="{{ route('school.logo') }}" alt="Logo actual del colegio">@endif
    </div><button class="btn primary">Guardar configuración</button>
</form>
@endsection

