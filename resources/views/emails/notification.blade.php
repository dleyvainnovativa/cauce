<!doctype html>
<html lang="es-MX">
<body style="margin:0;background:#f3f5f0;font-family:Arial,sans-serif;color:#24352e">
<div style="max-width:560px;margin:24px auto;background:#fff;border:1px solid #dce4db;border-radius:12px;overflow:hidden">
    <div style="background:#a82448;color:#fff;padding:18px 24px;font-family:'Inter',Arial,sans-serif;font-weight:700;font-size:20px">Notaría 36</div>
    <div style="padding:24px">
        <h1 style="font-family:Georgia,serif;font-size:20px;margin:0 0 12px;color:#22382e">{{ $title }}</h1>
        <p style="font-size:14px;line-height:1.5;color:#3a4a42;margin:0 0 20px">{{ $body }}</p>
        @if ($url)
            <a href="{{ url($url) }}" style="display:inline-block;background:#a82448;color:#fff;text-decoration:none;padding:11px 18px;border-radius:7px;font-weight:700;font-size:14px">Abrir expediente</a>
        @endif
    </div>
    <div style="padding:14px 24px;border-top:1px solid #edf0ed;color:#687970;font-size:11px">Notaría Pública 36 · Gestión de expedientes</div>
</div>
</body>
</html>
