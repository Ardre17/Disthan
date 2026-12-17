<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DalsaPallet extends Model
{
    protected $table = 'dalsa_pallets';
    protected $fillable = ['codigo','posicion_x','posicion_y','largo_m','ancho_m','rotacion','estado','observaciones','activo'];
    protected $casts = ['posicion_x'=>'float','posicion_y'=>'float','largo_m'=>'float','ancho_m'=>'float','rotacion'=>'integer','activo'=>'boolean'];
    public function details(){ return $this->hasMany(DalsaPalletDetail::class, 'dalsa_pallet_id'); }
}
