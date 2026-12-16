<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    /**
     * Listar todos los servicios disponibles.
     */
    public function index()
    {
        $services = Service::all();

        return response()->json([
            'success' => true,
            'data' => $services
        ], 200);
    }

    /**
     * Crear un nuevo servicio.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:5',
            'price' => 'required|numeric|min:0',
        ]);

        $service = Service::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Servicio creado con éxito.',
            'data' => $service
        ], 201);
    }

    /**
     * Mostrar el detalle de un servicio específico.
     */
    public function show(Service $service)
    {
        return response()->json([
            'success' => true,
            'data' => $service
        ], 200);
    }

    /**
     * Actualizar un servicio existente.
     */
    public function update(Request $request, Service $service)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'sometimes|integer|min:5',
            'price' => 'sometimes|numeric|min:0',
        ]);

        $service->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Servicio actualizado con éxito.',
            'data' => $service
        ], 200);
    }

    /**
     * Eliminar un servicio (o desactivarlo).
     */
    public function destroy(Service $service)
    {
        $service->delete();

        return response()->json([
            'success' => true,
            'message' => 'Servicio eliminado con éxito.'
        ], 200);
    }
}