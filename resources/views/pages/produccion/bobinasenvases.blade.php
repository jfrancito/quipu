@extends('layouts.app')
@section('title', 'Bobinas y Envases')
@section('page-title', 'Bobinas y Envases')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Bobinas y Envases</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Bobinas y Envases
            </li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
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

        #filter-mes {
            flex-direction: column !important;
            flex-wrap: nowrap !important;
            overflow-x: hidden !important;
            overflow-y: auto !important;
            max-height: 120px;
            align-items: flex-start;
            padding-right: 4px;
            padding-bottom: 0;
            scrollbar-width: thin;
            scrollbar-color: #c8d8f0 transparent;
        }

        #filter-mes .btn-filter {
            width: 100% !important;
            text-align: left;
            flex-shrink: 0;
            cursor: pointer;
        }

        #filter-mes::-webkit-scrollbar {
            width: 4px;
            height: auto;
        }

        #filter-mes::-webkit-scrollbar-thumb {
            background: #c8d8f0;
            border-radius: 4px;
        }

        .filter-box {
            min-height: 90px;
        }

        .table-responsive {
            max-height: 700px;
            overflow-y: auto;
            scrollbar-width: thin;
        }
        
        th {
            position: sticky;
            top: 0;
            background-color: #f0f3f8 !important;
            z-index: 10;
            text-align: center;
            vertical-align: middle;
            border: 1px solid #cbd5e1 !important;
            font-size: 11px;
            padding: 6px 8px !important;
        }

        td {
            font-size: 11px;
            padding: 4px 8px !important;
            white-space: nowrap;
        }

        .col-nro-prod {
            width: 130px !important;
            min-width: 130px !important;
            max-width: 130px !important;
        }

        .col-nom-producto {
            width: 250px !important;
            min-width: 250px !important;
            max-width: 250px !important;
            white-space: normal;
            word-break: break-word;
            text-align: left !important;
        }

        .col-envase, .col-bobina {
            width: 220px !important;
            min-width: 220px !important;
            max-width: 220px !important;
            white-space: normal;
            word-break: break-word;
            text-align: left !important;
        }

        .grand-total-row {
            font-weight: 800 !important;
            background-color: #e2e8f0 !important;
            border-top: 2px solid #94a3b8 !important;
            border-bottom: 2px solid #94a3b8 !important;
            position: sticky;
            bottom: 0;
            z-index: 5;
        }
    </style>
@endpush

