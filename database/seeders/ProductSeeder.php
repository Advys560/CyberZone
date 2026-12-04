<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['nombre' => 'PC Gamer #1 (RTX 4060)', 'categoria' => 'PC', 'tarifa' => 8000, 'stock_disponible' => 1],
            ['nombre' => 'PC Gamer #2 (RTX 4060)', 'categoria' => 'PC', 'tarifa' => 8000, 'stock_disponible' => 1],
            ['nombre' => 'PC Oficina #1', 'categoria' => 'PC', 'tarifa' => 5000, 'stock_disponible' => 1],
            ['nombre' => 'PlayStation 5 + 2 Controles', 'categoria' => 'Consola', 'tarifa' => 6000, 'stock_disponible' => 2],
            ['nombre' => 'Xbox Series X', 'categoria' => 'Consola', 'tarifa' => 6000, 'stock_disponible' => 2],
            ['nombre' => 'Dune: Parte Dos (4K)', 'categoria' => 'Película', 'tarifa' => 3500, 'stock_disponible' => 4],
            ['nombre' => 'Interestelar (Blu-ray)', 'categoria' => 'Película', 'tarifa' => 3500, 'stock_disponible' => 3],
        ];

        foreach ($items as $item) {
            Product::firstOrCreate(['nombre' => $item['nombre']], $item);
        }
    }
}