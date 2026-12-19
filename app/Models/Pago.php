<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pago extends Model
{
    use HasFactory;

    protected $fillable = [
        'pedido_id', 'registrado_por', 'referencia', 'metodo',
        'monto', 'vuelto', 'estado', 'comprobante_tipo',
        'comprobante_numero', 'notas', 'fecha_pago',
    ];

    protected $casts = [
        'monto'      => 'integer',
        'vuelto'     => 'integer',
        'fecha_pago' => 'datetime',
    ];

    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    /** Spec 001 · RF-5: únicos medios de pago (clave => etiqueta). */
    public const METODOS = [
        'efectivo' => 'Efectivo',
        'transferencia' => 'Transferencia',
        'wompi' => 'Wompi',
    ];

    public function getMetodoIconoAttribute(): string
    {
        return match($this->metodo) {
            'efectivo'     => 'bi-cash-coin',
            'transferencia'=> 'bi-bank',
            'wompi'        => 'bi-credit-card',
            default        => 'bi-wallet2',
        };
    }
}
