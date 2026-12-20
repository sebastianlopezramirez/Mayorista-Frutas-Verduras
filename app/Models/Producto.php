<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Producto extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'categoria_id', 'codigo', 'nombre', 'descripcion',
        'precio', 'precio_unidad', 'precio_delivery', 'imagen', 'unidad', 'paso_gramos',
        'stock', 'disponible', 'activo', 'es_ejemplo',
    ];

    /** RF-11: un paso de 1 libra mientras no se diga otra cosa. */
    protected $attributes = [
        'paso_gramos' => 500,
    ];

    protected $casts = [
        'paso_gramos' => 'integer',
        'es_ejemplo' => 'boolean',
        'precio' => 'integer',
        'precio_unidad' => 'integer',
        'precio_delivery' => 'integer',
        'disponible' => 'boolean',
        'activo' => 'boolean',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function pedidoItems()
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function getImagenUrlAttribute(): string
    {
        if ($this->imagen) {
            return asset('storage/'.$this->imagen);
        }

        return asset('img/producto-default.png');
    }

    public function getPrecioFinalAttribute(): int
    {
        return (int) ($this->precio_delivery ?? $this->precio);
    }

    public function scopeDisponibles($query)
    {
        return $query->where('disponible', true)->where('activo', true);
    }
}
