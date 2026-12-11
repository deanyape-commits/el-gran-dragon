<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Ingresar — Panel El Gran Dragón</title>
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('img/favicon-48.png') }}">
    <link rel="preload" href="{{ asset('fonts/poppins-400-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler-icons.min.css') }}?v=3.57.0">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>
<section class="login-page">
    <form class="login-card" method="POST" action="{{ route('admin.login.store') }}">
        @csrf
        <img src="{{ asset('img/logo.webp') }}" alt="">
        <h1 class="display">Panel del Dragón</h1>
        <p>Acceso solo para administradores</p>

        <label for="email">Correo</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        @error('email')<span class="field-error">{{ $message }}</span>@enderror

        <label for="password">Contraseña</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">
        @error('password')<span class="field-error">{{ $message }}</span>@enderror

        <label class="check"><input type="checkbox" name="recordar" value="1"> Mantener sesión iniciada</label>

        <button class="btn btn-primary">Ingresar</button>
    </form>
</section>
</body>
</html>
