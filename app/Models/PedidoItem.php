<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PedidoItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'pedido_id', 'producto_id', 'nombre_producto', 'forma',
        'precio_unitario', 'cantidad', 'gramos', 'subtotal', 'notas',
        'gramos_real', 'cantidad_real', 'subtotal_real',
    ];

    protected $casts = [
        'precio_unitario' => 'integer',
        'gramos' => 'integer',
        'subtotal' => 'integer',
        'gramos_real' => 'integer',
        'cantidad_real' => 'integer',
        'subtotal_real' => 'integer',
    ];

    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    /**
     * Spec 001 · RF-10/RF-11: cantidad legible para el cliente.
     * 1.000 g → "2 lb" · 750 g → "750 g" · sin gramos → "3 und".
     */
    public function getCantidadTextoAttribute(): string
    {
        if (! $this->gramos) {
            return $this->cantidad.' und';
        }

        if ($this->gramos % 500 === 0) {
            return ($this->gramos / 500).' lb';
        }

        return number_format($this->gramos, 0, ',', '.').' g';
    }

    /** Spec 002 · RF-8: "/lb" o "/und" según cómo se pidió. */
    public function getSufijoPrecioAttribute(): string
    {
        return $this->forma === 'unidad' ? '/und' : '/lb';
    }
}
