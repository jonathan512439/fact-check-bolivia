@extends('layouts.app')
@section('title','Crear cuenta')

@section('content')
<div class="max-w-md mx-auto bg-white p-6 rounded shadow">
  <h1 class="text-xl font-semibold mb-4">Crear cuenta</h1>
  <form method="POST" action="{{ url('/register') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="hp_key" value="1">
    <input type="hidden" name="_hp_ts" value="{{ time()-5 }}">
    <div>
      <label class="block text-sm">Nombre</label>
      <input type="text" name="name" value="{{ old('name') }}" required class="w-full border rounded px-3 py-2">
    </div>
    <div>
      <label class="block text-sm">Email</label>
      <input type="email" name="email" value="{{ old('email') }}" required class="w-full border rounded px-3 py-2">
    </div>
    <div>
      <label class="block text-sm">Contraseña</label>
      <input type="password" name="password" required class="w-full border rounded px-3 py-2">
    </div>
    <button class="px-4 py-2 bg-slate-800 text-white rounded">Crear cuenta</button>
  </form>
  <div class="mt-2 text-sm">
    <a class="underline text-slate-600" href="{{ route('login') }}">¿Ya tienes cuenta? Entrar</a>
  </div>
</div>
@endsection

