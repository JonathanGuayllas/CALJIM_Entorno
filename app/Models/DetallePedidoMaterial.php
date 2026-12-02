<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetallePedidoMaterial extends Model
{
    protected $table = 'detalle_pedido_materiales';
    public $timestamps = false;

    protected $fillable = [
        'pedido_id',
        'material_id',
        'volumen_m3',
        'precio_unitario_m3',
        'subtotal',
    ];

    public function material()
    {
        return $this->belongsTo(Material::class, 'material_id');
    }
}
