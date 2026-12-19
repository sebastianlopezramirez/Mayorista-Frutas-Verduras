<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesPermisoSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Permisos del sistema
        $permisos = [
            'ver dashboard',
            'ver clientes', 'crear clientes', 'editar clientes', 'eliminar clientes',
            'ver productos', 'crear productos', 'editar productos', 'eliminar productos',
            'ver pedidos', 'crear pedidos', 'editar pedidos', 'cancelar pedidos',
            'ver repartidores', 'crear repartidores', 'editar repartidores', 'eliminar repartidores',
            'ver entregas', 'asignar entregas', 'actualizar entregas',
            'ver pagos', 'registrar pagos',
            'ver reportes',
            'ver usuarios', 'crear usuarios', 'editar usuarios', 'eliminar usuarios',
            'ver configuracion', 'editar configuracion',
        ];

        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso]);
        }

        // Roles
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin']);
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $operador = Role::firstOrCreate(['name' => 'operador']);
        $repartidor = Role::firstOrCreate(['name' => 'repartidor']);

        $superAdmin->syncPermissions(Permission::all());

        $admin->syncPermissions([
            'ver dashboard',
            'ver clientes', 'crear clientes', 'editar clientes', 'eliminar clientes',
            'ver productos', 'crear productos', 'editar productos',
            'ver pedidos', 'crear pedidos', 'editar pedidos', 'cancelar pedidos',
            'ver repartidores', 'crear repartidores', 'editar repartidores',
            'ver entregas', 'asignar entregas', 'actualizar entregas',
            'ver pagos', 'registrar pagos',
            'ver reportes',
            'ver usuarios',
        ]);

        $operador->syncPermissions([
            'ver dashboard',
            'ver clientes', 'crear clientes', 'editar clientes',
            'ver productos',
            'ver pedidos', 'crear pedidos', 'editar pedidos',
            'ver repartidores',
            'ver entregas', 'asignar entregas',
            'ver pagos', 'registrar pagos',
        ]);

        $repartidor->syncPermissions([
            'ver entregas', 'actualizar entregas',
        ]);

        // Spec 001 · RF-15: un solo administrador, con los datos del .env (nunca claves en git).
        $clave = config('app.admin.password');
        $generada = false;
        if (blank($clave)) {
            $clave = Str::password(16);
            $generada = true;
        }

        $usuario = User::firstOrCreate(
            ['email' => config('app.admin.email')],
            [
                'name' => config('app.admin.name'),
                'password' => Hash::make($clave),
                'activo' => true,
                'email_verified_at' => now(),
            ]
        );
        $usuario->assignRole('super-admin');

        if ($usuario->wasRecentlyCreated && $generada) {
            $this->command?->warn("Administrador {$usuario->email} creado con clave temporal: {$clave}");
            $this->command?->warn('Cámbiala al entrar o define ADMIN_PASSWORD en .env.');
        }
    }
}
