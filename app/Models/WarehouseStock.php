<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WarehouseStock extends Model
{
    protected $table = 'almacen_existencias';

    protected $fillable = [
        'ubicacion_id',
        'product_id',
        'lote',
        'fecha_vencimiento',
        'cantidad',
        'observaciones',
    ];

    protected $casts = [
        'fecha_vencimiento' => 'date',
        'cantidad' => 'decimal:2',
    ];

    public function location()
    {
        return $this->belongsTo(
            WarehouseLocation::class,
            'ubicacion_id'
        );
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
