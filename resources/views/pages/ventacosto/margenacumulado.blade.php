@extends('layouts.app')
@section('title', 'Margen Acumulado')
@section('page-title', 'Margen Acumulado')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Margen Acumulado</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Margen Acumulado
            </li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/reporte/ventacosto/margenacumulado.css?v=' . $version) }}">
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">show_chart</i>
                    Margen Operativo por Producto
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
                        <div class="col-md-3">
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

                        <!-- 4. Canal (Selección Múltiple) -->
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

                        <!-- 5. Tipo Cliente (Selección Múltiple, TERCERO por defecto) -->
                        <div class="col-md-3">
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
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $tc->tipo_cliente }}" title="{{ $tc->tipo_cliente }}">{{ $tc->tipo_cliente }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Barra de Acciones / Exportar -->
            <div class="row mb-3 align-items-center">
                <div class="col-md-6 text-muted small">
                    <i class="material-symbols-outlined fs-6 align-middle text-primary">info</i>
                    <span>Haga clic en una SubFamilia para expandir sus productos. <strong>Doble clic</strong> en cualquier celda para descargar el detalle.</span>
                </div>
                <div class="col-md-6 text-end">
                    <button id="btn-export-margen" class="btn btn-success btn-sm shadow-sm px-3">
                        <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR
                    </button>
                </div>
            </div>

            <!-- Tabla Matriz de Margen Acumulado -->
            <div class="table-responsive table-container-horizontal mt-2">
                <table id="tbl-margen-acumulado" class="table table-bordered align-middle">
                    <thead>
                        <tr id="header-months">
                            <th rowspan="2" class="sticky-col-1 border-end-dark align-middle">SubFamilia</th>
                            <th rowspan="2" class="sticky-col-2 border-end-dark align-middle">NombreProducto</th>
                            <th id="th-mes-super" colspan="1" class="text-center border-start">Mes</th>
                        </tr>
                        <tr id="header-metrics">
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="100" class="text-center py-5">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Cargando...</span>
                                </div>
                                <p class="mt-2 text-muted">Cargando datos de margen operativo...</p>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot id="footer-totals">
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
    <script src="{{ asset('assets/js/reporte/ventacosto/margenacumulado.js?v=' . $version) }}" type="text/javascript"></script>
@endpush