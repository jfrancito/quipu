@extends('layouts.app')
@section('title', 'Precio Unitario Seco')
@section('page-title', 'Precio Unitario Seco')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Precio Unitario Seco</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Precio Unitario Seco
            </li>
        </ol>
    </div>
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . ($version ?? '1')) }}">
    <style>
        /* Slicer filters styling */
        .filter-scroll {
            min-height: 56px;
            max-height: 90px;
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
        }

        .filter-scroll::-webkit-scrollbar {
            height: 4px;
        }

        .filter-scroll::-webkit-scrollbar-thumb {
            background: #c8d8f0;
            border-radius: 4px;
        }

        .filter-box {
            min-height: 90px;
        }

        /* Premium Day-Banding for #tbl-pu-seco */
        #tbl-pu-seco {
            border-collapse: separate;
            border-spacing: 0;
        }

        #tbl-pu-seco .sticky-col-1 {
            min-width: 135px !important;
            width: 135px !important;
            white-space: nowrap;
        }

        #tbl-pu-seco .sticky-col-2 {
            left: 135px !important;
            min-width: 115px !important;
            white-space: nowrap;
        }

        /* Top day header row */
        #tbl-pu-seco thead tr#header-days th.day-head-odd {
            background: #f8fafc !important;
            color: #0f2544 !important;
            border-top: 3px solid #0f2544 !important;
            border-bottom: 1px solid #cbd5e1 !important;
            padding: 8px 6px !important;
        }

        #tbl-pu-seco thead tr#header-days th.day-head-even {
            background: #eaf1fb !important;
            color: #1e3a8a !important;
            border-top: 3px solid #2563eb !important;
            border-bottom: 1px solid #bfdbfe !important;
            padding: 8px 6px !important;
        }

        #tbl-pu-seco thead tr#header-days th.day-head-total {
            background: #fef9ec !important;
            color: #854d0e !important;
            border-top: 3px solid #c9973e !important;
            border-left: 2px solid #94a3b8 !important;
            border-bottom: 1px solid #e5d5a7 !important;
            padding: 8px 8px !important;
        }

        #tbl-pu-seco thead tr#header-days th .day-num {
            font-size: 0.85rem;
            font-weight: 700;
            line-height: 1.1;
            display: block;
        }

        #tbl-pu-seco thead tr#header-days th .day-wk {
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            opacity: 0.72;
            display: block;
            margin-top: 2px;
        }

        #tbl-pu-seco thead tr#header-days th.is-weekend .day-wk {
            color: #b45309;
            opacity: 1;
        }

        /* Metric sub-header row */
        #tbl-pu-seco thead tr#header-metrics th {
            white-space: nowrap;
            font-size: 0.68rem !important;
            letter-spacing: 0.02em;
            padding: 6px 5px !important;
        }

        #tbl-pu-seco thead tr#header-metrics th.day-odd {
            background: #f8fafc !important;
            color: #475569 !important;
        }

        #tbl-pu-seco thead tr#header-metrics th.day-even {
            background: #eaf1fb !important;
            color: #1e40af !important;
        }

        #tbl-pu-seco thead tr#header-metrics th.day-total {
            background: #fef9ec !important;
            color: #854d0e !important;
        }

        #tbl-pu-seco thead tr#header-metrics th.col-pus {
            font-weight: 700 !important;
            color: #0f766e !important;
        }

        /* Body alternating day columns */
        #tbl-pu-seco tbody tr.child-row td.day-odd {
            background-color: #ffffff !important;
        }

        #tbl-pu-seco tbody tr.child-row td.day-odd.col-pus {
            background-color: #f6fcf9 !important;
        }

        #tbl-pu-seco tbody tr.child-row td.day-even {
            background-color: #f2f7fd !important;
        }

        #tbl-pu-seco tbody tr.child-row td.day-even.col-pus {
            background-color: #e6f4f1 !important;
        }

        #tbl-pu-seco tbody tr.child-row td.day-total {
            background-color: #fffdf5 !important;
        }

        /* Center summary row keeps day banding with slightly deeper tone */
        #tbl-pu-seco tbody tr.centro-group td.day-odd {
            background-color: #f1f5f9 !important;
        }

        #tbl-pu-seco tbody tr.centro-group td.day-odd.col-pus {
            background-color: #e6f5ee !important;
        }

        #tbl-pu-seco tbody tr.centro-group td.day-even {
            background-color: #e2ecf9 !important;
        }

        #tbl-pu-seco tbody tr.centro-group td.day-even.col-pus {
            background-color: #d7eee9 !important;
        }

        #tbl-pu-seco tbody tr.centro-group td.day-total {
            background-color: #fef3c7 !important;
        }

        /* Subtle hover highlight */
        #tbl-pu-seco tbody tr.child-row:hover td:not(.sticky-col-1):not(.sticky-col-2) {
            filter: brightness(0.96);
        }

        /* Crisp vertical divider between days */
        #tbl-pu-seco th.day-end,
        #tbl-pu-seco td.day-end {
            border-right: 2px solid #cbd5e1 !important;
        }

        #tbl-pu-seco th.day-total-start,
        #tbl-pu-seco td.day-total-start {
            border-left: 2px solid #94a3b8 !important;
        }

        /* Footer day banding */
        #tbl-pu-seco tfoot td.day-odd {
            background-color: #f1f5f9 !important;
        }

        #tbl-pu-seco tfoot td.day-even {
            background-color: #e2ecf9 !important;
        }

        #tbl-pu-seco tfoot td.day-total {
            background-color: #fef3c7 !important;
            color: #78350f !important;
        }
    </style>
