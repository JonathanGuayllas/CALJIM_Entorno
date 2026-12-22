<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    protected $table = 'pedidos';

    protected $fillable = [
        'codigo_pedido',
        'cliente_id',
        'operario_id',
        'maquinaria_transporte_id',
        'fecha_pedido',
        'fecha_entrega_estimada',
        'direccion_entrega',
        'latitud_destino',
        'longitud_destino',
        'costo_flete',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_pedido' => 'datetime',
            'fecha_entrega_estimada' => 'datetime',
            'costo_flete' => 'decimal:2',
        ];
    }

    public function cliente()
    {
        return $this->belongsTo(Usuario::class, 'cliente_id');
    }

    public function operario()
    {
        return $this->belongsTo(Usuario::class, 'operario_id');
    }

    public function transporte()
    {
        return $this->belongsTo(Maquinaria::class, 'maquinaria_transporte_id');
    }

    public function detallesMateriales()
    {
        return $this->hasMany(DetallePedidoMaterial::class, 'pedido_id');
    }

    public function detallesMaquinarias()
    {
        return $this->hasMany(DetallePedidoMaquinaria::class, 'pedido_id');
    }

    public function factura()
    {
        return $this->hasOne(Factura::class, 'pedido_id');
    }

    /**
     * Calcula el valor referencial total del pedido (materiales + maquinaria + flete).
     */
    public function totalReferencial(): float
    {
        $totalMat = (float) $this->detallesMateriales->sum('subtotal');
        $totalMaq = (float) $this->detallesMaquinarias->sum('subtotal');
        return $totalMat + $totalMaq + (float) $this->costo_flete;
    }
}
