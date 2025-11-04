@extends('layouts.app')
@section('title','Dashboard')

@section('content')
<h1 class="text-2xl font-semibold mb-4">Dashboard</h1>

<div class="mt-6">
  <a href="{{ route('dataset.latest.download') }}"
     class="inline-block px-4 py-2 bg-slate-800 text-white rounded hover:bg-slate-900">
     Descargar dataset más reciente (CSV)
  </a>
</div>


<div class="grid md:grid-cols-3 gap-4">
  <div class="bg-white p-4 rounded shadow">
    <div class="text-xs uppercase text-slate-600">Noticias (total)</div>
    <div class="text-2xl font-bold">{{ $cards['total_news'] }}</div>
  </div>
  <div class="bg-white p-4 rounded shadow">
    <div class="text-xs uppercase text-slate-600">Noticias (24h)</div>
    <div class="text-2xl font-bold">{{ $cards['news_24h'] }}</div>
  </div>
  <div class="bg-white p-4 rounded shadow">
    <div class="text-xs uppercase text-slate-600">Votos (24h)</div>
    <div class="text-2xl font-bold">{{ $cards['votes_24h'] }}</div>
  </div>

  <div class="bg-white p-4 rounded shadow">
    <div class="text-xs uppercase text-slate-600">% Comunidad</div>
    <div class="text-2xl font-bold">{{ $cards['community_pct'] }}%</div>
  </div>
  <div class="bg-white p-4 rounded shadow">
    <div class="text-xs uppercase text-slate-600">% Cobertura ML</div>
    <div class="text-2xl font-bold">{{ $cards['ml_coverage_pct'] }}%</div>
  </div>
  <div class="bg-white p-4 rounded shadow">
    <div class="text-xs uppercase text-slate-600">Horas prom. a 50 votos</div>
    <div class="text-2xl font-bold">
      {{ $cards['avg_time_to_50'] !== null ? $cards['avg_time_to_50'].' h' : '—' }}
    </div>
  </div>
</div>

<div class="grid md:grid-cols-2 gap-4 mt-6">
  <div class="bg-white p-4 rounded shadow">
    <div class="font-semibold mb-2">Noticias por día (7d)</div>
    <canvas id="chartNews"></canvas>
  </div>
  <div class="bg-white p-4 rounded shadow">
    <div class="font-semibold mb-2">Votos por día (7d)</div>
    <canvas id="chartVotes"></canvas>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const newsData  = @json($series['news_daily']);
const votesData = @json($series['votes_daily']);

function simpleLine(ctx, data, label) {
  const labels = data.map(x => x.date);
  const counts = data.map(x => x.count);
  return new Chart(ctx, {
    type: 'line',
    data: { labels, datasets: [{ label, data: counts, tension: 0.3 }] },
    options: { responsive: true, scales: { y: { beginAtZero: true } } }
  });
}

simpleLine(document.getElementById('chartNews'), newsData, 'Noticias');
simpleLine(document.getElementById('chartVotes'), votesData, 'Votos');
</script>
@endsection
