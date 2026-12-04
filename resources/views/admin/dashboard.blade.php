<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - CyberZone</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-slate-100 antialiased">

    <header class="border-b border-slate-800 bg-slate-900">
        <div class="max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-8 min-h-16 py-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('home') }}" class="font-bold text-xl text-indigo-400">⚡ CyberZone</a>
                <span class="px-2.5 py-0.5 text-xs font-semibold bg-amber-950 text-amber-400 border border-amber-800 rounded-full">
                    Modo Administrador
                </span>
            </div>

            <div class="flex items-center justify-between sm:justify-end gap-3">
                <span class="text-sm text-slate-400 truncate max-w-40">{{ Auth::user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-sm text-slate-200 transition">
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main data-live-dashboard="admin" class="max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">

        @if (session('status'))
            <div data-swal-type="success" class="hidden">
                {{ session('status') }}
            </div>
        @endif
        @if ($errors->any())
            <div data-swal-type="error" class="hidden">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Apartado de Ingresos -->
        <section id="admin-summary-region" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8 sm:mb-10">
            <div class="bg-slate-900 border border-emerald-800/60 rounded-xl p-5 min-h-28 flex flex-col justify-center">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-400">💰 Ingresos Totales Aprobados</span>
                <p class="text-3xl font-extrabold text-white mt-2">
                    ${{ number_format($totalIngresos, 0, ',', '.') }} <span class="text-sm font-normal text-slate-400">COP</span>
                </p>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 min-h-28 flex flex-col justify-center">
                <span class="text-xs font-semibold uppercase tracking-wider text-indigo-400">📅 Ingresos de Hoy</span>
                <p class="text-3xl font-extrabold text-white mt-2">
                    ${{ number_format($ingresosHoy, 0, ',', '.') }} <span class="text-sm font-normal text-slate-400">COP</span>
                </p>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 min-h-28 flex flex-col justify-center">
                <span class="text-xs font-semibold uppercase tracking-wider text-amber-400">🔔 Solicitudes Pendientes</span>
                <p class="text-3xl font-extrabold text-white mt-2">
                    {{ $pendientes->count() }}
                </p>
            </div>
        </section>

        <!-- Notificaciones de solicitudes pendientes -->
        <section id="admin-pending-region" class="mb-10">
            <h1 class="text-2xl font-bold text-white mb-6">🔔 Notificaciones de Alquiler</h1>

            @if ($pendientes->isEmpty())
                <div class="bg-slate-900 border border-slate-800 rounded-xl p-8 text-center text-slate-400">
                    No hay solicitudes nuevas por revisar en este momento.
                </div>
            @else
                <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                    @foreach ($pendientes as $item)
                        <div data-rental-id="{{ $item->id }}" data-rental-status="pendiente" data-rental-product="{{ $item->producto }}" class="bg-slate-900 border border-indigo-500/40 rounded-xl p-5 flex flex-col justify-between">
                            <div>
                                <div class="flex justify-between items-start mb-2">
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded bg-indigo-950 text-indigo-300 border border-indigo-800">
                                        {{ $item->categoria }}
                                    </span>
                                    <span class="text-xs text-slate-400">{{ $item->created_at->diffForHumans() }}</span>
                                </div>
                                <h3 class="text-lg font-bold text-white">{{ $item->producto }}</h3>
                                <p class="text-sm text-slate-300 mt-1">
                                    Solicitado por: <strong class="text-indigo-400">{{ $item->user->name }}</strong> ({{ $item->user->email }})
                                </p>
                                <div class="mt-3 p-3 rounded-lg bg-slate-950 border border-slate-800 flex justify-between text-sm">
                                    <span class="text-slate-400">
                                        Tiempo: <strong class="text-white">{{ $item->cantidad_tiempo }} {{ $item->categoria === 'Película' ? 'día(s)' : 'hora(s)' }}</strong>
                                    </span>
                                    <span class="text-emerald-400 font-bold">
                                        Subtotal: ${{ number_format($item->total, 0, ',', '.') }} COP
                                    </span>
                                </div>
                            </div>

                            <div class="flex gap-3 mt-5 pt-4 border-t border-slate-800">
                                <form method="POST" action="{{ route('admin.rentals.estado', $item) }}" data-async-form data-confirm="¿Aprobar esta solicitud y cobrar el alquiler?" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="estado" value="aprobado">
                                    <button type="submit" class="w-full min-h-10 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold transition">
                                        Aprobar y cobrar
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.rentals.estado', $item) }}" data-async-form data-confirm="¿Rechazar esta solicitud?" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="estado" value="rechazado">
                                    <button type="submit" class="w-full min-h-10 rounded-lg bg-rose-600/90 hover:bg-rose-500 text-white text-sm font-semibold transition">
                                        Rechazar
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- Tabla de historial con Tiempo Restante, Valor/Subtotal y Estado -->
        <section id="admin-history-region">
            <h2 class="text-lg font-bold text-slate-300 mb-4">Registro de Préstamos e Ingresos</h2>
            <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
                <table class="w-full min-w-[880px] text-left text-sm">
                    <thead class="bg-slate-950 text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3">Categoría</th>
                            <th class="px-4 py-3">Título / Equipo</th>
                            <th class="px-4 py-3">Tiempo Restante</th>
                            <th class="px-4 py-3">Subtotal / Valor</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse ($historial as $reg)
                            <tr data-rental-id="{{ $reg->id }}" data-rental-status="{{ $reg->estado }}" data-rental-product="{{ $reg->producto }}">
                                <td class="px-4 py-3 text-white font-medium">{{ $reg->user->name }}</td>
                                <td class="px-4 py-3 text-slate-400">{{ $reg->categoria }}</td>
                                <td class="px-4 py-3 text-slate-200">{{ $reg->producto }}</td>
                                <td class="px-4 py-3">
                                    @if ($reg->estado === 'aprobado' && $reg->fecha_fin)
                                        @if ($reg->fecha_fin->isPast())
                                            <span class="text-xs font-medium text-slate-500">Tiempo finalizado</span>
                                        @else
                                            <span class="text-xs font-semibold text-indigo-400">
                                                ⏳ Finaliza {{ $reg->fecha_fin->diffForHumans() }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-600">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-semibold {{ $reg->estado !== 'rechazado' ? 'text-emerald-400' : 'text-slate-500 line-through' }}">
                                    ${{ number_format($reg->total, 0, ',', '.') }}
                                    <span class="block text-xs font-normal text-slate-500">
                                        ({{ $reg->cantidad_tiempo }} x ${{ number_format($reg->precio_unitario, 0, ',', '.') }})
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($reg->estado === 'aprobado')
                                        <span data-expiration="{{ $reg->fecha_fin ? $reg->fecha_fin->timestamp * 1000 : '' }}" class="px-2.5 py-1 text-xs font-medium rounded-full bg-emerald-950 text-emerald-400 border border-emerald-800">Activo</span>
                                    @elseif ($reg->estado === 'finalizado')
                                        <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-slate-800 text-slate-300 border border-slate-700">Finalizado</span>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-rose-950 text-rose-400 border border-rose-800">Rechazado</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($reg->estado === 'aprobado')
                                        <form method="POST" action="{{ route('admin.rentals.finalizar', $reg) }}" data-async-form data-confirm="¿Confirmar la devolución y restaurar el stock?">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-3 py-2 text-xs font-semibold rounded-lg bg-slate-800 hover:bg-indigo-600 text-slate-200 hover:text-white transition">
                                                Devolver stock
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-slate-600">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-slate-500">Sin registros gestionados aún.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section id="admin-inventory-region" class="mb-10">
    <h2 class="text-xl font-bold text-white mb-4">📦 Inventario de Sala y Catálogo</h2>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Formulario para agregar equipo/película -->
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-5">
            <h3 class="font-bold text-slate-200 mb-3 text-sm">Agregar al Inventario</h3>
            <form method="POST" action="{{ route('admin.products.store') }}" data-async-form class="space-y-3">
                @csrf
                <div>
                    <input type="text" name="nombre" required placeholder="Nombre (Ej: PC Gamer #3)"
                           class="w-full bg-slate-950 border-slate-700 text-slate-100 text-sm rounded-lg">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <select name="categoria" class="bg-slate-950 border-slate-700 text-slate-100 text-sm rounded-lg">
                        <option value="PC">PC</option>
                        <option value="Consola">Consola</option>
                        <option value="Película">Película</option>
                    </select>
                    <input type="number" name="tarifa" required min="500" step="500" placeholder="Tarifa ($)"
                           class="w-full bg-slate-950 border-slate-700 text-slate-100 text-sm rounded-lg">
                </div>
                <div>
                    <input type="number" name="stock_disponible" required min="1" value="1" placeholder="Unidades disponibles"
                           class="w-full bg-slate-950 border-slate-700 text-slate-100 text-sm rounded-lg">
                </div>
                <button type="submit" class="w-full py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition">
                    + Guardar en Inventario
                </button>
            </form>
        </div>

        <!-- Tabla de stock actual -->
        <div class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-950 text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Categoría</th>
                        <th class="px-4 py-3">Equipo / Título</th>
                        <th class="px-4 py-3">Tarifa</th>
                        <th class="px-4 py-3">Disponibles</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($productos as $prod)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-400">{{ $prod->categoria }}</td>
                            <td class="px-4 py-2.5 text-white font-medium">{{ $prod->nombre }}</td>
                            <td class="px-4 py-2.5 text-slate-300">${{ number_format($prod->tarifa, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5">
                                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full {{ $prod->stock_disponible > 0 ? 'bg-emerald-950 text-emerald-400 border border-emerald-800' : 'bg-rose-950 text-rose-400 border border-rose-800' }}">
                                    {{ $prod->stock_disponible }} unid.
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

    </main>
</body>
</html>