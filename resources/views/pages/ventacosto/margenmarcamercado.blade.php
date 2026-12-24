@extends('layouts.app')
@section('title', 'Margen Marca Mercado')
@section('page-title', 'Margen Marca Mercado')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Margen Marca Mercado</h5>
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
                Margen Marca Mercado
            </li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/reporte/ventacosto/margenacumulado.css?v=' . $version) }}">
    <style>
        .tree-level-1 { background-color: #f1f5f9; font-weight: 700; cursor: pointer; }
        .tree-level-1:hover { background-color: #e2e8f0; }
        .tree-level-2 { background-color: #f8fafc; font-weight: 600; cursor: pointer; }
        .tree-level-2:hover { background-color: #f1f5f9; }
        .tree-level-3 { background-color: #ffffff; font-weight: 500; cursor: pointer; }
        .tree-level-3:hover { background-color: #f8fafc; }
        .tree-level-4 { background-color: #ffffff; font-weight: 400; cursor: pointer; }
        .tree-level-4:hover { background-color: #f1f5f9; }
        #tbody-margen-marca tr, #tbody-margen-marca tr td { cursor: pointer !important; }
        #tbody-margen-marca tr:hover td { background-color: rgba(13, 110, 253, 0.06) !important; }
        .tree-indent-1 { padding-left: 0.5rem !important; }
        .tree-indent-2 { padding-left: 1.5rem !important; }
        .tree-indent-3 { padding-left: 2.5rem !important; }
        .tree-toggle-icon { vertical-align: middle; cursor: pointer; user-select: none; font-size: 18px; margin-right: 4px; }
        .tree-cell-toggle { cursor: pointer; user-select: none; }
        .kpi-card { border-radius: 12px; border: 1px solid #e2e8f0; background: #fff; padding: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.04); transition: transform 0.15s ease; }
        .kpi-card:hover { transform: translateY(-2px); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.08); }
        .kpi-title { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 0.35rem; font-weight: 600; }
        .kpi-value { font-size: 1.25rem; font-weight: 700; color: #1e293b; line-height: 1.2; }
        .kpi-sub { font-size: 0.75rem; color: #10b981; font-weight: 600; margin-top: 0.25rem; }
        .table-sticky-col { position: sticky; left: 0; z-index: 5; background-color: inherit; }
        #tbl-margen-marca th { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.3px; white-space: nowrap; text-align: center; vertical-align: middle; padding: 8px 6px; }
        #tbl-margen-marca td { font-size: 0.81rem; white-space: nowrap; padding: 6px 8px; }
    </style>
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">analytics</i>
                    Margen Marca Mercado
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

            <!-- Filtros Slicers Interactivos (excel-slicer-filters) -->
            <div class="row mb-4 align-items-stretch">
                <div class="col-lg-12">
                    <div class="row g-2">
                        <!-- 1. Año (Selección Única) -->
                        <div class="col-md-2">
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
                        <div class="col-md-2">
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

                        <!-- 3. Mes (Selección Múltiple / Todos) -->
                        <div class="col-md-2">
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
                                        <button class="btn btn-outline-primary btn-sm btn-filter {{ (isset($mes_default) && $m['id'] == $mes_default) ? 'active' : '' }}" data-value="{{ $m['id'] }}" title="{{ $m['nombre'] }}">{{ substr($m['nombre'], 0, 3) }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- 4. Centro (Selección Múltiple) -->
                        <div class="col-md-2">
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

                        <!-- 5. Canal (Selección Múltiple) -->
                        <div class="col-md-2">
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

                        <!-- 6. Tipo Cliente (Selección Múltiple) -->
                        <div class="col-md-2">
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
                </div>
            </div>


            <!-- Barra de Acciones y Controles de Jerarquía -->
            <div class="row mb-3 align-items-center">
                <div class="col-md-6 d-flex align-items-center gap-2">
                    <button id="btn-expand-all" class="btn btn-outline-secondary btn-sm">
                        <i class="material-symbols-outlined fs-6 align-middle me-1">unfold_more</i> Expandir Todo
                    </button>
                    <button id="btn-collapse-all" class="btn btn-outline-secondary btn-sm">
                        <i class="material-symbols-outlined fs-6 align-middle me-1">unfold_less</i> Colapsar Todo
                    </button>
                </div>
                <div class="col-md-6 text-end">
                    <span class="text-muted small me-3">
                        <i class="material-symbols-outlined fs-6 align-middle text-primary">info</i>
                        Doble clic en cualquier fila para descargar detalle
                    </span>
                    <button id="btn-export-mmm" class="btn btn-success btn-sm shadow-sm px-3">
                        <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR EXCEL
                    </button>
                </div>
            </div>

            <!-- Tabla Jerárquica Margen Marca Mercado -->
            <div class="table-responsive table-container-horizontal mt-2">
                <table id="tbl-margen-marca" class="table table-bordered align-middle table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-start" style="min-width: 140px;">TIPO MERCADO</th>
                            <th class="text-start" style="min-width: 130px;">CLASE</th>
                            <th class="text-start" style="min-width: 140px;">MARCA</th>
                            <th class="text-start" style="min-width: 250px;">PRODUCTO</th>
                            <th title="Total Sacos 50kg">T Prd 50kg</th>
                            <th title="Porcentaje de Participación">% Part</th>
                            <th title="Total Cantidad Unidades">T Prd</th>
                            <th title="Total Venta Bruta S/">TVenta</th>
                            <th title="Precio Venta S/ por Saco 50kg">P Ven Unt50.</th>
                            <th title="Precio Venta S/ por Unidad">P Ven Unt.</th>
                            <th title="Total Venta Neta S/">T VentaNeta</th>
                            <th title="Total Costo Extendido S/">T Costo</th>
                            <th title="Costo Unitario S/">C Unt</th>
                            <th title="Margen Operativo S/">MargenOp</th>
                            <th title="% Margen Operativo">%MargenOp</th>
                            <th title="Total Gasto Venta / Flete">T GastVenta</th>
                            <th title="Total Comisiones de Venta">T Com. Venta</th>
                            <th title="Margen Después de Gasto S/">MargenDGasto</th>
                            <th title="% Margen Después de Gasto">%MargDGasto</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-margen-marca">
                        <tr>
                            <td colspan="19" class="text-center py-5">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Cargando...</span>
                                </div>
                                <p class="mt-2 text-muted">Cargando datos de Margen Marca Mercado...</p>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot id="tfoot-margen-marca" class="table-light fw-bold">
                    </tfoot>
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
    <script src="{{ asset('assets/js/reporte/ventacosto/margenmarcamercado.js?v=' . $version) }}" type="text/javascript"></script>
@endpush
