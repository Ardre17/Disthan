<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplyReceipt extends Model
{
    protected $fillable = [
        'numero', 'tipo', 'fecha', 'supplier_id', 'tipo_documento',
        'numero_documento', 'motivo', 'observacion', 'estado', 'total',
        'user_id', 'confirmed_by', 'confirmed_at', 'cancelled_at',
    ];

    protected $casts = [
        'fecha' => 'date',
        'total' => 'decimal:2',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(SupplySupplier::class, 'supplier_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplyReceiptItem::class);
    }

    public function getEsEditableAttribute(): bool
    {
        return $this->estado === 'BORRADOR';
    }
}
