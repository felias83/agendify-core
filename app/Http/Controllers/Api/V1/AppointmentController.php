<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Dedoc\Scramble\Attributes\Response;

class AppointmentController extends Controller
{
    /**
     * Listar citas con filtrado automático según el rol del usuario autenticado.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Appointment::with(['client', 'provider', 'service']);

        // Si es cliente, solo ve sus propias reservas
        if ($user->role === 'client') {
            $query->where('client_id', $user->client_id);
        }

        // Si es proveedor, solo ve las citas asignadas a su perfil profesional
        if ($user->role === 'provider') {
            $query->where('provider_id', $user->provider_id);
        }

        //  Filtro opcional por estado (?status=pending)
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        //  Filtro opcional por rango de fechas (?from=2026-12-01&to=2026-12-31)
        if ($request->filled('from')) {
            $query->whereDate('scheduled_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('scheduled_at', '<=', $request->to);
        }

        // Si es admin, puede ver todas (no aplicamos filtros adicionales)

        return response()->json([
            'data' => $query->latest('scheduled_at')->paginate(15)
        ]);
    }

    /**
     * Crear una cita
     *
     * Registra una nueva cita verificando que no exista solapamiento horario
     * con otras citas activas del mismo proveedor.
     *
     * @bodyParam provider_id int required ID del proveedor. Example: 1
     * @bodyParam service_id int required ID del servicio. Example: 1
     * @bodyParam scheduled_at string required Fecha y hora de inicio (YYYY-MM-DD HH:MM:SS). Example: 2026-12-20 10:00:00
     *
     * @response 201 {"message":"Cita creada con éxito.","data":{"id":5,"status":"pending"}}
     * @response 409 {"message":"El horario seleccionado ya no está disponible."}
     * @response 422 {"message":"The scheduled at field must be a date after now."}
     */
    #[Response(201, type: 'array{message: string, data: array{id: int, client_id: int, provider_id: int, service_id: int, scheduled_at: string, ends_at: string, duration_minutes: int, status: string}}')]
    #[Response(409, type: 'array{message: string}')]
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'provider_id' => 'required|exists:providers,id',
            'service_id' => 'required|exists:services,id',
            'scheduled_at' => 'required|date|after:now',
        ]);

        $user = $request->user();

        // Validación defensiva por si el usuario es admin/proveedor intentando agendar como cliente
        if (! $user->client_id) {
            return response()->json([
                'message' => 'El usuario actual no cuenta con un perfil de cliente asociado para realizar reservas.'
            ], 422);
        }

        $service = Service::findOrFail($request->service_id);
        $startTime = Carbon::parse($request->scheduled_at);
        $endTime = (clone $startTime)->addMinutes($service->duration_minutes);

        return DB::transaction(function () use ($request, $user, $service, $startTime, $endTime) {

            // Blindaje contra condiciones de carrera (doble agendamiento) con bloqueo pesimista
            $conflictingAppointment = Appointment::where('provider_id', $request->provider_id)
                ->where('status', '!=', 'cancelled')
                ->where(function ($query) use ($startTime, $endTime) {
                    $query->where('scheduled_at', '<', $endTime)
                        ->where('ends_at', '>',  $startTime);
                })
                ->lockForUpdate()
                ->exists();

            if ($conflictingAppointment) {
                return response()->json([
                    'message' => 'El horario seleccionado ya no está disponible.'
                ], 409);
            }

            $appointment = Appointment::create([
                'client_id' => $user->client_id, // Seguro: inyectado directamente desde el token
                'provider_id' => $request->provider_id,
                'service_id' => $request->service_id,
                'scheduled_at' => $startTime,
                'ends_at' => $endTime,
                'duration_minutes' => $service->duration_minutes,
                'status' => 'pending', // Nace pendiente de aprobación
            ]);

            return response()->json([
                'message' => 'Cita solicitada exitosamente',
                'data' => $appointment->load(['provider', 'service'])
            ], 201);
        });
    }

    /**
     * Mostrar una cita específica (validando propiedad).
     */
    public function show(Request $request, Appointment $appointment)
    {
        $user = $request->user();

        // Control de acceso básico por recurso
        if ($user->role === 'client' && $appointment->client_id !== $user->client_id) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        if ($user->role === 'provider' && $appointment->provider_id !== $user->provider_id) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        return response()->json([
            'data' => $appointment->load(['client', 'provider', 'service'])
        ]);
    }

    /**
     * Actualizar el estado de la cita (Aprobar / Rechazar / Completar).
     */
    public function updateStatus(Request $request, Appointment $appointment)
    {
        $request->validate([
            'status' => 'required|in:confirmed,cancelled,completed',
        ]);

        $appointment->update([
            'status' => $request->status,
        ]);

        return response()->json([
            'message' => 'Estado de la cita actualizado correctamente',
            'data' => $appointment
        ]);
    }
}