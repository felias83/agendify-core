<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Client;
use App\Models\Provider;
use App\Models\Service;
use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_prevents_overlapping_appointments_for_the_same_provider()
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

        $start = now()->addDay()->setTime(10, 0, 0);
        $end = $start->copy()->addMinutes(30);

        Appointment::create([
            'client_id' => $client->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'scheduled_at' => $start->toDateTimeString(),
            'ends_at' => $end->toDateTimeString(),
            'duration_minutes' => 30,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/appointments', [
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'scheduled_at' => $start->toDateTimeString(),
        ]);

        $response->assertStatus(409)
            ->assertJson([
                'message' => 'El horario seleccionado ya no está disponible.',
            ]);
    }
}