<?php

namespace App\Models;

use Database\Factories\DepenseCycleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['cycle_elevage_id', 'date_depense', 'categorie', 'description', 'montant'])]
class DepenseCycle extends Model
{
    /** @use HasFactory<DepenseCycleFactory> */
    use HasFactory;

    protected $table = 'cycle_depenses';

    public function cycleElevage(): BelongsTo
    {
        return $this->belongsTo(CycleElevage::class);
    }

    protected function casts(): array
    {
        return [
            'date_depense' => 'date',
            'montant' => 'decimal:2',
        ];
    }
}
