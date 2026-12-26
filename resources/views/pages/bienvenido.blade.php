@extends('layouts.app')

@section('title', 'QUIPU - Dashboard')

@section('page-title', 'Dashboard Principal')

@section('breadcrumb')
    <div class="breadcrumb-card mb-3 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0 fw-bold text-dark">Panel de Control Estratégico</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">Dashboard</li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
@endpush

@section('content')
    @php
        $hora = (int) now()->format('H');
        $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
        $uSesDash = Session::get('usuario');
        $nombreUsuario = trim($uSesDash->nombre ?? $uSesDash->NombrePersona ?? $uSesDash->name ?? 'Gerencia');
    @endphp

    <!-- Banner Ejecutivo de Bienvenida -->
    <div class="quipu-welcome-banner d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <div class="quipu-welcome-kicker">
                <span class="material-symbols-outlined" style="font-size:15px;">auto_graph</span>
                QUIPU &middot; Inteligencia Gerencial
            </div>
            <h4>{{ $saludo }}, {{ $nombreUsuario }}</h4>
            <p>Visión consolidada de indicadores estratégicos de acopio, inversión y calidad en tiempo real.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge rounded-pill px-3 py-2" style="background: rgba(212,175,55,0.16); color: #f3d179; border: 1px solid rgba(212,175,55,0.35); font-weight: 600; letter-spacing: 0.04em;">
                <i class="ri-bar-chart-grouped-line me-1"></i> Panel Gerencial Activo
            </span>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <!-- Pestañas de Módulos (Segmented Pill Control) -->
            <ul class="nav nav-tabs quipu-segmented-tabs" id="dashboardTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link dashboard-tab active" data-bs-toggle="tab" data-bs-target="#acopio"
                        type="button"><i class="ri-truck-line me-1"></i> ACOPIO</button>
                </li>
                <li class="nav-item">
                    <button class="nav-link dashboard-tab disabled" type="button">VENTAS</button>
                </li>
                <li class="nav-item">
                    <button class="nav-link dashboard-tab disabled" type="button">LOGÍSTICA</button>
                </li>
            </ul>

            <div class="tab-content quipu-tab-shell">
                <!-- ACOPIO TAB -->
                <div class="tab-pane fade show active" id="acopio">

                    <!-- Filtros Slicer Ejecutivos -->
                    <div class="row mb-4">
                        <div class="col-lg-12">
                            <div class="row g-3">
                                <div class="col-md-2">
                                    <div class="filter-box quipu-filter-box h-100">
                                        <h6 class="filter-title mb-2">
                                            <span>Año</span>
                                            <button class="btn btn-sm btn-link p-0 text-muted clear-filter" data-filter="anio" title="Limpiar filtro">
                                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                                            </button>
                                        </h6>
                                        <div class="d-flex flex-wrap gap-1 filter-buttons" id="dash-filter-anio">
                                            <!-- Cargado vía AJAX -->
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="filter-box quipu-filter-box h-100">
                                        <h6 class="filter-title mb-2">
                                            <span>Mes</span>
                                            <button class="btn btn-sm btn-link p-0 text-muted clear-filter" data-filter="mes" title="Limpiar filtro">
                                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                                            </button>
                                        </h6>
                                        <div class="d-flex flex-wrap gap-1 filter-buttons" id="dash-filter-mes">
                                            <!-- Cargado vía AJAX -->
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="filter-box quipu-filter-box h-100">
                                        <h6 class="filter-title mb-2">
                                            <span>Centro de Acopio</span>
                                            <button class="btn btn-sm btn-link p-0 text-muted clear-filter" data-filter="centro" title="Limpiar filtro">
                                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                                            </button>
                                        </h6>
                                        <div class="d-flex flex-wrap gap-1 filter-buttons" id="dash-filter-centro">
                                            <!-- Cargado vía AJAX -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- KPI Headline -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6 col-xl-3">
                            <div class="quipu-kpi-card" style="--kpi-accent: #0f172a; --kpi-pill-bg: rgba(15, 23, 42, 0.08);">
                                <div class="quipu-kpi-top">
                                    <div class="kpi-label">Volumen Acopiado</div>
                                    <span class="quipu-kpi-pill">
                                        <i class="material-symbols-outlined">scale</i>
                                    </span>
                                </div>
                                <div class="kpi-value" id="kpi-peso-h">...</div>
                                <div class="quipu-kpi-desc">Peso húmedo total recibido a planta.</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-xl-3">
                            <div class="quipu-kpi-card" style="--kpi-accent: #059669; --kpi-pill-bg: rgba(5, 150, 105, 0.1);">
                                <div class="quipu-kpi-top">
                                    <div class="kpi-label">Capital Invertido</div>
                                    <span class="quipu-kpi-pill">
                                        <i class="material-symbols-outlined">payments</i>
                                    </span>
                                </div>
                                <div class="kpi-value" id="kpi-inversion">...</div>
                                <div class="quipu-kpi-desc">Costo total de adquisición de materia prima.</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-xl-3">
                            <div class="quipu-kpi-card" style="--kpi-accent: #c9971c; --kpi-pill-bg: rgba(212, 175, 55, 0.14);">
                                <div class="quipu-kpi-top">
                                    <div class="kpi-label">Calidad Promedio</div>
                                    <span class="quipu-kpi-pill">
                                        <i class="material-symbols-outlined">water_drop</i>
                                    </span>
                                </div>
                                <div class="kpi-value" id="kpi-humedad">...</div>
                                <div class="quipu-kpi-desc">Humedad % detectada en recepción.</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-xl-3">
                            <div class="quipu-kpi-card" style="--kpi-accent: #334155; --kpi-pill-bg: rgba(51, 65, 85, 0.1);">
                                <div class="quipu-kpi-top">
                                    <div class="kpi-label">Flujo de Recepción</div>
                                    <span class="quipu-kpi-pill">
                                        <i class="material-symbols-outlined">local_shipping</i>
                                    </span>
                                </div>
                                <div class="kpi-value" id="kpi-viajes">...</div>
                                <div class="quipu-kpi-desc">Cantidad total de viajes/lotes procesados.</div>
                            </div>
                        </div>
                    </div>

                    <!-- Main Trends Row -->
                    <div class="row g-4 mb-4">
                        <div class="col-lg-8">
                            <div class="quipu-chart-card">
                                <div class="chart-title">
                                    <i class="ri-line-chart-line"></i>
                                    TENDENCIA MENSUAL: VOLUMEN VS PRECIO
                                </div>
                                <div id="chart-main-trend" style="height: 350px;"></div>
                                <div class="chart-explanation">
                                    <strong>Para Gerencia:</strong> Este gráfico cruza el volumen de entrada con el precio
                                    promedio pagado. Útil para identificar si estamos comprando más caro en picos de cosecha
                                    o si el precio se mantiene estable ante aumentos de volumen.
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="quipu-chart-card">
                                <div class="chart-title">
                                    <i class="ri-compass-3-line"></i>
                                    INVERSIÓN POR CENTRO (S/.)
                                </div>
                                <div id="chart-center-dist" style="height: 350px;"></div>
                                <div class="chart-explanation">
                                    Identifica dónde se está invirtiendo más capital. Crucial para gerentes financieros que
                                    necesitan ver la distribución del presupuesto por zona de acopio.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Details Row -->
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="quipu-chart-card">
                                <div class="chart-title">
                                    <i class="ri-medal-line"></i>
                                    PREFERENCIAS DE VARIEDAD
                                </div>
                                <div id="chart-variety-dist" style="height: 300px;"></div>
                                <div class="chart-explanation">
                                    Distribución de las 5 variedades más compradas. Permite planificar la producción
                                    basándose en el tipo de grano mayoritario en almacén.
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="quipu-chart-card">
                                <div class="chart-title">
                                    <i class="ri-shield-check-line"></i>
                                    RADAR DE CALIDAD ESTRATÉGICA
                                </div>
                                <div id="chart-quality-radar" style="height: 450px;"></div>
                                <div class="chart-explanation">
                                    Compara visualmente los parámetros críticos de calidad. Un área más grande indica mayor
                                    desviación, lo que requiere atención técnica inmediata.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <input type="hidden" id="token" value="{{ csrf_token() }}">
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/reporte/bienvenido.js?v=' . $version) }}" type="text/javascript"></script>
@endpush
