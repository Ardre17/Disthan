<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionOrderSupplyGuideItem extends Model
{
    protected $fillable = ['guide_id', 'tipo', 'material_id', 'material_nombre', 'consumo_por_unidad', 'cantidad_calculada', 'cantidad_final', 'stock_before', 'saldo_post'];
    protected $casts = ['consumo_por_unidad' => 'decimal:4', 'cantidad_calculada' => 'decimal:2', 'cantidad_final' => 'decimal:2', 'stock_before' => 'decimal:2', 'saldo_post' => 'decimal:2'];
    public function guide(): BelongsTo { return $this->belongsTo(ProductionOrderSupplyGuide::class, 'guide_id'); }
}
