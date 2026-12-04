<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Panel - CyberZone</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-slate-100 antialiased">

    <header class="border-b border-slate-800 bg-slate-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="font-bold text-xl text-indigo-400">⚡ CyberZone</a>

            <div class="flex items-center gap-4">
                <span class="text-sm text-slate-300">Hola, <strong>{{ Auth::user()->name }}</strong></span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-sm text-slate-200 transition">
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main data-live-dashboard="client" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- Formulario para solicitar alquiler -->
        <div class="lg:col-span-1">
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-6">
                <h2 class="text-xl font-bold text-white mb-4">Solicitar Alquiler</h2>

                @if (session('status'))
                    <div data-swal-type="success" class="hidden">
                        {{ session('status') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div data-swal-type="error" class="hidden">{{ $errors->first() }}</div>
                @endif

                <form id="rental-request-form" method="POST" action="{{ route('cliente.rentals.store') }}" data-async-form class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-1">Categoría</label>
                        <select id="rental-category" name="categoria" required class="w-full bg-slate-950 border-slate-700 text-slate-100 rounded-lg focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Selecciona una categoría</option>
                            <option value="PC" @selected(old('categoria') === 'PC')>💻 PC Gamer / Oficina ($8.000 / hora)</option>
                            <option value="Consola" @selected(old('categoria') === 'Consola')>🎮 Consola PS5 / Xbox ($6.000 / hora)</option>
                            <option value="Película" @selected(old('categoria') === 'Película')>🎬 Película ($3.500 / día)</option>
                        </select>
                    </div>

                    <div>
                        <label for="rental-product" class="block text-sm font-medium text-slate-300 mb-1">Equipo o título disponible</label>
                        <select id="rental-product" name="product_id" required disabled class="w-full bg-slate-950 border-slate-700 text-slate-100 rounded-lg focus:border-indigo-500 focus:ring-indigo-500 disabled:opacity-60">
                            <option value="">Primero selecciona una categoría</option>
                            @foreach ($productos as $producto)
                                <option value="{{ $producto->id }}" data-category="{{ $producto->categoria }}" @selected((string) old('product_id') === (string) $producto->id)>
                                    {{ $producto->nombre }}{{ $producto->stock_disponible > 1 ? ' (' . $producto->stock_disponible . ' disponibles)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('product_id')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-1">Cantidad de horas o días</label>
                        <input type="number" name="cantidad_tiempo" min="1" max="72" value="2" required
                               class="w-full bg-slate-950 border-slate-700 text-slate-100 rounded-lg focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-sm transition">
                        Enviar solicitud al Admin
                    </button>
                </form>
            </div>
        </div>

        <!-- Estado de mis solicitudes -->
        <div class="lg:col-span-2">
            <h2 class="text-xl font-bold text-white mb-4">Mis Solicitudes y Préstamos</h2>

            <div id="client-rentals-region" class="space-y-3">
                @forelse ($misSolicitudes as $solicitud)
                    <div data-rental-id="{{ $solicitud->id }}" data-rental-status="{{ $solicitud->estado }}" data-rental-product="{{ $solicitud->producto }}" class="bg-slate-900 border border-slate-800 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <span class="text-xs font-semibold text-indigo-400 uppercase">{{ $solicitud->categoria }}</span>
                            <h3 class="font-bold text-white">{{ $solicitud->producto }}</h3>
                            <p class="text-xs text-slate-400 mt-0.5">
                                Tiempo: {{ $solicitud->cantidad_tiempo }} {{ $solicitud->categoria === 'Película' ? 'día(s)' : 'hora(s)' }}
                                &bull; Total: <strong class="text-emerald-400">${{ number_format($solicitud->total, 0, ',', '.') }} COP</strong>
                            </p>
                            @if (in_array($solicitud->estado, ['aprobado', 'finalizado'], true) && $solicitud->fecha_fin)
                                <p class="text-xs text-indigo-300 mt-1">
                                    {{ $solicitud->estado === 'finalizado' || $solicitud->fecha_fin->isPast() ? '⏱️ Tiempo finalizado' : '⏳ Finaliza ' . $solicitud->fecha_fin->diffForHumans() }}
                                </p>
                            @endif
                        </div>

                        <div>
                            @if ($solicitud->estado === 'pendiente')
                                <span class="px-3 py-1 text-xs font-medium rounded-full bg-amber-950 text-amber-400 border border-amber-800">
                                    ⏳ Pendiente
                                </span>
                            @elseif ($solicitud->estado === 'aprobado')
                                <span data-expiration="{{ $solicitud->fecha_fin ? $solicitud->fecha_fin->timestamp * 1000 : '' }}" class="px-3 py-1 text-xs font-medium rounded-full bg-emerald-950 text-emerald-400 border border-emerald-800">
                                    ✅ Aprobado
                                </span>
                            @elseif ($solicitud->estado === 'finalizado')
                                <span class="px-3 py-1 text-xs font-medium rounded-full bg-slate-800 text-slate-300 border border-slate-700">
                                    ✓ Finalizado
                                </span>
                            @else
                                <span class="px-3 py-1 text-xs font-medium rounded-full bg-rose-950 text-rose-400 border border-rose-800">
                                    ❌ Rechazado
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-slate-900 border border-slate-800 rounded-xl p-8 text-center text-slate-400">
                        Aún no has realizado ninguna solicitud de alquiler.
                    </div>
                @endforelse
            </div>
        </div>

    </main>
</body>
</html>