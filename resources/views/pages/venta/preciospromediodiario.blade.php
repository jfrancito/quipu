@extends('layouts.app')
@section('title', 'Precio Promedio Diario')
@section('page-title', 'Precio Promedio Diario')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Precio Promedio Diario</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Precio Promedio Diario
            </li>
        </ol>
    </div>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
@endpush
@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">payments</i>
                    Reporte de Precio Promedio Diario
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

            <!-- Filtros -->
            <div class="row mb-4 align-items-center">
                <div class="col-lg-12">
                    <div class="row g-3">
                        <!-- Año -->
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

                        <!-- Mes -->
                        <div class="col-md-3">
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
                                    @for($i = 1; $i <= 12; $i++)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $i }}">{{ $i }}</button>
                                    @endfor
                                </div>
                            </div>
                        </div>

                        <!-- Tipo Cliente -->
                        <div class="col-md-2">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">TIPO CLIENTE
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="tipo_cliente" title="Seleccionar todos">
                                        <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                                    </button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="tipo_cliente" title="Selección múltiple">
                                        <i class="material-symbols-outlined fs-6">checklist</i>
                                    </button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-tipo_cliente">
                                    @foreach($tipos_clientes as $t)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $t->tipo_cliente }}">{{ $t->tipo_cliente }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Tipo Mercado -->
                        <div class="col-md-2">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">TIPO MERCADO
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="tipo_mercado" title="Seleccionar todos">
                                        <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                                    </button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="tipo_mercado" title="Selección múltiple">
                                        <i class="material-symbols-outlined fs-6">checklist</i>
                                    </button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-tipo_mercado">
                                    @foreach($tipos_mercados as $tm)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $tm->tipo_mercado }}">{{ $tm->tipo_mercado }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Empresa -->
                        <div class="col-md-2">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">EMPRESA
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="empresa" title="Seleccionar todos">
                                        <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                                    </button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="empresa" title="Selección múltiple">
                                        <i class="material-symbols-outlined fs-6">checklist</i>
                                    </button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-empresa">
                                    @foreach($empresas as $e)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $e->empresa_nombre }}">{{ $e->empresa_nombre }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Marca -->
                        <div class="col-md-2">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">MARCA
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="marca" title="Seleccionar todos">
                                        <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                                    </button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="marca" title="Selección múltiple">
                                        <i class="material-symbols-outlined fs-6">checklist</i>
                                    </button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-marca">
                                    @foreach($marcas as $m)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $m->marca }}">{{ $m->marca }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-12 text-end">
                    <button id="btn-export-precio-diario" class="btn btn-success btn-sm shadow-sm">
                        <i class="material-symbols-outlined align-middle fs-6">download</i> EXPORTAR
                    </button>
                </div>
            </div>

            <div class="table-responsive table-container-horizontal mt-2">
                <table id="tbl-precio-promedio-diario" class="table table-bordered align-middle">
                    <thead>
                        <tr id="header-days">
                            <th rowspan="2" class="sticky-col-1 border-end-dark align-middle" style="min-width: 100px;">PESO
                            </th>
                            <th rowspan="2" class="sticky-col-2 border-end-dark align-middle" style="min-width: 250px;">
                                PRODUCTO</th>
                            <th rowspan="2" class="sticky-col-3 border-end-dark align-middle" style="min-width: 300px;">
                                CLIENTE</th>
                        </tr>
                        <tr id="header-metrics-diario">
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="100" class="text-center py-5">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Cargando...</span>
                                </div>
                                <p class="mt-2">Cargando datos...</p>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot id="footer-totals-diario">
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    <input type="hidden" id="token" value="{{ csrf_token() }}">
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/reporte/preciopromediodiario.js?v=' . $version) }}" type="text/javascript"></script>
@endpush