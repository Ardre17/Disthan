<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionOrderSupplyGuide extends Model
{
    protected $fillable = ['production_order_id', 'estado', 'cantidad_producida', 'created_by', 'confirmed_by', 'confirmed_at', 'observacion'];
    protected $casts = ['cantidad_producida' => 'decimal:2', 'confirmed_at' => 'datetime'];

    public function productionOrder(): BelongsTo { return $this->belongsTo(ProductionOrder::class, 'production_order_id', 'id'); }
    public function items(): HasMany { return $this->hasMany(ProductionOrderSupplyGuideItem::class, 'guide_id'); }
}
