@extends('layouts.app')

@section('title', 'Dashboard - Sistema de Ventas')

@section('styles')
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    .stat-card {
        border-radius: 10px;
        border: none;
        transition: transform 0.2s;
    }
    .stat-card:hover {
        transform: translateY(-5px);
    }
    .stat-icon {
        font-size: 2rem;
        opacity: 0.8;
    }
    .chart-container {
        background: white;
        border-radius: 10px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .recent-sales {
        max-height: 400px;
        overflow-y: auto;
    }
    .badge-sale {
        font-size: 0.75em;
    }
</style>
@endsection

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center py-4">
    <div class="d-block mb-4 mb-md-0">
        <h2 class="h4"><i class="bi bi-speedometer2"></i> Dashboard</h2>
        <p class="mb-0">Resumen general del sistema</p>
    </div>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group">
            <form method="GET" class="d-flex gap-2">
                <input type="date" class="form-control form-control-sm" name="fecha_inicio" 
                       value="{{ $fechaInicio }}" required>
                <input type="date" class="form-control form-control-sm" name="fecha_fin" 
                       value="{{ $fechaFin }}" required>
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-filter"></i> Filtrar
                </button>
                <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-clockwise"></i>
                </a>
            </form>
        </div>
    </div>
</div>

<!-- Estadísticas Principales -->
<div class="row mb-4">
    <div class="col-xl-3 col-sm-6 mb-4">
        <div class="card stat-card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Ingresos del Mes
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            ${{ number_format($estadisticas['ingresos_mes'], 2) }}
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-currency-dollar stat-icon text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6 mb-4">
        <div class="card stat-card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Ventas del Mes
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            {{ $estadisticas['total_ventas_mes'] }}
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-cart-check stat-icon text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6 mb-4">
        <div class="card stat-card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Clientes Activos
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            {{ $estadisticas['total_clientes'] }}
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-people stat-icon text-info"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6 mb-4">
        <div class="card stat-card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Ventas Pendientes
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            {{ $estadisticas['ventas_pendientes'] }}
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-clock-history stat-icon text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Gráfico de Ventas -->
    <div class="col-xl-8 col-lg-7">
        <div class="chart-container">
            <h5 class="card-title mb-4">
                <i class="bi bi-bar-chart-line"></i> Ventas por Día
            </h5>
            <canvas id="ventasChart" height="250"></canvas>
        </div>

        <div class="row">
            <!-- Top Productos -->
            <div class="col-lg-6 mb-4">
                <div class="chart-container">
                    <h5 class="card-title mb-4">
                        <i class="bi bi-trophy"></i> Productos Más Vendidos
                    </h5>
                    @if($topProductos->count() > 0)
                        <div class="list-group list-group-flush">
                            @foreach($topProductos as $producto)
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <h6 class="mb-1">{{ $producto->articulo->nombre }}</h6>
                                        <small class="text-muted">{{ $producto->total_vendido }} unidades</small>
                                    </div>
                                    <span class="badge bg-primary rounded-pill">
                                        ${{ number_format($producto->total_ingresos, 2) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted text-center">No hay datos de ventas</p>
                    @endif
                </div>
            </div>

            <!-- Top Clientes -->
            <div class="col-lg-6 mb-4">
                <div class="chart-container">
                    <h5 class="card-title mb-4">
                        <i class="bi bi-star"></i> Mejores Clientes
                    </h5>
                    @if($topClientes->count() > 0)
                        <div class="list-group list-group-flush">
                            @foreach($topClientes as $cliente)
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <h6 class="mb-1">{{ $cliente->cliente->nombre }}</h6>
                                        <small class="text-muted">{{ $cliente->total_compras }} compras</small>
                                    </div>
                                    <span class="badge bg-success rounded-pill">
                                        ${{ number_format($cliente->total_gastado, 2) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted text-center">No hay datos de clientes</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Columna Lateral -->
    <div class="col-xl-4 col-lg-5">
        <!-- Ventas por Tienda -->
        <div class="chart-container mb-4">
            <h5 class="card-title mb-4">
                <i class="bi bi-shop"></i> Ventas por Tienda
            </h5>
            @if($ventasPorTienda->count() > 0)
                <div class="list-group list-group-flush">
                    @foreach($ventasPorTienda as $venta)
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <h6 class="mb-1">{{ $venta->tienda->nombre }}</h6>
                                <small class="text-muted">{{ $venta->total_ventas }} ventas</small>
                            </div>
                            <span class="badge bg-info rounded-pill">
                                ${{ number_format($venta->total_ingresos, 2) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-muted text-center">No hay ventas por tienda</p>
            @endif
        </div>

        <!-- Ventas Recientes -->
        <div class="chart-container">
            <h5 class="card-title mb-4">
                <i class="bi bi-clock"></i> Ventas Recientes
            </h5>
            <div class="recent-sales">
                @if($ventasRecientes->count() > 0)
                    @foreach($ventasRecientes as $venta)
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                            <div class="flex-grow-1">
                                <h6 class="mb-1">{{ $venta->articulo->nombre }}</h6>
                                <small class="text-muted">
                                    {{ $venta->cliente->nombre }} • 
                                    {{ $venta->tienda->nombre }} •
                                    {{ $venta->fecha_venta->format('d/m/Y') }}
                                </small>
                            </div>
                            <div class="text-end">
                                <strong>${{ number_format($venta->total, 2) }}</strong>
                                <div>
                                    <span class="badge badge-sale 
                                        {{ $venta->tipo_venta == 'contado' ? 'bg-success' : 'bg-warning' }}">
                                        {{ ucfirst($venta->tipo_venta) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <p class="text-muted text-center">No hay ventas recientes</p>
                @endif
            </div>
        </div>

        <!-- Acciones Rápidas -->
        {{-- <div class="chart-container mt-4">
            <h5 class="card-title mb-4">
                <i class="bi bi-lightning"></i> Acciones Rápidas
            </h5>
            <div class="row g-2">
                <div class="col-6">
                    <a href="{{ route('ventas.create') }}" class="btn btn-primary w-100 mb-2">
                        <i class="bi bi-plus-circle"></i> Nueva Venta
                    </a>
                </div>
                <div class="col-6">
                    <a href="{{ route('articulos.create') }}" class="btn btn-success w-100 mb-2">
                        <i class="bi bi-box"></i> Nuevo Artículo
                    </a>
                </div>
                <div class="col-6">
                    <a href="{{ route('clientes.create') }}" class="btn btn-info w-100 mb-2">
                        <i class="bi bi-person-plus"></i> Nuevo Cliente
                    </a>
                </div>
                <div class="col-6">
                    <a href="{{ route('tiendas.create') }}" class="btn btn-warning w-100 mb-2">
                        <i class="bi bi-shop"></i> Nueva Tienda
                    </a>
                </div>
            </div>
        </div> --}}
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Datos para el gráfico
    const ventasPorDia = @json($ventasPorDia);
    
    const fechas = ventasPorDia.map(item => {
        const fecha = new Date(item.fecha);
        return fecha.toLocaleDateString('es-ES', { day: '2-digit', month: '2-digit' });
    });
    
    const ventasCount = ventasPorDia.map(item => item.total_ventas);
    const ingresosData = ventasPorDia.map(item => parseFloat(item.total_ingresos));

    // Gráfico de ventas
    const ctx = document.getElementById('ventasChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: fechas,
            datasets: [
                {
                    label: 'Número de Ventas',
                    data: ventasCount,
                    borderColor: '#4e73df',
                    backgroundColor: 'rgba(78, 115, 223, 0.1)',
                    yAxisID: 'y',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Ingresos ($)',
                    data: ingresosData,
                    borderColor: '#1cc88a',
                    backgroundColor: 'rgba(28, 200, 138, 0.1)',
                    yAxisID: 'y1',
                    tension: 0.4,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Número de Ventas'
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Ingresos ($)'
                    },
                    grid: {
                        drawOnChartArea: false,
                    },
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.dataset.yAxisID === 'y1') {
                                label += '$' + context.parsed.y.toFixed(2);
                            } else {
                                label += context.parsed.y;
                            }
                            return label;
                        }
                    }
                }
            }
        }
    });

    // Auto-refresh cada 30 segundos
    setInterval(() => {
        // Aquí podrías agregar una llamada AJAX para actualizar los datos
        console.log('Actualizando dashboard...');
    }, 30000);
});
</script>
@endsection