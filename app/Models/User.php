<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'telefono',
        'avatar',
        'activo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'activo' => 'boolean',
    ];

    public function pedidos()
    {
        return $this->hasMany(Pedido::class);
    }

    public function repartidor()
    {
        return $this->hasOne(Repartidor::class);
    }

    /**
     * Pantalla de entrada: quien no ve el panel pero es repartidor va a "Mis Entregas".
     */
    public function rutaDeInicio(): string
    {
        if (! $this->can('ver dashboard') && $this->repartidor()->exists()) {
            return route('repartidor.index');
        }

        return route('dashboard');
    }

    public function getNombreRolAttribute(): string
    {
        return $this->getRoleNames()->first() ?? 'Sin rol';
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/'.$this->avatar);
        }
        $inicial = strtoupper(substr($this->name, 0, 1));

        return "https://ui-avatars.com/api/?name={$this->name}&background=0D6EFD&color=fff&size=128";
    }
}
