@extends('layouts.app')
@section('title', 'Resumen MSF')
@section('page-title', 'Resumen MSF')

@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Resumen MSF</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">Acopio</li>
            <li class="breadcrumb-item d-inline-block position-relative">Resumen MSF</li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/reporte/ventacosto/margenacumulado.css?v=' . $version) }}">
    <style>
        .msf-table-wrap {
            max-height: 68vh;
            overflow: auto;
        }
        .msf-row-centro td {
            background-color: #eef2f7 !important;
            font-weight: 700 !important;
            color: #0f172a !important;
            cursor: pointer;
        }
        .msf-row-variedad td {
            background-color: #f8fafc !important;
            font-weight: 600 !important;
            color: #334155 !important;
            cursor: pointer;
        }
        .msf-row-calidad td {
            background-color: #ffffff !important;
            color: #475569 !important;
            cursor: pointer;
        }
        .msf-row-calidad:hover td,
        .msf-row-variedad:hover td,
        .msf-row-centro:hover td {
            background-color: #fefce8 !important;
        }
        .msf-toggle-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 17px;
            height: 17px;
            border-radius: 4px;
            border: 1px solid #94a3b8;
            font-size: 12px;
            font-weight: 700;
            line-height: 1;
            margin-right: 6px;
            background: #ffffff;
            color: #0f172a;
        }
        .msf-badge-centro {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 4px;
            background: #0f172a;
            color: #f3d179;
            font-size: 10px;
            font-weight: 700;
            margin-right: 5px;
        }
        .msf-total-row td {
            background-color: #0f172a !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            position: sticky;
            bottom: 0;
            z-index: 3;
        }
    </style>
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <!-- Cabecera ejecutiva -->
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2 flex-wrap gap-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">analytics</i>
                    Volumen de Compras por Calidad — Resumen MSF
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

            <!-- Slicers Interactivos (excel-slicer-filters) -->
            <div class="row mb-4 align-items-stretch">
                <div class="col-lg-12">
                    <div class="row g-2">
                        <!-- Año -->
                        <div class="col-md-3">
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
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $a->anio_compra }}">{{ $a->anio_compra }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Mes -->
                        <div class="col-md-5">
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
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ (int) $m->mes_numero_compra }}">{{ (int) $m->mes_numero_compra }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Centro -->
                        <div class="col-md-4">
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
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $c->centro_acopio_nombre }}">{{ $c->centro_acopio_nombre }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pestañas (Tabs) siguiendo el diseño estándar de Acopio -->
            <ul class="nav nav-pills mb-3 gap-2" id="msfTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active rounded-pill px-4 fw-bold shadow-sm" id="msf-detalle-tab"
                        data-bs-toggle="tab" data-bs-target="#msf-detalle-pane" type="button" role="tab"
                        aria-controls="msf-detalle-pane" aria-selected="true">
                        <i class="material-symbols-outlined align-middle me-1">table_chart</i>
                        Detalle por Centro, Variedad y Calidad
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill px-4 fw-bold shadow-sm" id="msf-calidad-tab"
                        data-bs-toggle="tab" data-bs-target="#msf-calidad-pane" type="button" role="tab"
                        aria-controls="msf-calidad-pane" aria-selected="false">
                        <i class="material-symbols-outlined align-middle me-1">analytics</i>
                        Resumen General por Calidad
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="msfTabsContent">
                <!-- TAB 1: Detalle por Centro, Variedad y Calidad -->
                <div class="tab-pane fade show active" id="msf-detalle-pane" role="tabpanel" aria-labelledby="msf-detalle-tab">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div class="small text-muted">
                            <i class="material-symbols-outlined fs-6 align-middle text-primary">info</i>
                            Clic para expandir/contraer jerarquía &middot; <strong>Doble clic</strong> en cualquier fila para descargar el detalle en CSV.
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" id="btn-toggle-all" class="btn btn-outline-secondary btn-sm px-3">
                                <i class="material-symbols-outlined align-middle fs-6 me-1">unfold_less</i> Contraer Todos
                            </button>
                            <button type="button" id="btn-export-matriz" class="btn btn-success btn-sm shadow-sm px-3">
                                <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive msf-table-wrap border rounded">
                        <table class="table table-sm align-middle mb-0" id="tbl-resumen-msf">
                            <thead>
                                <tr>
                                    <th class="text-start" style="min-width:240px;">Centro / Variedad / Calidad</th>
                                    <th class="text-end" style="min-width:110px;">T Peso H</th>
                                    <th class="text-end" style="min-width:90px;">P Unt H</th>
                                    <th class="text-end" style="min-width:120px;">T Peso Seco</th>
                                    <th class="text-end" style="min-width:90px;">P Unt S</th>
                                    <th class="text-end" style="min-width:85px;">Var H/S</th>
                                    <th class="text-end" style="min-width:90px;">Var Peso</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-msf-detalle">
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                        <span class="ms-2">Cargando Resumen MSF...</span>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot id="tfoot-msf-detalle"></tfoot>
                        </table>
                    </div>
                </div>

                <!-- TAB 2: Resumen General por Calidad -->
                <div class="tab-pane fade" id="msf-calidad-pane" role="tabpanel" aria-labelledby="msf-calidad-tab">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div class="small text-muted">
                            <i class="material-symbols-outlined fs-6 align-middle text-primary">info</i>
                            <strong>Doble clic</strong> en cualquier fila de calidad para descargar el detalle transaccional en CSV.
                        </div>
                        <button type="button" id="btn-export-calidad" class="btn btn-success btn-sm shadow-sm px-3">
                            <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR
                        </button>
                    </div>

                    <div class="table-responsive border rounded">
                        <table class="table table-sm align-middle mb-0" id="tbl-resumen-msf-calidad">
                            <thead>
                                <tr>
                                    <th class="text-start" style="min-width:160px;">Calidad</th>
                                    <th class="text-end" style="min-width:120px;">T Peso H</th>
                                    <th class="text-end" style="min-width:95px;">P Unt H</th>
                                    <th class="text-end" style="min-width:130px;">T Peso Seco</th>
                                    <th class="text-end" style="min-width:95px;">P Unt S</th>
                                    <th class="text-end" style="min-width:95px;">Var H/S</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-msf-calidad">
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Cargando...</td>
                                </tr>
                            </tbody>
                            <tfoot id="tfoot-msf-calidad"></tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" id="token" value="{{ csrf_token() }}">
    <input type="hidden" id="default-anio" value="{{ $defaultAnio }}">
    <input type="hidden" id="default-mes" value="{{ $defaultMes }}">
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/reporte/acopio/resumenmsf.js?v=' . $version) }}" type="text/javascript"></script>
@endpush
