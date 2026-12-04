<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSupplyConfiguration extends Model
{
    protected $table = 'product_supply_configurations';

    protected $fillable = [
        'product_id',
        'tipo',
        'material_id',
        'consumo_por_unidad',
        'activo',
    ];

    protected $casts = [
        'consumo_por_unidad' => 'decimal:4',
        'activo' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
