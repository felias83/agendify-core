<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AppointmentActionController extends Controller
{
    /**
     * Cancelar una cita
     *
     * Cancela una cita pendiente perteneciente al cliente autenticado, al proveedor asignado o a un administrador.
     *
     * @response 200 {"message":"Cita cancelada con éxito.","data":{"id":4,"status":"cancelled"}}
     * @response 403 {"message":"No autorizado."}
     * @response 422 {"message":"La cita ya se encuentra en estado 'completed' y no puede ser cancelada."}
     */
    public function cancel(Request $request, Appointment $appointment): JsonResponse
    {
        $user = $request->user();

        // Validar permisos: un cliente solo puede cancelar sus citas, el proveedor las suyas, o un admin cualquiera
        if ($user->role === 'client' && $appointment->client_id !== $user->client_id) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        if ($user->role === 'provider' && $appointment->provider_id !== $user->provider_id) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        // Validar que la cita no esté ya cancelada o completada
        if (in_array($appointment->status, ['cancelled', 'completed'])) {
            return response()->json([
                'message' => "La cita ya se encuentra en estado '{$appointment->status}' y no puede ser cancelada."
            ], 422);
        }

        $appointment->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Cita cancelada con éxito.',
            'data' => $appointment
        ]);
    }

    /**
     * Completar una cita
     *
     * Marca una cita como completada. Solo permitido para el proveedor de la cita o un administrador.
     *
     * @response 200 {"message":"Cita marcada como completada con éxito.","data":{"id":4,"status":"completed"}}
     * @response 403 {"message":"Los clientes no pueden marcar citas como completadas."}
     * @response 422 {"message":"No se puede completar una cita que ha sido cancelada."}
     */
    public function complete(Request $request, Appointment $appointment): JsonResponse
    {
        $user = $request->user();

        // Generalmente solo el proveedor o un administrador pueden marcar una cita como completada
        if ($user->role === 'provider' && $appointment->provider_id !== $user->provider_id) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        if ($user->role === 'client') {
            return response()->json(['message' => 'Los clientes no pueden marcar citas como completadas.'], 403);
        }

        if ($appointment->status === 'cancelled') {
            return response()->json([
                'message' => 'No se puede completar una cita que ha sido cancelada.'
            ], 422);
        }

        $appointment->update(['status' => 'completed']);

        return response()->json([
            'message' => 'Cita marcada como completada con éxito.',
            'data' => $appointment
        ]);
    }
}