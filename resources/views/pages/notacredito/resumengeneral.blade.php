@extends('layouts.app')
@section('title', 'Resumen General - Notas de Crédito')
@section('page-title', 'Resumen General - Notas de Crédito')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Resumen General - Notas de Crédito</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Notas de Crédito
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Resumen General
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
            background-color: #ffffff !important;
        }
        thead th.table-sticky-col {
            z-index: 10 !important;
            background-color: #1e293b !important;
            color: #ffffff !important;
        }

        /* Colores SOLIDOS y OPACOS por nivel para evitar traslucidez al hacer scroll */
        .tree-level-1 td { background-color: #f1f5f9 !important; font-weight: 700; cursor: pointer; }
        .tree-level-1:hover td { background-color: #e2e8f0 !important; }

        .tree-level-2 td { background-color: #ffffff !important; font-weight: 400; cursor: pointer; }
        .tree-level-2:hover td { background-color: #f0f7ff !important; }

        .table-matrix tr.total-row td {
            font-weight: 800 !important;
            background-color: #e2e8f0 !important;
            border-top: 2px solid #64748b !important;
            color: #0f172a !important;
        }
        .table-matrix tr.total-row:hover td {
            background-color: #cbd5e1 !important;
        }

        .tree-toggle-icon { vertical-align: middle; cursor: pointer; user-select: none; font-size: 18px; margin-right: 4px; }
        
        .table-matrix {
            border-collapse: collapse !important;
            width: 100% !important;
            font-size: 0.81rem !important;
        }
        .table-matrix thead th {
            font-size: 0.75rem !important;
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
        .table-matrix td.total-col {
            font-weight: 700 !important;
            border-left: 2px solid #94a3b8 !important;
            background-color: #f8fafc !important;
        }
        .table-matrix tr.total-row td.total-col {
            background-color: #cbd5e1 !important;
            color: #0d6efd !important;
        }

        .cell-interactive {
            cursor: pointer;
        }
        .cell-interactive:hover {
            background-color: #e0f2fe !important;
            color: #0284c7 !important;
            text-decoration: underline;
        }

        /* Estructura de secciones de tablas */
        .table-section-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
            overflow: hidden;
        }
        .table-section-header {
            padding: 10px 16px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .table-section-title { 
            font-size: 0.85rem; 
            font-weight: 700; 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
            color: #1e293b; 
            margin-bottom: 0; 
            display: flex; 
            align-items: center; 
            gap: 6px; 
        }

        /* Filtros Slicers */
        .filter-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .filter-title {
            font-size: 0.78rem;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .filter-scroll {
            min-height: 48px;
            max-height: 75px;
            overflow-x: auto !important;
            overflow-y: hidden !important;
            flex-wrap: nowrap !important;
            align-items: center;
            padding-bottom: 6px;
            padding-top: 2px;
            scrollbar-width: thin;
            scrollbar-color: #94a3b8 #f1f5f9;
            -webkit-overflow-scrolling: touch;
        }
        .filter-scroll::-webkit-scrollbar {
            height: 6px !important;
        }
        .filter-scroll::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 4px;
        }
        .filter-scroll::-webkit-scrollbar-thumb {
            background-color: #94a3b8;
            border-radius: 4px;
        }
        .filter-scroll::-webkit-scrollbar-thumb:hover {
            background-color: #64748b;
        }
        .filter-scroll .btn-filter {
            flex-shrink: 0 !important;
            width: auto !important;
            cursor: pointer;
            white-space: nowrap !important;
        }
        .btn-filter {
            font-size: 0.75rem !important;
            padding: 2px 8px !important;
            font-weight: 500;
            border-radius: 4px;
            transition: all 0.15s ease-in-out;
            white-space: nowrap;
        }
        .btn-filter.active {
            background-color: #0d6efd !important;
            color: #ffffff !important;
            border-color: #0d6efd !important;
            box-shadow: 0 1px 2px rgba(13, 110, 253, 0.25);
        }
        .btn-filter:hover:not(.active) {
            background-color: #e2e8f0;
            color: #0f172a;
        }
    </style>
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <!-- Encabezado Corporativo Idéntico a Margen por Marca -->
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">receipt_long</i>
                    Resumen General - Notas de Crédito
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

            <!-- Filtros Slicers Interactivos (5 filtros en fila con scroll horizontal) -->
            <div class="row g-2 mb-4 align-items-stretch">
                <!-- 1. Año (Selección Única por defecto) -->
                <div class="col-xl-2 col-md-4">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Año
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="anio" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="anio" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-nowrap gap-1 filter-buttons" id="filter-anio">
                            @foreach($anios as $item)
                                <button class="btn btn-outline-primary btn-sm btn-filter {{ $item->anio == $defaultYear ? 'active' : '' }}" 
                                        data-value="{{ $item->anio }}">{{ $item->anio }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 2. Mes (Selección Única por defecto: último mes con datos) -->
                <div class="col-xl-3 col-md-8">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Mes
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="mes" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="mes" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-nowrap gap-1 filter-buttons" id="filter-mes">
                            @php
                                $mesesArray = [
                                    1 => 'ENE', 2 => 'FEB', 3 => 'MAR', 4 => 'ABR', 
                                    5 => 'MAY', 6 => 'JUN', 7 => 'JUL', 8 => 'AGO', 
                                    9 => 'SET', 10 => 'OCT', 11 => 'NOV', 12 => 'DIC'
                                ];
                            @endphp
                            @foreach($mesesArray as $mNum => $mNom)
                                <button class="btn btn-outline-primary btn-sm btn-filter {{ $mNum == $defaultMonth ? 'active' : '' }}" 
                                        data-value="{{ $mNum }}" title="Mes {{ $mNum }}">{{ $mNom }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 3. Canal (Selección Múltiple por defecto) -->
                <div class="col-xl-2 col-md-4">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Canal
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="canal" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="canal" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-nowrap gap-1 filter-buttons" id="filter-canal">
                            @foreach($canales as $c)
                                <button class="btn btn-outline-primary btn-sm btn-filter active" 
                                        data-value="{{ $c->canal }}" title="{{ $c->canal }}">{{ $c->canal }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 4. Empresa (Selección Múltiple por defecto) -->
                <div class="col-xl-3 col-md-4">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Empresa
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="empresa" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="empresa" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-nowrap gap-1 filter-buttons" id="filter-empresa">
                            @foreach($empresas as $emp)
                                <button class="btn btn-outline-primary btn-sm btn-filter active" 
                                        data-value="{{ $emp->empresa }}" title="{{ $emp->empresa }}">{{ $emp->empresa }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 5. Estado Doc Contable (Selección Múltiple por defecto) -->
                <div class="col-xl-2 col-md-4">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Estado Doc
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="estado_doc" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="estado_doc" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-nowrap gap-1 filter-buttons" id="filter-estado_doc">
                            @foreach($estados_doc as $est)
                                <button class="btn btn-outline-primary btn-sm btn-filter active" 
                                        data-value="{{ $est->estado_doc_ctble }}" title="{{ $est->estado_doc_ctble }}">{{ $est->estado_doc_ctble }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Barra de Acciones Globales Idéntica a Margen por Marca -->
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
                <button id="btn-export-nc" class="btn btn-success btn-sm shadow-sm px-3">
                    <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR DETALLE CSV
                </button>
            </div>

            <!-- 1. TABLA 1: CANTIDAD DE EMISIONES POR ESTADO CONTABLE -->
            <div class="table-section-card">
                <div class="table-section-header">
                    <div class="d-flex align-items-center gap-3">
                        <h6 class="table-section-title mb-0">
                            <i class="material-symbols-outlined text-primary">fact_check</i>
                            1. Cantidad de Emisiones por Estado Contable (Recuento de ESTADO_DOC_CTBLE)
                        </h6>
                        <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-1 rounded-pill" id="badge-count-t1">0 estados</span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle table-matrix" id="table-cant-emision">
                        <thead class="table-dark">
                            <tr id="header-cant-emision">
                                <th class="table-sticky-col text-start" style="min-width: 220px;">Estado Contable</th>
                                <!-- Meses generados dinámicamente -->
                                <th class="total-col" style="min-width: 110px;">Total General</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="14" class="text-center py-4 text-muted">
                                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                    Cargando datos...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 2. TABLA 2: IMPORTE TOTAL POR TIPO DE MOTIVO Y MOTIVO INTERNO (S/) -->
            <div class="table-section-card">
                <div class="table-section-header">
                    <div class="d-flex align-items-center gap-3">
                        <h6 class="table-section-title mb-0">
                            <i class="material-symbols-outlined text-success">account_tree</i>
                            2. Importe Total por Tipo de Motivo y Motivo Interno (S/)
                        </h6>
                        <span class="badge bg-success-transparent text-success fw-medium px-3 py-1 rounded-pill" id="badge-count-t2">0 motivos</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary btn-tree-expand" title="Expandir todos los motivos">
                                <i class="material-symbols-outlined fs-6 align-middle">unfold_more</i> Expandir
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-tree-collapse" title="Contraer todos los motivos">
                                <i class="material-symbols-outlined fs-6 align-middle">unfold_less</i> Contraer
                            </button>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle table-matrix" id="table-motivo-emision">
                        <thead class="table-dark">
                            <tr id="header-motivo-emision">
                                <th class="table-sticky-col text-start" style="min-width: 240px;">Tipo Motivo / Motivo Interno</th>
                                <th class="text-start" style="min-width: 140px;">Clasificación</th>
                                <!-- Meses generados dinámicamente -->
                                <th class="total-col" style="min-width: 120px;">Total General</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="15" class="text-center py-4 text-muted">
                                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                    Cargando datos...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. TABLA 3: IMPORTE TOTAL POR CANAL DE VENTA (S/) -->
            <div class="table-section-card">
                <div class="table-section-header">
                    <div class="d-flex align-items-center gap-3">
                        <h6 class="table-section-title mb-0">
                            <i class="material-symbols-outlined text-info">storefront</i>
                            3. Importe Total por Canal de Venta (S/)
                        </h6>
                        <span class="badge bg-info-transparent text-info fw-medium px-3 py-1 rounded-pill" id="badge-count-t3">0 canales</span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle table-matrix" id="table-canal-emision">
                        <thead class="table-dark">
                            <tr id="header-canal-emision">
                                <th class="table-sticky-col text-start" style="min-width: 220px;">Canal de Venta</th>
                                <!-- Meses generados dinámicamente -->
                                <th class="total-col" style="min-width: 120px;">Total General</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="14" class="text-center py-4 text-muted">
                                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                    Cargando datos...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 4. TABLA 4: IMPORTE TOTAL POR CLIENTE Y TIPO DE MOTIVO (S/) -->
            <div class="table-section-card">
                <div class="table-section-header">
                    <div class="d-flex align-items-center gap-3">
                        <h6 class="table-section-title mb-0">
                            <i class="material-symbols-outlined text-warning">groups</i>
                            4. Importe Total por Cliente y Motivo (S/)
                        </h6>
                        <span class="badge bg-warning-transparent text-warning fw-medium px-3 py-1 rounded-pill" id="badge-count-t4">0 clientes</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="btn-group btn-group-sm me-1">
                            <button type="button" class="btn btn-outline-secondary btn-tree-expand-t4" title="Expandir todos los clientes">
                                <i class="material-symbols-outlined fs-6 align-middle">unfold_more</i> Expandir
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-tree-collapse-t4" title="Contraer todos los clientes">
                                <i class="material-symbols-outlined fs-6 align-middle">unfold_less</i> Contraer
                            </button>
                        </div>
                        <div class="input-group input-group-sm" style="max-width: 260px;">
                            <span class="input-group-text bg-white"><i class="material-symbols-outlined fs-6">search</i></span>
                            <input type="text" class="form-control" id="search-cliente" placeholder="Buscar cliente o motivo...">
                        </div>
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 520px;">
                    <table class="table table-bordered align-middle table-matrix" id="table-cliente-motivo">
                        <thead class="table-dark">
                            <tr>
                                <th class="table-sticky-col text-start" style="min-width: 280px;">Cliente / Tipo Motivo</th>
                                <th class="text-start" style="min-width: 160px;">Clasificación</th>
                                <th class="num" style="min-width: 100px;">Cant. NC</th>
                                <th class="num total-col" style="min-width: 140px;">Total S/</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                    Cargando datos...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <input type="hidden" id="token" value="{{ csrf_token() }}">

    <!-- Botón Asistente Inteligente flotante idéntico a Margen por Marca -->
    <div class="floating-container">
        <a href="{{ url('/gestion-de-asistente-inteligente/' . $idopcion) }}" class="btn-floating-ai" title="Asistente Inteligente">
            <i class="bi bi-robot"></i>
            <span>Asistente Inteligente</span>
        </a>
    </div>
@endsection

@push('scripts')
    <script>
        window.baseUrl = "{{ url('/') }}";
    </script>
    <script src="{{ asset('assets/js/reporte/notacredito/resumengeneral.js?v=' . $version) }}"></script>
@endpush
