<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProviderController extends Controller
{
    /**
     * Listar todos los proveedores (Público, útil para que los clientes elijan con quién reservar).
     */
    public function index()
    {
        return response()->json([
            'data' => Provider::all()
        ]);
    }

    /**
     * Mostrar detalles de un proveedor específico.
     */
    public function show(Provider $provider)
    {
        return response()->json([
            'data' => $provider
        ]);
    }

    /**
     * Crear un nuevo proveedor (Exclusivo Administradores).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:providers,email',
            'phone' => 'nullable|string|max:20',
            'user_id' => 'nullable|exists:users,id|unique:users,provider_id',
        ]);

        return DB::transaction(function () use ($validated) {
            $provider = Provider::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
            ]);

            // Si se proporciona un user_id, convertimos ese usuario en proveedor
            if (!empty($validated['user_id'])) {
                $user = User::findOrFail($validated['user_id']);
                $user->update([
                    'role' => 'provider',
                    'provider_id' => $provider->id,
                    'client_id' => null, // Un usuario es cliente O proveedor
                ]);
            }

            return response()->json([
                'message' => 'Proveedor registrado exitosamente',
                'data' => $provider
            ], 201);
        });
    }

    /**
     * Vincular un usuario existente al rol de proveedor (Exclusivo Administradores).
     */
    public function assignToUser(Request $request, Provider $provider)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = User::findOrFail($request->user_id);

        $user->update([
            'role' => 'provider',
            'provider_id' => $provider->id,
        ]);

        return response()->json([
            'message' => 'Proveedor vinculado al usuario correctamente',
            'data' => $user->load('provider')
        ]);
    }
}