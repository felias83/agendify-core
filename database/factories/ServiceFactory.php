<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\Provider; // Importamos el modelo Provider por si necesitamos asociarlo
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Asignaremos el provider_id desde el seeder, pero por seguridad podemos ponerle un factory o dejarlo que se inyecte
            'provider_id' => Provider::factory(), 
            'name' => $this->faker->randomElement([
                'Consulta General', 
                'Limpieza Profunda', 
                'Sesión de Evaluación', 
                'Revisión y Diagnóstico', 
                'Seguimiento Terapéutico'
            ]),
            'duration_minutes' => $this->faker->randomElement([30, 45, 60]),
            'price' => $this->faker->randomFloat(2, 30, 120), // Precio entre 30 y 120 con 2 decimales
        ];
    }
}