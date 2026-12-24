@extends('layouts.app')
@section('title', 'Margen Producto')
@section('page-title', 'Margen Producto')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Margen Producto</h5>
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
                Margen Producto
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
        .tree-level-1 td { background-color: #cbd5e1 !important; font-weight: 800; cursor: pointer; }
        .tree-level-1:hover td { background-color: #94a3b8 !important; color: #ffffff !important; }

        .tree-level-2 td { background-color: #e2e8f0 !important; font-weight: 700; cursor: pointer; }
        .tree-level-2:hover td { background-color: #cbd5e1 !important; }

        .tree-level-3 td { background-color: #f1f5f9 !important; font-weight: 600; cursor: pointer; }
        .tree-level-3:hover td { background-color: #e2e8f0 !important; }

        .tree-level-4 td { background-color: #ffffff !important; font-weight: 400; cursor: pointer; }
        .tree-level-4:hover td { background-color: #f0f7ff !important; }

        .table-matrix tr.total-row td {
            font-weight: 800 !important;
            background-color: #e2e8f0 !important;
            border-top: 2px solid #64748b !important;
            color: #0f172a !important;
        }
        .table-matrix tr.total-row:hover td {
            background-color: #cbd5e1 !important;
        }

        #tbody-margen-producto tr, #tbody-margen-producto tr td { cursor: pointer !important; }
        .tree-indent-1 { padding-left: 0.5rem !important; }
        .tree-indent-2 { padding-left: 1.5rem !important; }
        .tree-indent-3 { padding-left: 2.5rem !important; }
        .tree-indent-4 { padding-left: 3.5rem !important; }
        .tree-toggle-icon { vertical-align: middle; cursor: pointer; user-select: none; font-size: 18px; margin-right: 4px; }
        .kpi-card { border-radius: 12px; border: 1px solid #e2e8f0; background: #fff; padding: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.04); transition: transform 0.15s ease; }
        .kpi-card:hover { transform: translateY(-2px); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.08); }
        .kpi-title { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 0.35rem; font-weight: 600; }
        .kpi-value { font-size: 1.25rem; font-weight: 700; color: #1e293b; line-height: 1.2; }
        .kpi-sub { font-size: 0.75rem; color: #10b981; font-weight: 600; margin-top: 0.25rem; }
        
        .table-matrix {
            border-collapse: collapse !important;
            width: 100% !important;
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
            vertical-align: middle !important;
        }
        .table-matrix td.num {
            text-align: right !important;
            font-variant-numeric: tabular-nums !important;
            font-weight: 500 !important;
            color: #1e293b !important;
        }
    </style>
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">inventory</i>
                    Margen Producto (Clase • SubFamilia • Presentación • Producto)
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

                <!-- 7. Tipo Cliente (Selección Múltiple, TERCERO por defecto) -->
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

            <!-- Tabla Matriz Árbol Jerárquico: CLASE -> SUBFAMILIA -> PRESENTACIÓN (PESO) -> PRODUCTO -->
            <div class="table-responsive table-container-horizontal">
                <table class="table table-bordered align-middle table-matrix" id="tbl-margen-producto">
                    <thead class="table-dark">
                        <tr>
                            <th class="table-sticky-col text-start" style="min-width: 180px;">Clase</th>
                            <th class="text-start" style="min-width: 180px;">SubFamilia</th>
                            <th class="text-start" style="min-width: 110px;">Presentación</th>
                            <th class="text-start" style="min-width: 250px;">Producto</th>
                            <th style="min-width: 90px;">T Prd 50kg</th>
                            <th style="min-width: 85px;">Cant. Unid.</th>
                            <th style="min-width: 100px;">Venta Bruta</th>
                            <th style="min-width: 85px;">P. Ven 50kg</th>
                            <th style="min-width: 80px;">P. Ven Unt.</th>
                            <th style="min-width: 100px;">Venta Neta</th>
                            <th style="min-width: 70px;">% Desc</th>
                            <th style="min-width: 100px;">Costo Total</th>
                            <th style="min-width: 80px;">C. Unt</th>
                            <th style="min-width: 100px;">Margen Op.</th>
                            <th style="min-width: 75px;">% Mg.Op</th>
                            <th style="min-width: 90px;">Gasto Venta</th>
                            <th style="min-width: 85px;">Com. Venta</th>
                            <th style="min-width: 105px;">Margen D.Gasto</th>
                            <th style="min-width: 80px;">% Mg.DGasto</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-margen-producto">
                        <tr>
                            <td colspan="19" class="text-center py-4 text-muted">
                                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                <span class="ms-2">Cargando datos de Margen por Producto...</span>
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
    <script src="{{ asset('assets/js/reporte/ventacosto/margenproducto.js?v=' . $version) }}" type="text/javascript"></script>
@endpush
