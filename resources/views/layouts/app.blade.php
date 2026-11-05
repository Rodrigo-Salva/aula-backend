<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#172d28"><title>@yield('title', 'Inicio') · Aula</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"><link rel="stylesheet" href="{{ asset('css/modules.css') }}"><link rel="stylesheet" href="{{ asset('css/finish.css') }}"><script src="{{ asset('js/app.js') }}" defer></script></head>
<body>
@if($school)<style>:root{--green:{{ $school->accent }}}</style>@endif
<a class="skip-link" href="#main">Ir al contenido</a>
<aside class="sidebar">
    <a href="{{ route('dashboard') }}" class="brand"><span class="brand-mark">a</span><span>aula<span class="brand-dot">.</span><small>GESTIÓN ESCOLAR</small></span></a>
    <p class="nav-label">ESPACIO DE TRABAJO</p>
    <nav aria-label="Menú principal">
        <a class="nav-link {{ request()->routeIs('dashboard') ? 'selected' : '' }}" href="{{ route('dashboard') }}"><x-icon name="grid"/> Resumen</a>
        @can('family')<a class="nav-link {{ request()->routeIs('portal.*') ? 'selected' : '' }}" href="{{ route('portal.index') }}"><x-icon name="users"/> Mis alumnos</a>@endcan
        @can('staff')
        <a class="nav-link {{ request()->routeIs('students.*') ? 'selected' : '' }}" href="{{ route('students.index') }}"><x-icon name="users"/> Alumnos</a>
        <a class="nav-link {{ request()->routeIs('enrollments.*', 'promotions.*') ? 'selected' : '' }}" href="{{ route('enrollments.index') }}"><x-icon name="file"/> Matrículas</a>
        <a class="nav-link {{ request()->routeIs('billing.*', 'payments.*') ? 'selected' : '' }}" href="{{ route('billing.index') }}"><x-icon name="file"/> Pagos y pensiones</a>
        @endcan
        @can('academic')
        <a class="nav-link {{ request()->routeIs('attendance.*') ? 'selected' : '' }}" href="{{ route('attendance.index') }}"><x-icon name="calendar"/> Asistencia</a>
        <a class="nav-link {{ request()->routeIs('grades.*') ? 'selected' : '' }}" href="{{ route('grades.index') }}"><x-icon name="book"/> Notas y libretas</a>
        <a class="nav-link {{ request()->routeIs('lessons.*') ? 'selected' : '' }}" href="{{ route('lessons.index') }}"><x-icon name="calendar"/> Horarios</a>
        @endcan
        @can('admin')
        <p class="nav-label">ORGANIZACIÓN ACADÉMICA</p>
        <a class="nav-link {{ request()->routeIs('years.*', 'terms.*', 'requirements.*') ? 'selected' : '' }}" href="{{ route('years.index') }}"><x-icon name="calendar"/> Años escolares</a>
        <a class="nav-link {{ request()->routeIs('classrooms.*') ? 'selected' : '' }}" href="{{ route('classrooms.index') }}"><x-icon name="grid"/> Grados y secciones</a>
        <a class="nav-link {{ request()->routeIs('courses.*') ? 'selected' : '' }}" href="{{ route('courses.index') }}"><x-icon name="book"/> Cursos</a>
        <a class="nav-link {{ request()->routeIs('users.*') ? 'selected' : '' }}" href="{{ route('users.index') }}"><x-icon name="users"/> Usuarios</a>
        <a class="nav-link {{ request()->routeIs('teachers.*') ? 'selected' : '' }}" href="{{ route('teachers.index') }}"><x-icon name="users"/> Docentes</a>
        <a class="nav-link {{ request()->routeIs('audit.*') ? 'selected' : '' }}" href="{{ route('audit.index') }}"><x-icon name="file"/> Auditoría</a>
        <a class="nav-link {{ request()->routeIs('settings.*') ? 'selected' : '' }}" href="{{ route('settings.edit') }}"><x-icon name="grid"/> Mi colegio</a>
        @endcan
    </nav>
    <div class="sidebar-bottom"><span class="status-dot"></span> Todo comienza con aprender.<small>Un nuevo año, nuevas oportunidades.</small></div>
</aside>
<div class="workspace">
    <header class="topbar"><span class="school-identity">@if($school?->logo_path)<img src="{{ route('school.logo') }}" alt="Logo" class="school-logo">@endif {{ $school?->name ?? 'Colegio' }} <span class="muted">/ {{ match(auth()->user()->role) { 'apoderado' => 'Familias', 'docente' => 'Docentes', default => 'Administración' } }}</span></span><div class="account"><a href="{{ route('password.edit') }}" class="avatar" aria-label="Mi cuenta">{{ mb_substr(auth()->user()->name, 0, 1) }}</a><span>{{ auth()->user()->name }}<small>{{ auth()->user()->role_label }}</small></span><form action="{{ route('logout') }}" method="post">@csrf<button class="text-button" type="submit">Salir ↗</button></form></div></header>
    <main id="main">
        @if(session('success'))<div role="status" class="alert success">✓ {{ session('success') }}</div>@endif
        @if($errors->any())<div role="alert" class="alert error"><strong>Revisa los siguientes datos:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
        <footer class="page-footer"><span>Aula · Sistema de matrícula escolar</span><span>{{ now()->format('Y') }}</span></footer>
    </main>
</div>
</body></html>
