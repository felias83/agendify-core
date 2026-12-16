<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use App\Models\Service;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class ProviderAvailabilityController extends Controller
{
    /**
     * Consultar disponibilidad del proveedor
     *
     * Calcula los bloques horarios libres de un proveedor para una fecha y duración de servicio dadas,
     * excluyendo citas activas que se solapen y respetando el fin de la jornada laboral.
     *
     * @queryParam date string required Fecha en formato YYYY-MM-DD. Example: 2026-12-20
     * @queryParam service_id int required ID del servicio para calcular la duración del bloque. Example: 1
     *
     * @response 200 {"provider_id":1,"date":"2026-12-20","available_slots":[{"start_time":"09:00","end_time":"09:30"}]}
     * @response 422 {"message":"The date field is required."}
     */
    public function __invoke(Request $request, Provider $provider): JsonResponse
    {
        $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'service_id' => ['required', 'exists:services,id'],
        ]);

        $date = $request->input('date');
        $service = Service::findOrFail($request->input('service_id'));
        $duration = $service->duration_minutes; // Duración en minutos (ej. 30)

        // Jornada laboral estándar del proveedor (ej: 09:00 a 17:00)
        $workStart = Carbon::parse("$date 09:00:00");
        $workEnd = Carbon::parse("$date 17:00:00");

        // Obtener citas activas del proveedor para ese día
        $appointments = Appointment::where('provider_id', $provider->id)
            ->whereDate('scheduled_at', $date)
            ->whereIn('status', ['pending', 'confirmed'])
            ->get();

        $availableSlots = [];
        $currentSlotStart = $workStart->copy();

        // Generar intervalos y verificar solapamientos
        while ($currentSlotStart->copy()->addMinutes($duration)->lte($workEnd)) {
            $slotEnd = $currentSlotStart->copy()->addMinutes($duration);
            $isAvailable = true;

            foreach ($appointments as $appointment) {
                $apptStart = Carbon::parse($appointment->scheduled_at);
                $apptEnd = Carbon::parse($appointment->ends_at);

                // Comprobar si el hueco se solapa con una cita existente
                if ($currentSlotStart->lt($apptEnd) && $slotEnd->gt($apptStart)) {
                    $isAvailable = false;
                    break;
                }
            }

            if ($isAvailable) {
                $availableSlots[] = [
                    'start_time' => $currentSlotStart->format('H:i'),
                    'end_time' => $slotEnd->format('H:i'),
                ];
            }

            // Avanzar al siguiente intervalo (puedes ajustar el salto, aquí usa la duración del servicio)
            $currentSlotStart->addMinutes($duration);
        }

        return response()->json([
            'provider_id' => $provider->id,
            'date' => $date,
            'available_slots' => $availableSlots,
        ]);
    }
}