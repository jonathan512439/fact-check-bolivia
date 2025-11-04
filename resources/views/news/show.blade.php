@extends('layouts.app')
@section('title', $news->titulo)

@section('content')
<article class="bg-white p-6 rounded shadow">
  <div class="flex flex-wrap items-center justify-between text-sm text-slate-600 gap-2">
    <div>Fuente: <strong>{{ $news->source?->nombre ?? '—' }}</strong></div>
    <div>
      Estado:
      <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold
        @if($news->status==='community') bg-emerald-100 text-emerald-800
        @elseif($news->status==='quarantine') bg-amber-100 text-amber-800
        @else bg-slate-200 text-slate-800 @endif">
        {{ $news->status }}
      </span>
    </div>
  </div>

  <h1 class="text-2xl font-bold mt-2">{{ $news->titulo }}</h1>
  <div class="text-xs text-slate-500 mt-1">
    Subida: {{ optional($news->created_at)->timezone(config('app.timezone'))->format('Y-m-d H:i') }}
  </div>

  {{-- Metadatos rápidos --}}
  <div class="mt-3 grid grid-cols-2 md:grid-cols-4 gap-3 text-xs text-slate-600">
    <div class="bg-slate-50 border rounded p-2">
      <div class="uppercase tracking-wide">Votos</div>
      <div class="text-sm font-semibold">{{ $news->total_votes }}</div>
    </div>
    <div class="bg-slate-50 border rounded p-2">
      <div class="uppercase tracking-wide">Score</div>
      <div class="text-sm font-semibold">{{ number_format((float)$news->effective_score, 2) }}</div>
    </div>
    <div class="bg-slate-50 border rounded p-2">
      <div class="uppercase tracking-wide">Longitud texto</div>
      <div class="text-sm font-semibold">{{ mb_strlen((string)$news->texto) }} chars</div>
    </div>
    <div class="bg-slate-50 border rounded p-2">
      <div class="uppercase tracking-wide">ML</div>
      <div class="text-sm">
        @if($news->etiqueta_ml)
          <span class="font-semibold">{{ $news->etiqueta_ml }}</span>
          ({{ $news->confianza_ml }}) · {{ $news->model_version ?? '—' }}
        @else
          <span class="italic text-slate-500">sin predicción</span>
        @endif
      </div>
    </div>
  </div>

  {{-- Contenido --}}
  <div class="mt-4 prose max-w-none">
    <p class="whitespace-pre-line">{{ $news->texto }}</p>
  </div>

  <div class="mt-4 text-sm text-slate-600">
    @if($news->enlace)
      <a class="text-blue-600 hover:underline" href="{{ $news->enlace }}" target="_blank" rel="noopener">
        Ver fuente original
      </a>
    @endif
  </div>

  {{-- Acciones de usuario --}}
  <div class="mt-6 flex flex-wrap items-center gap-3">
    @auth
      @if($userVoted)
        <div class="px-3 py-1 rounded bg-slate-200 text-slate-700">Ya votaste</div>
      @else
        <form method="POST" action="{{ route('news.vote', $news->id) }}">
          @csrf
          <input type="hidden" name="_hp_ts" value="">
          <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
          <input type="hidden" name="valor" value="1">
          <button class="px-4 py-2 rounded bg-emerald-600 text-white hover:bg-emerald-700">Votar Real</button>
        </form>
        <form method="POST" action="{{ route('news.vote', $news->id) }}">
          @csrf
          <input type="hidden" name="_hp_ts" value="">
          <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
          <input type="hidden" name="valor" value="0">
          <button class="px-4 py-2 rounded bg-rose-600 text-white hover:bg-rose-700">Votar Fake</button>
        </form>
      @endif

      <form method="POST" action="{{ route('news.predict', $news->id) }}">
        @csrf
        <input type="hidden" name="_hp_ts" value="">
        <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
        <button class="px-4 py-2 rounded bg-indigo-600 text-white hover:bg-indigo-700">Predecir (ML)</button>
      </form>
    @else
      <a href="{{ route('login') }}" class="px-4 py-2 rounded bg-slate-800 text-white">Entrar para votar</a>
    @endauth
  </div>

  {{-- Acciones administrativas: hidratar cuerpo (solo admin) --}}
  @auth
    @if(auth()->user()?->rol === 'admin')
      <div class="mt-6 p-4 border rounded bg-slate-50">
        <div class="text-sm font-semibold mb-2">Acciones administrativas</div>
        <div class="flex flex-wrap items-center gap-3">
          <form method="POST" action="{{ route('news.hydrate', $news->id) }}">
            @csrf
            <input type="hidden" name="_hp_ts" value="">
            <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
            <button class="px-3 py-2 rounded border hover:bg-white">Extraer cuerpo (readability)</button>
          </form>

          <form method="POST" action="{{ route('news.predict', $news->id) }}">
            @csrf
            <input type="hidden" name="_hp_ts" value="">
            <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
            <button class="px-3 py-2 rounded border hover:bg-white">Reintentar predicción ML</button>
          </form>
        </div>
        <div class="text-xs text-slate-600 mt-3">
          Consejo: usa “Extraer cuerpo” si el texto es corto o viene del resumen del RSS.
        </div>
      </div>
    @endif
  @endauth
</article>

<section class="mt-6">
  <h2 class="text-lg font-semibold mb-2">Historial de votos (recientes)</h2>
  <div class="bg-white p-4 rounded shadow">
    @forelse($news->votes as $v)
      <div class="flex items-center justify-between border-b last:border-0 py-2">
        <div class="text-sm">Usuario #{{ $v->user_id }}</div>
        <div class="text-sm font-semibold">{{ $v->valor ? 'Real' : 'Fake' }}</div>
        <div class="text-xs text-slate-500">{{ $v->created_at }}</div>
      </div>
    @empty
      <div class="text-slate-600">Sin votos todavía.</div>
    @endforelse
  </div>
</section>
@endsection
