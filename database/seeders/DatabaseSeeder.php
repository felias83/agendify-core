<?php

namespace Database\Seeders;

use App\Models\Provider;
use App\Models\Service;
use App\Models\Client;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // (Opcional) Si quieres conservar el usuario de prueba por defecto de Laravel:
        \App\Models\User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // 1. Crear 5 proveedores (doctores/terapeutas) con datos falsos
        $providers = Provider::factory(5)->create();

        // 2. A cada proveedor le creamos 2 servicios relacionados
        foreach ($providers as $provider) {
            Service::factory(2)->create([
                'provider_id' => $provider->id,
            ]);
        }

        // 3. Crear 10 clientes de prueba
        Client::factory(10)->create();
    }
}