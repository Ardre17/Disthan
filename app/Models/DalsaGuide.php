<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DalsaGuide extends Model {
 protected $table='dalsa_guides';
 protected $fillable=['numero','tipo','fecha','descripcion','destino','estado','observaciones'];
 protected $casts=['fecha'=>'date'];
 public function details(){return $this->hasMany(DalsaGuideDetail::class,'dalsa_guide_id');}
 public function stockMovements(){return $this->hasMany(DalsaStockMovement::class,'dalsa_guide_id');}
}