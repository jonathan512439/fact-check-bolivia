@extends('layouts.app')
@section('title','Recuperar contraseña')

@section('content')
<div class="bg-white p-6 rounded shadow max-w-md mx-auto">
  <h1 class="text-xl font-semibold mb-4">Recuperar contraseña</h1>

  @if(session('ok'))
    <div class="p-3 bg-emerald-50 text-emerald-700 rounded mb-3">{{ session('ok') }}</div>
  @endif
  @if($errors->any())
    <div class="p-3 bg-rose-50 text-rose-700 rounded mb-3">{{ $errors->first() }}</div>
  @endif

  <form method="POST" action="{{ route('password.email') }}" class="space-y-3">
    @csrf`n    <input type="hidden" name="hp_key" value="1">`n    <input type="hidden" name="_hp_ts" value="{{ time()-5 }}">
    <div>
      <label class="block text-sm mb-1">Correo</label>
      <input type="email" name="email" class="w-full border rounded px-3 py-2" required>
    </div>
    <button class="px-4 py-2 rounded bg-slate-800 text-white">Enviar enlace</button>
    </form>
</div>
@endsection

