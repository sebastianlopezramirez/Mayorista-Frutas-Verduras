<?php

namespace Database\Seeders;

use App\Models\Configuracion;
use Illuminate\Database\Seeder;

/**
 * Spec 001 · RF-15: configuración inicial para Colombia (pesos, hora de Bogotá, NIT).
 * Los datos de la empresa quedan vacíos para que el dueño los complete en Configuración.
 */
class ConfiguracionSeeder extends Seeder
{
    public function run(): void
    {
        $configs = [
            // Empresa
            ['clave' => 'empresa_nombre',    'valor' => 'Mayorista Frutas y Verduras', 'grupo' => 'empresa', 'tipo' => 'text'],
            ['clave' => 'empresa_nit',       'valor' => '',                            'grupo' => 'empresa', 'tipo' => 'text'],
            ['clave' => 'empresa_telefono',  'valor' => '',                            'grupo' => 'empresa', 'tipo' => 'text'],
            ['clave' => 'empresa_email',     'valor' => '',                            'grupo' => 'empresa', 'tipo' => 'text'],
            ['clave' => 'empresa_direccion', 'valor' => 'Envigado, Antioquia',         'grupo' => 'empresa', 'tipo' => 'text'],
            // Spec 002 · RF-16: WhatsApp del negocio en "Pedido recibido".
            ['clave' => 'empresa_whatsapp',  'valor' => '3137921336',                  'grupo' => 'empresa', 'tipo' => 'text'],
            ['clave' => 'empresa_web',       'valor' => '',                            'grupo' => 'empresa', 'tipo' => 'text'],
            // Domicilio (pesos enteros)
            ['clave' => 'delivery_costo_base', 'valor' => '5000', 'grupo' => 'delivery', 'tipo' => 'number'],
            ['clave' => 'delivery_tiempo_est', 'valor' => '45',   'grupo' => 'delivery', 'tipo' => 'number'],
            ['clave' => 'delivery_radio_km',   'valor' => '10',   'grupo' => 'delivery', 'tipo' => 'number'],
            // Sistema
            // Spec 002 · RF-11: ciclo semanal de la mayorista (días ISO: 1 = lunes … 7 = domingo).
            ['clave' => 'ciclo_dias_pedido',       'valor' => '1,2,3,4,5,6',             'grupo' => 'ciclo', 'tipo' => 'text', 'descripcion' => 'Días en que el cliente puede pedir (1 = lunes … 7 = domingo)'],
            ['clave' => 'ciclo_dias_entrega',      'valor' => '1,3,4,5,6,7',             'grupo' => 'ciclo', 'tipo' => 'text', 'descripcion' => 'Días en que se entrega (el martes no)'],
            ['clave' => 'ciclo_anticipacion_dias', 'valor' => '2',                       'grupo' => 'ciclo', 'tipo' => 'number', 'descripcion' => 'Días mínimos entre el pedido y la entrega'],
            ['clave' => 'ciclo_dia_cierre',        'valor' => '1',                       'grupo' => 'ciclo', 'tipo' => 'number', 'descripcion' => 'Se entrega como máximo hasta este día siguiente (1 = lunes)'],
            ['clave' => 'ciclo_franjas',           'valor' => '08:00-12:00,14:00-18:00', 'grupo' => 'ciclo', 'tipo' => 'text', 'descripcion' => 'Franjas de entrega separadas por coma'],
            ['clave' => 'moneda_simbolo',     'valor' => '$',              'grupo' => 'sistema', 'tipo' => 'text'],
            ['clave' => 'moneda_codigo',      'valor' => 'COP',            'grupo' => 'sistema', 'tipo' => 'text'],
            ['clave' => 'timezone',           'valor' => 'America/Bogota', 'grupo' => 'sistema', 'tipo' => 'text'],
            ['clave' => 'pedidos_por_pagina', 'valor' => '20',             'grupo' => 'sistema', 'tipo' => 'number'],
            // Notificaciones
            ['clave' => 'notif_email',    'valor' => '1', 'grupo' => 'notificaciones', 'tipo' => 'number', 'descripcion' => 'Enviar email al cliente en cambios de estado (1=sí, 0=no)'],
            ['clave' => 'notif_whatsapp', 'valor' => '1', 'grupo' => 'notificaciones', 'tipo' => 'number', 'descripcion' => 'Mostrar botón Notificar por WhatsApp en pedidos'],
        ];

        foreach ($configs as $config) {
            Configuracion::firstOrCreate(['clave' => $config['clave']], $config);
        }
    }
}
