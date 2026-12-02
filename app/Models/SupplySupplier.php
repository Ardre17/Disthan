<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplySupplier extends Model
{
    protected $fillable = [
        'razon_social', 'ruc', 'contacto', 'telefono', 'correo',
        'direccion', 'observaciones', 'activo',
    ];

    protected $casts = ['activo' => 'boolean'];

    public function receipts(): HasMany
    {
        return $this->hasMany(SupplyReceipt::class, 'supplier_id');
    }
}
