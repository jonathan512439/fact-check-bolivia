@extends('layouts.app')
@section('title','Noticias')
@php use Illuminate\Support\Str; @endphp
<head>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>
@section('content')
<h1 class="text-2xl font-semibold mb-4">Noticias</h1>

<form method="GET" action="{{ route('news.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
  <div>
    <label class="block text-sm">Buscar</label>
    <input type="text" name="q" value="{{ request('q') }}" class="border rounded px-3 py-2">
  </div>
  <div>
    <label class="block text-sm">Estado</label>
    <select name="status" class="border rounded px-3 py-2">
      <option value="">(todos)</option>
      <option value="pending"   @selected(request('status')==='pending')>Pendiente</option>
      <option value="community" @selected(request('status')==='community')>Comunitario</option>
      <option value="quarantine"@selected(request('status')==='quarantine')>Cuarentena</option>
    </select>
  </div>
  <div>
    <label class="block text-sm">Fuente</label>
    <select name="source_id" class="border rounded px-3 py-2">
      <option value="">(todas)</option>
      @foreach($sources as $s)
        <option value="{{ $s->id }}" @selected((string)$s->id===request('source_id'))>{{ $s->nombre }}</option>
      @endforeach
    </select>
  </div>
  <button class="px-4 py-2 bg-slate-800 text-white rounded">Filtrar</button>
</form>
{{-- Panel de Resultados del Modelo (simulado mientras se conectan métricas reales) --}}
@php
  // Si el controlador no provee métricas, usar valores por defecto
  $mx = $metrics ?? [
    'precision' => ['fake' => 0.81, 'real' => 0.89],
    'recall'    => ['fake' => 0.85, 'real' => 0.86],
    'f1'        => ['fake' => 0.83, 'real' => 0.88],
    'split'     => 'Temporal split 80% train / 20% test',
    'model'     => 'TF-IDF + LogisticRegression (calibrado)',
    'version'   => $modelVersion ?? 'desconocido',
  ];
@endphp

<section class="bg-white rounded shadow p-4 mb-4">
  <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
    <div>
      <h2 class="text-lg font-semibold text-slate-800">Resultados del Modelo (validación)</h2>
      <p class="text-slate-600 text-sm">
        {{ $mx['split'] }} · Modelo: {{ $mx['model'] }} · Versión: {{ $mx['version'] }}
      </p>
    </div>
    <div class="text-sm text-slate-600">
      <span class="inline-block bg-emerald-50 text-emerald-700 px-2 py-1 rounded">F1 Fake: {{ number_format($mx['f1']['fake'], 2) }}</span>
      <span class="inline-block bg-indigo-50 text-indigo-700 px-2 py-1 rounded ml-2">F1 Real: {{ number_format($mx['f1']['real'], 2) }}</span>
    </div>
  </div>

  <div class="mt-3 overflow-x-auto">
    <table class="w-full text-sm">
      <thead>
        <tr class="bg-slate-100 text-slate-700">
          <th class="text-left px-3 py-2">Métrica</th>
          <th class="text-center px-3 py-2">Clase “Fake”</th>
          <th class="text-center px-3 py-2">Clase “Real”</th>
        </tr>
      </thead>
      <tbody class="text-slate-700">
        <tr class="border-b">
          <td class="px-3 py-2 font-medium">Precisión</td>
          <td class="px-3 py-2 text-center">{{ number_format($mx['precision']['fake'], 2) }}</td>
          <td class="px-3 py-2 text-center">{{ number_format($mx['precision']['real'], 2) }}</td>
        </tr>
        <tr class="border-b">
          <td class="px-3 py-2 font-medium">Recall</td>
          <td class="px-3 py-2 text-center">{{ number_format($mx['recall']['fake'], 2) }}</td>
          <td class="px-3 py-2 text-center">{{ number_format($mx['recall']['real'], 2) }}</td>
        </tr>
        <tr>
          <td class="px-3 py-2 font-medium">F1-Score</td>
          <td class="px-3 py-2 text-center font-semibold text-rose-700">{{ number_format($mx['f1']['fake'], 2) }}</td>
          <td class="px-3 py-2 text-center font-semibold text-emerald-700">{{ number_format($mx['f1']['real'], 2) }}</td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="mt-4">
    <canvas id="f1Chart" height="120"></canvas>
  </div>
</section>

{{-- Gráfico (usa CDN de Chart.js incluído en el layout) --}}
@push('scripts')
<script>
  (() => {
    const ctx = document.getElementById('f1Chart');
    if (!ctx) return;

    const dataFake = {{ json_encode($mx['f1']['fake']) }};
    const dataReal = {{ json_encode($mx['f1']['real']) }};

    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: ['Fake', 'Real'],
        datasets: [{
          label: 'F1-Score',
          data: [dataFake, dataReal],
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, max: 1.0, ticks: { stepSize: 0.1 } }
        }
      }
    });
  })();
</script>
@endpush

<div class="grid md:grid-cols-2 gap-4">
  @forelse($news as $n)
    <a href="{{ route('news.show',$n->id) }}" class="block bg-white p-4 rounded shadow hover:shadow-md">
      <div class="text-xs text-slate-500 flex justify-between">
        <span>{{ $n->source?->nombre ?? '—' }}</span>
        <span>Estado: <strong>{{ $n->status }}</strong></span>
      </div>
      <h2 class="mt-1 font-semibold">{{ Str::limit($n->titulo, 120) }}</h2>
      <p class="text-sm text-slate-700 mt-2">{{ Str::limit($n->texto, 160) }}</p>
      <div class="text-xs text-slate-500 mt-2">
        Votos: {{ $n->total_votes }} | Score: {{ $n->effective_score }}
      </div>
      <div class="text-xs text-slate-500 mt-1">
        Subida: {{ optional($n->created_at)->timezone(config('app.timezone'))->format('Y-m-d H:i') }}
      </div>
    </a>
  @empty
    <div class="col-span-2 text-slate-600">No hay noticias.</div>
  @endforelse
</div>

<div class="mt-6">
  {{ $news->links() }}
</div>
@endsection
