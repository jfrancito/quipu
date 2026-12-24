@extends('layouts.app')
@section('title', 'Rendimiento Unión')
@section('page-title', 'Rendimiento Unión')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Rendimiento Unión</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Rendimiento Unión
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

        #filter-mes,
        #filter-centro {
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

        #filter-mes .btn-filter,
        #filter-centro .btn-filter {
            width: 100% !important;
            text-align: left;
            flex-shrink: 0;
            cursor: pointer;
        }

        #filter-mes::-webkit-scrollbar,
        #filter-centro::-webkit-scrollbar {
            width: 4px;
            height: auto;
        }

        #filter-mes::-webkit-scrollbar-thumb,
        #filter-centro::-webkit-scrollbar-thumb {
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
        }
        .grand-total-row {
            font-weight: 800 !important;
            background-color: #e2e8f0 !important;
            border-top: 2px solid #94a3b8 !important;
            border-bottom: 2px solid #94a3b8 !important;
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
                    Rendimiento Unión
                </h4>
                <div class="d-flex gap-2 align-items-center">
                    <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill h-100 d-flex align-items-center">
                        <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                    </span>
                </div>
            </div>

            <div class="row align-items-stretch g-2 mb-4">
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

                <!-- Centro -->
                <div class="col-md-7">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Centro
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="centro" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="centro" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="d-flex flex-wrap gap-1 filter-buttons" id="filter-centro">
                            @foreach($centros as $c)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $c }}">{{ $c }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABLA DE RESULTADOS -->
            <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                <h5 class="fw-bold text-dark mb-0">Detalle de Rendimiento Unión</h5>
                <button id="btn-export-excel" class="btn btn-success text-white py-2 px-3 fs-14 fw-medium rounded hover-bg d-flex align-items-center gap-2">
                    <i class="material-symbols-outlined fs-18">download</i>
                    EXPORTAR
                </button>
            </div>
            <div class="table-responsive border rounded-3 mb-5">
                <table class="table table-bordered table-striped align-middle mb-0 text-center" id="table-rendimiento-union">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 25%;">NRO_CARRO</th>
                            <th scope="col" style="width: 25%;">T Peso U 01</th>
                            <th scope="col" style="width: 25%;">T Result U</th>
                            <th scope="col" style="width: 25%;">R Union Cal</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-rendimiento-union">
                        <!-- Carga vía AJAX -->
                    </tbody>
                </table>
            </div>

            <!-- TABLA RENDIMIENTO CONSOLIDADO DE UNION CALIDAD -->
            <div class="d-flex justify-content-between align-items-center mb-3 mt-5">
                <h5 class="fw-bold text-dark mb-0">Rendimiento Consolidado de Unión Calidad</h5>
                <button id="btn-export-excel-calidad" class="btn btn-success text-white py-2 px-3 fs-14 fw-medium rounded hover-bg d-flex align-items-center gap-2">
                    <i class="material-symbols-outlined fs-18">download</i>
                    EXPORTAR CALIDAD
                </button>
            </div>
            <div class="table-responsive border rounded-3">
                <table class="table table-bordered table-striped align-middle mb-0 text-center" id="table-rendimiento-union-calidad">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 12%;">NRO_CARRO</th>
                            <th scope="col" style="width: 11%;">1EXTRA</th>
                            <th scope="col" style="width: 11%;">1INTEGRAL</th>
                            <th scope="col" style="width: 11%;">2SUPERIOR</th>
                            <th scope="col" style="width: 11%;">ARROCILLO</th>
                            <th scope="col" style="width: 11%;">DESCARTE</th>
                            <th scope="col" style="width: 11%;">ÑELEN</th>
                            <th scope="col" style="width: 11%;">POLVILLO</th>
                            <th scope="col" style="width: 11%;">Total general</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-rendimiento-union-calidad">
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
                mes: [],
                centro: []
            };

            // Estructura de multiselect (por defecto Año y Mes son selección única; Centro es múltiple)
            let multiselect = {
                anio: false,
                mes: false,
                centro: true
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

                // - Centro: Todos los centros activos por defecto (selección múltiple completa)
                $('#filter-centro .btn-filter').addClass('active');
                $('#filter-centro .btn-filter').each(function () {
                    filtros.centro.push($(this).data('value').toString());
                });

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

                const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-filtros-dependientes-rendimientounion") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(','),
                        centro: isAllCentros ? '' : filtros.centro.join(',')
                    },
                    success: function (resp) {
                        cargandoCascada = false;
                        if (resp.success) {
                            actualizarContenedorFiltro('anio', resp.anios, false);
                            actualizarContenedorFiltro('mes', resp.meses, false, anioCambiado);
                            actualizarContenedorFiltro('centro', resp.centros, false);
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
                const $tbody = $('#tbody-rendimiento-union');
                const $tbodyCalidad = $('#tbody-rendimiento-union-calidad');

                $tbody.html(`
                    <tr>
                        <td colspan="4" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            Cargando datos...
                        </td>
                    </tr>
                `);

                $tbodyCalidad.html(`
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            Cargando datos...
                        </td>
                    </tr>
                `);

                const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-listado-rendimiento-union") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(','),
                        centro: isAllCentros ? '' : filtros.centro.join(',')
                    },
                    success: function (resp) {
                        if (resp.success) {
                            renderTabla(resp.data);
                        } else {
                            mostrarError($tbody, 'Error al obtener los datos.', 4);
                            mostrarError($tbodyCalidad, 'Error al obtener los datos.', 9);
                        }
                    },
                    error: function (xhr) {
                        const errMsg = xhr.responseJSON?.message ?? 'Error de conexión.';
                        mostrarError($tbody, errMsg, 4);
                        mostrarError($tbodyCalidad, errMsg, 9);
                    }
                });
            }

            function mostrarError($tbody, msg, colspan = 4) {
                $tbody.html(`
                    <tr>
                        <td colspan="${colspan}" class="text-center text-danger py-4">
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
                const $tbody = $('#tbody-rendimiento-union');
                $tbody.empty();

                if (!data || data.length === 0) {
                    $tbody.html(`
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                <i class="material-symbols-outlined fs-4 d-block mb-1">search_off</i>
                                No se encontraron registros para los filtros seleccionados.
                            </td>
                        </tr>
                    `);
                    $('#tbody-rendimiento-union-calidad').html(`
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="material-symbols-outlined fs-4 d-block mb-1">search_off</i>
                                No se encontraron registros para los filtros seleccionados.
                            </td>
                        </tr>
                    `);
                    return;
                }

                let html = '';
                let totalPeso = 0;
                let totalResult = 0;

                data.forEach(row => {
                    const peso = parseFloat(row.t_peso_u_01) || 0;
                    const result = parseFloat(row.t_result_u) || 0;
                    const rend = parseFloat(row.r_union_cal) || 0;

                    totalPeso += peso;
                    totalResult += result;

                    html += `
                        <tr class="align-middle" data-nro-carro="${row.nro_carro}" style="cursor: pointer;">
                            <td class="text-start ps-3">${row.nro_carro}</td>
                            <td class="text-end pe-3">${formatNumber(peso)}</td>
                            <td class="text-end pe-3">${formatNumber(result)}</td>
                            <td class="text-end fw-bold pe-3">${formatNumber(rend * 100)} %</td>
                        </tr>
                    `;
                });

                // Fila de Total general
                const rendGeneral = totalPeso > 0 ? (totalResult / totalPeso) : 0;
                html += `
                    <tr class="grand-total-row align-middle" data-nro-carro="" style="cursor: pointer;">
                        <td class="text-start ps-3">Total general</td>
                        <td class="text-end pe-3">${formatNumber(totalPeso)}</td>
                        <td class="text-end pe-3">${formatNumber(totalResult)}</td>
                        <td class="text-end pe-3">${formatNumber(rendGeneral * 100)} %</td>
                    </tr>
                `;

                $tbody.html(html);

                // Renderizar la segunda tabla de calidad
                renderTablaCalidad(data);
            }

            function renderTablaCalidad(data) {
                const $tbody = $('#tbody-rendimiento-union-calidad');
                $tbody.empty();

                const clasesList = ['1EXTRA', '1INTEGRAL', '2SUPERIOR', 'ARROCILLO', 'DESCARTE', 'ÑELEN', 'POLVILLO'];
                
                let html = '';
                let totalPesoGlobal = 0;
                let totalClasesGlobal = {
                    '1EXTRA': 0,
                    '1INTEGRAL': 0,
                    '2SUPERIOR': 0,
                    'ARROCILLO': 0,
                    'DESCARTE': 0,
                    'ÑELEN': 0,
                    'POLVILLO': 0
                };
                let totalResultGlobal = 0;

                data.forEach(row => {
                    const peso = parseFloat(row.t_peso_u_01) || 0;
                    totalPesoGlobal += peso;

                    html += `<tr class="align-middle" data-nro-carro="${row.nro_carro}" style="cursor: pointer;">`;
                    html += `<td class="text-start ps-3">${row.nro_carro}</td>`;

                    let rowTotalKg = 0;
                    clasesList.forEach(clase => {
                        const claseKg = parseFloat(row.calidades?.[clase]) || 0;
                        rowTotalKg += claseKg;
                        totalClasesGlobal[clase] += claseKg;

                        const pct = peso > 0 ? (claseKg / peso) * 100 : 0;
                        const pctStr = pct > 0 ? `${formatNumber(pct)} %` : '';
                        html += `<td class="text-end pe-3">${pctStr}</td>`;
                    });

                    totalResultGlobal += rowTotalKg;
                    const totalPct = peso > 0 ? (rowTotalKg / peso) * 100 : 0;
                    html += `<td class="text-end fw-bold pe-3">${formatNumber(totalPct)} %</td>`;
                    html += `</tr>`;
                });

                // Fila de Total general
                html += `<tr class="grand-total-row align-middle" data-nro-carro="" style="cursor: pointer;">`;
                html += `<td class="text-start ps-3">Total general</td>`;
                
                clasesList.forEach(clase => {
                    const classKg = totalClasesGlobal[clase];
                    const pct = totalPesoGlobal > 0 ? (classKg / totalPesoGlobal) * 100 : 0;
                    const pctStr = pct > 0 ? `${formatNumber(pct)} %` : '';
                    html += `<td class="text-end pe-3">${pctStr}</td>`;
                });

                const totalPctGlobal = totalPesoGlobal > 0 ? (totalResultGlobal / totalPesoGlobal) * 100 : 0;
                html += `<td class="text-end pe-3">${formatNumber(totalPctGlobal)} %</td>`;
                html += `</tr>`;

                $tbody.html(html);
            }

            // Doble click para exportar el detalle del carro seleccionado (funciona para ambas tablas)
            $(document).on('dblclick', '#tbody-rendimiento-union tr, #tbody-rendimiento-union-calidad tr', function () {
                const $row = $(this);
                const nroCarro = $row.data('nro-carro') || '';
                descargarDetalleExcel(nroCarro, $row);
            });

            function descargarDetalleExcel(nroCarro, $row) {
                const originalCursor = $row.css('cursor');
                $row.css('cursor', 'wait');

                const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-detalle-rendimiento-union") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(','),
                        centro: isAllCentros ? '' : filtros.centro.join(','),
                        numero_carro: nroCarro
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

                            let filename = 'detalle_rendimiento_union';
                            if (nroCarro) filename += '_' + nroCarro.toLowerCase().replace(/\s+/g, '_');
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

            // Exportar primera tabla
            $(document).on('click', '#btn-export-excel', function () {
                const rows = [];
                const heads = ['NRO_CARRO;T Peso U 01;T Result U;R Union Cal'];

                $('#tbody-rendimiento-union tr:visible').each(function () {
                    const cols = [];
                    $(this).find('td').each(function (idx) {
                        let text = $(this).text().trim();
                        if (idx >= 1 && idx <= 2) {
                            text = text.replace(/,/g, '');
                        }
                        cols.push(text);
                    });
                    if (cols.length > 1) rows.push(cols.join(';'));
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
                a.download = 'reporte_rendimiento_union_' + new Date().toISOString().slice(0, 10) + '.csv';
                a.click();
                URL.revokeObjectURL(url);
            });

            // Exportar segunda tabla (Calidad)
            $(document).on('click', '#btn-export-excel-calidad', function () {
                const rows = [];
                const heads = ['NRO_CARRO;1EXTRA;1INTEGRAL;2SUPERIOR;ARROCILLO;DESCARTE;ÑELEN;POLVILLO;Total general'];

                $('#tbody-rendimiento-union-calidad tr:visible').each(function () {
                    const cols = [];
                    $(this).find('td').each(function () {
                        let text = $(this).text().trim();
                        cols.push(text);
                    });
                    if (cols.length > 1) rows.push(cols.join(';'));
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
                a.download = 'reporte_rendimiento_union_calidad_' + new Date().toISOString().slice(0, 10) + '.csv';
                a.click();
                URL.revokeObjectURL(url);
            });
        });
    </script>
@endpush
