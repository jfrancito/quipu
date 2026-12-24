@extends('layouts.app')
@section('title', 'Detalle de Rendimiento Pilado')
@section('page-title', 'Detalle de Rendimiento Pilado')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Detalle de Rendimiento Pilado</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Detalle de Rendimiento Pilado
            </li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <style>
        /* Cajitas de filtros — altura uniforme y scroll horizontal */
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

        /* Empresa, Centro, Tipo Proceso y Mes: scroll VERTICAL — mostrando 2 ítems */
        #filter-mes,
        #filter-empresa,
        #filter-centro,
        #filter-tipoproceso {
            flex-direction: column !important;
            flex-wrap: nowrap !important;
            overflow-x: hidden !important;
            overflow-y: auto !important;
            max-height: 62px;
            align-items: flex-start;
            padding-right: 4px;
            padding-bottom: 0;
            scrollbar-width: thin;
            scrollbar-color: #c8d8f0 transparent;
        }

        #filter-mes .btn-filter,
        #filter-empresa .btn-filter,
        #filter-centro .btn-filter,
        #filter-tipoproceso .btn-filter {
            width: 100% !important;
            text-align: left;
            flex-shrink: 0;
            cursor: pointer;
        }

        #filter-mes::-webkit-scrollbar,
        #filter-empresa::-webkit-scrollbar,
        #filter-centro::-webkit-scrollbar,
        #filter-tipoproceso::-webkit-scrollbar {
            width: 4px;
            height: auto;
        }

        #filter-mes::-webkit-scrollbar-thumb,
        #filter-empresa::-webkit-scrollbar-thumb,
        #filter-centro::-webkit-scrollbar-thumb,
        #filter-tipoproceso::-webkit-scrollbar-thumb {
            background: #c8d8f0;
            border-radius: 4px;
        }

        /* Que todos los filter-box tengan el mismo alto mínimo */
        .filter-box {
            min-height: 90px;
        }

        /* Tabs estilo imagen — pills con borde, texto activo resaltado */
        #rendimiento-detalle-tabs {
            border-bottom: none;
        }

        #rendimiento-detalle-tabs .nav-link {
            color: #5b6b8a;
            background: #ffffff;
            border: 1.5px solid #d0d9e8;
            border-radius: 50px !important;
            padding: 7px 22px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.3px;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        #rendimiento-detalle-tabs .nav-link:hover {
            border-color: #7b6cf6;
            color: #7b6cf6;
            background: #f5f3ff;
        }

        #rendimiento-detalle-tabs .nav-link.active {
            background: #ffffff;
            color: #7b6cf6 !important;
            border-color: #7b6cf6;
            box-shadow: 0 2px 8px rgba(123, 108, 246, 0.15);
        }

        #rendimiento-detalle-tabs .nav-link.active i,
        #rendimiento-detalle-tabs .nav-link.active .material-symbols-outlined {
            color: #7b6cf6;
        }

        /* Tabla Tab 2 — Pivot */
        #tbl-maquila-calidad th {
            white-space: nowrap;
            min-width: 110px;
            background-color: #f0f3f8;
        }

        #tbl-maquila-calidad th:first-child {
            min-width: 180px;
            position: sticky;
            left: 0;
            z-index: 2;
            background-color: #f0f3f8;
        }

        #tbl-maquila-calidad td {
            white-space: nowrap;
            min-width: 110px;
        }

        #tbl-maquila-calidad td:first-child {
            min-width: 180px;
            position: sticky;
            left: 0;
            z-index: 1;
            background-color: #fff;
            font-weight: 600;
        }

        #tbl-maquila-calidad tbody tr:hover td:first-child {
            background-color: #e8f0fe;
        }

        #tbl-maquila-calidad tfoot td:first-child {
            position: sticky;
            left: 0;
            z-index: 1;
        }

        .td-pivot-empty {
            background-color: #fafbfc;
        }

        /* Cursor pointer en filas clicables */
        #tbl-rendimiento-detalle tbody tr:hover,
        #tbl-maquila-calidad tbody tr:hover {
            background-color: #e8f0fe;
            cursor: pointer;
        }

        /* Modal detalle */
        #modal-detalle-maquila .modal-dialog,
        #modal-detalle-calidad .modal-dialog {
            max-width: 95vw;
        }

        #modal-detalle-maquila .modal-body,
        #modal-detalle-calidad .modal-body {
            max-height: 70vh;
            overflow-y: auto;
        }
    </style>
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">

            {{-- Encabezado --}}
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">monitoring</i>
                    Detalle de Rendimiento Pilado
                </h4>
                <div>
                    <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                        <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al:
                        {{ $ultima_actualizacion }}
                    </span>
                </div>
            </div>

            {{-- Filtros fila 1 --}}
            <div class="row mb-4 align-items-stretch g-2">

                {{-- Filtro Año --}}
                <div class="col-md-2">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Año
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="anio"
                                title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted"
                                data-filter="anio" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-anio">
                            @foreach($anios as $a)
                                <button class="btn btn-outline-primary btn-sm btn-filter"
                                    data-value="{{ $a }}">{{ $a }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Mes --}}
                @php
                    $nombresMeses = [
                        1 => 'Ene',
                        2 => 'Feb',
                        3 => 'Mar',
                        4 => 'Abr',
                        5 => 'May',
                        6 => 'Jun',
                        7 => 'Jul',
                        8 => 'Ago',
                        9 => 'Sep',
                        10 => 'Oct',
                        11 => 'Nov',
                        12 => 'Dic'
                    ];
                @endphp
                <div class="col-md-2">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Mes
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="mes"
                                title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted"
                                data-filter="mes" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="d-flex flex-wrap gap-1 filter-buttons" id="filter-mes">
                            @foreach($meses as $m)
                                <button class="btn btn-outline-primary btn-sm btn-filter"
                                    data-value="{{ $m }}">{{ $nombresMeses[$m] ?? $m }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Empresa de Servicio --}}
                <div class="col-md-3">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Empresa de Servicio
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="empresa"
                                title="Seleccionar todas">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary"
                                data-filter="empresa" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-empresa">
                            @foreach($empresas as $e)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $e }}"
                                    title="{{ $e }}">{{ $e }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Centro --}}
                <div class="col-md-3">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Centro
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="centro"
                                title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary"
                                data-filter="centro" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-centro">
                            @foreach($centros as $c)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $c }}"
                                    title="{{ $c }}">{{ $c }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Tipo Proceso --}}
                <div class="col-md-2">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Tipo de Proceso
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="tipoproceso"
                                title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary"
                                data-filter="tipoproceso" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-tipoproceso">
                            @foreach($tiposproceso as $t)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $t }}"
                                    title="{{ $t }}">{{ $t }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

            </div>

            {{-- Navegación Pestañas --}}
            <ul class="nav nav-tabs border-0 mb-4 gap-2 mt-4" id="rendimiento-detalle-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill px-4 fw-bold shadow-sm active d-flex align-items-center"
                        id="nav-maquila-tab" data-bs-toggle="tab" data-bs-target="#nav-maquila" type="button" role="tab"
                        aria-controls="nav-maquila" aria-selected="true">
                        <i class="material-symbols-outlined align-middle me-1">dashboard</i> RENDIMIENTO POR MAQUILA
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill px-4 fw-bold shadow-sm d-flex align-items-center"
                        id="nav-maquila-calidad-tab" data-bs-toggle="tab" data-bs-target="#nav-maquila-calidad"
                        type="button" role="tab" aria-controls="nav-maquila-calidad" aria-selected="false" tabindex="-1">
                        <i class="material-symbols-outlined align-middle me-1">payments</i> RENDIMIENTO POR MAQUILA CALIDAD
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="rendimiento-detalle-tabs-content">

                {{-- =========================================================== --}}
                {{-- TAB 1: RENDIMIENTO POR MAQUILA --}}
                {{-- =========================================================== --}}
                <div class="tab-pane fade show active" id="nav-maquila" role="tabpanel" aria-labelledby="nav-maquila-tab">
                    <div class="d-flex justify-content-between align-items-center mb-2 mt-2">
                        <h6 class="text-dark fw-bold mb-0">
                            <i class="material-symbols-outlined align-middle me-1 text-primary"
                                style="font-size:18px;">table_chart</i>
                            Detalle de Rendimiento por Maquila
                            <small class="text-muted fw-normal ms-2" style="font-size:11px;">
                                <i class="ri-mouse-line"></i> Doble clic en una fila para descargar el detallado
                            </small>
                        </h6>
                        <button class="btn btn-sm btn-success px-3 d-flex align-items-center gap-1" id="btn-export-maquila">
                            <i class="ri-file-excel-2-line"></i> DESCARGAR EXCEL
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle shadow-sm mb-0 table-sm"
                            id="tbl-rendimiento-detalle" style="font-size: 13px; cursor: pointer;">
                            <thead class="bg-light">
                                <tr>
                                    <th class="fw-semibold text-secondary">Nro Producción</th>
                                    <th class="fw-semibold text-secondary">Nro Prod. Externo</th>
                                    <th class="fw-semibold text-secondary text-center">Día</th>
                                    <th class="fw-semibold text-secondary text-end">T P Seco 01</th>
                                    <th class="fw-semibold text-secondary text-end">T Incorp kg</th>
                                    <th class="fw-semibold text-secondary text-end">T Res KG</th>
                                    <th class="fw-semibold text-secondary text-end">Rendimiento RPP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">Cargando datos...</td>
                                </tr>
                            </tbody>
                            <tfoot class="table-light fw-bold" style="background-color: #dbe4f0 !important;">
                                <tr>
                                    <td colspan="3" class="text-end">TOTAL:</td>
                                    <td class="text-end" id="tot-pseco">0.00</td>
                                    <td class="text-end" id="tot-incorp">0.00</td>
                                    <td class="text-end" id="tot-res">0.00</td>
                                    <td class="text-end" id="tot-rpp">0.00%</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                {{-- =========================================================== --}}
                {{-- TAB 2: RENDIMIENTO POR MAQUILA CALIDAD (PIVOT) --}}
                {{-- =========================================================== --}}
                <div class="tab-pane fade" id="nav-maquila-calidad" role="tabpanel"
                    aria-labelledby="nav-maquila-calidad-tab">
                    <div class="d-flex justify-content-between align-items-center mb-2 mt-2">
                        <h6 class="text-dark fw-bold mb-0">
                            <i class="material-symbols-outlined align-middle me-1 text-primary"
                                style="font-size:18px;">table_chart</i>
                            T Res KG por Nro Producción y Calidad
                            <small class="text-muted fw-normal ms-2" style="font-size:11px;">
                                <i class="ri-mouse-line"></i> Doble clic en una fila para descargar el detallado
                            </small>
                        </h6>
                        <button class="btn btn-sm btn-success px-3 d-flex align-items-center gap-1"
                            id="btn-export-maquilacalidad">
                            <i class="ri-file-excel-2-line"></i> DESCARGAR EXCEL
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle shadow-sm mb-0 table-sm text-nowrap"
                            id="tbl-maquila-calidad" style="font-size: 13px; cursor: pointer;">
                            <thead class="bg-light" id="thead-maquila-calidad">
                                <tr>
                                    <th class="fw-semibold text-secondary">Nro Producción</th>
                                    <th class="fw-semibold text-secondary text-end">Total general</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="2" class="text-center text-muted">Cargando datos...</td>
                                </tr>
                            </tbody>
                            <tfoot class="table-light fw-bold" id="tfoot-maquila-calidad"
                                style="background-color: #dbe4f0 !important;">
                            </tfoot>
                        </table>
                    </div>
                </div>

            </div>

        </div>
    </div>

    {{-- =========================================================== --}}
    {{-- MODAL DETALLE MAQUILA (Tab 1 — doble clic por nro producción) --}}
    {{-- =========================================================== --}}
    <div class="modal fade" id="modal-detalle-maquila" tabindex="-1" aria-labelledby="modal-detalle-maquila-label"
        aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modal-detalle-maquila-label">
                        <i class="material-symbols-outlined align-middle me-1">receipt_long</i>
                        Detalle de Producción — <span id="modal-nro-produccion"></span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3">
                    <div id="modal-detalle-maquila-content">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success btn-sm d-flex align-items-center gap-1"
                        id="btn-export-modal-maquila">
                        <i class="ri-file-excel-2-line"></i> DESCARGAR EXCEL
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    {{-- =========================================================== --}}
    {{-- MODAL DETALLE CALIDAD (Tab 2 — doble clic por fila de mes) --}}
    {{-- =========================================================== --}}
    <div class="modal fade" id="modal-detalle-calidad" tabindex="-1" aria-labelledby="modal-detalle-calidad-label"
        aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modal-detalle-calidad-label">
                        <i class="material-symbols-outlined align-middle me-1">receipt_long</i>
                        Detallado Maquila Calidad — <span id="modal-nombre-mes"></span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3">
                    <div id="modal-detalle-calidad-content">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success btn-sm d-flex align-items-center gap-1"
                        id="btn-export-modal-calidad">
                        <i class="ri-file-excel-2-line"></i> DESCARGAR EXCEL
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        // ============================================================
        // ESTADO DE FILTROS
        // ============================================================
        const filtros = {
            anio: [],
            mes: [],
            empresa: [],
            centro: [],
            tipoproceso: []
        };

        const multiselect = {
            anio: false,
            mes: false,
            empresa: true,
            centro: true,
            tipoproceso: true
        };

        // ============================================================
        // FILTROS — BOTONES TIPO CHIP
        // ============================================================
        $(document).on('click', '.btn-filter', function () {
            const $btn = $(this);
            const filterId = $btn.closest('.filter-buttons').attr('id').replace('filter-', '');
            const valor = $btn.data('value').toString();

            // Evitar deseleccionar la última opción activa del filtro
            const $container = $(`#filter-${filterId}`);
            const actives = $container.find('.btn-filter.active').length;
            if ($btn.hasClass('active') && actives === 1) {
                return; // Impedir que quede vacío
            }

            if (!multiselect[filterId]) {
                // Modo Selección Única
                $container.find('.btn-filter').removeClass('active');
                $btn.addClass('active');
                filtros[filterId] = [valor];
            } else {
                // Modo Selección Múltiple
                $btn.toggleClass('active');
                if ($btn.hasClass('active')) {
                    if (!filtros[filterId].includes(valor)) filtros[filterId].push(valor);
                } else {
                    filtros[filterId] = filtros[filterId].filter(v => v !== valor);
                }
            }

            const centroCambiado = (filterId === 'centro');
            const anioCambiado = (filterId === 'anio');
            actualizarFiltrosCascada(centroCambiado, anioCambiado);
        });

        // Alternar selección múltiple
        $(document).on('click', '.toggle-multiselect', function (e) {
            e.stopPropagation();
            const $toggleBtn = $(this);
            const filterId = $toggleBtn.data('filter');

            multiselect[filterId] = !multiselect[filterId];

            if (multiselect[filterId]) {
                $toggleBtn.removeClass('text-muted').addClass('text-primary');
            } else {
                $toggleBtn.removeClass('text-primary').addClass('text-muted');

                // Si pasa a selección única y hay varios seleccionados, dejar solo el primero visible
                const $container = $(`#filter-${filterId}`);
                const $activos = $container.find('.btn-filter.active:not(.d-none)');

                if ($activos.length > 1) {
                    $container.find('.btn-filter').removeClass('active');
                    const $primerElemento = $activos.first();
                    $primerElemento.addClass('active');
                    filtros[filterId] = [$primerElemento.data('value').toString()];

                    const centroCambiado = (filterId === 'centro');
                    const anioCambiado = (filterId === 'anio');
                    actualizarFiltrosCascada(centroCambiado, anioCambiado);
                }
            }
        });

        // Limpiar filtro individual (Select All)
        $(document).on('click', '.clear-filter', function (e) {
            e.stopPropagation();
            const filterId = $(this).data('filter');

            // Activar multiselect automáticamente si no lo está
            multiselect[filterId] = true;
            $(`.toggle-multiselect[data-filter="${filterId}"]`).removeClass('text-muted').addClass('text-primary');

            // Seleccionar todos los visibles
            const nuevosValores = [];
            $(`#filter-${filterId} .btn-filter:not(.d-none)`).each(function () {
                $(this).addClass('active');
                nuevosValores.push($(this).data('value').toString());
            });

            filtros[filterId] = nuevosValores;

            const centroCambiado = (filterId === 'centro');
            const anioCambiado = (filterId === 'anio');
            actualizarFiltrosCascada(centroCambiado, anioCambiado);
        });

        // Restablecer Todos los Filtros
        $('#btn-reset-filters').on('click', function () {
            multiselect.anio = false;
            multiselect.mes = false;
            multiselect.empresa = true;
            multiselect.centro = true;
            multiselect.tipoproceso = true;

            $('.toggle-multiselect[data-filter="anio"]').removeClass('text-primary').addClass('text-muted');
            $('.toggle-multiselect[data-filter="mes"]').removeClass('text-primary').addClass('text-muted');
            $('.toggle-multiselect[data-filter="empresa"]').removeClass('text-muted').addClass('text-primary');
            $('.toggle-multiselect[data-filter="centro"]').removeClass('text-muted').addClass('text-primary');
            $('.toggle-multiselect[data-filter="tipoproceso"]').removeClass('text-muted').addClass('text-primary');

            filtros.anio = [];
            filtros.mes = [];
            filtros.empresa = [];
            filtros.centro = [];
            filtros.tipoproceso = [];

            $('.btn-filter').removeClass('active d-none');

            $('#filter-empresa .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.empresa.push($(this).data('value').toString());
            });

            filtros.centro = [];
            $('#filter-centro .btn-filter').removeClass('active');
            const $btnCentroReset = $('#filter-centro .btn-filter[data-value="CHICLAYO"]');
            if ($btnCentroReset.length) {
                $btnCentroReset.addClass('active');
                filtros.centro.push('CHICLAYO');
            } else {
                filtros.centro.push('CHICLAYO');
            }

            filtros.tipoproceso = [];
            $('#filter-tipoproceso .btn-filter').removeClass('active');
            const $btnAnejamientoReset = $('#filter-tipoproceso .btn-filter[data-value="AÑEJAMIENTO"]');
            if ($btnAnejamientoReset.length) {
                $btnAnejamientoReset.addClass('active');
                filtros.tipoproceso.push('AÑEJAMIENTO');
            } else {
                filtros.tipoproceso.push('AÑEJAMIENTO');
            }

            const $primerAnio = $('#filter-anio .btn-filter').first();
            if ($primerAnio.length) {
                $primerAnio.addClass('active');
                filtros.anio.push($primerAnio.data('value').toString());
            }

            filtros.mes = [];
            $('#filter-mes .btn-filter').removeClass('active');

            actualizarFiltrosCascada(false, true);
        });

        // ============================================================
        // ACTUALIZACIÓN DE FILTROS EN CASCADA (DEPENDIENTES)
        // ============================================================
        let cargandoCascada = false;

        function actualizarFiltrosCascada(centroCambiado = false, anioCambiado = false) {
            if (cargandoCascada) return;
            cargandoCascada = true;

            const isAllEmpresas = filtros.empresa.length === $('#filter-empresa .btn-filter').length;
            const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;
            const isAllTipoprocesos = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;

            $.ajax({
                url: '{{ url("/ajax-filtros-dependientes-rendimientopiladodetalle") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    anio: filtros.anio.join(','),
                    mes: filtros.mes.join(','),
                    empresa: isAllEmpresas ? '' : filtros.empresa.join(','),
                    centro: isAllCentros ? '' : filtros.centro.join(','),
                    tipoproceso: isAllTipoprocesos ? '' : filtros.tipoproceso.join(',')
                },
                success: function (resp) {
                    cargandoCascada = false;
                    if (resp.success) {
                        actualizarContenedorFiltro('anio', resp.anios, false);
                        actualizarContenedorFiltro('mes', resp.meses, false, anioCambiado);
                        actualizarContenedorFiltro('empresa', resp.empresas, centroCambiado);
                        actualizarContenedorFiltro('centro', resp.centros, false);
                        actualizarContenedorFiltro('tipoproceso', resp.tiposproceso, centroCambiado);
                    }
                    cargarDatos();
                },
                error: function () {
                    cargandoCascada = false;
                    cargarDatos();
                }
            });
        }

        function actualizarContenedorFiltro(filterId, arrayValores, seleccionarTodos = false, forzarUltimo = false) {
            const $container = $(`#filter-${filterId}`);
            if (!$container.length) return;

            const stringValores = (arrayValores ?? []).map(v => v.toString());

            if (seleccionarTodos) {
                filtros[filterId] = [];
            }

            // Para el mes, forzar la selección del último si cambia el año o no queda ningún mes válido seleccionado
            if (filterId === 'mes' && stringValores.length > 0) {
                const algunValido = filtros.mes.some(m => stringValores.includes(m));
                if (forzarUltimo || !algunValido) {
                    const ultimoMes = stringValores[stringValores.length - 1];
                    filtros.mes = [ultimoMes];
                }
            }

            $container.find('.btn-filter').each(function () {
                const $btn = $(this);
                const val = $btn.data('value').toString();

                if (stringValores.includes(val)) {
                    $btn.removeClass('d-none');
                    if (seleccionarTodos) {
                        $btn.addClass('active');
                        if (!filtros[filterId].includes(val)) {
                            filtros[filterId].push(val);
                        }
                    } else if (filterId === 'mes') {
                        if (filtros.mes.includes(val)) {
                            $btn.addClass('active');
                        } else {
                            $btn.removeClass('active');
                        }
                    }
                } else {
                    $btn.addClass('d-none');
                    $btn.removeClass('active');
                    filtros[filterId] = filtros[filterId].filter(v => v !== val);
                }
            });
        }

        // ============================================================
        // CARGAR DATOS (ambos tabs)
        // ============================================================
        function cargarDatos() {
            const isAllEmpresas = filtros.empresa.length === $('#filter-empresa .btn-filter').length;
            const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;
            const isAllTipoprocesos = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;

            const requestData = {
                _token: '{{ csrf_token() }}',
                anio: filtros.anio.join(','),
                mes: filtros.mes.join(','),
                empresa: isAllEmpresas ? '' : filtros.empresa.join(','),
                centro: isAllCentros ? '' : filtros.centro.join(','),
                tipoproceso: isAllTipoprocesos ? '' : filtros.tipoproceso.join(',')
            };

            cargarTabMaquila(requestData);
            cargarTabMaquilaCalidad(requestData);
        }

        // ============================================================
        // TAB 1: RENDIMIENTO POR MAQUILA
        // ============================================================
        let dataMaquilaActual = [];

        function cargarTabMaquila(requestData) {
            $('#tbl-rendimiento-detalle tbody').html('<tr><td colspan="7" class="text-center text-muted"><div class="spinner-border spinner-border-sm text-primary" role="status"></div> Cargando datos...</td></tr>');

            $.ajax({
                url: '{{ url("/ajax-listado-rendimientopiladodetalle") }}',
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                data: requestData,
                success: function (resp) {
                    if (resp.success) {
                        dataMaquilaActual = resp.data || [];
                        renderTablaDetalle(dataMaquilaActual);
                    } else {
                        $('#tbl-rendimiento-detalle tbody').html('<tr><td colspan="7" class="text-center text-danger">Error al cargar datos: ' + (resp.message || '') + '</td></tr>');
                    }
                },
                error: function (xhr) {
                    let msg = 'Error de conexión';
                    if (xhr.responseJSON && xhr.responseJSON.message) { msg = xhr.responseJSON.message; }
                    $('#tbl-rendimiento-detalle tbody').html('<tr><td colspan="7" class="text-center text-danger">' + msg + '</td></tr>');
                }
            });
        }

        function renderTablaDetalle(data) {
            const $tbody = $('#tbl-rendimiento-detalle tbody');
            $tbody.empty();

            if (!data || data.length === 0) {
                $tbody.html('<tr><td colspan="7" class="text-center text-muted">No se encontraron registros</td></tr>');
                $('#tot-pseco, #tot-incorp, #tot-res, #tot-rpp').text('0.00');
                return;
            }

            let html = '';
            let totPseco = 0, totIncorp = 0, totRes = 0;

            data.forEach(item => {
                totPseco += parseFloat(item.t_p_seco_01 || 0);
                totIncorp += parseFloat(item.t_incorp_kg || 0);
                totRes += parseFloat(item.t_res_kg || 0);

                html += `
                                <tr class="row-maquila" data-nro="${item.numero_produccion}">
                                    <td>${item.numero_produccion}</td>
                                    <td>${item.numero_produccion_externo}</td>
                                    <td class="text-center">${item.dia}</td>
                                    <td class="text-end">${formatearNumero(item.t_p_seco_01)}</td>
                                    <td class="text-end">${formatearNumero(item.t_incorp_kg)}</td>
                                    <td class="text-end">${formatearNumero(item.t_res_kg)}</td>
                                    <td class="text-end fw-bold ${item.rendimiento_rpp > 0 ? 'text-primary' : ''}">${formatearNumero(item.rendimiento_rpp)}%</td>
                                </tr>
                            `;
            });

            $tbody.html(html);

            const div = totPseco - totIncorp;
            const divi = totRes - totIncorp;
            let totRpp = div !== 0 ? (divi / div) * 100 : 0;

            $('#tot-pseco').text(formatearNumero(totPseco));
            $('#tot-incorp').text(formatearNumero(totIncorp));
            $('#tot-res').text(formatearNumero(totRes));
            $('#tot-rpp').text(formatearNumero(totRpp) + '%');
        }

        // Exportar Tab 1 → Excel (CSV)
        $('#btn-export-maquila').on('click', function () {
            const heads = ['Nro Producción', 'Nro Prod. Externo', 'Día', 'T P Seco 01', 'T Incorp kg', 'T Res KG', 'Rendimiento RPP'];
            const rows = [];

            $('#tbl-rendimiento-detalle tbody tr').each(function () {
                const cols = [];
                $(this).find('td').each(function () {
                    let val = $(this).text().trim().replace(/,/g, '').replace(/%/g, '');
                    cols.push('"' + val + '"');
                });
                rows.push(cols.join(';'));
            });

            // Agregar fila de totales
            const totals = [];
            ['', '', 'TOTAL', '#tot-pseco', '#tot-incorp', '#tot-res', '#tot-rpp'].forEach((id, i) => {
                if (id.startsWith('#')) {
                    totals.push('"' + $(id).text().trim().replace(/,/g, '').replace(/%/g, '') + '"');
                } else {
                    totals.push('"' + id + '"');
                }
            });
            rows.push(totals.join(';'));

            descargarCSV(heads.join(';') + '\n' + rows.join('\n'), 'rendimiento_por_maquila_' + new Date().toISOString().slice(0, 10));
        });

        // Doble clic en fila Tab 1 → Modal Detalle
        $(document).on('dblclick', '#tbl-rendimiento-detalle tbody tr.row-maquila', function () {
            const nroProduccion = $(this).data('nro');
            if (!nroProduccion) return;

            $('#modal-nro-produccion').text(nroProduccion);
            $('#modal-detalle-maquila-content').html('<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 text-muted">Cargando detalle...</p></div>');
            const modal = new bootstrap.Modal(document.getElementById('modal-detalle-maquila'));
            modal.show();

            $.ajax({
                url: '{{ url("/ajax-detalle-maquila") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    numero_produccion: nroProduccion
                },
                success: function (resp) {
                    if (resp.success && resp.data && resp.data.length > 0) {
                        renderModalDetalle('modal-detalle-maquila-content', resp.data);
                    } else {
                        $('#modal-detalle-maquila-content').html('<div class="alert alert-warning">No se encontraron registros de detalle para esta producción.</div>');
                    }
                },
                error: function (xhr) {
                    let msg = xhr.responseJSON ? xhr.responseJSON.message : 'Error de conexión';
                    $('#modal-detalle-maquila-content').html('<div class="alert alert-danger">' + msg + '</div>');
                }
            });
        });

        // Exportar modal Tab 1
        $('#btn-export-modal-maquila').on('click', function () {
            exportarTablaModal('modal-detalle-maquila-content', 'detalle_maquila_' + $('#modal-nro-produccion').text().trim());
        });

        // ============================================================
        // TAB 2: PIVOT — T Res KG por Nro Producción × Calidad
        // ============================================================
        let dataMaquilaCalidadActual = null;

        function cargarTabMaquilaCalidad(requestData) {
            $('#tbl-maquila-calidad tbody').html('<tr><td colspan="10" class="text-center text-muted"><div class="spinner-border spinner-border-sm text-primary" role="status"></div> Cargando datos...</td></tr>');

            $.ajax({
                url: '{{ url("/ajax-pivot-maquilacalidad") }}',
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                data: requestData,
                success: function (resp) {
                    if (resp.success) {
                        dataMaquilaCalidadActual = resp;
                        renderPivotMaquilaCalidad(resp);
                    } else {
                        $('#tbl-maquila-calidad tbody').html('<tr><td colspan="10" class="text-center text-danger">Error: ' + (resp.message || '') + '</td></tr>');
                    }
                },
                error: function (xhr) {
                    let msg = xhr.responseJSON ? xhr.responseJSON.message : 'Error de conexión';
                    $('#tbl-maquila-calidad tbody').html('<tr><td colspan="10" class="text-center text-danger">' + msg + '</td></tr>');
                }
            });
        }

        function renderPivotMaquilaCalidad(resp) {
            const columnas = resp.columnas || [];
            const data = resp.data || [];
            const totalesColumnas = resp.totales_columnas || {};
            const totalGeneral = resp.total_general || 0;

            const colspan = columnas.length + 2;

            // --- Cabecera: inyectamos el <tr> completo dentro del <thead> ---
            let theadHtml = '<tr>';
            theadHtml += '<th class="fw-semibold text-secondary">Nro Producción</th>';
            columnas.forEach(col => {
                theadHtml += `<th class="fw-semibold text-secondary text-end">${col}</th>`;
            });
            theadHtml += '<th class="fw-semibold text-secondary text-end">Total general</th>';
            theadHtml += '</tr>';
            $('#thead-maquila-calidad').html(theadHtml);

            if (data.length === 0) {
                $('#tbl-maquila-calidad tbody').html(`<tr><td colspan="${colspan}" class="text-center text-muted">No se encontraron registros</td></tr>`);
                $('#tfoot-maquila-calidad').html('');
                return;
            }

            // --- Cuerpo ---
            let tbody = '';
            data.forEach(row => {
                tbody += `<tr class="row-pivot-calidad" data-nro="${row.numero_produccion}">`;
                tbody += `<td class="fw-semibold">${row.numero_produccion}</td>`;
                columnas.forEach(col => {
                    const val = row.calidades[col];
                    if (val === null || val === undefined) {
                        tbody += `<td class="td-pivot-empty"></td>`;
                    } else {
                        tbody += `<td class="text-end">${formatearNumero(val)}</td>`;
                    }
                });
                const tot = row.total_general;
                tbody += `<td class="text-end fw-bold text-primary">${tot !== null ? formatearNumero(tot) : ''}</td>`;
                tbody += '</tr>';
            });
            $('#tbl-maquila-calidad tbody').html(tbody);

            // --- Pie de tabla (totales por columna) ---
            let tfootHtml = '<tr class="fw-bold "><td class="text-end">Total General</td>';
            columnas.forEach(col => {
                const val = totalesColumnas[col] || 0;
                tfootHtml += `<td class="text-end">${val > 0 ? formatearNumero(val) : ''}</td>`;
            });
            tfootHtml += `<td class="text-end text-primary">${formatearNumero(totalGeneral)}</td>`;
            tfootHtml += '</tr>';
            $('#tfoot-maquila-calidad').html(tfootHtml);
        }

        // Exportar Tab 2 → Excel (CSV)
        $('#btn-export-maquilacalidad').on('click', function () {
            const heads = [];
            $('#thead-maquila-calidad th').each(function () { heads.push('"' + $(this).text().trim() + '"'); });

            const rows = [];
            $('#tbl-maquila-calidad tbody tr').each(function () {
                const cols = [];
                $(this).find('td').each(function () {
                    let val = $(this).text().trim().replace(/,/g, '');
                    cols.push('"' + val + '"');
                });
                rows.push(cols.join(';'));
            });

            // Totales
            const totCols = [];
            $('#tfoot-maquila-calidad td').each(function () {
                let val = $(this).text().trim().replace(/,/g, '');
                totCols.push('"' + val + '"');
            });
            if (totCols.length) rows.push(totCols.join(';'));

            descargarCSV(heads.join(';') + '\n' + rows.join('\n'), 'pivot_maquila_calidad_' + new Date().toISOString().slice(0, 10));
        });

        // Doble clic en fila Tab 2 → descarga CSV detallado del numero_produccion
        $(document).on('dblclick', '#tbl-maquila-calidad tbody tr.row-pivot-calidad', function () {
            const nroProduccion = $(this).data('nro');
            if (!nroProduccion) return;

            $('#modal-nombre-mes').text(nroProduccion);
            $('#modal-detalle-calidad-content').html('<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 text-muted">Cargando detalle...</p></div>');
            const modal = new bootstrap.Modal(document.getElementById('modal-detalle-calidad'));
            modal.show();

            $.ajax({
                url: '{{ url("/ajax-detalle-maquila") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    numero_produccion: nroProduccion
                },
                success: function (resp) {
                    if (resp.success && resp.data && resp.data.length > 0) {
                        renderModalDetalle('modal-detalle-calidad-content', resp.data);
                    } else {
                        $('#modal-detalle-calidad-content').html('<div class="alert alert-warning">No se encontraron registros de detalle para esta producción.</div>');
                    }
                },
                error: function (xhr) {
                    let msg = xhr.responseJSON ? xhr.responseJSON.message : 'Error de conexión';
                    $('#modal-detalle-calidad-content').html('<div class="alert alert-danger">' + msg + '</div>');
                }
            });
        });

        // Exportar modal Tab 2
        $('#btn-export-modal-calidad').on('click', function () {
            exportarTablaModal('modal-detalle-calidad-content', 'detalle_maquila_' + $('#modal-nombre-mes').text().trim());
        });

        // ============================================================
        // HELPERS — MODAL DETALLE GENÉRICO
        // ============================================================
        function renderModalDetalle(containerId, data) {
            if (!data || data.length === 0) {
                $(`#${containerId}`).html('<div class="alert alert-warning">Sin registros</div>');
                return;
            }

            const keys = Object.keys(data[0]);
            let html = '<div class="table-responsive"><table class="table table-bordered table-sm table-hover align-middle" style="font-size:12px;">';
            html += '<thead class="table-dark"><tr>';
            keys.forEach(k => {
                html += `<th>${k.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase())}</th>`;
            });
            html += '</tr></thead><tbody>';

            data.forEach(row => {
                html += '<tr>';
                keys.forEach(k => {
                    let val = row[k];
                    if (val === null || val === undefined) val = '';
                    html += `<td>${val}</td>`;
                });
                html += '</tr>';
            });

            html += '</tbody></table></div>';
            $(`#${containerId}`).html(html);
        }

        function exportarTablaModal(containerId, filename) {
            const $tabla = $(`#${containerId} table`);
            if (!$tabla.length) return;

            const heads = [];
            $tabla.find('thead th').each(function () { heads.push('"' + $(this).text().trim() + '"'); });

            const rows = [];
            $tabla.find('tbody tr').each(function () {
                const cols = [];
                $(this).find('td').each(function () {
                    let val = $(this).text().trim();
                    if (val.includes(';') || val.includes('"') || val.includes('\n')) {
                        val = '"' + val.replace(/"/g, '""') + '"';
                    } else {
                        val = '"' + val + '"';
                    }
                    cols.push(val);
                });
                rows.push(cols.join(';'));
            });

            descargarCSV(heads.join(';') + '\n' + rows.join('\n'), filename + '_' + new Date().toISOString().slice(0, 10));
        }

        function descargarCSV(contenido, nombreArchivo) {
            const bom = '\uFEFF';
            const blob = new Blob([bom + contenido], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = nombreArchivo + '.csv';
            a.click();
            URL.revokeObjectURL(url);
        }

        function formatearNumero(num) {
            return parseFloat(num || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        // ============================================================
        // INICIO — Preselecciones por defecto
        // ============================================================
        $(function () {
            // Empresa: todas
            $('#filter-empresa .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.empresa.push($(this).data('value').toString());
            });

            // Centro: sólo CHICLAYO por defecto
            filtros.centro = [];
            $('#filter-centro .btn-filter').removeClass('active');
            const $btnCentro = $('#filter-centro .btn-filter[data-value="CHICLAYO"]');
            if ($btnCentro.length) {
                $btnCentro.addClass('active');
                filtros.centro.push('CHICLAYO');
            } else {
                filtros.centro.push('CHICLAYO');
            }

            // Tipo de Proceso: sólo AÑEJAMIENTO por defecto
            filtros.tipoproceso = [];
            $('#filter-tipoproceso .btn-filter').removeClass('active');
            const $btnAnejamiento = $('#filter-tipoproceso .btn-filter[data-value="AÑEJAMIENTO"]');
            if ($btnAnejamiento.length) {
                $btnAnejamiento.addClass('active');
                filtros.tipoproceso.push('AÑEJAMIENTO');
            } else {
                filtros.tipoproceso.push('AÑEJAMIENTO');
            }

            // Año: el más reciente
            const $primerAnio = $('#filter-anio .btn-filter').first();
            if ($primerAnio.length) {
                $primerAnio.addClass('active');
                filtros.anio.push($primerAnio.data('value').toString());
            }

            // Mes: se autoseleccionará el último mes del año tras la cascada
            filtros.mes = [];
            $('#filter-mes .btn-filter').removeClass('active');

            actualizarFiltrosCascada(false, true);
        });
    </script>
@endpush