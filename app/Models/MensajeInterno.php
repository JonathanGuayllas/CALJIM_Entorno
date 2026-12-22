<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MensajeInterno extends Model
{
    protected $table = 'mensajes_internos';
    public $timestamps = false;

    protected $fillable = [
        'remitente_id',
        'destinatario_id',
        'pedido_id',
        'tipo',
        'asunto',
        'contenido',
        'leido',
        'fecha_envio',
    ];

    protected function casts(): array
    {
        return [
            'leido' => 'boolean',
            'fecha_envio' => 'datetime',
        ];
    }

    public function remitente()
    {
        return $this->belongsTo(Usuario::class, 'remitente_id');
    }

    public function destinatario()
    {
        return $this->belongsTo(Usuario::class, 'destinatario_id');
    }

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
}
