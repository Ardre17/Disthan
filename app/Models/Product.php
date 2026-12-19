<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Category;

class Product extends Model
{
    protected $fillable = [

        'category_id',

        'sku',
        'barcode',
        'box_barcode',
        'nombre',
        'marca',
        'category_id',
        'descripcion',
        'advertencias',
        'peso',

        'imagen',

        'lote',
        'fecha_produccion',
        'fecha_vencimiento',

        'cantidad_por_caja',

        'tiempo_armado_caja_local',
        'tiempo_armado_caja_supermercado',

        'rotacion',

        'stock',
        'stock_minimo',

        'precio_mayorista',
        'precio_minorista',
        'precio_supermercado',

        'activo'
    ];
public function warehouseStocks()
{
    return $this->hasMany(
        WarehouseStock::class,
        'product_id'
    );
}
    public function supplyConfigurations(): HasMany
    {
        return $this->hasMany(ProductSupplyConfiguration::class);
    }

    public function getPesoKgAttribute()
{
    return $this->peso / 1000;
}

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
    public function orderDetails()
{
    return $this->hasMany(OrderDetail::class);
}

    public function forecastSetting()
    {
        return $this->hasOne(ProductForecastSetting::class);
    }
 public function locations()
{
    return $this->hasMany(WarehouseLocation::class);
}
public function logistic()
{
    return $this->hasOne(ProductLogistic::class);
}

}
