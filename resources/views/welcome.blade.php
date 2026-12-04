<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CyberZone - Renta y Préstamos</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-slate-100 antialiased">

    <!-- Barra de navegación superior -->
    <header class="border-b border-slate-800 bg-slate-900/80 backdrop-blur sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-xl text-indigo-400">
                <span>⚡ CyberZone</span>
            </a>

            <nav class="flex items-center gap-4">
                @auth
                    <a href="{{ url('/dashboard') }}"
                       class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium transition">
                        Ir a mi Panel
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="px-4 py-2 rounded-lg text-slate-300 hover:text-white text-sm font-medium transition">
                        Iniciar sesión
                    </a>

                    @if (Route::has('register'))
                        <a href="{{ route('register') }}"
                           class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium transition">
                            Registrarse
                        </a>
                    @endif
                @endauth
            </nav>
        </div>
    </header>

    <!-- Sección principal (Hero) -->
    <main>
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 text-center">
            <span class="inline-block px-3 py-1 mb-4 text-xs font-semibold tracking-wider text-indigo-300 uppercase bg-indigo-950/80 border border-indigo-800 rounded-full">
                Sala de Internet &amp; Entretenimiento
            </span>
            <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-white mb-6">
                Renta de PCs, Consolas y Préstamo de Películas
            </h1>
            <p class="max-w-2xl mx-auto text-lg text-slate-400 mb-8">
                Consulta nuestra disponibilidad en tiempo real, reserva tu estación de juego o solicita el préstamo de películas desde una sola plataforma.
            </p>
            <div class="flex justify-center gap-4">
                @auth
                    <a href="{{ url('/dashboard') }}" class="px-6 py-3 rounded-lg bg-indigo-600 hover:bg-indigo-500 font-semibold text-white transition">
                        Gestionar mis préstamos
                    </a>
                @else
                    <a href="{{ route('register') }}" class="px-6 py-3 rounded-lg bg-indigo-600 hover:bg-indigo-500 font-semibold text-white transition">
                        Crear cuenta para reservar
                    </a>
                    <a href="#servicios" class="px-6 py-3 rounded-lg border border-slate-700 hover:border-slate-500 font-semibold text-slate-200 transition">
                        Ver tarifas
                    </a>
                @endauth
            </div>
        </section>

        <!-- Tarjetas de servicios -->
        <section id="servicios" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <h2 class="text-2xl font-bold text-white mb-8">Nuestros Servicios</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach ($servicios as $servicio)
                    <div class="bg-slate-900 border border-slate-800 rounded-xl p-6 flex flex-col justify-between hover:border-indigo-500/50 transition">
                        <div>
                            <div class="text-4xl mb-4">{{ $servicio['icono'] }}</div>
                            <h3 class="text-xl font-bold text-white mb-2">{{ $servicio['titulo'] }}</h3>
                            <p class="text-slate-400 text-sm mb-6">{{ $servicio['descripcion'] }}</p>
                        </div>

                        <div class="pt-4 border-t border-slate-800 flex items-center justify-between">
                            <div>
                                <span class="block text-xs text-slate-500">Tarifa</span>
                                <span class="font-bold text-indigo-400">{{ $servicio['tarifa'] }}</span>
                            </div>
                            <span class="px-3 py-1 text-xs font-medium rounded-full bg-emerald-950 text-emerald-400 border border-emerald-800">
                                {{ $servicio['disponibles'] }} disponibles
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </main>

    <!-- Pie de página -->
    <footer class="border-t border-slate-800 mt-16 py-8 text-center text-sm text-slate-500">
        &copy; {{ date('Y') }} CyberZone - Sistema de Renta y Préstamos.
    </footer>

</body>
</html>