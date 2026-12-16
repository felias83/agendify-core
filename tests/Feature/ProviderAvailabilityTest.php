<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Client;
use App\Models\Provider;
use App\Models\Service;
use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_available_slots_excluding_booked_ones()
    {
        // 1. Configurar datos de prueba
        $client = Client::factory()->create();
        $user = User::factory()->create([
            'role' => 'client',
            'client_id' => $client->id,
        ]);

        $provider = Provider::factory()->create();
        $service = Service::factory()->create([
            'provider_id' => $provider->id,
            'duration_minutes' => 30
        ]);

        // 2. Crear una cita existente que bloquee de 10:00 a 10:30
        Appointment::create([
            'client_id' => $client->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'scheduled_at' => '2026-12-10 10:00:00',
            'ends_at' => '2026-12-10 10:30:00',
            'duration_minutes' => 30,
            'status' => 'pending',
        ]);

        // 3. Consultar el endpoint de disponibilidad
        $response = $this->actingAs($user, 'sanctum')->getJson(
            "/api/v1/providers/{$provider->id}/availability?date=2026-12-10&service_id={$service->id}"
        );

        // 4. Afirmar que responde con éxito, contiene la estructura y excluye el hueco ocupado
        $response->assertStatus(200)
            ->assertJsonStructure([
                'provider_id',
                'date',
                'available_slots' => [
                    '*' => ['start_time', 'end_time']
                ]
            ])
            ->assertJsonMissing([
                'start_time' => '10:00',
                'end_time' => '10:30'
            ])
            ->assertJsonFragment([
                'start_time' => '09:00',
                'end_time' => '09:30'
            ]);
    }
    public function test_cancelled_appointments_do_not_block_available_slots()
    {
        $client = Client::factory()->create();
        $user = User::factory()->create([
            'role' => 'client',
            'client_id' => $client->id,
        ]);

        $provider = Provider::factory()->create();
        $service = Service::factory()->create([
            'provider_id' => $provider->id,
            'duration_minutes' => 30,
        ]);

        $targetDate = now()->addDay()->toDateString();

        Appointment::create([
            'client_id' => $client->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'scheduled_at' => "{$targetDate} 10:00:00",
            'ends_at' => "{$targetDate} 10:30:00",
            'duration_minutes' => 30,
            'status' => 'cancelled',
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson(
            "/api/v1/providers/{$provider->id}/availability?date={$targetDate}&service_id={$service->id}"
        );

        $response->assertStatus(200)
            ->assertJsonFragment([
                'start_time' => '10:00',
                'end_time' => '10:30',
            ]);
    }

    public function test_it_does_not_generate_slots_exceeding_end_of_working_hours()
    {
        $client = Client::factory()->create();
        $user = User::factory()->create([
            'role' => 'client',
            'client_id' => $client->id,
        ]);

        $provider = Provider::factory()->create();
        $service = Service::factory()->create([
            'provider_id' => $provider->id,
            'duration_minutes' => 60,
        ]);

        $targetDate = now()->addDay()->toDateString();

        $response = $this->actingAs($user, 'sanctum')->getJson(
            "/api/v1/providers/{$provider->id}/availability?date={$targetDate}&service_id={$service->id}"
        );

        $response->assertStatus(200)
            ->assertJsonFragment([
                'start_time' => '16:00',
                'end_time' => '17:00',
            ])
            ->assertJsonMissing([
                'start_time' => '16:30',
                'end_time' => '17:30',
            ]);
    }
}