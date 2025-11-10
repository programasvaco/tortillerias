<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tienda;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class TiendaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Tienda::query();

        // Filtro por nombre
        if ($request->has('nombre') && $request->nombre) {
            $query->porNombre($request->nombre);
        }

        // Filtro por estatus
        if ($request->has('estatus') && $request->estatus) {
            $query->porEstatus($request->estatus);
        }

        // Ordenamiento
        $orden = $request->get('orden', 'nombre');
        $direccion = $request->get('direccion', 'asc');
        $query->orderBy($orden, $direccion);

        $tiendas = $query->get();

        return response()->json([
            'success' => true,
            'data' => $tiendas,
            'count' => $tiendas->count(),
            'filtros' => [
                'nombre' => $request->nombre,
                'estatus' => $request->estatus,
                'orden' => $orden,
                'direccion' => $direccion
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|string|max:255|unique:tiendas,nombre',
            'direccion' => 'nullable|string',
            'estatus' => 'required|in:activa,inactiva,mantenimiento',
            'telefono' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'horario' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $tienda = Tienda::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Tienda creada correctamente',
            'data' => $tienda
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $tienda = Tienda::find($id);

        if (!$tienda) {
            return response()->json([
                'success' => false,
                'message' => 'Tienda no encontrada'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $tienda
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $tienda = Tienda::find($id);

        if (!$tienda) {
            return response()->json([
                'success' => false,
                'message' => 'Tienda no encontrada'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nombre' => 'sometimes|required|string|max:255|unique:tiendas,nombre,' . $tienda->id,
            'direccion' => 'nullable|string',
            'estatus' => 'sometimes|required|in:activa,inactiva,mantenimiento',
            'telefono' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'horario' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $tienda->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Tienda actualizada correctamente',
            'data' => $tienda
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $tienda = Tienda::find($id);

        if (!$tienda) {
            return response()->json([
                'success' => false,
                'message' => 'Tienda no encontrada'
            ], 404);
        }

        $tienda->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tienda eliminada correctamente'
        ]);
    }

    /**
     * Cambiar estatus de la tienda
     */
    public function cambiarEstatus(Request $request, string $id): JsonResponse
    {
        $tienda = Tienda::find($id);

        if (!$tienda) {
            return response()->json([
                'success' => false,
                'message' => 'Tienda no encontrada'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'estatus' => 'required|in:activa,inactiva,mantenimiento'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $estatusAnterior = $tienda->estatus;
        $tienda->update(['estatus' => $request->estatus]);

        return response()->json([
            'success' => true,
            'message' => 'Estatus de tienda actualizado correctamente',
            'data' => [
                'tienda' => $tienda,
                'estatus_anterior' => $estatusAnterior,
                'estatus_nuevo' => $request->estatus
            ]
        ]);
    }

    /**
     * Obtener tiendas activas
     */
    public function activas(): JsonResponse
    {
        $tiendas = Tienda::activas()
            ->orderBy('nombre')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $tiendas,
            'count' => $tiendas->count()
        ]);
    }

    /**
     * Obtener estadísticas de tiendas
     */
    public function estadisticas(): JsonResponse
    {
        $total = Tienda::count();
        $activas = Tienda::activas()->count();
        $inactivas = Tienda::inactivas()->count();
        $mantenimiento = Tienda::porEstatus('mantenimiento')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'total_tiendas' => $total,
                'activas' => $activas,
                'inactivas' => $inactivas,
                'mantenimiento' => $mantenimiento,
                'porcentaje_activas' => $total > 0 ? round(($activas / $total) * 100, 2) : 0
            ]
        ]);
    }

    /**
     * Buscar tiendas por término
     */
    public function buscar(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'termino' => 'required|string|min:2'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $termino = $request->termino;

        $tiendas = Tienda::where('nombre', 'like', "%{$termino}%")
            ->orWhere('direccion', 'like', "%{$termino}%")
            ->orWhere('email', 'like', "%{$termino}%")
            ->orderBy('nombre')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $tiendas,
            'count' => $tiendas->count(),
            'termino_busqueda' => $termino
        ]);
    }
}