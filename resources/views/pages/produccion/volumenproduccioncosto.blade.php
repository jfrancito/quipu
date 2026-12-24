@extends('layouts.app')
@section('title', 'Volumen y Costo de Producción')
@section('page-title', 'Volumen y Costo de Producción')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Volumen y Costo de Producción</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Volumen y Costo de Producción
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

        #filter-centro,
        #filter-tipoproceso,
        #filter-clase,
        #filter-cliente {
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

        #filter-centro .btn-filter,
        #filter-tipoproceso .btn-filter,
        #filter-clase .btn-filter,
        #filter-cliente .btn-filter {
            width: 100% !important;
            text-align: left;
            flex-shrink: 0;
            cursor: pointer;
        }

        .filter-box {
            min-height: 90px;
        }

        .table-responsive {
            max-height: 700px;
            overflow-y: auto;
            scrollbar-width: thin;
        }
        .col-producto {
            width: 320px !important;
            min-width: 320px !important;
            max-width: 320px !important;
            white-space: normal;
            word-break: break-word;
            position: sticky;
            left: 0;
            background-color: #f8fafc;
            z-index: 5;
            border-right: 2px solid #cbd5e1 !important;
        }
        th.col-producto {
            background-color: #f0f3f8 !important;
            z-index: 15;
        }
        th {
            position: sticky;
            top: 0;
            background-color: #f0f3f8 !important;
            z-index: 10;
            text-align: center;
            vertical-align: middle;
            border: 1px solid #cbd5e1 !important;
            font-size: 12px;
            padding: 6px 8px !important;
        }
        .double-header th {
            top: 33px;
        }
        .triple-header th {
            top: 61px;
        }
        td {
            font-size: 11px;
            padding: 4px 8px !important;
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
                    Volumen y Costo de Producción
                </h4>
                <div class="d-flex gap-2 align-items-center">
                    <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill h-100 d-flex align-items-center">
                        <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                    </span>
                </div>
            </div>

            <!-- Fila única de Filtros -->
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

                <!-- Centro -->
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
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $c }}" title="{{ $c }}">{{ $c }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Tipo de Proceso -->
                <div class="col-md-3">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Tipo de Proceso
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="tipoproceso" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="tipoproceso" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-tipoproceso">
                            @foreach($tiposproceso as $tp)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $tp }}" title="{{ $tp }}">{{ $tp }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Clase -->
                <div class="col-md-2">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Clase
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="clase" title="Seleccionar todas">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="clase" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-clase">
                            @foreach($clases as $cl)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $cl }}" title="{{ $cl }}">{{ $cl }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Cliente -->
                <div class="col-md-3">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Cliente
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="cliente" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="cliente" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-cliente">
                            @foreach($clientes as $cli)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $cli }}" title="{{ $cli }}">{{ $cli }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABLA DE RESULTADOS -->
            <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                <h5 class="fw-bold text-dark mb-0">Volumen y Costo de Producción</h5>
                <button id="btn-export-excel" class="btn btn-success text-white py-2 px-3 fs-14 fw-medium rounded hover-bg d-flex align-items-center gap-2">
                    <i class="material-symbols-outlined fs-18">download</i>
                    EXPORTAR
                </button>
            </div>
            <div class="table-responsive border rounded-3">
                <table class="table table-bordered align-middle mb-0" id="tbl-volumen-produccion">
                    <thead>
                        <!-- Se generará dinámicamente en JavaScript -->
                    </thead>
                    <tbody id="tbody-volumen-produccion">
                        <tr>
                            <td class="text-center py-4 text-muted">
                                <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                Cargando datos del reporte...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {
            // ESTADO DE FILTROS
            const filtros = {
                anio: [],
                centro: [],
                tipoproceso: [],
                clase: [],
                cliente: []
            };

            const multiselect = {
                anio: false,
                centro: true,
                tipoproceso: true,
                clase: true,
                cliente: true
            };

            let cargandoCascada = false;
            let currentMonths = []; 
            let currentMovements = ['CONSUMO', 'RESULTADO'];

            // Inicializar estados visuales de multiselect
            Object.keys(multiselect).forEach(key => {
                const $btn = $(`.toggle-multiselect[data-filter="${key}"]`);
                if (multiselect[key]) {
                    $btn.removeClass('text-muted').addClass('text-primary');
                } else {
                    $btn.removeClass('text-primary').addClass('text-muted');
                }
            });

            // Establecer valores iniciales por defecto

            // Año: el más reciente
            const $primerAnio = $('#filter-anio .btn-filter').first();
            if ($primerAnio.length) {
                $primerAnio.addClass('active');
                filtros.anio.push($primerAnio.data('value').toString());
            }

            // Centro: todos
            $('#filter-centro .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.centro.push($(this).data('value').toString());
            });

            // Tipo de Proceso: EMBOLSADO por defecto
            $('#filter-tipoproceso .btn-filter').removeClass('active');
            const $btnTpDef = $('#filter-tipoproceso .btn-filter[data-value="EMBOLSADO"]');
            if ($btnTpDef.length) {
                $btnTpDef.addClass('active');
                filtros.tipoproceso.push('EMBOLSADO');
            } else {
                const $firstTp = $('#filter-tipoproceso .btn-filter').first();
                if ($firstTp.length) {
                    $firstTp.addClass('active');
                    filtros.tipoproceso.push($firstTp.data('value').toString());
                }
            }

            // Clase: todos
            $('#filter-clase .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.clase.push($(this).data('value').toString());
            });

            // Cliente: todos
            $('#filter-cliente .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.cliente.push($(this).data('value').toString());
            });

            // Cargar datos por primera vez resolviendo la cascada
            actualizarFiltrosCascada(false);

            // EVENTOS DE CLICK EN CHIPS DE FILTRO
            $(document).on('click', '.btn-filter', function () {
                const $btn = $(this);
                const filterId = $btn.closest('.filter-buttons').attr('id').replace('filter-', '');
                const valor = $btn.data('value').toString();

                const $container = $(`#filter-${filterId}`);
                const actives = $container.find('.btn-filter.active').length;
                if ($btn.hasClass('active') && actives === 1) {
                    return; // Impedir que quede vacío
                }

                if (!multiselect[filterId]) {
                    $container.find('.btn-filter').removeClass('active');
                    $btn.addClass('active');
                    filtros[filterId] = [valor];
                } else {
                    $btn.toggleClass('active');
                    if ($btn.hasClass('active')) {
                        if (!filtros[filterId].includes(valor)) filtros[filterId].push(valor);
                    } else {
                        filtros[filterId] = filtros[filterId].filter(v => v !== valor);
                    }
                }

                actualizarFiltrosCascada(filterId === 'anio');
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

                    const $container = $(`#filter-${filterId}`);
                    const $activos = $container.find('.btn-filter.active:not(.d-none)');

                    if ($activos.length > 1) {
                        $container.find('.btn-filter').removeClass('active');
                        const $primerElemento = $activos.first();
                        $primerElemento.addClass('active');
                        filtros[filterId] = [$primerElemento.data('value').toString()];

                        actualizarFiltrosCascada(false);
                    }
                }
            });

            // Limpiar filtro (seleccionar todos)
            $(document).on('click', '.clear-filter', function (e) {
                e.stopPropagation();
                const filterId = $(this).data('filter');
                const $container = $(`#filter-${filterId}`);

                $container.find('.btn-filter:not(.d-none)').addClass('active');
                filtros[filterId] = [];
                $container.find('.btn-filter.active:not(.d-none)').each(function () {
                    filtros[filterId].push($(this).data('value').toString());
                });

                multiselect[filterId] = true;
                $(`.toggle-multiselect[data-filter="${filterId}"]`).removeClass('text-muted').addClass('text-primary');

                actualizarFiltrosCascada(filterId === 'anio');
            });

            // ACTUALIZACIÓN DE FILTROS EN CASCADA
            function actualizarFiltrosCascada(anioCambiado = false) {
                if (cargandoCascada) return;
                cargandoCascada = true;

                const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;
                const isAllTiposproceso = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;
                const isAllClases = filtros.clase.length === $('#filter-clase .btn-filter').length;
                const isAllClientes = filtros.cliente.length === $('#filter-cliente .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-filtros-dependientes-volumenproduccion") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        centro: isAllCentros ? '' : filtros.centro.join(','),
                        tipoproceso: isAllTiposproceso ? '' : filtros.tipoproceso.join(','),
                        clase: isAllClases ? '' : filtros.clase.join(','),
                        cliente: isAllClientes ? '' : filtros.cliente.join(',')
                    },
                    success: function (resp) {
                        cargandoCascada = false;
                        if (resp.success) {
                            actualizarContenedorFiltro('anio', resp.anios, false);
                            actualizarContenedorFiltro('centro', resp.centros, false);
                            actualizarContenedorFiltro('tipoproceso', resp.tipoproceso, false);
                            actualizarContenedorFiltro('clase', resp.clases, false);
                            actualizarContenedorFiltro('cliente', resp.clientes, false);
                        }
                        cargarDatos();
                    },
                    error: function () {
                        cargandoCascada = false;
                        cargarDatos();
                    }
                });
            }

            function actualizarContenedorFiltro(filterId, arrayValores, seleccionarTodos = false) {
                const $container = $(`#filter-${filterId}`);
                if (!$container.length) return;

                const stringValores = (arrayValores ?? []).map(v => v.toString());

                if (seleccionarTodos) {
                    filtros[filterId] = [];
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

            // CARGA DE DATOS PRINCIPALES DEL REPORTE
            function cargarDatos() {
                const $tbody = $('#tbody-volumen-produccion');
                $tbody.html(`
                    <tr>
                        <td class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            Cargando datos...
                        </td>
                    </tr>
                `);

                const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;
                const isAllTiposproceso = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;
                const isAllClases = filtros.clase.length === $('#filter-clase .btn-filter').length;
                const isAllClientes = filtros.cliente.length === $('#filter-cliente .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-listado-volumenproduccion") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        centro: isAllCentros ? '' : filtros.centro.join(','),
                        tipoproceso: isAllTiposproceso ? '' : filtros.tipoproceso.join(','),
                        clase: isAllClases ? '' : filtros.clase.join(','),
                        cliente: isAllClientes ? '' : filtros.cliente.join(',')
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
                        <td class="text-center text-danger py-4">
                            <i class="material-symbols-outlined fs-4 d-block mb-1">error</i>
                            ${msg}
                        </td>
                    </tr>
                `);
            }

            function formatNumber(val, decimals = 2) {
                if (val === null || val === undefined || isNaN(val)) return '-';
                return parseFloat(val).toLocaleString('en-US', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals
                });
            }

            function renderTabla(data) {
                const $tbody = $('#tbody-volumen-produccion');
                $tbody.empty();

                if (!data || data.length === 0) {
                    $('#tbl-volumen-produccion thead').html(`
                        <tr>
                            <th class="text-start">NOM_PRODUCTO</th>
                        </tr>
                    `);
                    $tbody.html(`
                        <tr>
                            <td class="text-center text-muted py-4">
                                <i class="material-symbols-outlined fs-4 d-block mb-1">search_off</i>
                                No se encontraron registros para los filtros seleccionados.
                            </td>
                        </tr>
                    `);
                    return;
                }

                // Obtener lista única de meses ordenados
                const uniqueMonthsSet = new Set();
                data.forEach(r => { if (r.mes) uniqueMonthsSet.add(parseInt(r.mes)); });
                currentMonths = Array.from(uniqueMonthsSet).sort((a, b) => a - b);

                if (currentMonths.length === 0) {
                    currentMonths = [1]; 
                }

                // Agrupar datos por producto, mes y tipo_movimiento
                const tree = {};
                data.forEach(r => {
                    const prod = (r.producto_nombre || 'SIN NOMBRE').trim();
                    const mes = parseInt(r.mes) || 1;
                    const mov = (r.tipo_movimiento || 'CONSUMO').trim();

                    if (!tree[prod]) {
                        tree[prod] = {};
                    }
                    if (!tree[prod][mes]) {
                        tree[prod][mes] = {};
                    }
                    tree[prod][mes][mov] = {
                        cant_kg: parseFloat(r.total_cant_kg) || 0,
                        costo: parseFloat(r.total_costo) || 0,
                        min_cost: parseFloat(r.min_cost_50),
                        max_cost: parseFloat(r.max_cost_50)
                    };
                });

                const monthNames = {
                    1: 'ENE', 2: 'FEB', 3: 'MAR', 4: 'ABR', 5: 'MAY', 6: 'JUN',
                    7: 'JUL', 8: 'AGO', 9: 'SEP', 10: 'OCT', 11: 'NOV', 12: 'DIC'
                };

                // Renderizar Headers (3 niveles)
                let header1 = `<tr><th class="text-start col-producto border-bottom-0">NOM_PRODUCTO</th>`;
                let header2 = `<tr class="double-header"><th class="col-producto border-top-0 border-bottom-0" style="background-color: #f0f3f8 !important;"></th>`;
                let header3 = `<tr class="triple-header"><th class="col-producto border-top-0" style="background-color: #f0f3f8 !important;"></th>`;

                currentMonths.forEach(mNum => {
                    const mName = monthNames[mNum] || 'MES ' + mNum;
                    header1 += `<th colspan="10" class="bg-light text-primary fw-bold border-bottom-0">${mName}</th>`;
                    currentMovements.forEach(m => {
                        header2 += `<th colspan="5" class="bg-white text-secondary fw-semibold">${m}</th>`;
                        header3 += `
                            <th class="text-end">T Cant kg</th>
                            <th class="text-end">T Cant 50 kg</th>
                            <th class="text-end">Min Cost 50kg</th>
                            <th class="text-end">Max Cost 50kg</th>
                            <th class="text-end">C Total</th>
                        `;
                    });
                });
                header1 += `</tr>`;
                header2 += `</tr>`;
                header3 += `</tr>`;

                $('#tbl-volumen-produccion thead').html(header1 + header2 + header3);

                // Renderizar filas
                let html = '';
                Object.keys(tree).sort().forEach(prod => {
                    html += `
                        <tr class="align-middle">
                            <td class="text-start fw-semibold col-producto">${prod}</td>
                    `;
                    currentMonths.forEach(mes => {
                        currentMovements.forEach(m => {
                            const valObj = tree[prod]?.[mes]?.[m];
                            if (valObj) {
                                const cantKg = valObj.cant_kg;
                                const cant50 = cantKg / 50.0;
                                const minCost = valObj.min_cost;
                                const maxCost = valObj.max_cost;
                                const cTotal = valObj.costo;

                                html += `
                                    <td class="text-end text-dark cursor-pointer cell-detail" data-producto="${prod}" data-mes="${mes}" data-movimiento="${m}">${formatNumber(cantKg)}</td>
                                    <td class="text-end text-dark cursor-pointer cell-detail" data-producto="${prod}" data-mes="${mes}" data-movimiento="${m}">${formatNumber(cant50)}</td>
                                    <td class="text-end text-dark cursor-pointer cell-detail" data-producto="${prod}" data-mes="${mes}" data-movimiento="${m}">${formatNumber(minCost)}</td>
                                    <td class="text-end text-dark cursor-pointer cell-detail" data-producto="${prod}" data-mes="${mes}" data-movimiento="${m}">${formatNumber(maxCost)}</td>
                                    <td class="text-end text-dark cursor-pointer cell-detail" data-producto="${prod}" data-mes="${mes}" data-movimiento="${m}">${formatNumber(cTotal)}</td>
                                `;
                            } else {
                                html += `
                                    <td class="text-end text-muted">-</td>
                                    <td class="text-end text-muted">-</td>
                                    <td class="text-end text-muted">-</td>
                                    <td class="text-end text-muted">-</td>
                                    <td class="text-end text-muted">-</td>
                                `;
                            }
                        });
                    });
                    html += `</tr>`;
                });

                $tbody.html(html);
            }

            // DOBLE CLICK EN CELDAS PARA VER/DESCARGAR RAW DETAILS
            $(document).on('dblclick', '.cell-detail', function () {
                const $cell = $(this);
                const prod = $cell.data('producto');
                const mes = $cell.data('mes');
                const mov = $cell.data('movimiento');
                if (!prod) return;

                descargarDetalleRaw($cell, prod, mes, mov);
            });

            function descargarDetalleRaw($cell, producto, mes, movimiento) {
                const originalCursor = $cell.css('cursor');
                $cell.css('cursor', 'wait');

                const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;
                const isAllTiposproceso = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;
                const isAllClases = filtros.clase.length === $('#filter-clase .btn-filter').length;
                const isAllClientes = filtros.cliente.length === $('#filter-cliente .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-detalle-volumenproduccion") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        centro: isAllCentros ? '' : filtros.centro.join(','),
                        tipoproceso: isAllTiposproceso ? '' : filtros.tipoproceso.join(','),
                        clase: isAllClases ? '' : filtros.clase.join(','),
                        cliente: isAllClientes ? '' : filtros.cliente.join(','),
                        node_producto: producto,
                        node_mes: mes,
                        node_movimiento: movimiento
                    },
                    success: function (resp) {
                        $cell.css('cursor', originalCursor);
                        if (resp.success && resp.data.length > 0) {
                            const keys = Object.keys(resp.data[0]);
                            const heads = keys.map(key => {
                                return key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                            });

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

                            const monthNames = {
                                1: 'ene', 2: 'feb', 3: 'mar', 4: 'abr', 5: 'may', 6: 'jun',
                                7: 'jul', 8: 'ago', 9: 'sep', 10: 'oct', 11: 'nov', 12: 'dic'
                            };
                            const mName = monthNames[mes] || 'mes_' + mes;

                            let filename = 'detalle_volumen_produccion';
                            if (producto) filename += '_' + producto.toLowerCase().replace(/\s+/g, '_');
                            filename += '_' + mName + '_' + movimiento.toLowerCase() + '.csv';

                            a.download = filename;
                            a.click();
                            URL.revokeObjectURL(url);
                        } else {
                            alert('No se encontraron transacciones detalladas para exportar.');
                        }
                    },
                    error: function (xhr) {
                        $cell.css('cursor', originalCursor);
                        alert('Error al descargar el detalle: ' + (xhr.responseJSON?.message ?? 'Error de red'));
                    }
                });
            }

            // EXPORTAR TABLA VISIBLE A EXCEL (CSV)
            $(document).on('click', '#btn-export-excel', function () {
                const rows = [];
                const heads = [];

                const monthNames = {
                    1: 'ENE', 2: 'FEB', 3: 'MAR', 4: 'ABR', 5: 'MAY', 6: 'JUN',
                    7: 'JUL', 8: 'AGO', 9: 'SEP', 10: 'OCT', 11: 'NOV', 12: 'DIC'
                };

                // Armar headers planos
                let hRow = 'PRODUCTO';
                currentMonths.forEach(mes => {
                    const mName = monthNames[mes] || 'MES_' + mes;
                    currentMovements.forEach(m => {
                        hRow += `;${mName}_${m}_T_CANT_KG;${mName}_${m}_T_CANT_50_KG;${mName}_${m}_MIN_COST_50KG;${mName}_${m}_MAX_COST_50KG;${mName}_${m}_C_TOTAL`;
                    });
                });
                heads.push(hRow);

                $('#tbody-volumen-produccion tr').each(function () {
                    const cols = [];
                    $(this).find('td').each(function () {
                        let text = $(this).text().trim().replace(/,/g, '');
                        cols.push(text);
                    });
                    if (cols.length > 0) {
                        rows.push(cols.join(';'));
                    }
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
                a.download = 'reporte_volumen_produccion_costos_' + new Date().toISOString().slice(0, 10) + '.csv';
                a.click();
                URL.revokeObjectURL(url);
            });
        });
    </script>
@endpush
