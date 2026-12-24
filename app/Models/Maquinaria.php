<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Maquinaria extends Model
{
    protected $table = 'maquinarias';

    protected $fillable = [
        'codigo_placa',
        'nombre',
        'tipo',
        'marca_modelo',
        'capacidad_m3',
        'tarifa_hora_alquiler',
        'horometro_actual',
        'proximo_mantenimiento_hrs',
        'nivel_combustible',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'capacidad_m3' => 'decimal:2',
            'tarifa_hora_alquiler' => 'decimal:2',
            'horometro_actual' => 'decimal:2',
            'proximo_mantenimiento_hrs' => 'decimal:2',
            'nivel_combustible' => 'integer',
        ];
    }

    public function mantenimientos()
    {
        return $this->hasMany(Mantenimiento::class, 'maquinaria_id');
    }
}
