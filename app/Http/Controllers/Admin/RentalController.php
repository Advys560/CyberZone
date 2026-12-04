<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Rental;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RentalController extends Controller
{
    public function index()
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        Rental::finalizarVencidos();

        $pendientes = Rental::with(['user', 'product'])->where('estado', 'pendiente')->latest()->get();
        $historial = Rental::with(['user', 'product'])->where('estado', '!=', 'pendiente')->latest()->take(15)->get();
        $productos = Product::orderBy('categoria')->orderBy('nombre')->get();

        $totalIngresos = Rental::whereIn('estado', ['aprobado', 'finalizado'])->sum('total');
        $ingresosHoy = Rental::whereIn('estado', ['aprobado', 'finalizado'])
            ->whereDate('updated_at', today())
            ->sum('total');

        return view('admin.dashboard', compact('pendientes', 'historial', 'productos', 'totalIngresos', 'ingresosHoy'));
    }

    public function updateEstado(Request $request, Rental $rental)
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $request->validate([
            'estado' => 'required|in:aprobado,rechazado',
        ]);

        if ($rental->estado !== 'pendiente') {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Esta solicitud ya fue gestionada anteriormente.'], 409);
            }

            return back()->withErrors(['estado' => 'Esta solicitud ya fue gestionada anteriormente.']);
        }

        if ($request->estado === 'rechazado') {
            $rental->update(['estado' => 'rechazado', 'fecha_fin' => null]);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Solicitud rechazada.']);
            }

            return back()->with('status', 'Solicitud rechazada.');
        }

        // Aprobar descontando stock de forma segura
        DB::transaction(function () use ($rental) {
            $product = $rental->product()->lockForUpdate()->first();

            if ($product) {
                if ($product->stock_disponible < 1) {
                    abort(422, 'No hay stock disponible para aprobar este alquiler.');
                }
                $product->decrement('stock_disponible');
            }

            $fechaFin = $rental->categoria === 'Película'
                ? now()->addDays($rental->cantidad_tiempo)
                : now()->addHours($rental->cantidad_tiempo);

            $rental->update([
                'estado' => 'aprobado',
                'fecha_fin' => $fechaFin,
            ]);
        });

        $message = 'Alquiler aprobado y descontado del inventario.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('status', $message);
    }

    public function finalizar(Request $request, Rental $rental)
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $finalizado = DB::transaction(function () use ($rental) {
            $alquiler = Rental::whereKey($rental->id)->lockForUpdate()->firstOrFail();

            if ($alquiler->estado !== 'aprobado') {
                return false;
            }

            if ($alquiler->product_id) {
                $producto = Product::whereKey($alquiler->product_id)->lockForUpdate()->first();
                $producto?->increment('stock_disponible');
            }

            $alquiler->update([
                'estado' => 'finalizado',
                'fecha_fin' => now(),
            ]);

            return true;
        });

        if (! $finalizado) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Solo se pueden finalizar alquileres activos.'], 409);
            }

            return back()->withErrors(['estado' => 'Solo se pueden finalizar alquileres activos.']);
        }

        $message = 'Equipo/Película devuelto al inventario.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('status', $message);
    }

    public function storeProduct(Request $request)
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'categoria' => ['required', Rule::in(['PC', 'Consola', 'Película'])],
            'tarifa' => ['required', 'integer', 'min:500'],
            'stock_disponible' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        Product::create($data);

        $message = 'Producto agregado al inventario.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('status', $message);
    }
}