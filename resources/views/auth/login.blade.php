<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Notaría 36 · Iniciar sesión</title>
    <meta name="theme-color" content="#a82448">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    <style>
        .auth-wrap { min-height: 100vh; display: grid; place-items: center; background: #f6f4f4; padding: 24px; }
        .auth-card { width: 100%; max-width: 400px; background: #fff; border: 1px solid #e8e3e5; border-radius: 14px;
            overflow: hidden; box-shadow: 0 10px 40px rgba(40,20,28,.08); }
        .auth-logo { padding: 30px 28px 10px; text-align: center; }
        .auth-logo img { max-width: 220px; height: auto; }
        .auth-body { padding: 18px 28px 28px; display: grid; gap: 14px; }
        .auth-body label { font-size: 13px; font-weight: 700; color: #4a4245; display: grid; gap: 6px; }
        .auth-body .remember { flex-direction: row; align-items: center; font-weight: 400; gap: 8px; }
        .auth-foot { text-align: center; color: #8b8386; font-size: 11px; padding-bottom: 20px; }
    </style>
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo">
            <img src="{{ asset('logo.png') }}" alt="Notaría Pública 36">
        </div>
        <form class="auth-body" method="post" action="{{ route('login') }}">
            @csrf
            <h1 style="font-size:20px;margin:0 0 2px">Iniciar sesión</h1>
            @if ($errors->any())
                <div class="alert alert-danger" role="alert" style="margin:0">{{ $errors->first() }}</div>
            @endif
            <label>Correo electrónico
                <input name="email" type="email" class="form-control" required autofocus value="{{ old('email') }}">
            </label>
            <label>Contraseña
                <input name="password" type="password" class="form-control" required>
            </label>
            <label class="remember">
                <input type="checkbox" name="remember" value="1"> Mantener sesión iniciada
            </label>
            <button class="btn-cauce primary" type="submit" style="justify-content:center">Entrar</button>
        </form>
        <div class="auth-foot">Notaría Pública 36 · Gestión de expedientes</div>
    </div>
</div>
</body>
</html>
