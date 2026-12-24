<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetallePedidoMaquinaria extends Model
{
    protected $table = 'detalle_pedido_maquinarias';
    public $timestamps = false;

    protected $fillable = [
        'pedido_id',
        'maquinaria_id',
        'operario_asignado_id',
        'horas_alquiler',
        'tarifa_hora',
        'subtotal',
    ];

    public function maquinaria()
    {
        return $this->belongsTo(Maquinaria::class, 'maquinaria_id');
    }

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
}
