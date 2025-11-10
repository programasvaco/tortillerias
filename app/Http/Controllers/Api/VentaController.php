<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Venta;
use App\Models\Tienda;
use App\Models\Cliente;
use App\Models\Articulo;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class VentaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Venta::with(['tienda', 'cliente', 'articulo']);

        // Filtros
        if ($request->has('tienda_id') && $request->tienda_id) {
            $query->porTienda($request->tienda_id);
        }

        if ($request->has('cliente_id') && $request->cliente_id) {
            $query->porCliente($request->cliente_id);
        }

        if ($request->has('articulo_id') && $request->articulo_id) {
            $query->porArticulo($request->articulo_id);
        }

        if ($request->has('fecha_inicio') && $request->has('fecha_fin')) {
            $query->entreFechas($request->fecha_inicio, $request->fecha_fin);
        }

        if ($request->has('estado_venta') && $request->estado_venta) {
            $query->where('estado_venta', $request->estado_venta);
        }

        // Ordenamiento
        $orden = $request->get('orden', 'fecha_venta');
        $direccion = $request->get('direccion', 'desc');
        $query->orderBy($orden, $direccion);

        // Paginación
        $perPage = $request->get('per_page', 15);
        $ventas = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $ventas->items(),
            'pagination' => [
                'total' => $ventas->total(),
                'per_page' => $ventas->perPage(),
                'current_page' => $ventas->currentPage(),
                'last_page' => $ventas->lastPage()
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'tienda_id' => 'required|exists:tiendas,id',
            'cliente_id' => 'required|exists:clientes,id',
            'articulo_id' => 'required|exists:articulos,id',
            'fecha_venta' => 'required|date',
            'cantidad' => 'required|integer|min:1',
            'precio_unitario' => 'required|numeric|min:0',
            'descuento' => 'nullable|numeric|min:0',
            'tipo_venta' => 'required|in:contado,credito',
            'estado_venta' => 'required|in:completada,pendiente,cancelada',
            'observaciones' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Verificar que los modelos existen
        $tienda = Tienda::find($request->tienda_id);
        $cliente = Cliente::find($request->cliente_id);
        $articulo = Articulo::find($request->articulo_id);

        if (!$tienda || !$cliente || !$articulo) {
            return response()->json([
                'success' => false,
                'message' => 'Tienda, cliente o artículo no encontrado'
            ], 404);
        }

        DB::beginTransaction();

        try {
            $venta = Venta::create($request->all());

            // Actualizar saldo del cliente si es venta a crédito
            if ($request->tipo_venta === 'credito' && $request->estado_venta === 'completada') {
                $cliente->saldo += $venta->total;
                $cliente->save();
            }

            DB::commit();

            // Cargar relaciones para la respuesta
            $venta->load(['tienda', 'cliente', 'articulo']);

            return response()->json([
                'success' => true,
                'message' => 'Venta registrada correctamente',
                'data' => $venta
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar la venta: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $venta = Venta::with(['tienda', 'cliente', 'articulo'])->find($id);

        if (!$venta) {
            return response()->json([
                'success' => false,
                'message' => 'Venta no encontrada'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $venta
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $venta = Venta::with(['cliente'])->find($id);

        if (!$venta) {
            return response()->json([
                'success' => false,
                'message' => 'Venta no encontrada'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'tienda_id' => 'sometimes|required|exists:tiendas,id',
            'cliente_id' => 'sometimes|required|exists:clientes,id',
            'articulo_id' => 'sometimes|required|exists:articulos,id',
            'fecha_venta' => 'sometimes|required|date',
            'cantidad' => 'sometimes|required|integer|min:1',
            'precio_unitario' => 'sometimes|required|numeric|min:0',
            'descuento' => 'nullable|numeric|min:0',
            'tipo_venta' => 'sometimes|required|in:contado,credito',
            'estado_venta' => 'sometimes|required|in:completada,pendiente,cancelada',
            'observaciones' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();

        try {
            $saldoAnterior = 0;
            $actualizarSaldo = false;

            // Si cambia el tipo de venta o el estado, actualizar saldo del cliente
            if (($request->has('tipo_venta') || $request->has('estado_venta') || $request->has('cantidad') || $request->has('precio_unitario') || $request->has('descuento')) && 
                ($venta->tipo_venta === 'credito' || $request->tipo_venta === 'credito')) {
                
                $saldoAnterior = $venta->total;
                $actualizarSaldo = true;
            }

            $venta->update($request->all());

            // Actualizar saldo del cliente si es necesario
            if ($actualizarSaldo && $venta->cliente) {
                $cliente = $venta->cliente;
                
                // Revertir saldo anterior y aplicar nuevo
                if ($venta->estaCompletada()) {
                    $cliente->saldo = $cliente->saldo - $saldoAnterior + $venta->total;
                    $cliente->save();
                }
            }

            DB::commit();

            $venta->load(['tienda', 'cliente', 'articulo']);

            return response()->json([
                'success' => true,
                'message' => 'Venta actualizada correctamente',
                'data' => $venta
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar la venta: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $venta = Venta::with(['cliente'])->find($id);

        if (!$venta) {
            return response()->json([
                'success' => false,
                'message' => 'Venta no encontrada'
            ], 404);
        }

        DB::beginTransaction();

        try {
            // Revertir saldo del cliente si era venta a crédito completada
            if ($venta->tipo_venta === 'credito' && $venta->estaCompletada() && $venta->cliente) {
                $venta->cliente->saldo -= $venta->total;
                $venta->cliente->save();
            }

            $venta->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Venta eliminada correctamente'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar la venta: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Estadísticas de ventas acumuladas por tienda
     */
    public function estadisticasPorTienda(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $estadisticas = Venta::with('tienda')
            ->select(
                'tienda_id',
                DB::raw('COUNT(*) as total_ventas'),
                DB::raw('SUM(cantidad) as total_unidades'),
                DB::raw('SUM(total) as total_ingresos'),
                DB::raw('AVG(total) as promedio_venta')
            )
            ->completadas()
            ->entreFechas($request->fecha_inicio, $request->fecha_fin)
            ->groupBy('tienda_id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $estadisticas,
            'periodo' => [
                'fecha_inicio' => $request->fecha_inicio,
                'fecha_fin' => $request->fecha_fin
            ]
        ]);
    }

    /**
     * Ventas acumuladas por artículo
     */
    public function ventasPorArticulo(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $ventas = Venta::with('articulo')
            ->select(
                'articulo_id',
                DB::raw('SUM(cantidad) as total_vendido'),
                DB::raw('SUM(total) as total_ingresos'),
                DB::raw('AVG(precio_unitario) as precio_promedio')
            )
            ->completadas()
            ->entreFechas($request->fecha_inicio, $request->fecha_fin)
            ->groupBy('articulo_id')
            ->orderByDesc('total_vendido')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $ventas,
            'periodo' => [
                'fecha_inicio' => $request->fecha_inicio,
                'fecha_fin' => $request->fecha_fin
            ]
        ]);
    }

    /**
     * Ventas acumuladas por cliente
     */
    public function ventasPorCliente(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $ventas = Venta::with('cliente')
            ->select(
                'cliente_id',
                DB::raw('COUNT(*) as total_compras'),
                DB::raw('SUM(total) as total_gastado'),
                DB::raw('AVG(total) as promedio_compra'),
                DB::raw('MAX(fecha_venta) as ultima_compra')
            )
            ->completadas()
            ->entreFechas($request->fecha_inicio, $request->fecha_fin)
            ->groupBy('cliente_id')
            ->orderByDesc('total_gastado')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $ventas,
            'periodo' => [
                'fecha_inicio' => $request->fecha_inicio,
                'fecha_fin' => $request->fecha_fin
            ]
        ]);
    }

    /**
     * Resumen general de ventas
     */
    public function resumenGeneral(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $resumen = Venta::completadas()
            ->entreFechas($request->fecha_inicio, $request->fecha_fin)
            ->select(
                DB::raw('COUNT(*) as total_ventas'),
                DB::raw('SUM(cantidad) as total_unidades'),
                DB::raw('SUM(total) as total_ingresos'),
                DB::raw('AVG(total) as ticket_promedio'),
                DB::raw('COUNT(DISTINCT cliente_id) as clientes_unicos'),
                DB::raw('COUNT(DISTINCT articulo_id) as articulos_vendidos'),
                DB::raw('COUNT(DISTINCT tienda_id) as tiendas_activas')
            )
            ->first();

        return response()->json([
            'success' => true,
            'data' => $resumen,
            'periodo' => [
                'fecha_inicio' => $request->fecha_inicio,
                'fecha_fin' => $request->fecha_fin
            ]
        ]);
    }
}