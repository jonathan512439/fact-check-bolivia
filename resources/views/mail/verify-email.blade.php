@php
    $appName = config('app.name');
    $logoUrl = asset('images/logo.png'); // coloca tu logo en public/images/logo.png
@endphp

@component('mail::message')
<div style="text-align:center; margin-bottom: 12px;">
  <img src="{{ $logoUrl }}" alt="{{ $appName }}" style="height:48px;">
</div>

# Verifica tu correo

Hola **{{ $user->name ?? 'usuario' }}**,
gracias por registrarte en **{{ $appName }}**. Para completar tu registro, confirma tu dirección de correo electrónico.

@component('mail::button', ['url' => $verifyUrl, 'color' => 'primary'])
Verificar ahora
@endcomponent

Si el botón no funciona, copia y pega este enlace en tu navegador:

{{ $verifyUrl }}

> Este enlace es válido por **60 minutos**.

Gracias,<br>
El equipo de {{ $appName }}

{{-- Opcional: línea de ayuda --}}
@slot('subcopy')
Si no creaste esta cuenta, puedes ignorar este correo.
@endslot
@endcomponent
