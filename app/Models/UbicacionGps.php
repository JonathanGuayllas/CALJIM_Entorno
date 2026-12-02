<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UbicacionGps extends Model
{
    protected $table = 'ubicaciones_gps';
    public $timestamps = false;

    protected $fillable = [
        'pedido_id',
        'maquinaria_id',
        'operario_id',
        'latitud',
        'longitud',
        'velocidad_kmh',
        'en_parada',
        'fecha_hora_registro',
    ];

    protected function casts(): array
    {
        return [
            'latitud' => 'float',
            'longitud' => 'float',
            'velocidad_kmh' => 'float',
            'en_parada' => 'boolean',
            'fecha_hora_registro' => 'datetime',
        ];
    }

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function maquinaria()
    {
        return $this->belongsTo(Maquinaria::class, 'maquinaria_id');
    }

    public function operario()
    {
        return $this->belongsTo(Usuario::class, 'operario_id');
    }
}
