@extends('layouts.app')
@section('title','Entrar')

@section('content')
<div class="max-w-md mx-auto bg-white p-6 rounded shadow">
  <h1 class="text-xl font-semibold mb-4">Entrar</h1>
  <form method="POST" action="{{ url('/login') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="hp_key" value="1">
    <input type="hidden" name="_hp_ts" value="{{ time()-5 }}">
    <div>
      <label class="block text-sm">Email</label>
      <input type="email" name="email" value="{{ old('email') }}" required class="w-full border rounded px-3 py-2">
    </div>
    <div>
      <label class="block text-sm">Contraseña</label>
      <input type="password" name="password" required class="w-full border rounded px-3 py-2">
    </div>
    <div class="flex items-center justify-between">
      <label class="inline-flex items-center gap-2 text-sm">
        <input type="checkbox" name="remember" class="border">
        Recordarme
      </label>
      <button class="px-4 py-2 bg-slate-800 text-white rounded">Entrar</button>
    </div>
  </form>
  <div class="mt-3 text-sm">
    <a class="underline text-slate-600" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
  </div>
  <div class="mt-2 text-sm">
    <a class="underline text-slate-600" href="{{ route('register') }}">Crear cuenta</a>
  </div>
  
</div>
@endsection

