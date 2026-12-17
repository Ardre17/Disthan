<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DalsaGuideDetail extends Model
{
    protected $table = 'dalsa_guide_details';

    protected $fillable = [
        'dalsa_guide_id',
        'product_id',
        'tipo_mercaderia',
        'lote',
        'fecha_vencimiento',
        'cantidad',
    ];

    protected $casts = [
        'fecha_vencimiento' => 'date',
        'cantidad' => 'decimal:2',
    ];

    public function guide()
    {
        return $this->belongsTo(DalsaGuide::class, 'dalsa_guide_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
