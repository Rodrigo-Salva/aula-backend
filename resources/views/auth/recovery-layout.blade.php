<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="referrer" content="no-referrer"><title>@yield('title') · Aula</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body class="login-page"><main class="login-layout"><section class="login-story"><a class="brand" href="{{ route('login') }}"><span class="brand-mark">a</span><span>aula.</span></a><div><h1>Vuelve a tu colegio.</h1><p>Recupera el acceso a tu cuenta.</p></div></section><section class="login-form">
<h2>@yield('title')</h2>
@if(session('success'))<div role="status" class="alert success">{{ session('success') }}</div>@endif
@if($errors->any())<div role="alert" class="alert error">{{ $errors->first() }}</div>@endif
@yield('form')
<p class="login-help"><a href="{{ route('login') }}">Volver a iniciar sesión</a></p>
</section></main></body></html>
