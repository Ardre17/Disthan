<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DalsaPalletDetail extends Model
{
    protected $table = 'dalsa_pallet_details';
    protected $fillable = ['dalsa_pallet_id','dalsa_stock_id','cantidad_asignada'];
    protected $casts = ['cantidad_asignada'=>'decimal:2'];
    public function pallet(){ return $this->belongsTo(DalsaPallet::class, 'dalsa_pallet_id'); }
    public function stock(){ return $this->belongsTo(DalsaStock::class, 'dalsa_stock_id'); }
}
