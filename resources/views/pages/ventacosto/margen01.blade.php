@extends('layouts.app')
@section('title', 'Margen 01')
@section('page-title', 'Margen 01')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Margen 01</h5>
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
                Margen 01
            </li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/reporte/ventacosto/margenacumulado.css?v=' . $version) }}">
    <style>
        .table-sticky-col {
            position: sticky !important;
            left: 0 !important;
            z-index: 5 !important;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.08);
        }
        thead th.table-sticky-col {
            z-index: 10 !important;
            background-color: #1e293b !important;
            color: #ffffff !important;
        }

        /* Colores SOLIDOS y OPACOS por nivel para evitar que los números se trasluzcan al hacer scroll */
        .tree-level-1 td { background-color: #e2e8f0 !important; font-weight: 700; cursor: pointer; }
        .tree-level-1:hover td { background-color: #cbd5e1 !important; }

        .tree-level-2 td { background-color: #f1f5f9 !important; font-weight: 600; cursor: pointer; }
        .tree-level-2:hover td { background-color: #e2e8f0 !important; }

        .tree-level-3 td { background-color: #ffffff !important; font-weight: 400; cursor: pointer; }
        .tree-level-3:hover td { background-color: #f0f7ff !important; }

        .table-matrix tr.total-row td {
            font-weight: 800 !important;
            background-color: #e2e8f0 !important;
            border-top: 2px solid #64748b !important;
            color: #0f172a !important;
        }
        .table-matrix tr.total-row:hover td {
            background-color: #cbd5e1 !important;
        }

        .table-matrix tr, .table-matrix tr td { cursor: pointer !important; }
        .tree-indent-1 { padding-left: 0.5rem !important; }
        .tree-indent-2 { padding-left: 1.75rem !important; }
        .tree-indent-3 { padding-left: 3rem !important; }
        .tree-toggle-icon { vertical-align: middle; cursor: pointer; user-select: none; font-size: 18px; margin-right: 4px; }
        .kpi-card { border-radius: 12px; border: 1px solid #e2e8f0; background: #fff; padding: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.04); transition: transform 0.15s ease; }
        .kpi-card:hover { transform: translateY(-2px); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.08); }
        .kpi-title { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 0.35rem; font-weight: 600; }
        .kpi-value { font-size: 1.25rem; font-weight: 700; color: #1e293b; line-height: 1.2; }
        .kpi-sub { font-size: 0.75rem; color: #10b981; font-weight: 600; margin-top: 0.25rem; }
        
        .table-matrix {
            border-collapse: collapse !important;
            width: 100% !important;
            font-size: 0.81rem !important;
        }
        .table-matrix thead th {
            font-size: 0.75rem !important;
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
            vertical-align: middle !important;
        }
        .table-matrix td.num {
            text-align: right !important;
            font-variant-numeric: tabular-nums !important;
            font-weight: 500 !important;
            color: #1e293b !important;
        }
        .nav-pills .nav-link {
            font-weight: 600;
            font-size: 0.88rem;
            color: #475569;
            border-radius: 8px;
            padding: 8px 16px;
        }
        .nav-pills .nav-link.active {
            background-color: #0d6efd;
            color: #fff;
        }
    </style>
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">analytics</i>
                    Margen 01 (Zona • Canal • Clase)
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

            <!-- Filtros Slicers Interactivos en Dos Filas (excel-slicer-filters) -->
            <div class="row g-2 mb-2 align-items-stretch">
                <!-- Fila 1 (4 filtros) -->
                <!-- 1. Año (Selección Única por defecto) -->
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
                                <button class="btn btn-outline-primary btn-sm btn-filter {{ $loop->first ? 'active' : '' }}" data-value="{{ $a->anio }}">{{ $a->anio }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 2. Mes (Selección Única por defecto) -->
                <div class="col-xl-3 col-md-6">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Mes
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="mes" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="mes" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-mes">
                            @foreach($meses as $m)
                                <button class="btn btn-outline-primary btn-sm btn-filter {{ $m['id'] == $mes_default ? 'active' : '' }}" data-value="{{ $m['id'] }}" title="{{ $m['nombre'] }}">{{ substr($m['nombre'], 0, 3) }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 3. Empresa (Selección Múltiple) -->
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
                            @foreach($empresas as $emp)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $emp->empresa }}" title="{{ $emp->empresa }}">{{ $emp->empresa }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 4. SubFamilia (Selección Múltiple) -->
                <div class="col-xl-3 col-md-6">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">SubFamilia
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="sub_familia" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="sub_familia" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-sub_familia">
                            @foreach($subfamilias as $sf)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $sf->sub_familia }}" title="{{ $sf->sub_familia }}">{{ $sf->sub_familia }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-2 mb-4 align-items-stretch">
                <!-- Fila 2 (3 filtros) -->
                <!-- 5. Centro (Selección Múltiple) -->
                <div class="col-xl-4 col-md-4">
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
                            @foreach($centros as $cen)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $cen->centro }}" title="{{ $cen->centro }}">{{ $cen->centro }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 6. Canal (Selección Múltiple) -->
                <div class="col-xl-4 col-md-4">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Canal
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="canal" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="canal" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-canal">
                            @foreach($canales as $cn)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $cn->canal }}" title="{{ $cn->canal }}">{{ $cn->canal }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 7. Tipo Cliente (Selección Múltiple, todos seleccionados por defecto) -->
                <div class="col-xl-4 col-md-4">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Tipo Cliente
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="tipo_cliente" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="tipo_cliente" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-tipo_cliente">
                            @foreach($tipos_clientes as $tc)
                                <button class="btn btn-outline-primary btn-sm btn-filter active" data-value="{{ $tc->tipo_cliente }}" title="{{ $tc->tipo_cliente }}">{{ $tc->tipo_cliente }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pestañas de Navegación de las 3 Vistas de Margen01 -->
            <ul class="nav nav-pills mb-3 border-bottom pb-2 gap-2" id="pills-tab-margen01" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active d-flex align-items-center gap-1" id="tab-zona" data-bs-toggle="pill" data-bs-target="#content-zona" type="button" role="tab">
                        <i class="material-symbols-outlined fs-5">location_on</i>
                        Por Zona / Centro
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link d-flex align-items-center gap-1" id="tab-canal" data-bs-toggle="pill" data-bs-target="#content-canal" type="button" role="tab">
                        <i class="material-symbols-outlined fs-5">storefront</i>
                        Por Canal de Venta
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link d-flex align-items-center gap-1" id="tab-clase" data-bs-toggle="pill" data-bs-target="#content-clase" type="button" role="tab">
                        <i class="material-symbols-outlined fs-5">category</i>
                        Por Marca / Producto (Árbol)
                    </button>
                </li>
                <li class="nav-item ms-auto">
                    <span class="text-muted small align-middle">
                        <i class="material-symbols-outlined fs-6 align-middle text-primary">info</i>
                        Doble clic en cualquier celda para descargar detalle
                    </span>
                </li>
            </ul>

            <!-- Contenido de las Pestañas -->
            <div class="tab-content" id="pills-tabContent-margen01">
                <!-- 1. VISTA POR ZONA -->
                <div class="tab-pane fade show active" id="content-zona" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-uppercase fw-bold text-secondary mb-0">
                            <i class="material-symbols-outlined align-middle me-1">apartment</i> Margen por Zona / Centro
                        </h6>
                        <button class="btn btn-success btn-sm shadow-sm px-3 btn-export-section" data-seccion="zona">
                            <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR ZONA
                        </button>
                    </div>
                    <div class="table-responsive table-container-horizontal">
                        <table class="table table-bordered align-middle table-matrix" id="tbl-margen01-zona">
                            <thead class="table-dark">
                                <tr>
                                    <th class="table-sticky-col text-start" style="min-width: 220px;">Zona / Centro</th>
                                    <th style="min-width: 90px;">T Prd 50kg</th>
                                    <th style="min-width: 75px;">% Part.</th>
                                    <th style="min-width: 85px;">Cant. Unid.</th>
                                    <th style="min-width: 100px;">Venta Bruta</th>
                                    <th style="min-width: 100px;">Venta Neta</th>
                                    <th style="min-width: 100px;">Costo Total</th>
                                    <th style="min-width: 85px;">C. Unt 50</th>
                                    <th style="min-width: 100px;">Margen Op.</th>
                                    <th style="min-width: 75px;">% Mg.Op</th>
                                    <th style="min-width: 90px;">Gasto Venta</th>
                                    <th style="min-width: 85px;">Com. Venta</th>
                                    <th style="min-width: 105px;">Margen D.Gasto</th>
                                    <th style="min-width: 80px;">% Mg.DGasto</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-margen01-zona">
                                <tr><td colspan="14" class="text-center py-4 text-muted">Cargando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. VISTA POR CANAL -->
                <div class="tab-pane fade" id="content-canal" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-uppercase fw-bold text-secondary mb-0">
                            <i class="material-symbols-outlined align-middle me-1">shopping_cart</i> Margen por Canal de Venta
                        </h6>
                        <button class="btn btn-success btn-sm shadow-sm px-3 btn-export-section" data-seccion="canal">
                            <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR CANAL
                        </button>
                    </div>
                    <div class="table-responsive table-container-horizontal">
                        <table class="table table-bordered align-middle table-matrix" id="tbl-margen01-canal">
                            <thead class="table-dark">
                                <tr>
                                    <th class="table-sticky-col text-start" style="min-width: 240px;">Canal de Venta</th>
                                    <th style="min-width: 90px;">T Prd 50kg</th>
                                    <th style="min-width: 75px;">% Part.</th>
                                    <th style="min-width: 85px;">Cant. Unid.</th>
                                    <th style="min-width: 100px;">Venta Bruta</th>
                                    <th style="min-width: 100px;">Venta Neta</th>
                                    <th style="min-width: 100px;">Costo Total</th>
                                    <th style="min-width: 85px;">C. Unt 50</th>
                                    <th style="min-width: 100px;">Margen Op.</th>
                                    <th style="min-width: 75px;">% Mg.Op</th>
                                    <th style="min-width: 90px;">Gasto Venta</th>
                                    <th style="min-width: 85px;">Com. Venta</th>
                                    <th style="min-width: 105px;">Margen D.Gasto</th>
                                    <th style="min-width: 80px;">% Mg.DGasto</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-margen01-canal">
                                <tr><td colspan="14" class="text-center py-4 text-muted">Cargando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 3. VISTA POR MARCA / PRODUCTO (ÁRBOL JERÁRQUICO) -->
                <div class="tab-pane fade" id="content-clase" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex gap-2 align-items-center">
                            <button id="btn-expand-all-clase" class="btn btn-outline-secondary btn-sm">
                                <i class="material-symbols-outlined align-middle fs-6 me-1">unfold_more</i> Expandir Todo
                            </button>
                            <button id="btn-collapse-all-clase" class="btn btn-outline-secondary btn-sm">
                                <i class="material-symbols-outlined align-middle fs-6 me-1">unfold_less</i> Contraer Todo
                            </button>
                        </div>
                        <button class="btn btn-success btn-sm shadow-sm px-3 btn-export-section" data-seccion="marca">
                            <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR MARCA
                        </button>
                    </div>
                    <div class="table-responsive table-container-horizontal">
                        <table class="table table-bordered align-middle table-matrix" id="tbl-margen01-clase">
                            <thead class="table-dark">
                                <tr>
                                    <th class="table-sticky-col text-start" style="min-width: 200px;">Marca</th>
                                    <th class="text-start" style="min-width: 280px;">Producto</th>
                                    <th style="min-width: 90px;">T Prd 50kg</th>
                                    <th style="min-width: 75px;">% Part.</th>
                                    <th style="min-width: 85px;">Cant. Unid.</th>
                                    <th style="min-width: 100px;">Venta Bruta</th>
                                    <th style="min-width: 100px;">Venta Neta</th>
                                    <th style="min-width: 100px;">Costo Total</th>
                                    <th style="min-width: 85px;">C. Unt 50</th>
                                    <th style="min-width: 100px;">Margen Op.</th>
                                    <th style="min-width: 75px;">% Mg.Op</th>
                                    <th style="min-width: 90px;">Gasto Venta</th>
                                    <th style="min-width: 85px;">Com. Venta</th>
                                    <th style="min-width: 105px;">Margen D.Gasto</th>
                                    <th style="min-width: 80px;">% Mg.DGasto</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-margen01-clase">
                                <tr><td colspan="15" class="text-center py-4 text-muted">Cargando...</td></tr>
                            </tbody>
                        </table>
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
    <script src="{{ asset('assets/js/reporte/ventacosto/margen01.js?v=' . $version) }}" type="text/javascript"></script>
@endpush