@section('content')
    <!-- FILTROS INTERACTIVOS TIPO SLICER Y TABLA -->
    <div class="card bg-white border-0 rounded-10 mb-4 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">filter_alt</i>
                    Bobinas y Envases
                </h4>
                <div class="d-flex gap-2 align-items-center">
                    <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill h-100 d-flex align-items-center">
                        <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                    </span>
                </div>
            </div>

            <div class="row align-items-stretch g-2 mb-4">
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
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $a }}">{{ $a }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Mes -->
                @php
                    $nombresMeses = [
                        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
                    ];
                @endphp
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
                        <div class="d-flex flex-wrap gap-1 filter-buttons" id="filter-mes">
                            @foreach(range(1, 12) as $m)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $m }}">{{ $nombresMeses[$m] ?? $m }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABLA DE RESULTADOS -->
            <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                <h5 class="fw-bold text-dark mb-0">Listado de Bobinas y Envases (Resultado Embolsado)</h5>
                <button id="btn-export-excel" class="btn btn-success text-white py-2 px-3 fs-14 fw-medium rounded hover-bg d-flex align-items-center gap-2">
                    <i class="material-symbols-outlined fs-18">download</i>
                    EXPORTAR
                </button>
            </div>
            <div class="table-responsive border rounded-3 mb-4">
                <table class="table table-bordered table-striped align-middle mb-0 text-center" id="table-bobinas-envases">
                    <thead>
                        <tr>
                            <th scope="col" class="col-nro-prod">NRO_PRODUCCION</th>
                            <th scope="col" class="col-nom-producto">NOM_PRODUCTO</th>
                            <th scope="col" class="col-envase">ENVASE</th>
                            <th scope="col" class="col-bobina">BOBINA</th>
                            <th scope="col">T Res. Ppt</th>
                            <th scope="col">T Res. KG</th>
                            <th scope="col">T Res. Costo S/.</th>
                            <th scope="col">T Res. Serv S/.</th>
                            <th scope="col">T Res. Envase</th>
                            <th scope="col">T Costo Envase S/</th>
                            <th scope="col">Rend. Envase</th>
                            <th scope="col">T Res. Bobina Kg</th>
                            <th scope="col">Rend. Bobina Kg</th>
                            <th scope="col">C BxB</th>
                            <th scope="col">C ExB</th>
                            <th scope="col">C Serv. Bolsa</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-bobinas-envases">
                        <!-- Carga vía AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            "use strict";

            // Estructura de filtros activos
            let filtros = {
                anio: [],
                mes: []
            };

            // Estructura de multiselect (por defecto Año y Mes son selección única)
            let multiselect = {
                anio: false,
                mes: false
            };

            let cargandoCascada = false;

            // Inicializar filtros
            init();

            function init() {
                // 1. Configurar botones visuales de multiselección
                Object.keys(multiselect).forEach(key => {
                    const $btn = $(`.toggle-multiselect[data-filter="${key}"]`);
                    if (multiselect[key]) {
                        $btn.removeClass('text-muted').addClass('text-primary');
                    } else {
                        $btn.removeClass('text-primary').addClass('text-muted');
                    }
                });

                // 2. Pre-selecciones requeridas:
                // - Año: Último año disponible (primer elemento de la lista)
                const $firstAnioBtn = $('#filter-anio .btn-filter').first();
                if ($firstAnioBtn.length) {
                    $firstAnioBtn.addClass('active');
                    filtros.anio = [$firstAnioBtn.data('value').toString()];
                }

                // - Mes: Último mes disponible del año inicial
                const initialMeses = @json($meses ?? []);
                if (initialMeses.length > 0) {
                    const lastMes = initialMeses[initialMeses.length - 1].toString();
                    $(`#filter-mes .btn-filter[data-value="${lastMes}"]`).addClass('active');
                    filtros.mes = [lastMes];
                } else {
                    const $lastMesBtn = $('#filter-mes .btn-filter').last();
                    if ($lastMesBtn.length) {
                        $lastMesBtn.addClass('active');
                        filtros.mes = [$lastMesBtn.data('value').toString()];
                    }
                }

                // Cargar datos por primera vez resolviendo la cascada
                actualizarFiltrosCascada(true);
            }

            // Manejador del click en botones de filtro
            $('.btn-filter').on('click', function (e) {
                e.preventDefault();
                if (cargandoCascada) return;

                const $btn = $(this);
                const $container = $btn.closest('.filter-buttons');
                const filterId = $container.attr('id').replace('filter-', '');
                const val = $btn.data('value').toString();

                if (multiselect[filterId]) {
                    // Selección múltiple
                    const actives = $container.find('.btn-filter.active').length;
                    if ($btn.hasClass('active') && actives === 1) {
                        return; // Evita deseleccionar el último
                    }

                    $btn.toggleClass('active');
                    if ($btn.hasClass('active')) {
                        if (!filtros[filterId].includes(val)) filtros[filterId].push(val);
                    } else {
                        filtros[filterId] = filtros[filterId].filter(v => v !== val);
                    }
                } else {
                    // Selección única
                    $container.find('.btn-filter').removeClass('active');
                    $btn.addClass('active');
                    filtros[filterId] = [val];
                }

                const anioCambiado = (filterId === 'anio');
                actualizarFiltrosCascada(anioCambiado);
            });

            // Toggle de selección múltiple (checklist)
            $('.toggle-multiselect').on('click', function (e) {
                e.preventDefault();
                const $btn = $(this);
                const filterId = $btn.data('filter');

                multiselect[filterId] = !multiselect[filterId];

                if (multiselect[filterId]) {
                    $btn.removeClass('text-muted').addClass('text-primary');
                } else {
                    $btn.removeClass('text-primary').addClass('text-muted');
                    // Si pasa a selección única, dejamos activo solo el primer elemento activo o el primero de la lista
                    const $container = $(`#filter-${filterId}`);
                    const $activeBtns = $container.find('.btn-filter.active:not(.d-none)');
                    $container.find('.btn-filter').removeClass('active');

                    if ($activeBtns.length) {
                        const $firstActive = $activeBtns.first();
                        $firstActive.addClass('active');
                        filtros[filterId] = [$firstActive.data('value').toString()];
                    } else {
                        const $firstBtn = $container.find('.btn-filter:not(.d-none)').first();
                        if ($firstBtn.length) {
                            $firstBtn.addClass('active');
                            filtros[filterId] = [$firstBtn.data('value').toString()];
                        } else {
                            filtros[filterId] = [];
                        }
                    }
                }

                actualizarFiltrosCascada();
            });

            // Limpiar filtros (seleccionar todos)
            $('.clear-filter').on('click', function (e) {
                e.preventDefault();
                const $btn = $(this);
                const filterId = $btn.data('filter');
                const $container = $(`#filter-${filterId}`);

                $container.find('.btn-filter:not(.d-none)').addClass('active');
                filtros[filterId] = [];
                $container.find('.btn-filter.active:not(.d-none)').each(function () {
                    filtros[filterId].push($(this).data('value').toString());
                });

                multiselect[filterId] = true;
                $(`.toggle-multiselect[data-filter="${filterId}"]`).removeClass('text-muted').addClass('text-primary');

                actualizarFiltrosCascada();
            });

            // Actualización de filtros en cascada (AJAX)
            function actualizarFiltrosCascada(anioCambiado = false) {
                if (cargandoCascada) return;
                cargandoCascada = true;

                $.ajax({
                    url: '{{ url("/ajax-filtros-dependientes-bobinasenvases") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(',')
                    },
                    success: function (resp) {
                        cargandoCascada = false;
                        if (resp.success) {
                            actualizarContenedorFiltro('anio', resp.anios, false);
                            actualizarContenedorFiltro('mes', resp.meses, false, anioCambiado);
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

                if (filterId === 'mes' && stringValores.length > 0) {
                    const algunValido = filtros.mes.some(m => stringValores.includes(m));
                    if (!algunValido) {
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
                            filtros[filterId].push(val);
                        } else {
                            if (filtros[filterId].includes(val)) {
                                $btn.addClass('active');
                            } else {
                                $btn.removeClass('active');
                            }
                        }
                    } else {
                        $btn.addClass('d-none').removeClass('active');
                        filtros[filterId] = filtros[filterId].filter(v => v !== val);
                    }
                });

                if (filtros[filterId].length === 0 && stringValores.length > 0) {
                    const firstVal = stringValores[0];
                    const $firstBtn = $container.find(`.btn-filter[data-value="${firstVal}"]`);
                    $firstBtn.addClass('active');
                    filtros[filterId] = [firstVal];
                }
            }

            // Carga de datos principales de la tabla
            function cargarDatos() {
                const $tbody = $('#tbody-bobinas-envases');
                $tbody.html(`
                    <tr>
                        <td colspan="16" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            Cargando datos...
                        </td>
                    </tr>
                `);

                $.ajax({
                    url: '{{ url("/ajax-listado-bobinasenvases") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(',')
                    },
                    success: function (resp) {
                        if (resp.success) {
                            renderTabla(resp.data);
                        } else {
                            mostrarError($tbody, 'Error al obtener los datos.');
                        }
                    },
                    error: function (xhr) {
                        mostrarError($tbody, xhr.responseJSON?.message ?? 'Error de conexión.');
                    }
                });
            }

            function mostrarError($tbody, msg) {
                $tbody.html(`
                    <tr>
                        <td colspan="16" class="text-center text-danger py-4">
                            <i class="material-symbols-outlined fs-4 d-block mb-1">error</i>
                            ${msg}
                        </td>
                    </tr>
                `);
            }

            function formatNumber(val, decimals = 2) {
                if (val === null || val === undefined || isNaN(val)) return '0.00';
                return parseFloat(val).toLocaleString('en-US', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals
                });
            }

            function renderTabla(data) {
                const $tbody = $('#tbody-bobinas-envases');
                $tbody.empty();

                if (!data || data.length === 0) {
                    $tbody.html(`
                        <tr>
                            <td colspan="16" class="text-center text-muted py-4">
                                <i class="material-symbols-outlined fs-4 d-block mb-1">search_off</i>
                                No se encontraron registros para los filtros seleccionados.
                            </td>
                        </tr>
                    `);
                    return;
                }

                let html = '';
                
                // Acumuladores de totales
                let totResPpt = 0;
                let totResKg = 0;
                let totResCosto = 0;
                let totResServ = 0;
                let totResEnvase = 0;
                let totCostoEnvase = 0;
                let totBobinaCantidad = 0;
                let totBobinaMerma = 0;
                let totCostoBobina = 0;

                data.forEach(row => {
                    const resPpt = parseFloat(row.t_res_ppt) || 0;
                    const resKg = parseFloat(row.t_res_kg) || 0;
                    const resCosto = parseFloat(row.t_res_costo) || 0;
                    const resServ = parseFloat(row.t_res_serv) || 0;
                    const resEnvase = parseFloat(row.t_res_envase) || 0;
                    const costoEnvase = parseFloat(row.t_costo_envase) || 0;
                    const bobinaCantidad = parseFloat(row.sum_bobina_cantidad) || 0;
                    const bobinaMerma = parseFloat(row.sum_bobina_merma_porcentaje) || 0;
                    const costoBobina = parseFloat(row.sum_costo_bobina) || 0;

                    // Acumular
                    totResPpt += resPpt;
                    totResKg += resKg;
                    totResCosto += resCosto;
                    totResServ += resServ;
                    totResEnvase += resEnvase;
                    totCostoEnvase += costoEnvase;
                    totBobinaCantidad += bobinaCantidad;
                    totBobinaMerma += bobinaMerma;
                    totCostoBobina += costoBobina;

                    // Totales calculados por fila
                    const resBobinaKg = bobinaCantidad + bobinaMerma;
                    const rendEnvase = parseFloat(row.rend_envase) || 0;
                    const rendBobinaKg = parseFloat(row.rend_bobina_kg) || 0;
                    const cBxb = parseFloat(row.c_bxb) || 0;
                    const cExb = parseFloat(row.c_exb) || 0;
                    const cServBolsa = parseFloat(row.c_serv_bolsa) || 0;

                    html += `
                        <tr class="align-middle text-nowrap cursor-pointer cell-row" 
                            data-nro-produccion="${row.numero_produccion || ''}"
                            data-producto-nombre="${row.producto_nombre || ''}"
                            data-envase-nombre="${row.producto_envase_nombre || ''}"
                            data-bobina-nombre="${row.producto_bobina_nombre || ''}"
                            style="cursor: pointer;">
                            <td class="col-nro-prod">${row.numero_produccion || '-'}</td>
                            <td class="col-nom-producto">${row.producto_nombre || '-'}</td>
                            <td class="col-envase">${row.producto_envase_nombre || '-'}</td>
                            <td class="col-bobina">${row.producto_bobina_nombre || '-'}</td>
                            <td class="text-end pe-2">${formatNumber(resPpt)}</td>
                            <td class="text-end pe-2">${formatNumber(resKg)}</td>
                            <td class="text-end pe-2">${formatNumber(resCosto)}</td>
                            <td class="text-end pe-2">${formatNumber(resServ)}</td>
                            <td class="text-end pe-2">${formatNumber(resEnvase)}</td>
                            <td class="text-end pe-2">${formatNumber(costoEnvase)}</td>
                            <td class="text-end pe-2">${formatNumber(rendEnvase)}</td>
                            <td class="text-end pe-2">${formatNumber(resBobinaKg)}</td>
                            <td class="text-end pe-2">${formatNumber(rendBobinaKg)}</td>
                            <td class="text-end pe-2">${formatNumber(cBxb)}</td>
                            <td class="text-end pe-2">${formatNumber(cExb)}</td>
                            <td class="text-end pe-2">${formatNumber(cServBolsa)}</td>
                        </tr>
                    `;
                });

                // Fila de Total general
                const totResBobinaKg = totBobinaCantidad + totBobinaMerma;
                const totRendEnvase = totResPpt > 0 ? (totResEnvase / totResPpt) : 0;
                const totRendBobinaKg = totResPpt > 0 ? (totResBobinaKg / totResPpt) : 0;
                const totCBxb = totResPpt > 0 ? (totCostoBobina / totResPpt) : 0;
                const totCExb = totResPpt > 0 ? (totCostoEnvase / totResPpt) : 0;
                const totCServBolsa = totResPpt > 0 ? (totResServ / totResPpt) : 0;

                html += `
                    <tr class="grand-total-row align-middle text-nowrap">
                        <td class="col-nro-prod text-start ps-3" colspan="4">Total general</td>
                        <td class="text-end pe-2">${formatNumber(totResPpt)}</td>
                        <td class="text-end pe-2">${formatNumber(totResKg)}</td>
                        <td class="text-end pe-2">${formatNumber(totResCosto)}</td>
                        <td class="text-end pe-2">${formatNumber(totResServ)}</td>
                        <td class="text-end pe-2">${formatNumber(totResEnvase)}</td>
                        <td class="text-end pe-2">${formatNumber(totCostoEnvase)}</td>
                        <td class="text-end pe-2">${formatNumber(totRendEnvase)}</td>
                        <td class="text-end pe-2">${formatNumber(totResBobinaKg)}</td>
                        <td class="text-end pe-2">${formatNumber(totRendBobinaKg)}</td>
                        <td class="text-end pe-2">${formatNumber(totCBxb)}</td>
                        <td class="text-end pe-2">${formatNumber(totCExb)}</td>
                        <td class="text-end pe-2">${formatNumber(totCServBolsa)}</td>
                    </tr>
                `;

                $tbody.html(html);
            }

            // Doble click para exportar el detalle del registro seleccionado
            $(document).on('dblclick', '#tbody-bobinas-envases tr.cell-row', function () {
                const $row = $(this);
                const nroProd = $row.data('nro-produccion') || '';
                const nomProd = $row.data('producto-nombre') || '';
                const envase = $row.data('envase-nombre') || '';
                const bobina = $row.data('bobina-nombre') || '';
                descargarDetalleExcel(nroProd, nomProd, envase, bobina, $row);
            });

            function descargarDetalleExcel(nroProd, nomProd, envase, bobina, $row) {
                const originalCursor = $row.css('cursor');
                $row.css('cursor', 'wait');

                $.ajax({
                    url: '{{ url("/ajax-detalle-bobinasenvases") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(','),
                        numero_produccion: nroProd,
                        producto_nombre: nomProd,
                        producto_envase_nombre: envase,
                        producto_bobina_nombre: bobina
                    },
                    success: function (resp) {
                        $row.css('cursor', originalCursor);
                        if (resp.success && resp.data.length > 0) {
                            const keys = Object.keys(resp.data[0]);
                            const heads = keys.map(key => key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()));

                            const rows = [];
                            resp.data.forEach(row => {
                                const cols = keys.map(key => {
                                    let val = row[key];
                                    if (val === null || val === undefined) return '';
                                    val = String(val);
                                    if (val.includes(';') || val.includes('"') || val.includes('\n') || val.includes('\r')) {
                                        return `"${val.replace(/"/g, '""')}"`;
                                    }
                                    return val;
                                });
                                rows.push(cols.join(';'));
                            });

                            const bom = '\uFEFF';
                            const csv = bom + heads.join(';') + '\n' + rows.join('\n');
                            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                            const url = URL.createObjectURL(blob);
                            const a = document.createElement('a');
                            a.href = url;

                            let filename = 'detalle_embolsado';
                            if (nroProd) filename += '_' + nroProd.toLowerCase().replace(/\s+/g, '_');
                            filename += '_' + new Date().toISOString().slice(0, 10) + '.csv';

                            a.download = filename;
                            a.click();
                            URL.revokeObjectURL(url);
                        } else {
                            alert('No se encontraron transacciones detalladas para exportar.');
                        }
                    },
                    error: function (xhr) {
                        $row.css('cursor', originalCursor);
                        alert('Error al descargar el detalle: ' + (xhr.responseJSON?.message ?? 'Error de red'));
                    }
                });
            }

            // Exportar tabla visible
            $(document).on('click', '#btn-export-excel', function () {
                const rows = [];
                const heads = ['NRO_PRODUCCION;NOM_PRODUCTO;ENVASE;BOBINA;T Res. Ppt;T Res. KG;T Res. Costo S/.;T Res. Serv S/.;T Res. Envase;T Costo Envase S/;Rend. Envase;T Res. Bobina Kg;Rend. Bobina Kg;C BxB;C ExB;C Serv. Bolsa'];

                $('#tbody-bobinas-envases tr').each(function () {
                    const cols = [];
                    $(this).find('td').each(function (idx) {
                        let text = $(this).text().trim();
                        // Remover comas de miles para los números
                        if (idx >= 4) {
                            text = text.replace(/,/g, '');
                        }
                        // Escapar punto y coma si existe en texto
                        if (text.includes(';') || text.includes('"') || text.includes('\n')) {
                            text = `"${text.replace(/"/g, '""')}"`;
                        }
                        cols.push(text);
                    });
                    if (cols.length > 0) rows.push(cols.join(';'));
                });

                if (!rows.length) {
                    alert('No hay datos para exportar.');
                    return;
                }

                const bom = '\uFEFF';
                const csv = bom + heads.join('\n') + '\n' + rows.join('\n');
                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'reporte_bobinas_envases_' + new Date().toISOString().slice(0, 10) + '.csv';
                a.click();
                URL.revokeObjectURL(url);
            });
        });
    </script>
@endpush
