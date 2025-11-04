@extends('layouts.app')
@section('title', 'Moderar #'.$news->id)

@section('content')
<article class="bg-white p-6 rounded shadow">
  <div class="flex items-center justify-between text-sm text-slate-600">
    <div>ID #{{ $news->id }}</div>
    <div>Estado: <span class="font-semibold">{{ $news->status }}</span></div>
  </div>
  <h1 class="text-2xl font-bold mt-2">{{ $news->titulo }}</h1>

  <div class="mt-3 grid grid-cols-2 md:grid-cols-4 gap-3 text-xs text-slate-600">
    <div class="bg-slate-50 border rounded p-2">
      <div class="uppercase tracking-wide">Votos</div>
      <div class="text-sm font-semibold">{{ $news->total_votes }}</div>
    </div>
    <div class="bg-slate-50 border rounded p-2">
      <div class="uppercase tracking-wide">Score (ponderado)</div>
      <div class="text-sm font-semibold">{{ number_format((float)$eff, 2) }}</div>
    </div>
    <div class="bg-slate-50 border rounded p-2">
      <div class="uppercase tracking-wide">Peso total</div>
      <div class="text-sm font-semibold">{{ number_format((float)$wTotal, 2) }}</div>
    </div>
    <div class="bg-slate-50 border rounded p-2">
      <div class="uppercase tracking-wide">ML</div>
      <div class="text-sm">
        @if($news->etiqueta_ml)
          <span class="font-semibold">{{ $news->etiqueta_ml }}</span>
          ({{ $news->confianza_ml }}) — {{ $news->model_version ?? '—' }}
        @else
          <span class="italic text-slate-500">sin predicción</span>
        @endif
      </div>
    </div>
  </div>

  <div class="mt-4 prose max-w-none">
    <p class="whitespace-pre-line">{{ $news->texto }}</p>
  </div>

  <div class="mt-6 flex flex-wrap items-center gap-3">
    <form method="POST" action="{{ route('mod.decide', $news->id) }}">
      @csrf
      <input type="hidden" name="decision" value="real">
      <button class="px-4 py-2 rounded bg-emerald-600 text-white hover:bg-emerald-700">Marcar Real</button>
    </form>
    <form method="POST" action="{{ route('mod.decide', $news->id) }}">
      @csrf
      <input type="hidden" name="decision" value="fake">
      <button class="px-4 py-2 rounded bg-rose-600 text-white hover:bg-rose-700">Marcar Fake</button>
    </form>
    <form method="POST" action="{{ route('mod.decide', $news->id) }}">
      @csrf
      <input type="hidden" name="decision" value="skip">
      <button class="px-4 py-2 rounded border">Dejar para después</button>
    </form>
  </div>
</article>

<section class="mt-6">
  <h2 class="text-lg font-semibold mb-2">Votos</h2>
  <div class="bg-white p-4 rounded shadow">
    @forelse($news->votes as $v)
      <div class="grid grid-cols-4 gap-2 border-b last:border-0 py-2 text-sm">
        <div>Usr #{{ $v->user_id }}</div>
        <div>{{ $v->valor ? 'Real' : 'Fake' }}</div>
        <div>Peso: {{ $v->weight_at_vote ?? '—' }}</div>
        <div class="text-xs text-slate-500">{{ $v->created_at }}</div>
      </div>
    @empty
      <div class="text-slate-600">Sin votos.</div>
    @endforelse
  </div>
</section>
@endsection

