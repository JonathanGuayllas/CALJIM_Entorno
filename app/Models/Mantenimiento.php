<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mantenimiento extends Model
{
    protected $table = 'mantenimientos';

    protected $fillable = [
        'maquinaria_id',
        'responsable_id',
        'tipo',
        'fecha_programada',
        'fecha_realizada',
        'horometro_registro',
        'descripcion_trabajo',
        'repuestos_utilizados',
        'subtotal_sin_iva',
        'monto_iva',
        'costo_total',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_programada' => 'date',
            'fecha_realizada' => 'date',
            'horometro_registro' => 'decimal:2',
            'subtotal_sin_iva' => 'decimal:2',
            'monto_iva' => 'decimal:2',
            'costo_total' => 'decimal:2',
        ];
    }

    public function maquinaria()
    {
        return $this->belongsTo(Maquinaria::class, 'maquinaria_id');
    }

    public function responsable()
    {
        return $this->belongsTo(Usuario::class, 'responsable_id');
    }
}