@endpush
@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">calendar_view_day</i>
                    Precio Unitario Seco por Día
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

             <!-- Filtros -->
             <div class="row mb-4">
                <div class="col-lg-12">
                    <div class="row g-3">
                        <!-- Año -->
                        <div class="col-md-4">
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
                        <div class="col-md-8">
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
                                    @foreach($meses as $num)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $num }}">{{ $num }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                <h5 class="text-secondary fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">list_alt</i>
                    Resumen Diario por Variedad (Seco)
                </h5>
                <button id="btn-export-pu-seco" class="btn btn-success btn-sm shadow-sm">
                    <i class="material-symbols-outlined align-middle fs-6">download</i> EXPORTAR
                </button>
            </div>

            <div class="row mb-2">
                <div class="col-12">
                    <div class="export-hint">
                        <i class="material-symbols-outlined fs-6 me-1">info</i>
                        💡 Haga doble clic en las celdas de los días para descargar el detalle diario.
                    </div>
                </div>
            </div>

            <div class="table-responsive table-container-horizontal">
                <table id="tbl-pu-seco" class="table table-bordered align-middle">
                    <thead>
                        <tr id="header-days">
                            <!-- Injected by JS -->
                        </tr>
                        <tr id="header-metrics">
                            <!-- Injected by JS -->
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Data will be loaded via AJAX -->
                    </tbody>
                    <tfoot>
                        <tr id="footer-pu-seco">
                            <!-- Totals will be injected here -->
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="mt-3">
                <small class="text-muted">
                    <span class="badge bg-success-transparent text-dark border me-2">P.U. Seco</span> Precio Unitario Seco Promedio
                    (Importe / Peso Seco)
                    <span class="badge bg-secondary-transparent text-dark border me-2">Min</span> Precio Mínimo Seco (CPUS)
                    <span class="badge bg-secondary-transparent text-dark border">Max</span> Precio Máximo Seco (CPUS)
                </small>
            </div>

            <input type="hidden" id="token" value="{{ csrf_token() }}">
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/reporte/preciounitarioseco.js?v=' . ($version ?? '1')) }}"
        type="text/javascript"></script>
@endpush