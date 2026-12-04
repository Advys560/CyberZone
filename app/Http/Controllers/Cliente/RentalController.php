<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Rental;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RentalController extends Controller
{
    public function index()
    {
        Rental::finalizarVencidos();

        $misSolicitudes = Rental::where('user_id', Auth::id())->latest()->get();
        $productos = Product::where('stock_disponible', '>', 0)
            ->orderBy('categoria')
            ->orderBy('nombre')
            ->get();

        return view('cliente.dashboard', compact('misSolicitudes', 'productos'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'categoria' => ['required', Rule::in(['PC', 'Consola', 'Película'])],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'cantidad_tiempo' => ['required', 'integer', 'min:1', 'max:72'],
        ]);

        $total = DB::transaction(function () use ($data) {
            $producto = Product::whereKey($data['product_id'])->lockForUpdate()->firstOrFail();

            if ($producto->categoria !== $data['categoria']) {
                throw ValidationException::withMessages([
                    'product_id' => 'El artículo seleccionado no pertenece a la categoría elegida.',
                ]);
            }

            if ($producto->stock_disponible < 1) {
                throw ValidationException::withMessages([
                    'product_id' => 'Este equipo o película ya no tiene unidades disponibles.',
                ]);
            }

            $total = $producto->tarifa * (int) $data['cantidad_tiempo'];

            Rental::create([
                'user_id' => Auth::id(),
                'product_id' => $producto->id,
                'categoria' => $producto->categoria,
                'producto' => $producto->nombre,
                'cantidad_tiempo' => $data['cantidad_tiempo'],
                'precio_unitario' => $producto->tarifa,
                'total' => $total,
                'estado' => 'pendiente',
            ]);

            return $total;
        });

        $message = '¡Solicitud enviada! Total estimado: $' . number_format($total, 0, ',', '.') . ' COP.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('status', $message);
    }
}