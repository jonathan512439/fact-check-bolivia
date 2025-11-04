@extends('layouts.app')
@section('title','Restablecer contraseÃ±a')

@section('content')
<div class="bg-white p-6 rounded shadow max-w-md mx-auto">
  <h1 class="text-xl font-semibold mb-4">Restablecer contraseÃ±a</h1>

  @if($errors->any())
    <div class="p-3 bg-rose-50 text-rose-700 rounded mb-3">{{ $errors->first() }}</div>
  @endif

  <form method="POST" action="{{ route('password.update') }}" class="space-y-3">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div>
      <label class="block text-sm mb-1">Correo</label>
      <input type="email" name="email" class="w-full border rounded px-3 py-2" required>
    </div>
    <div>
      <label class="block text-sm mb-1">Nueva contraseÃ±a</label>
      <input type="password" name="password" class="w-full border rounded px-3 py-2" required>
    </div>
    <div>
      <label class="block text-sm mb-1">Confirmar contraseÃ±a</label>
      <input type="password" name="password_confirmation" class="w-full border rounded px-3 py-2" required>
    </div>
    <button class="px-4 py-2 rounded bg-slate-800 text-white">Restablecer</button>
  </form>
</div>
@endsection

