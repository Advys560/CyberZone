<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'nombre',
        'categoria',
        'tarifa',
        'stock_disponible',
    ];

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }
}