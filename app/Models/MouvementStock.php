<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'user_id',
    'aliment_id',
    'aliment_nom',
    'type',
    'quantite_kg',
    'stock_avant',
    'stock_apres',
    'reference_type',
    'reference_id',
    'description',
    'created_at',
])]
class MouvementStock extends Model
{
    public $timestamps = false;

    protected $table = 'mouvements_stock';

    protected function casts(): array
    {
        return [
            'quantite_kg' => 'decimal:2',
            'stock_avant' => 'decimal:2',
            'stock_apres' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }
}
