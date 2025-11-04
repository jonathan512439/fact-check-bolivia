@extends('layouts.app')
@section('title','Verificar correo')

@section('content')
<div class="bg-white p-6 rounded shadow max-w-lg mx-auto">
  <h1 class="text-xl font-semibold mb-2">Verificación de correo</h1>
  <p class="text-slate-700">Se envió un enlace de verificación a tu correo. Si no lo recibiste, puedes solicitar otro.</p>

  <form method="POST" action="{{ route('verification.send') }}" class="mt-4">
    @csrf
    <button class="px-4 py-2 rounded bg-slate-800 text-white">Reenviar verificación</button>
  </form>
</div>
@endsection
