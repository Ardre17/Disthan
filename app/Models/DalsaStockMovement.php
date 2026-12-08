<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DalsaStockMovement extends Model {
 protected $table='dalsa_stock_movements';
 protected $fillable=['dalsa_guide_id','dalsa_guide_detail_id','product_id','tipo_mercaderia','tipo','cantidad','saldo_post'];
 public function guide(){return $this->belongsTo(DalsaGuide::class,'dalsa_guide_id');}
 public function product(){return $this->belongsTo(Product::class,'product_id');}
}