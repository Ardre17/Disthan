<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarehouseLocation extends Model
{
    protected $table = 'almacen_ubicaciones';

    protected $fillable = [
        'nivel',
        'tipo',
        'fila',
        'espacio',
        'slot',
        'product_id',
        'cantidad',
        'observaciones',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function existencias(): HasMany
    {
        return $this->hasMany(
            WarehouseStock::class,
            'ubicacion_id'
        )->with('product');
    }

    public function getOcupadaAttribute(): bool
    {
        if ($this->relationLoaded('existencias')) {
            return $this->existencias->contains(
                fn ($item) => (float) $item->cantidad > 0
            );
        }

        return $this->existencias()
            ->where('cantidad', '>', 0)
            ->exists() || !is_null($this->product_id);
    }

    public function getCantidadUbicadaAttribute(): float
    {
        if ($this->relationLoaded('existencias')) {
            return (float) $this->existencias->sum('cantidad');
        }

        return (float) $this->existencias()->sum('cantidad');
    }

    public function getColorEstadoAttribute(): string
    {
        if (!$this->ocupada) {
            return 'empty';
        }

        return 'ok';
    }

    public function getEtiquetaAttribute(): string
    {
        if (!$this->ocupada) {
            return '— libre';
        }

        $cantidad = $this->cantidad_ubicada;

        return number_format($cantidad, 0) . ' u.';
    }
}
