<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Pedido extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'numero', 'codigo_cliente', 'aviso_cliente', 'cliente_id', 'user_id', 'origen', 'fuera_de_plazo', 'fecha_propuesta', 'repartidor_id',
        'direccion_entrega', 'referencia_entrega', 'distrito_entrega',
        'estado', 'tipo_pago', 'estado_pago',
        'subtotal', 'costo_delivery', 'descuento', 'total', 'total_final',
        'notas', 'motivo_cancelacion', 'fecha_programada', 'franja', 'quien_recibe', 'donde_dejar', 'fecha_entrega',
    ];

    protected $casts = [
        'subtotal' => 'integer',
        'costo_delivery' => 'integer',
        'descuento' => 'integer',
        'total' => 'integer',
        'total_final' => 'integer',
        'fuera_de_plazo' => 'boolean',
        'fecha_propuesta' => 'boolean',
        'fecha_programada' => 'datetime',
        'fecha_entrega' => 'datetime',
    ];

    /** Spec 005 · RF-1: cada pedido nace con su enlace secreto para el cliente. */
    protected static function booted(): void
    {
        static::creating(function (Pedido $pedido) {
            $pedido->codigo_cliente ??= Str::random(40);
        });
    }

    /** Spec 005 · RF-1 y RF-5: enlace que se le envía al cliente por WhatsApp. */
    public function getLinkClienteAttribute(): string
    {
        if (! $this->codigo_cliente) {
            $this->forceFill(['codigo_cliente' => Str::random(40)])->save();
        }

        return route('mipedido.ver', $this->codigo_cliente);
    }

    public static function generarNumero(): string
    {
        $ultimo = static::withTrashed()->latest('id')->first();
        $numero = $ultimo ? ($ultimo->id + 1) : 1;

        return 'PED-'.date('Ymd').'-'.str_pad($numero, 4, '0', STR_PAD_LEFT);
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function operador()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function repartidor()
    {
        return $this->belongsTo(Repartidor::class);
    }

    public function items()
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function entregas()
    {
        return $this->hasMany(Entrega::class);
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class);
    }

    /** Spec 004 · RF-2: línea de tiempo, del más viejo al más nuevo. */
    public function pasos()
    {
        return $this->hasMany(PedidoPaso::class)->orderBy('created_at')->orderBy('id');
    }

    /** Spec 004 · RF-13: lo que se cobra (el total final si ya se anotó el peso real). */
    public function getTotalACobrarAttribute(): int
    {
        return $this->total_final ?? $this->total;
    }

    /** Spec 004 (prueba de sebastian, 2026-12-21): lo que ya pagó el cliente (pagos completados). */
    public function getPagadoAttribute(): int
    {
        return (int) $this->pagos()->where('estado', 'completado')->sum('monto');
    }

    /** Lo que falta por cobrar: nunca se cobra dos veces. */
    public function getSaldoAttribute(): int
    {
        return max(0, $this->total_a_cobrar - $this->pagado);
    }

    /** Si pagó el estimado y el peso real bajó el total, esto es lo que hay que devolverle. */
    public function getPagadoDeMasAttribute(): int
    {
        return max(0, $this->pagado - $this->total_a_cobrar);
    }

    public function getEstadoBadgeAttribute(): string
    {
        return match ($this->estado) {
            'pendiente' => 'warning',
            'confirmado' => 'info',
            'preparando' => 'primary',
            'listo' => 'secondary',
            'en_camino' => 'info',
            'entregado' => 'success',
            'cancelado' => 'danger',
            'devuelto' => 'dark',
            default => 'secondary',
        };
    }

    public function getEstadoTextoAttribute(): string
    {
        return match ($this->estado) {
            'pendiente' => 'Pendiente',
            'confirmado' => 'Confirmado',
            'preparando' => 'En Preparación',
            'listo' => 'Listo para recoger',
            'en_camino' => 'En Camino',
            'entregado' => 'Entregado',
            'cancelado' => 'Cancelado',
            'devuelto' => 'Devuelto',
            default => ucfirst($this->estado),
        };
    }

    public function scopePorEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopeHoy($query)
    {
        return $query->whereDate('created_at', today());
    }
}
