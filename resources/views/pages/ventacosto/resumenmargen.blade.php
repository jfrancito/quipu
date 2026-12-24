@extends('layouts.app')
@section('title', 'Resumen Margen')
@section('page-title', 'Resumen Margen')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Resumen Margen</h5>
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
                Resumen Margen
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

        .table-matrix tr.month-row td {
            background-color: #ffffff !important;
            font-weight: 500;
            cursor: pointer;
        }
        .table-matrix tr.month-row:hover td {
            background-color: #f0f7ff !important;
        }

        .table-matrix tr.total-row td {
            font-weight: 800 !important;
            background-color: #cbd5e1 !important;
            border-top: 2px solid #64748b !important;
            color: #0f172a !important;
        }
        .table-matrix tr.total-row:hover td {
            background-color: #94a3b8 !important;
            color: #ffffff !important;
        }

        #tbody-resumen-margen tr, #tbody-resumen-margen tr td { cursor: pointer !important; }
        
        .table-matrix {
            border-collapse: collapse !important;
            width: 100% !important;
            font-size: 0.82rem !important;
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
            font-size: 0.82rem !important;
            white-space: nowrap !important;
            padding: 6px 8px !important;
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
            <!-- FILTROS EN 2 FILAS COMPACTAS (SIN MES) -->
            <div class="row g-2 mb-2 align-items-stretch">
                <!-- 1. Año -->
                <div class="col-xl-4 col-md-4">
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
                <div class="col-xl-4 col-md-4">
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
                <div class="col-xl-4 col-md-4">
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
            </div>

            <div class="row g-2 mb-4 align-items-stretch">
                <!-- 4. Centro -->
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

                <!-- 5. Canal -->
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

                <!-- 6. Tipo Cliente -->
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
                                <button class="btn btn-outline-primary btn-sm btn-filter {{ $tc->tipo_cliente == 'TERCERO' ? 'active' : '' }}" data-value="{{ $tc->tipo_cliente }}" title="{{ $tc->tipo_cliente }}">{{ $tc->tipo_cliente }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Barra de Acciones / Botones Expandir / Exportar -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <span class="text-muted small">
                        <i class="material-symbols-outlined fs-6 align-middle text-primary">info</i>
                        Doble clic en cualquier fila de mes para descargar el detalle de ventas
                    </span>
                </div>
                <button id="btn-export-excel" class="btn btn-success btn-sm shadow-sm px-3">
                    <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR EXCEL
                </button>
            </div>

            <!-- Tabla Matriz Resumen Mensual (12 Meses + Total) -->
            <div class="table-responsive table-container-horizontal">
                <table class="table table-bordered align-middle table-matrix" id="tbl-resumen-margen">
                    <thead class="table-dark">
                        <tr>
                            <th class="table-sticky-col text-start" style="min-width: 120px;">Mes</th>
                            <th style="min-width: 95px;">T Prd 50kg</th>
                            <th style="min-width: 80px;">T Prd 50kg2</th>
                            <th style="min-width: 90px;">Cant. Unid.</th>
                            <th style="min-width: 105px;">Venta Bruta</th>
                            <th style="min-width: 105px;">Venta Neta</th>
                            <th style="min-width: 105px;">Costo Total</th>
                            <th style="min-width: 105px;">Margen Op.</th>
                            <th style="min-width: 80px;">% Mg.Op</th>
                            <th style="min-width: 95px;">Gasto Venta</th>
                            <th style="min-width: 90px;">Com. Venta</th>
                            <th style="min-width: 110px;">Margen D.Gasto</th>
                            <th style="min-width: 80px;">% Mg.DGasto</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-resumen-margen">
                        <tr>
                            <td colspan="13" class="text-center py-4 text-muted">
                                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                <span class="ms-2">Cargando datos de Resumen Margen...</span>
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
    <script src="{{ asset('assets/js/reporte/ventacosto/resumenmargen.js?v=' . $version) }}" type="text/javascript"></script>
@endpush
