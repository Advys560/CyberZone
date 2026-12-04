<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Rental extends Model
{
    public const TARIFA= [
        'PC' => 8000, 
        'Consola' => 6000, 
        'Película' => 3500, 
    ];

    protected $fillable = [
        'user_id',
        'product_id',
        'categoria',
        'producto',
        'precio_unitario',
        'cantidad_tiempo',
        'fecha_fin',
        'estado',
        'total',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected $casts =[
        'fecha_fin' => 'datetime'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }  

    public static function obtenerTarifa(string $categoria): int
    {
        return self::TARIFA[$categoria] ?? 0;
    }
    
    public static function calcularTotal(string $categoria, int $cantidad): int
    {
        return self::obtenerTarifa($categoria) * $cantidad;
    }

    public static function finalizarVencidos(): void
    {
        DB::transaction(function () {
            $vencidos = self::query()
                ->where('estado', 'aprobado')
                ->whereNotNull('fecha_fin')
                ->where('fecha_fin', '<=', now())
                ->lockForUpdate()
                ->get();

            foreach ($vencidos as $alquiler) {
                if ($alquiler->product_id) {
                    $producto = Product::query()
                        ->whereKey($alquiler->product_id)
                        ->lockForUpdate()
                        ->first();

                    $producto?->increment('stock_disponible');
                }

                $alquiler->update(['estado' => 'finalizado']);
            }
        });
    }
}
