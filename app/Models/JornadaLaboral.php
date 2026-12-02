<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JornadaLaboral extends Model
{
    protected $table = 'jornadas_laborales';
    public $timestamps = false;

    protected $fillable = [
        'operario_id',
        'pedido_id',
        'fecha',
        'hora_entrada',
        'hora_salida',
        'horas_normales',
        'horas_extra',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'horas_normales' => 'decimal:2',
            'horas_extra' => 'decimal:2',
        ];
    }

    public function operario()
    {
        return $this->belongsTo(Usuario::class, 'operario_id');
    }

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
}
