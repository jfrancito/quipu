@extends('layouts.app')
@section('title', 'Venta Marca Mes Neto')
@section('page-title', 'Venta Marca Mes Neto')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Venta Marca Mes Neto</h5>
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
                Venta Marca Mes Neto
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

        .tree-level-1 td { background-color: #cbd5e1 !important; font-weight: 800; cursor: pointer; }
        .tree-level-1:hover td { background-color: #94a3b8 !important; color: #ffffff !important; }

        .tree-level-2 td { background-color: #e2e8f0 !important; font-weight: 700; cursor: pointer; }
        .tree-level-2:hover td { background-color: #cbd5e1 !important; }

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

        #tbody-venta-marca-mes-neto tr, #tbody-venta-marca-mes-neto tr td { cursor: pointer !important; }
        .tree-toggle-icon { vertical-align: middle; cursor: pointer; user-select: none; font-size: 18px; margin-right: 4px; }
        
        .table-matrix {
            border-collapse: collapse !important;
            width: 100% !important;
            font-size: 0.78rem !important;
        }
        .table-matrix thead th {
            font-size: 0.72rem !important;
            text-transform: uppercase !important;
            text-align: center !important;
            vertical-align: middle !important;
            white-space: nowrap !important;
            padding: 6px 5px !important;
            background-color: #1e293b !important;
            color: #ffffff !important;
            border: 1px solid #334155 !important;
        }
        .table-matrix tbody td {
            font-size: 0.78rem !important;
            white-space: nowrap !important;
            padding: 5px 6px !important;
            border: 1px solid #cbd5e1 !important;
            color: #1e293b !important;
            vertical-align: middle !important;
        }
        .table-matrix td.num {
            text-align: right !important;
            font-variant-numeric: tabular-nums;
        }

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
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body p-3">
            <!-- FILTROS EN 2 FILAS COMPACTAS -->
            <div class="row g-2 mb-2 align-items-stretch">
                <!-- 1. Año -->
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
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $a->anio }}">{{ $a->anio }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 2. Empresa -->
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

                <!-- 3. SubFamilia -->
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
                            @if(!empty($subfamilias))
                                @foreach($subfamilias as $sf)
                                    @php $sfVal = is_object($sf) ? ($sf->sub_familia ?? '') : $sf; @endphp
                                    <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $sfVal }}" title="{{ $sfVal }}">{{ $sfVal }}</button>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>

                <!-- 4. Presentación -->
                <div class="col-xl-3 col-md-6">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Presentación
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="presentacion" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="presentacion" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-presentacion">
                            @if(!empty($presentaciones))
                                @foreach($presentaciones as $p)
                                    @php $pVal = is_object($p) ? ($p->presentacion ?? '') : $p; @endphp
                                    <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $pVal }}" title="{{ $pVal }}">{{ $pVal }}</button>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-2 mb-4 align-items-stretch">
                <!-- 5. Centro -->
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

                <!-- 6. Canal -->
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
                            @foreach($canales as $can)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $can->canal }}" title="{{ $can->canal }}">{{ $can->canal }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 7. Tipo Cliente -->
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

            <!-- Barra de Acciones / Botones Expandir / Exportar -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="d-flex gap-2 align-items-center">
                    <button id="btn-expand-all" class="btn btn-outline-secondary btn-sm">
                        <i class="material-symbols-outlined align-middle fs-6 me-1">unfold_more</i> Expandir Todo
                    </button>
                    <button id="btn-collapse-all" class="btn btn-outline-secondary btn-sm">
                        <i class="material-symbols-outlined align-middle fs-6 me-1">unfold_less</i> Contraer Todo
                    </button>
                    <span class="text-muted small ms-2">
                        <i class="material-symbols-outlined fs-6 align-middle text-primary">info</i>
                        Doble clic en cualquier celda para descargar detalle
                    </span>
                </div>
                <button id="btn-export-excel" class="btn btn-success btn-sm shadow-sm px-3">
                    <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR EXCEL
                </button>
            </div>

            <!-- Tabla Matriz Cruzada Mensual: MARCA -> PRESENTACIÓN -> PRODUCTO con Meses 1 a 12 + Total -->
            <div class="table-responsive table-container-horizontal">
                <table class="table table-bordered align-middle table-matrix" id="tbl-venta-marca-mes-neto">
                    <thead class="table-dark">
                        <tr>
                            <th rowspan="2" class="table-sticky-col text-start" style="min-width: 140px;">Marca</th>
                            <th rowspan="2" class="text-start" style="min-width: 120px;">Presentación</th>
                            <th rowspan="2" class="text-start" style="min-width: 240px;">Producto</th>
                            <th colspan="2">Enero</th>
                            <th colspan="2">Febrero</th>
                            <th colspan="2">Marzo</th>
                            <th colspan="2">Abril</th>
                            <th colspan="2">Mayo</th>
                            <th colspan="2">Junio</th>
                            <th colspan="2">Julio</th>
                            <th colspan="2">Agosto</th>
                            <th colspan="2">Septiembre</th>
                            <th colspan="2">Octubre</th>
                            <th colspan="2">Noviembre</th>
                            <th colspan="2">Diciembre</th>
                            <th colspan="2" class="bg-primary text-white">TOTAL ANUAL</th>
                        </tr>
                        <tr>
                            <th style="min-width: 75px;">50kg</th>
                            <th style="min-width: 80px;">TVenta</th>
                            <th style="min-width: 75px;">50kg</th>
                            <th style="min-width: 80px;">TVenta</th>
                            <th style="min-width: 75px;">50kg</th>
                            <th style="min-width: 80px;">TVenta</th>
                            <th style="min-width: 75px;">50kg</th>
                            <th style="min-width: 80px;">TVenta</th>
                            <th style="min-width: 75px;">50kg</th>
                            <th style="min-width: 80px;">TVenta</th>
                            <th style="min-width: 75px;">50kg</th>
                            <th style="min-width: 80px;">TVenta</th>
                            <th style="min-width: 75px;">50kg</th>
                            <th style="min-width: 80px;">TVenta</th>
                            <th style="min-width: 75px;">50kg</th>
                            <th style="min-width: 80px;">TVenta</th>
                            <th style="min-width: 75px;">50kg</th>
                            <th style="min-width: 80px;">TVenta</th>
                            <th style="min-width: 75px;">50kg</th>
                            <th style="min-width: 80px;">TVenta</th>
                            <th style="min-width: 75px;">50kg</th>
                            <th style="min-width: 80px;">TVenta</th>
                            <th style="min-width: 75px;">50kg</th>
                            <th style="min-width: 80px;">TVenta</th>
                            <th style="min-width: 85px;" class="bg-primary text-white">Tot. 50kg</th>
                            <th style="min-width: 90px;" class="bg-primary text-white">Total TVenta</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-venta-marca-mes-neto">
                        <tr>
                            <td colspan="29" class="text-center py-4 text-muted">
                                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                <span class="ms-2">Cargando datos de Venta Marca por Mes (Neto)...</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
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
    <script src="{{ asset('assets/js/reporte/ventacosto/ventamarcamesneto.js?v=' . $version) }}" type="text/javascript"></script>
@endpush
