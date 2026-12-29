<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Provider;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $password = 'Password123!';

        // 1. Usuario de prueba por defecto (idempotente)
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => $password,
                'role' => 'client',
            ]
        );

        // 2. Datos aleatorios base (proveedores, servicios y clientes)
        $providers = Provider::factory(5)->create();

        foreach ($providers as $provider) {
            Service::factory(2)->create([
                'provider_id' => $provider->id,
            ]);
        }

        $clients = Client::factory(10)->create();

        // 3. Usuarios fijos con roles para login rápido en API / UI
        $firstProvider = $providers->first();
        $firstClient = $clients->first();

        User::firstOrCreate(
            ['email' => 'admin@agendify.local'],
            [
                'name' => 'Admin Demo',
                'password' => $password,
                'role' => 'admin',
                'provider_id' => null,
                'client_id' => null,
            ]
        );

        User::firstOrCreate(
            ['email' => 'provider@agendify.local'],
            [
                'name' => 'Provider Demo',
                'password' => $password,
                'role' => 'provider',
                'provider_id' => $firstProvider?->id,
                'client_id' => null,
            ]
        );

        User::firstOrCreate(
            ['email' => 'client@agendify.local'],
            [
                'name' => 'Client Demo',
                'password' => $password,
                'role' => 'client',
                'provider_id' => null,
                'client_id' => $firstClient?->id,
            ]
        );

        // 4. Citas de ejemplo sobre el primer proveedor y servicio
        $service = $firstProvider?->services()->first();

        if ($firstProvider && $firstClient && $service) {
            $duration = (int) ($service->duration_minutes ?? 30);
            $tomorrow10 = Carbon::tomorrow()->setTime(10, 0, 0);

            Appointment::firstOrCreate(
                [
                    'provider_id' => $firstProvider->id,
                    'client_id' => $firstClient->id,
                    'service_id' => $service->id,
                    'scheduled_at' => $tomorrow10,
                ],
                [
                    'ends_at' => (clone $tomorrow10)->addMinutes($duration),
                    'duration_minutes' => $duration,
                    'status' => 'confirmed',
                    'internal_notes' => 'Cita de prueba para verificar disponibilidad y colisiones.',
                ]
            );
        }
    }
}