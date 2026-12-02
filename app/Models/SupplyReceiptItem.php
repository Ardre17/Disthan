<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplyReceiptItem extends Model
{
    protected $fillable = [
        'supply_receipt_id', 'tipo_material', 'material_id', 'cantidad',
        'tipo_movimiento', 'costo_unitario', 'subtotal',
        'observacion', 'supply_dispatch_item_id',
    ];

    protected $casts = [
        'cantidad' => 'decimal:2',
        'costo_unitario' => 'decimal:4',
        'subtotal' => 'decimal:2',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(SupplyReceipt::class, 'supply_receipt_id');
    }

    public function dispatchItem(): BelongsTo
    {
        return $this->belongsTo(SupplyDispatchItem::class, 'supply_dispatch_item_id');
    }

    public function getMaterialAttribute()
    {
        $map = [
            'LABEL' => Label::class,
            'STICKER' => Sticker::class,
            'CAJA' => Caja::class,
            'PRECINTO' => Precinto::class,
        ];

        $class = $map[$this->tipo_material] ?? null;
        return $class ? $class::find($this->material_id) : null;
    }
}
