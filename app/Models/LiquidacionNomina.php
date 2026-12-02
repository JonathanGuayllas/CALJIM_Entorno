<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiquidacionNomina extends Model
{
    protected $table = 'liquidaciones_nomina';
    public $timestamps = false;

    protected $fillable = [
        'operario_id',
        'periodo_inicio',
        'periodo_fin',
        'total_horas_normales',
        'total_horas_extra',
        'monto_horas_normales',
        'monto_horas_extra',
        'deducciones',
        'neto_pagar',
        'fecha_pago',
        'comprobante_pdf_url',
    ];

    protected function casts(): array
    {
        return [
            'periodo_inicio' => 'date',
            'periodo_fin' => 'date',
            'fecha_pago' => 'date',
            'total_horas_normales' => 'decimal:2',
            'total_horas_extra' => 'decimal:2',
            'monto_horas_normales' => 'decimal:2',
            'monto_horas_extra' => 'decimal:2',
            'deducciones' => 'decimal:2',
            'neto_pagar' => 'decimal:2',
        ];
    }

    public function operario()
    {
        return $this->belongsTo(Usuario::class, 'operario_id');
    }
}
