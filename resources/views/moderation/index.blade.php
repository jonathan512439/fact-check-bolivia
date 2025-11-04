@extends('layouts.app')
@section('title','Moderación')

@section('content')
<h1 class="text-2xl font-semibold mb-4">Moderación — Cuarentena</h1>

<form method="GET" class="mb-4 flex gap-3">
  <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar…" class="border rounded px-3 py-2">
  <button class="px-4 py-2 bg-slate-800 text-white rounded">Buscar</button>
  </form>

<div class="grid md:grid-cols-2 gap-4">
  @forelse($news as $n)
    <a href="{{ route('mod.show',$n->id) }}" class="block bg-white p-4 rounded shadow hover:shadow-md">
      <div class="text-xs text-slate-500 flex justify-between">
        <span>ID #{{ $n->id }}</span>
        <span>Votos: {{ $n->total_votes }}</span>
      </div>
      <h2 class="mt-1 font-semibold">{{ \Illuminate\Support\Str::limit($n->titulo, 120) }}</h2>
      <p class="text-sm text-slate-700 mt-2">{{ \Illuminate\Support\Str::limit($n->texto, 160) }}</p>
    </a>
  @empty
    <div class="col-span-2 text-slate-600">No hay elementos en cuarentena.</div>
  @endforelse
</div>

<div class="mt-6">
  {{ $news->links() }}
</div>
@endsection

