<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>@yield('title','FactCheck Bolivia')</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
  <link rel="shortcut icon" type="image/png" href="{{ asset('images/favicon.png') }}">
  @vite(['resources/css/app.css','resources/js/app.js'])
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>
<body class="bg-slate-50 text-slate-900">
  <header class="bg-white shadow">
    <div class="max-w-6xl mx-auto px-4 py-4 flex items-center justify-between">
      <a href="{{ route('home') }}" class="font-bold text-xl">FactCheck</a>
      <nav class="flex items-center gap-4">
        <a href="{{ route('news.index') }}" class="text-slate-700 hover:text-slate-900">Noticias</a>
        @auth
          @can('moderate')
            <a href="{{ route('dashboard') }}" class="text-slate-700 hover:text-slate-900">Panel</a>
            <a href="{{ route('mod.index') }}" class="text-slate-700 hover:text-slate-900">Moderación</a>
            @if (auth()->user()?->rol === 'admin')
              <span class="px-2 py-0.5 text-xs rounded bg-slate-800 text-white">Admin</span>
            @endif
          @endcan
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="px-3 py-1 rounded bg-slate-800 text-white hover:bg-slate-900">Salir</button>
          </form>
        @else
          <a href="{{ route('login') }}" class="px-3 py-1 rounded border">Entrar</a>
          <a href="{{ route('register') }}" class="px-3 py-1 rounded bg-slate-800 text-white">Crear cuenta</a>
        @endauth
      </nav>
    </div>
  </header>

  <main class="max-w-6xl mx-auto px-4 py-6">
    @auth
      @if (! auth()->user()?->hasVerifiedEmail())
        <div class="mb-4 p-3 rounded bg-yellow-100 text-yellow-900 flex items-center justify-between">
          <div>
            Tu correo no estÃ¡ verificado. Revisa tu bandeja o solicita un nuevo enlace.
          </div>
          <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="px-3 py-1 rounded bg-yellow-600 text-white hover:bg-yellow-700">Reenviar verificación</button>
          </form>
        </div>
      @endif
    @endauth

    @if (session('ok'))
      <div class="mb-4 p-3 rounded bg-green-100 text-green-800">{{ session('ok') }}</div>
    @endif
    @if (isset($errors) && $errors->any())
      <div class="mb-4 p-3 rounded bg-red-100 text-red-800">
        @foreach ($errors->all() as $e)
          <div> {{ $e }}</div>
        @endforeach
      </div>
    @endif

    @yield('content')
  </main>

  <footer class="border-t py-6 text-center text-sm text-slate-600">
    &copy; {{ date('Y') }} FactCheck Bolivia  demo
  </footer>
  @stack('scripts')
</body>
</html>




