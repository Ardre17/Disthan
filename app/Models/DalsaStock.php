<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DalsaStock extends Model
{
    protected $table = 'dalsa_stock';

    protected $fillable = [
        'product_id',
        'tipo_mercaderia',
        'lote',
        'fecha_vencimiento',
        'cantidad_actual',
    ];

    protected $casts = [
        'fecha_vencimiento' => 'date',
        'cantidad_actual' => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
