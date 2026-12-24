@extends('layouts.app')
@section('title', 'I Familia - Inventario Comercial')
@section('page-title', 'I Familia - Inventario Comercial')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">I Familia</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Inventario Comercial
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                I Familia
            </li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/reporte/inventariocomercial/ifamilia.css?v=' . $version) }}">
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">inventory_2</i>
                    Inventario por Familia Expresado en S/
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

            <!-- Filtros Slicers Interactivos (excel-slicer-filters) -->
            <div class="row mb-4 align-items-stretch">
                <div class="col-lg-12">
                    <div class="row g-2">
                        <!-- 1. Año (Selección Única por defecto) -->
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

                        <!-- 2. Mes (Selección Única por defecto, último mes activo) -->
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
                                    @foreach($nombresMeses as $numMes => $nomMes)
                                        <button class="btn btn-outline-primary btn-sm btn-filter {{ in_array($numMes, $mesesActivos, true) ? '' : 'd-none' }}"
                                            data-value="{{ $numMes }}" title="{{ $nomMes }}">{{ $numMes }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- 3. Día (Selección Única por defecto, último día disponible del corte) -->
                        <div class="col-md-3">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Día
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="dia" title="Seleccionar todos">
                                        <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                                    </button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="dia" title="Selección múltiple">
                                        <i class="material-symbols-outlined fs-6">checklist</i>
                                    </button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-dia">
                                    @for($d = 1; $d <= 31; $d++)
                                        <button class="btn btn-outline-primary btn-sm btn-filter {{ in_array($d, $diasActivos, true) ? '' : 'd-none' }}"
                                            data-value="{{ $d }}" title="Día {{ $d }}">{{ $d }}</button>
                                    @endfor
                                </div>
                            </div>
                        </div>

                        <!-- 4. Empresa Propietaria (Selección Múltiple por defecto) -->
                        <div class="col-md-3">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Empr. Propietaria
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="empr_propietaria" title="Seleccionar todos">
                                        <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                                    </button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="empr_propietaria" title="Selección múltiple">
                                        <i class="material-symbols-outlined fs-6">checklist</i>
                                    </button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-empr_propietaria">
                                    @foreach($empresas as $e)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $e->empr_propietaria }}" title="{{ $e->empr_propietaria }}">{{ $e->empr_propietaria }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- 5. Tipo de Almacén (Selección Múltiple, FISICO preseleccionado por defecto) -->
                        <div class="col-md-2">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Tipo
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="tipo" title="Seleccionar todos">
                                        <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                                    </button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="tipo" title="Selección múltiple">
                                        <i class="material-symbols-outlined fs-6">checklist</i>
                                    </button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-tipo">
                                    @foreach($tiposCatalogo as $tp)
                                        <button class="btn btn-outline-primary btn-sm btn-filter {{ in_array($tp, $tiposActivos, true) ? '' : 'd-none' }}"
                                            data-value="{{ $tp }}" title="{{ $tp }}">{{ $tp }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Barra de Acciones / Exportar -->
            <div class="row mb-3 align-items-center">
                <div class="col-md-7 text-muted small">
                    <i class="material-symbols-outlined fs-6 align-middle text-primary">info</i>
                    <span>Haga clic en una <strong>Familia</strong> para expandir sus SubFamilias. <strong>Doble clic</strong> en cualquier celda para descargar el detalle de lotes y almacenes.</span>
                </div>
                <div class="col-md-5 text-end">
                    <button id="btn-export-ifamilia" class="btn btn-success btn-sm shadow-sm px-3">
                        <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR
                    </button>
                </div>
            </div>

            <!-- Tabla Matriz de Inventario por Familia -->
            <div class="table-responsive table-container-horizontal mt-2">
                <table id="tbl-ifamilia" class="table table-bordered align-middle">
                    <thead>
                        <tr id="header-centros">
                            <th rowspan="2" class="sticky-col-1 border-end-dark align-middle">Familia</th>
                            <th rowspan="2" class="sticky-col-2 border-end-dark align-middle">SubFamilia</th>
                            <th id="th-centro-super" colspan="1" class="text-center border-start">T Costo (S/) por Centro</th>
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
                                <p class="mt-2 text-muted">Cargando inventario comercial por familia...</p>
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
    <script type="text/javascript">
        window.IFAMILIA_FECHAS_ARBOL = @json($fechasArbol ?? []);
    </script>
    <script src="{{ asset('assets/js/reporte/inventariocomercial/ifamilia.js?v=' . $version) }}" type="text/javascript"></script>
@endpush
