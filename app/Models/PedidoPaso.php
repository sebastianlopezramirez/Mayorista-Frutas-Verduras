<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Spec 004 · RF-2: un cambio de paso del pedido (línea de tiempo y auditoría de tiempos).
 */
class PedidoPaso extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'pedido_pasos';

    protected $fillable = ['pedido_id', 'de', 'a', 'user_id', 'motivo'];

    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
