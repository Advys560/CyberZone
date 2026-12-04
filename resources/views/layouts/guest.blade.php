<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'CyberZone') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-slate-100 font-sans antialiased">
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 px-4">
        
        <!-- Logo con enlace a la portada -->
        <div class="mb-6 text-center">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 font-bold text-3xl text-indigo-400 hover:text-indigo-300 transition">
                <span>⚡ CyberZone</span>
            </a>
            <p class="text-xs text-slate-400 mt-1">Sala de Internet, Consolas y Películas</p>
        </div>

        <!-- Tarjeta del formulario -->
        <div class="w-full sm:max-w-md px-6 py-8 bg-slate-900 border border-slate-800 shadow-xl overflow-hidden rounded-xl">
            {{ $slot }}
        </div>

        <!-- Enlace para regresar -->
        <div class="mt-6">
            <a href="{{ route('home') }}" class="text-sm text-slate-400 hover:text-indigo-400 transition">
                &larr; Volver a la página principal
            </a>
        </div>

    </div>
</body>
</html>