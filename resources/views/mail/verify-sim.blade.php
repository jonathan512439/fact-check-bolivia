<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Verificación de correo</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
</head>
<body style="margin:0; padding:0; background:#f1f5f9; font-family: Arial, Helvetica, sans-serif;">

  <!-- Contenedor principal -->
  <div style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:8px; overflow:hidden; border:1px solid #e2e8f0;">

    <!-- Header con logo -->
    <div style="background:#0f172a; padding:20px; text-align:center;">
      <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name') }}" style="height:50px; margin-bottom:10px;">
      <h1 style="margin:0; font-size:20px; color:#ffffff;">{{ config('app.name') }}</h1>
    </div>

    <!-- Cuerpo del correo -->
    <div style="padding:24px; color:#334155;">
      <h2 style="margin-top:0; font-size:18px; color:#0f172a;">Verifica tu correo electrónico</h2>
      <p style="margin:0 0 16px;">
        Hola <strong>{{ $user->name ?? 'usuario' }}</strong>,
        gracias por registrarte en <strong>{{ config('app.name') }}</strong>.
        Por favor confirma tu dirección de correo para completar tu registro.
      </p>

      <p style="text-align:center; margin:24px 0;">
        <a href="{{ $verifyUrl }}"
           style="display:inline-block; background:#2563eb; color:#ffffff; text-decoration:none; font-size:16px; padding:12px 24px; border-radius:6px; font-weight:bold;">
          Verificar ahora
        </a>
      </p>

      <p style="margin:16px 0 0; font-size:14px; color:#475569;">
        Si el botón no funciona, copia y pega este enlace en tu navegador:<br>
        <span style="word-break:break-all; color:#2563eb;">{{ $verifyUrl }}</span>
      </p>
    </div>

    <!-- Footer -->
    <div style="background:#f8fafc; padding:16px; text-align:center; font-size:12px; color:#64748b;">
      Este enlace es válido por <strong>60 minutos</strong>.<br>
      &copy; {{ date('Y') }} {{ config('app.name') }}. Todos los derechos reservados.
    </div>
  </div>
</body>
</html>
