<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Provider;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_cancel_their_own_appointment()
    {
        $client = Client::factory()->create();
        $user = User::factory()->create([
            'role' => 'client',
            'client_id' => $client->id,
        ]);

        $provider = Provider::factory()->create();
        $service = Service::factory()->create(['provider_id' => $provider->id]);
        $start = now()->addDay()->setTime(10, 0, 0);

        $appointment = Appointment::create([
            'client_id' => $client->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'scheduled_at' => $start->toDateTimeString(),
            'ends_at' => $start->copy()->addMinutes(30)->toDateTimeString(),
            'duration_minutes' => 30,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/appointments/{$appointment->id}/cancel");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_provider_can_complete_an_appointment()
    {
        $client = Client::factory()->create();
        $provider = Provider::factory()->create();

        $user = User::factory()->create([
            'role' => 'provider',
            'provider_id' => $provider->id,
        ]);

        $service = Service::factory()->create(['provider_id' => $provider->id]);
        $start = now()->addDay()->setTime(10, 0, 0);

        $appointment = Appointment::create([
            'client_id' => $client->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'scheduled_at' => $start->toDateTimeString(),
            'ends_at' => $start->copy()->addMinutes(30)->toDateTimeString(),
            'duration_minutes' => 30,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/appointments/{$appointment->id}/complete");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'completed');
    }

    public function test_client_cannot_complete_an_appointment()
    {
        $client = Client::factory()->create();
        $user = User::factory()->create([
            'role' => 'client',
            'client_id' => $client->id,
        ]);

        $provider = Provider::factory()->create();
        $service = Service::factory()->create(['provider_id' => $provider->id]);
        $start = now()->addDay()->setTime(10, 0, 0);

        $appointment = Appointment::create([
            'client_id' => $client->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'scheduled_at' => $start->toDateTimeString(),
            'ends_at' => $start->copy()->addMinutes(30)->toDateTimeString(),
            'duration_minutes' => 30,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/appointments/{$appointment->id}/complete");

        $response->assertStatus(403);
    }

    public function test_client_cannot_cancel_another_clients_appointment()
    {
        $ownerClient = Client::factory()->create();
        $otherClient = Client::factory()->create();

        $otherUser = User::factory()->create([
            'role' => 'client',
            'client_id' => $otherClient->id,
        ]);

        $provider = Provider::factory()->create();
        $service = Service::factory()->create(['provider_id' => $provider->id]);
        $start = now()->addDay()->setTime(10, 0, 0);

        $appointment = Appointment::create([
            'client_id' => $ownerClient->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'scheduled_at' => $start->toDateTimeString(),
            'ends_at' => $start->copy()->addMinutes(30)->toDateTimeString(),
            'duration_minutes' => 30,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($otherUser, 'sanctum')
            ->patchJson("/api/v1/appointments/{$appointment->id}/cancel");

        $response->assertStatus(403);
    }

    public function test_provider_cannot_complete_another_providers_appointment()
    {
        $client = Client::factory()->create();
        $ownerProvider = Provider::factory()->create();
        $otherProvider = Provider::factory()->create();

        $otherProviderUser = User::factory()->create([
            'role' => 'provider',
            'provider_id' => $otherProvider->id,
        ]);

        $service = Service::factory()->create(['provider_id' => $ownerProvider->id]);
        $start = now()->addDay()->setTime(11, 0, 0);

        $appointment = Appointment::create([
            'client_id' => $client->id,
            'provider_id' => $ownerProvider->id,
            'service_id' => $service->id,
            'scheduled_at' => $start->toDateTimeString(),
            'ends_at' => $start->copy()->addMinutes(30)->toDateTimeString(),
            'duration_minutes' => 30,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($otherProviderUser, 'sanctum')
            ->patchJson("/api/v1/appointments/{$appointment->id}/complete");

        $response->assertStatus(403);
    }

    public function test_it_prevents_cancelling_an_already_cancelled_or_completed_appointment()
    {
        $client = Client::factory()->create();
        $user = User::factory()->create([
            'role' => 'client',
            'client_id' => $client->id,
        ]);

        $provider = Provider::factory()->create();
        $service = Service::factory()->create(['provider_id' => $provider->id]);
        $start = now()->addDay()->setTime(12, 0, 0);

        $completedAppointment = Appointment::create([
            'client_id' => $client->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'scheduled_at' => $start->toDateTimeString(),
            'ends_at' => $start->copy()->addMinutes(30)->toDateTimeString(),
            'duration_minutes' => 30,
            'status' => 'completed',
        ]);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/appointments/{$completedAppointment->id}/cancel")
            ->assertStatus(422);

        $cancelledAppointment = Appointment::create([
            'client_id' => $client->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'scheduled_at' => $start->copy()->addHour()->toDateTimeString(),
            'ends_at' => $start->copy()->addHour()->addMinutes(30)->toDateTimeString(),
            'duration_minutes' => 30,
            'status' => 'cancelled',
        ]);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/appointments/{$cancelledAppointment->id}/cancel")
            ->assertStatus(422);
    }
}