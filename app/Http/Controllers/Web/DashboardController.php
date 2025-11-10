<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Articulo;
use App\Models\Cliente;
use App\Models\Tienda;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Mostrar el dashboard
     */
    public function index(Request $request)
    {
        // Fechas para filtros
        $fechaInicio = $request->get('fecha_inicio', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $fechaFin = $request->get('fecha_fin', Carbon::now()->endOfMonth()->format('Y-m-d'));

        // Estadísticas principales
        $estadisticas = [
            'total_articulos' => Articulo::where('estado', true)->count(),
            'total_clientes' => Cliente::where('activo', true)->count(),
            'total_tiendas' => Tienda::where('estatus', 'activa')->count(),
            'total_ventas_mes' => Venta::completadas()
                ->whereBetween('fecha_venta', [$fechaInicio, $fechaFin])
                ->count(),
            'ingresos_mes' => Venta::completadas()
                ->whereBetween('fecha_venta', [$fechaInicio, $fechaFin])
                ->sum('total'),
            'ventas_pendientes' => Venta::where('estado_venta', 'pendiente')->count(),
        ];

        // Ventas recientes
        $ventasRecientes = Venta::with(['tienda', 'cliente', 'articulo'])
            ->completadas()
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        // Ventas por día (últimos 7 días)
        $ventasPorDia = Venta::completadas()
            ->whereBetween('fecha_venta', [
                Carbon::now()->subDays(6)->format('Y-m-d'),
                Carbon::now()->format('Y-m-d')
            ])
            ->select(
                DB::raw('DATE(fecha_venta) as fecha'),
                DB::raw('COUNT(*) as total_ventas'),
                DB::raw('SUM(total) as total_ingresos')
            )
            ->groupBy('fecha')
            ->orderBy('fecha')
            ->get();

        // Top productos más vendidos
        $topProductos = Venta::with('articulo')
            ->completadas()
            ->whereBetween('fecha_venta', [$fechaInicio, $fechaFin])
            ->select(
                'articulo_id',
                DB::raw('SUM(cantidad) as total_vendido'),
                DB::raw('SUM(total) as total_ingresos')
            )
            ->groupBy('articulo_id')
            ->orderByDesc('total_vendido')
            ->take(5)
            ->get();

        // Top clientes
        $topClientes = Venta::with('cliente')
            ->completadas()
            ->whereBetween('fecha_venta', [$fechaInicio, $fechaFin])
            ->select(
                'cliente_id',
                DB::raw('COUNT(*) as total_compras'),
                DB::raw('SUM(total) as total_gastado')
            )
            ->groupBy('cliente_id')
            ->orderByDesc('total_gastado')
            ->take(5)
            ->get();

        // Ventas por tienda
        $ventasPorTienda = Venta::with('tienda')
            ->completadas()
            ->whereBetween('fecha_venta', [$fechaInicio, $fechaFin])
            ->select(
                'tienda_id',
                DB::raw('COUNT(*) as total_ventas'),
                DB::raw('SUM(total) as total_ingresos')
            )
            ->groupBy('tienda_id')
            ->get();

        return view('dashboard.index', compact(
            'estadisticas',
            'ventasRecientes',
            'ventasPorDia',
            'topProductos',
            'topClientes',
            'ventasPorTienda',
            'fechaInicio',
            'fechaFin'
        ));
    }

    /**
     * Obtener datos para gráficos (API)
     */
    public function getChartData(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $fechaFin = $request->get('fecha_fin', Carbon::now()->endOfMonth()->format('Y-m-d'));

        // Ventas por día para gráfico
        $ventasChart = Venta::completadas()
            ->whereBetween('fecha_venta', [$fechaInicio, $fechaFin])
            ->select(
                DB::raw('DATE(fecha_venta) as fecha'),
                DB::raw('COUNT(*) as ventas'),
                DB::raw('SUM(total) as ingresos')
            )
            ->groupBy('fecha')
            ->orderBy('fecha')
            ->get();

        // Ventas por tipo
        $ventasPorTipo = Venta::completadas()
            ->whereBetween('fecha_venta', [$fechaInicio, $fechaFin])
            ->select(
                'tipo_venta',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(total) as ingresos')
            )
            ->groupBy('tipo_venta')
            ->get();

        return response()->json([
            'ventas_chart' => $ventasChart,
            'ventas_por_tipo' => $ventasPorTipo
        ]);
    }
}