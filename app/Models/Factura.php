<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Factura extends Model
{
    protected $table = 'facturas';

    protected $fillable = [
        'numero_factura',
        'pedido_id',
        'fecha_emision',
        'subtotal_materiales',
        'subtotal_maquinaria',
        'costo_flete',
        'porcentaje_iva',
        'monto_iva',
        'total_pagar',
        'pdf_url',
        'estado_pago',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'datetime',
            'subtotal_materiales' => 'decimal:2',
            'subtotal_maquinaria' => 'decimal:2',
            'costo_flete' => 'decimal:2',
            'porcentaje_iva' => 'decimal:2',
            'monto_iva' => 'decimal:2',
            'total_pagar' => 'decimal:2',
        ];
    }

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
}
