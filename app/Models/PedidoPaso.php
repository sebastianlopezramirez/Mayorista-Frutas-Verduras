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

    protected $fillable = ['pedido_id', 'de', 'a', 'user_id', 'autor', 'motivo'];

    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    /** Spec 005 · RF-14: la respuesta la dio el cliente desde "Mi pedido". */
    public function esDelCliente(): bool
    {
        return $this->autor === 'cliente';
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
