@extends('layouts.app')
@section('title', 'General - Inventario Comercial')
@section('page-title', 'General - Inventario Comercial')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">General</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i> Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">Inventario Comercial</li>
            <li class="breadcrumb-item d-inline-block position-relative">General</li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/reporte/inventariocomercial/inventario_comercial.css?v=' . $version) }}">
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">calendar_view_month</i>
                    Inventario General Diario por Almacén <span class="fs-6 fw-normal text-muted">(T Stock)</span>
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

            <!-- 5 Slicers del Excel General: Año, Mes, Familia (ENVASES), Centro, Empr. Propietaria -->
            <div class="row mb-4 align-items-stretch">
                <div class="col-lg-12">
                    <div class="row g-2">
                        <div class="col-md-2">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Año
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="anio" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="anio" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-anio">
                                    @foreach($anios as $a)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ (int)$a->anio }}">{{ (int)$a->anio }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Mes
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="mes" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="mes" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-mes">
                                    @foreach($nombresMeses as $numMes => $nomMes)
                                        <button class="btn btn-outline-primary btn-sm btn-filter {{ in_array($numMes, $mesesActivos, true) ? '' : 'd-none' }}" data-value="{{ $numMes }}" title="{{ $nomMes }}">{{ $numMes }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Familia
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="familia" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="familia" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-familia">
                                    @foreach($familias as $f)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $f->familia }}" title="{{ $f->familia }}">{{ $f->familia }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Centro
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="centro" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="centro" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-centro">
                                    @foreach($centros as $c)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $c->centro }}" title="{{ $c->centro }}">{{ $c->centro }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Empr. Propietaria
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="empr_propietaria" title="Seleccionar todos"><i class="material-symbols-outlined fs-6">filter_alt_off</i></button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="empr_propietaria" title="Selección múltiple"><i class="material-symbols-outlined fs-6">checklist</i></button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-empr_propietaria">
                                    @foreach($empresas as $e)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $e->empr_propietaria }}" title="{{ $e->empr_propietaria }}">{{ $e->empr_propietaria }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mb-3 align-items-center">
                <div class="col-md-7 text-muted small">
                    <i class="material-symbols-outlined fs-6 align-middle text-primary">info</i>
                    <span>Haga clic en <strong>Tipo / INT-EXT / SubFamilia</strong> para expandir hasta Almacén. <strong>Doble clic</strong> en cualquier celda de día para descargar el detalle.</span>
                </div>
                <div class="col-md-5 text-end">
                    <button id="btn-export-inv-general" class="btn btn-success btn-sm shadow-sm px-3">
                        <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR
                    </button>
                </div>
            </div>

            <div class="table-responsive table-container-horizontal">
                <table id="tbl-inv-general" class="table table-bordered align-middle inv-table">
                    <thead>
                        <tr id="gen-header-top">
                            <th rowspan="2" class="sticky-col-1 border-end-dark align-middle">Tipo</th>
                            <th rowspan="2" class="sticky-col-2 border-end-dark align-middle">INT/EXT</th>
                            <th rowspan="2" class="sticky-col-3 border-end-dark align-middle">SubFamilia</th>
                            <th rowspan="2" class="sticky-col-4 border-end-dark align-middle">Almacén</th>
                            <th colspan="1" class="text-center border-start">T Stock por Día</th>
                        </tr>
                        <tr id="gen-header-days"></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="100" class="text-center py-5">
                                <div class="spinner-border text-primary" role="status"></div>
                                <p class="mt-2 text-muted">Cargando inventario general diario...</p>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot id="footer-inv-general"></tfoot>
                </table>
            </div>
        </div>
    </div>

    <input type="hidden" id="token" value="{{ csrf_token() }}">

    <div class="floating-container">
        <a href="{{ url('/gestion-de-asistente-inteligente/' . $idopcion) }}" class="btn-floating-ai" title="Asistente Inteligente">
            <i class="bi bi-robot"></i>
            <span>Asistente Inteligente</span>
        </a>
    </div>
@endsection

@push('scripts')
    <script type="text/javascript">
        window.INV_FECHAS_ARBOL = @json($fechasArbol ?? []);
    </script>
    <script src="{{ asset('assets/js/reporte/inventariocomercial/inventario_slicers.js?v=' . $version) }}" type="text/javascript"></script>
    <script src="{{ asset('assets/js/reporte/inventariocomercial/general.js?v=' . $version) }}" type="text/javascript"></script>
@endpush
