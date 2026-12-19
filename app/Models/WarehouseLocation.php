
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    /**
     * Relación legacy: producto asociado directamente a la ubicación.
     * Se conserva por compatibilidad con código anterior.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Existencias reales de esta ubicación.
     * Una ubicación puede contener varios productos y lotes.
     */
    public function existencias(): HasMany
    {
        return $this->hasMany(
            WarehouseStock::class,
            'ubicacion_id'
        )->with('product');
    }

    /**
     * Indica si la ubicación tiene al menos una partida.
     */
    public function getOcupadaAttribute(): bool
    {
        if ($this->relationLoaded('existencias')) {
            return $this->existencias->isNotEmpty();
        }

        return $this->existencias()->exists();
    }

    /**
     * Cantidad total ubicada, sumando todas sus partidas.
     */
    public function getCantidadUbicadaAttribute(): float
    {
        if ($this->relationLoaded('existencias')) {
            return (float) $this->existencias->sum(
                fn ($existencia) => (float) $existencia->cantidad
            );
        }

        return (float) $this->existencias()->sum('cantidad');
    }

    /**
     * Estado visual de la ubicación.
     */
    public function getColorEstadoAttribute(): string
    {
        return $this->ocupada ? 'ok' : 'empty';
    }

    /**
     * Etiqueta resumida para mostrar en el plano.
     */
    public function getEtiquetaAttribute(): string
    {
        if (!$this->ocupada) {
            return '— libre';
        }

        $cantidadPartidas = $this->relationLoaded('existencias')
            ? $this->existencias->count()
            : $this->existencias()->count();

        $cantidad = number_format(
            $this->cantidad_ubicada,
            2,
            '.',
            ''
        );

        return "{$cantidadPartidas} partidas · {$cantidad} u.";
    }
}
