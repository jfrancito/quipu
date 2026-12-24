@extends('layouts.app')
@section('title', 'Precio Promedio')
@section('page-title', 'Precio Promedio')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Precio Promedio</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Ventas Costo
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Precio Promedio
            </li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/reporte/ventacosto/margenacumulado.css?v=' . $version) }}">
    <style>
        .nav-pills .nav-link { 
            font-weight: 600; 
            border-radius: 8px; 
            padding: 10px 20px; 
            color: #64748b; 
            background-color: #f1f5f9; 
            margin-right: 8px; 
            transition: all 0.2s; 
        }
        .nav-pills .nav-link.active { 
            background-color: #0d6efd; 
            color: #fff; 
            box-shadow: 0 4px 6px -1px rgba(13, 110, 253, 0.3); 
        }
        
        .table-section-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .table-section-header {
            padding: 10px 16px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .table-section-title { 
            font-size: 0.85rem; 
            font-weight: 700; 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
            color: #1e293b; 
            margin-bottom: 0; 
            display: flex; 
            align-items: center; 
            gap: 6px; 
        }
        
        /* Table Matrix High-Specificity Styles */
        .table-matrix {
            border-collapse: collapse !important;
            width: 100% !important;
            margin-bottom: 0 !important;
            font-size: 0.80rem !important;
        }
        .table-matrix thead th {
            font-size: 0.74rem !important;
            text-transform: uppercase !important;
            text-align: center !important;
            vertical-align: middle !important;
            white-space: nowrap !important;
            padding: 8px 6px !important;
            background-color: #1e293b !important;
            color: #ffffff !important;
            border: 1px solid #334155 !important;
        }
        .table-matrix tbody td {
            font-size: 0.80rem !important;
            white-space: nowrap !important;
            padding: 6px 8px !important;
            border: 1px solid #cbd5e1 !important;
            color: #1e293b !important;
            background-color: #ffffff !important;
            vertical-align: middle !important;
        }
        .table-matrix td.num {
            text-align: right !important;
            font-variant-numeric: tabular-nums !important;
            font-weight: 500 !important;
        }
        
        /* Column widths and alignment */
        .table-matrix th.col-market,
        .table-matrix td.col-market {
            min-width: 150px !important;
            width: 150px !important;
            white-space: nowrap !important;
            text-align: left !important;
        }
        .table-matrix th.col-dim,
        .table-matrix td.col-dim {
            min-width: 180px !important;
            width: 180px !important;
            white-space: nowrap !important;
            text-align: left !important;
        }
        .table-matrix th.col-month,
        .table-matrix td.col-month {
            min-width: 82px !important;
            width: 82px !important;
            text-align: right !important;
            white-space: nowrap !important;
        }
        .table-matrix th.col-total,
        .table-matrix td.col-total {
            min-width: 100px !important;
            width: 100px !important;
            text-align: right !important;
            white-space: nowrap !important;
        }

        /* Tree hierarchy styles */
        .tree-level-1 td { 
            background-color: #cbd5e1 !important; 
            font-weight: 800 !important; 
            color: #0f172a !important;
            cursor: pointer !important; 
        }
        .tree-level-1:hover td { 
            background-color: #94a3b8 !important; 
            color: #ffffff !important; 
        }

        .tree-level-2 td { 
            background-color: #ffffff !important; 
            font-weight: 400 !important; 
        }
        .tree-level-2:hover td { 
            background-color: #f0f7ff !important; 
        }

        .table-matrix td.total-col {
            font-weight: 700 !important;
            background-color: #f8fafc !important;
            border-left: 2px solid #94a3b8 !important;
        }
        .table-matrix tr.subtotal-row td {
            font-weight: 700 !important;
            background-color: #f1f5f9 !important;
            color: #0284c7 !important;
            border-top: 1px solid #94a3b8 !important;
            border-bottom: 1px solid #94a3b8 !important;
        }
        .table-matrix tr.total-row td {
            font-weight: 800 !important;
            background-color: #e2e8f0 !important;
            border-top: 2px solid #64748b !important;
            color: #0f172a !important;
        }
        .table-matrix tr.total-row td.total-col {
            background-color: #0d6efd !important;
            color: #ffffff !important;
        }
        .cell-interactive {
            cursor: pointer;
            transition: background-color 0.15s;
        }
        .cell-interactive:hover {
            background-color: #dbeafe !important;
            color: #1d4ed8 !important;
            font-weight: 700 !important;
        }
        .tree-toggle-icon {
            vertical-align: middle;
            font-size: 18px;
            margin-right: 4px;
            user-select: none;
        }

        /* Filter Slicer Styles */
        .filter-scroll {
            min-height: 48px;
            max-height: 80px;
            overflow-x: auto;
            overflow-y: hidden;
            flex-wrap: nowrap !important;
            align-items: flex-start;
            padding-bottom: 4px;
            scrollbar-width: thin;
            scrollbar-color: #c8d8f0 transparent;
        }
        .filter-scroll .btn-filter {
            flex-shrink: 0;
            width: auto !important;
            cursor: pointer;
            font-size: 0.75rem;
            padding: 2px 8px;
        }
        .filter-box {
            background-color: #ffffff;
            border-color: #e2e8f0 !important;
        }
        .filter-title {
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            color: #475569;
        }
    </style>
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">payments</i>
                    Precio Promedio de Venta
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

            <!-- Filtros Slicers Interactivos (excel-slicer-filters) -->
            <div class="row mb-3 align-items-stretch g-2">
                <!-- 1. Año (Selección Única) -->
                <div class="col-xl-3 col-md-6">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Año
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="anio" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="anio" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-anio">
                            @foreach($anios as $a)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ (int) $a->anio }}">{{ (int) $a->anio }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 2. Empresa (Selección Múltiple) -->
                <div class="col-xl-3 col-md-6">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Empresa
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="empresa" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="empresa" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-empresa">
                            @foreach($empresas as $e)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $e->empresa }}" title="{{ $e->empresa }}">{{ $e->empresa }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 3. Centro (Selección Múltiple) -->
                <div class="col-xl-3 col-md-6">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Centro
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="centro" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="centro" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-centro">
                            @foreach($centros as $c)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $c->centro }}" title="{{ $c->centro }}">{{ $c->centro }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 4. Tipo Cliente (Selección Múltiple) -->
                <div class="col-xl-3 col-md-6">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Tipo Cliente
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="tipo_cliente" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="tipo_cliente" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-tipo_cliente">
                            @foreach($tipos_clientes as $tc)
                                <button class="btn btn-outline-primary btn-sm btn-filter {{ $tc->tipo_cliente == 'TERCERO' ? 'active' : '' }}" data-value="{{ $tc->tipo_cliente }}" title="{{ $tc->tipo_cliente }}">{{ $tc->tipo_cliente }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Selector de Tipo de Precio: Bruto vs Neto -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <ul class="nav nav-pills" id="pills-tab-precio" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="pills-bruto-tab" data-bs-toggle="pill" data-bs-target="#pills-bruto" type="button" role="tab" data-mode="bruto">
                            <i class="material-symbols-outlined fs-6 align-middle me-1">receipt</i>
                            PRECIO PROMEDIO BRUTO (P Ven Unt50.)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="pills-neto-tab" data-bs-toggle="pill" data-bs-target="#pills-neto" type="button" role="tab" data-mode="neto">
                            <i class="material-symbols-outlined fs-6 align-middle me-1">account_balance_wallet</i>
                            PRECIO PROMEDIO NETO (P Ven UntN50)
                        </button>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-sm btn-outline-secondary btn-tree-expand" title="Expandir Todos">
                        <i class="material-symbols-outlined align-middle fs-6">unfold_more</i> Expandir
                    </button>
                    <button class="btn btn-sm btn-outline-secondary btn-tree-collapse" title="Colapsar Todos">
                        <i class="material-symbols-outlined align-middle fs-6">unfold_less</i> Colapsar
                    </button>
                    <button id="btn-export-pp" class="btn btn-success btn-sm shadow-sm px-3">
                        <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR DETALLE CSV
                    </button>
                </div>
            </div>

            <div class="alert alert-light border d-flex align-items-center py-2 px-3 mb-3 small text-muted">
                <i class="material-symbols-outlined fs-5 text-primary me-2">info</i>
                <span>Haga clic en las filas de <strong>Tipo Mercado</strong> para expandir o colapsar. Haga <strong>doble clic</strong> en cualquier celda mensual o del Total para descargar el detalle de ventas correspondiente.</span>
            </div>

            <!-- Contenido de Tablas de Matrices Mensuales -->
            <div class="tab-content" id="pills-tabContent-precio">
                <!-- ==================== TAB 1: PRECIO PROMEDIO BRUTO ==================== -->
                <div class="tab-pane fade show active" id="pills-bruto" role="tabpanel">
                    <!-- Sección 1: Por Sub Familia -->
                    <div class="table-section-card">
                        <div class="table-section-header">
                            <h6 class="table-section-title">
                                <i class="material-symbols-outlined fs-6 text-primary">category</i>
                                1. Precio Promedio Bruto por Sub Familia (S/ por Saco 50kg)
                            </h6>
                            <span class="badge bg-light text-dark border">P Ven Unt50.</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle table-matrix" id="tbl-pp-bruto-subfamilia">
                                <thead class="table-dark"></thead>
                                <tbody>
                                    <tr><td colspan="15" class="text-center py-4 text-muted">Cargando datos...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Sección 2: Por Calidad -->
                    <div class="table-section-card">
                        <div class="table-section-header">
                            <h6 class="table-section-title">
                                <i class="material-symbols-outlined fs-6 text-info">verified</i>
                                2. Precio Promedio Bruto por Calidad (S/ por Saco 50kg)
                            </h6>
                            <span class="badge bg-light text-dark border">P Ven Unt50.</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle table-matrix" id="tbl-pp-bruto-calidad">
                                <thead class="table-dark"></thead>
                                <tbody>
                                    <tr><td colspan="15" class="text-center py-4 text-muted">Cargando datos...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ==================== TAB 2: PRECIO PROMEDIO NETO ==================== -->
                <div class="tab-pane fade" id="pills-neto" role="tabpanel">
                    <!-- Sección 1: Por Sub Familia Neto -->
                    <div class="table-section-card">
                        <div class="table-section-header">
                            <h6 class="table-section-title">
                                <i class="material-symbols-outlined fs-6 text-primary">category</i>
                                1. Precio Promedio Neto por Sub Familia (S/ por Saco 50kg)
                            </h6>
                            <span class="badge bg-light text-dark border">P Ven UntN50</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle table-matrix" id="tbl-pp-neto-subfamilia">
                                <thead class="table-dark"></thead>
                                <tbody>
                                    <tr><td colspan="15" class="text-center py-4 text-muted">Cargando datos...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Sección 2: Por Calidad Neto -->
                    <div class="table-section-card">
                        <div class="table-section-header">
                            <h6 class="table-section-title">
                                <i class="material-symbols-outlined fs-6 text-info">verified</i>
                                2. Precio Promedio Neto por Calidad (S/ por Saco 50kg)
                            </h6>
                            <span class="badge bg-light text-dark border">P Ven UntN50</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle table-matrix" id="tbl-pp-neto-calidad">
                                <thead class="table-dark"></thead>
                                <tbody>
                                    <tr><td colspan="15" class="text-center py-4 text-muted">Cargando datos...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" id="token" value="{{ csrf_token() }}">

    <!-- Botón Asistente Inteligente flotante -->
    <div class="floating-container">
        <a href="{{ url('/gestion-de-asistente-inteligente/' . $idopcion) }}" class="btn-floating-ai" title="Asistente Inteligente">
            <i class="bi bi-robot"></i>
            <span>Asistente Inteligente</span>
        </a>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/reporte/ventacosto/preciopromedio.js?v=' . $version) }}" type="text/javascript"></script>
@endpush
