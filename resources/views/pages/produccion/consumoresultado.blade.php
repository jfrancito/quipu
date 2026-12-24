@extends('layouts.app')
@section('title', 'Validar de Calidad')
@section('page-title', 'Validar de Calidad')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Validar de Calidad</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Validar de Calidad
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
        #filter-empresa,
        #filter-centro {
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
        #filter-centro .btn-filter {
            width: 100% !important;
            text-align: left;
            flex-shrink: 0;
            cursor: pointer;
        }

        #filter-mes::-webkit-scrollbar,
        #filter-empresa::-webkit-scrollbar,
        #filter-centro::-webkit-scrollbar {
            width: 4px;
            height: auto;
        }

        #filter-mes::-webkit-scrollbar-thumb,
        #filter-empresa::-webkit-scrollbar-thumb,
        #filter-centro::-webkit-scrollbar-thumb {
            background: #c8d8f0;
            border-radius: 4px;
        }

        .filter-box {
            min-height: 90px;
        }

        /* Tree row styling */
        .tree-proceso-row {
            background-color: #f8fafc !important;
            font-weight: 700 !important;
            cursor: pointer;
            color: #1e293b;
        }
        .tree-producto-row {
            background-color: #ffffff !important;
            color: #64748b;
        }
        .toggle-icon {
            cursor: pointer;
            user-select: none;
            transition: transform 0.2s ease;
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
        .double-header th {
            top: 41px;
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
                    Validar de Calidad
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
                        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
                        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
                        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'
                    ];
                @endphp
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
                        <div class="d-flex flex-wrap gap-1 filter-buttons" id="filter-mes">
                            @foreach($meses as $m)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $m }}">{{ $nombresMeses[$m] ?? $m }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Empresa de Servicio -->
                <div class="col-md-4">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Empresa de Servicio
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="empresa" title="Seleccionar todas">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="empresa" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-empresa">
                            @foreach($empresas as $e)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $e }}" title="{{ $e }}">{{ $e }}</button>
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
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $c }}" title="{{ $c }}">{{ $c }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABLA DE RESULTADOS -->
            <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                <h5 class="fw-bold text-dark mb-0">Volumen de Consumo y Resultado de la Producción según Producto</h5>
                <button id="btn-export-excel" class="btn btn-success text-white py-2 px-3 fs-14 fw-medium rounded hover-bg d-flex align-items-center gap-2">
                    <i class="material-symbols-outlined fs-18">download</i>
                    EXPORTAR
                </button>
            </div>
            <div class="table-responsive border rounded-3">
                <table class="table table-bordered align-middle mb-0" id="tbl-consumo-resultado">
                    <thead>
                        <tr>
                            <th rowspan="2" class="text-start">PRODUCTO</th>
                            <th colspan="6" class="bg-light text-primary fw-bold">CONSUMO</th>
                            <th colspan="6" class="bg-light text-success fw-bold">RESULTADO</th>
                        </tr>
                        <tr class="double-header">
                            <th class="bg-light text-primary">T Can Ppt</th>
                            <th class="bg-light text-primary">CostPpt</th>
                            <th class="bg-light text-primary">Costo KG</th>
                            <th class="bg-light text-primary">T Cant kg</th>
                            <th class="bg-light text-primary">Costo 50 KG</th>
                            <th class="bg-light text-primary">T Cant 50 kg</th>
                            <th class="bg-light text-success">T Can Ppt</th>
                            <th class="bg-light text-success">CostPpt</th>
                            <th class="bg-light text-success">Costo KG</th>
                            <th class="bg-light text-success">T Cant kg</th>
                            <th class="bg-light text-success">Costo 50 KG</th>
                            <th class="bg-light text-success">T Cant 50 kg</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-consumo-resultado">
                        <tr>
                            <td colspan="13" class="text-center py-4 text-muted">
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
                mes: [],
                empresa: [],
                centro: []
            };

            const multiselect = {
                anio: false,
                mes: false,
                empresa: true,
                centro: true
            };

            let cargandoCascada = false;

            // Inicializar estados visuales de multiselect
            Object.keys(multiselect).forEach(key => {
                const $btn = $(`.toggle-multiselect[data-filter="${key}"]`);
                if (multiselect[key]) {
                    $btn.removeClass('text-muted').addClass('text-primary');
                } else {
                    $btn.removeClass('text-primary').addClass('text-muted');
                }
            });

            // Seleccionar todos los centros por defecto
            filtros.centro = [];
            $('#filter-centro .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.centro.push($(this).data('value').toString());
            });

            // Año: el más reciente
            const $primerAnio = $('#filter-anio .btn-filter').first();
            if ($primerAnio.length) {
                $primerAnio.addClass('active');
                filtros.anio.push($primerAnio.data('value').toString());
            }

            // Seleccionar todas las empresas por defecto
            filtros.empresa = [];
            $('#filter-empresa .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.empresa.push($(this).data('value').toString());
            });

            // Cargar datos por primera vez resolviendo la cascada
            actualizarFiltrosCascada(false, true);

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

                    const $container = $(`#filter-${filterId}`);
                    const $activos = $container.find('.btn-filter.active:not(.d-none)');

                    if ($activos.length > 1) {
                        $container.find('.btn-filter').removeClass('active');
                        const $primerElemento = $activos.first();
                        $primerElemento.addClass('active');
                        filtros[filterId] = [$primerElemento.data('value').toString()];

                        const centroCambiado = (filterId === 'centro');
                        actualizarFiltrosCascada(centroCambiado, false);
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

                // Activar selección múltiple automáticamente si limpian
                multiselect[filterId] = true;
                $(`.toggle-multiselect[data-filter="${filterId}"]`).removeClass('text-muted').addClass('text-primary');

                const centroCambiado = (filterId === 'centro');
                const anioCambiado = (filterId === 'anio');
                actualizarFiltrosCascada(centroCambiado, anioCambiado);
            });

            // ACTUALIZACIÓN DE FILTROS EN CASCADA
            function actualizarFiltrosCascada(centroCambiado = false, anioCambiado = false) {
                if (cargandoCascada) return;
                cargandoCascada = true;

                const isAllEmpresas = filtros.empresa.length === $('#filter-empresa .btn-filter').length;
                const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-filtros-dependientes-consumoresultado") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(','),
                        empresa: isAllEmpresas ? '' : filtros.empresa.join(','),
                        centro: isAllCentros ? '' : filtros.centro.join(',')
                    },
                    success: function (resp) {
                        cargandoCascada = false;
                        if (resp.success) {
                            actualizarContenedorFiltro('anio', resp.anios, false);
                            actualizarContenedorFiltro('mes', resp.meses, false, anioCambiado);
                            actualizarContenedorFiltro('empresa', resp.empresas, centroCambiado);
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
                const $tbody = $('#tbody-consumo-resultado');
                $tbody.html(`
                    <tr>
                        <td colspan="13" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            Cargando datos...
                        </td>
                    </tr>
                `);

                const isAllEmpresas = filtros.empresa.length === $('#filter-empresa .btn-filter').length;
                const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-listado-consumo-resultado") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(','),
                        empresa: isAllEmpresas ? '' : filtros.empresa.join(','),
                        centro: isAllCentros ? '' : filtros.centro.join(',')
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
                        <td colspan="13" class="text-center text-danger py-4">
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
                const $tbody = $('#tbody-consumo-resultado');
                $tbody.empty();

                if (!data || data.length === 0) {
                    $tbody.html(`
                        <tr>
                            <td colspan="13" class="text-center text-muted py-4">
                                <i class="material-symbols-outlined fs-4 d-block mb-1">search_off</i>
                                No se encontraron registros para los filtros seleccionados.
                            </td>
                        </tr>
                    `);
                    return;
                }

                // Estructurar los datos en un árbol jerárquico
                const tree = {};

                data.forEach(row => {
                    const proc = (row.tipo_proceso || 'SIN PROCESO').trim();
                    const prodName = (row.producto_nombre || 'SIN NOMBRE').trim();
                    const mov = (row.tipo_movimiento || '').trim().toUpperCase();

                    const cantPpt = parseFloat(row.total_cant_ppt) || 0;
                    const cantKg = parseFloat(row.total_cant_kg) || 0;
                    const costoMat = parseFloat(row.total_costo_material) || 0;

                    if (!tree[proc]) {
                        tree[proc] = {
                            cantPptConsumo: 0, cantKgConsumo: 0, costoMatConsumo: 0,
                            cantPptResultado: 0, cantKgResultado: 0, costoMatResultado: 0,
                            productos: {}
                        };
                    }

                    if (!tree[proc].productos[prodName]) {
                        tree[proc].productos[prodName] = {
                            cantPptConsumo: 0, cantKgConsumo: 0, costoMatConsumo: 0,
                            cantPptResultado: 0, cantKgResultado: 0, costoMatResultado: 0
                        };
                    }

                    const nodeProd = tree[proc].productos[prodName];
                    const nodeProceso = tree[proc];

                    if (mov === 'CONSUMO') {
                        nodeProd.cantPptConsumo += cantPpt;
                        nodeProd.cantKgConsumo += cantKg;
                        nodeProd.costoMatConsumo += costoMat;

                        nodeProceso.cantPptConsumo += cantPpt;
                        nodeProceso.cantKgConsumo += cantKg;
                        nodeProceso.costoMatConsumo += costoMat;
                    } else if (mov === 'RESULTADO') {
                        nodeProd.cantPptResultado += cantPpt;
                        nodeProd.cantKgResultado += cantKg;
                        nodeProd.costoMatResultado += costoMat;

                        nodeProceso.cantPptResultado += cantPpt;
                        nodeProceso.cantKgResultado += cantKg;
                        nodeProceso.costoMatResultado += costoMat;
                    }
                });

                let html = '';
                let procIdx = 0;

                let grandTotalPptConsumo = 0;
                let grandTotalKgConsumo = 0;
                let grandTotalMatConsumo = 0;

                let grandTotalPptResultado = 0;
                let grandTotalKgResultado = 0;
                let grandTotalMatResultado = 0;

                Object.keys(tree).sort().forEach(procName => {
                    const procNode = tree[procName];
                    const procId = 'proc_' + procIdx++;

                    grandTotalPptConsumo += procNode.cantPptConsumo;
                    grandTotalKgConsumo += procNode.cantKgConsumo;
                    grandTotalMatConsumo += procNode.costoMatConsumo;

                    grandTotalPptResultado += procNode.cantPptResultado;
                    grandTotalKgResultado += procNode.cantKgResultado;
                    grandTotalMatResultado += procNode.costoMatResultado;

                    // Cálculos nivel Proceso
                    const costPptConsumo = procNode.cantPptConsumo > 0 ? (procNode.costoMatConsumo / procNode.cantPptConsumo) : 0;
                    const costoKgConsumo = procNode.cantKgConsumo > 0 ? (procNode.costoMatConsumo / procNode.cantKgConsumo) : 0;
                    const costo50KgConsumo = procNode.cantKgConsumo > 0 ? ((procNode.costoMatConsumo * 50) / procNode.cantKgConsumo) : 0;
                    const cant50KgConsumo = procNode.cantKgConsumo / 50;

                    const costPptResultado = procNode.cantPptResultado > 0 ? (procNode.costoMatResultado / procNode.cantPptResultado) : 0;
                    const costoKgResultado = procNode.cantKgResultado > 0 ? (procNode.costoMatResultado / procNode.cantKgResultado) : 0;
                    const costo50KgResultado = procNode.cantKgResultado > 0 ? ((procNode.costoMatResultado * 50) / procNode.cantKgResultado) : 0;
                    const cant50KgResultado = procNode.cantKgResultado / 50;

                    // 1. Fila de PROCESO
                    html += `
                        <tr class="tree-row tree-proceso-row align-middle" data-proc-id="${procId}" data-node-type="proceso" data-proceso="${procName}">
                            <td class="text-start">
                                <span class="toggle-icon me-1 text-primary"><i class="material-symbols-outlined fs-16 align-middle">keyboard_arrow_down</i></span>
                                ${procName}
                            </td>
                            <td class="text-end">${formatNumber(procNode.cantPptConsumo)}</td>
                            <td class="text-end">${formatNumber(costPptConsumo)}</td>
                            <td class="text-end">${formatNumber(costoKgConsumo)}</td>
                            <td class="text-end">${formatNumber(procNode.cantKgConsumo)}</td>
                            <td class="text-end">${formatNumber(costo50KgConsumo)}</td>
                            <td class="text-end">${formatNumber(cant50KgConsumo)}</td>
                            <td class="text-end">${formatNumber(procNode.cantPptResultado)}</td>
                            <td class="text-end">${formatNumber(costPptResultado)}</td>
                            <td class="text-end">${formatNumber(costoKgResultado)}</td>
                            <td class="text-end">${formatNumber(procNode.cantKgResultado)}</td>
                            <td class="text-end">${formatNumber(costo50KgResultado)}</td>
                            <td class="text-end">${formatNumber(cant50KgResultado)}</td>
                        </tr>
                    `;

                    // 2. Filas de PRODUCTO (hijos directos de Proceso)
                    Object.keys(procNode.productos).sort().forEach(prodName => {
                        const prodNode = procNode.productos[prodName];

                        const cpPptCons = prodNode.cantPptConsumo > 0 ? (prodNode.costoMatConsumo / prodNode.cantPptConsumo) : 0;
                        const cKgCons = prodNode.cantKgConsumo > 0 ? (prodNode.costoMatConsumo / prodNode.cantKgConsumo) : 0;
                        const c50Cons = prodNode.cantKgConsumo > 0 ? ((prodNode.costoMatConsumo * 50) / prodNode.cantKgConsumo) : 0;
                        const k50Cons = prodNode.cantKgConsumo / 50;

                        const cpPptRes = prodNode.cantPptResultado > 0 ? (prodNode.costoMatResultado / prodNode.cantPptResultado) : 0;
                        const cKgRes = prodNode.cantKgResultado > 0 ? (prodNode.costoMatResultado / prodNode.cantKgResultado) : 0;
                        const c50Res = prodNode.cantKgResultado > 0 ? ((prodNode.costoMatResultado * 50) / prodNode.cantKgResultado) : 0;
                        const k50Res = prodNode.cantKgResultado / 50;

                        html += `
                            <tr class="tree-row tree-producto-row align-middle child-of-${procId}" 
                                data-node-type="producto" 
                                data-proceso="${procName}" 
                                data-producto="${prodName}"
                                style="cursor: double-click;" title="Doble click para exportar transacciones detalladas">
                                <td class="text-start ps-4">${prodName}</td>
                                <td class="text-end">${prodNode.cantPptConsumo > 0 ? formatNumber(prodNode.cantPptConsumo) : ''}</td>
                                <td class="text-end">${prodNode.cantPptConsumo > 0 ? formatNumber(cpPptCons) : ''}</td>
                                <td class="text-end">${prodNode.cantKgConsumo > 0 ? formatNumber(cKgCons) : ''}</td>
                                <td class="text-end">${prodNode.cantKgConsumo > 0 ? formatNumber(prodNode.cantKgConsumo) : ''}</td>
                                <td class="text-end">${prodNode.cantKgConsumo > 0 ? formatNumber(c50Cons) : ''}</td>
                                <td class="text-end">${prodNode.cantKgConsumo > 0 ? formatNumber(k50Cons) : ''}</td>
                                <td class="text-end">${prodNode.cantPptResultado > 0 ? formatNumber(prodNode.cantPptResultado) : ''}</td>
                                <td class="text-end">${prodNode.cantPptResultado > 0 ? formatNumber(cpPptRes) : ''}</td>
                                <td class="text-end">${prodNode.cantKgResultado > 0 ? formatNumber(cKgRes) : ''}</td>
                                <td class="text-end">${prodNode.cantKgResultado > 0 ? formatNumber(prodNode.cantKgResultado) : ''}</td>
                                <td class="text-end">${prodNode.cantKgResultado > 0 ? formatNumber(c50Res) : ''}</td>
                                <td class="text-end">${prodNode.cantKgResultado > 0 ? formatNumber(k50Res) : ''}</td>
                            </tr>
                        `;
                    });
                });

                // Fila de Total General
                const totalCpPptConsumo = grandTotalPptConsumo > 0 ? (grandTotalMatConsumo / grandTotalPptConsumo) : 0;
                const totalCostoKgConsumo = grandTotalKgConsumo > 0 ? (grandTotalMatConsumo / grandTotalKgConsumo) : 0;
                const totalCosto50KgConsumo = grandTotalKgConsumo > 0 ? ((grandTotalMatConsumo * 50) / grandTotalKgConsumo) : 0;
                const totalCant50KgConsumo = grandTotalKgConsumo / 50;

                const totalCpPptResultado = grandTotalPptResultado > 0 ? (grandTotalMatResultado / grandTotalPptResultado) : 0;
                const totalCostoKgResultado = grandTotalKgResultado > 0 ? (grandTotalMatResultado / grandTotalKgResultado) : 0;
                const totalCosto50KgResultado = grandTotalKgResultado > 0 ? ((grandTotalMatResultado * 50) / grandTotalKgResultado) : 0;
                const totalCant50KgResultado = grandTotalKgResultado / 50;

                html += `
                    <tr class="grand-total-row align-middle text-dark">
                        <td class="text-start">TOTAL GENERAL</td>
                        <td class="text-end">${formatNumber(grandTotalPptConsumo)}</td>
                        <td class="text-end">${formatNumber(totalCpPptConsumo)}</td>
                        <td class="text-end">${formatNumber(totalCostoKgConsumo)}</td>
                        <td class="text-end">${formatNumber(grandTotalKgConsumo)}</td>
                        <td class="text-end">${formatNumber(totalCosto50KgConsumo)}</td>
                        <td class="text-end">${formatNumber(totalCant50KgConsumo)}</td>
                        <td class="text-end">${formatNumber(grandTotalPptResultado)}</td>
                        <td class="text-end">${formatNumber(totalCpPptResultado)}</td>
                        <td class="text-end">${formatNumber(totalCostoKgResultado)}</td>
                        <td class="text-end">${formatNumber(grandTotalKgResultado)}</td>
                        <td class="text-end">${formatNumber(totalCosto50KgResultado)}</td>
                        <td class="text-end">${formatNumber(totalCant50KgResultado)}</td>
                    </tr>
                `;

                $tbody.html(html);
            }

            // GESTIÓN DEL ÁRBOL EN EXPANSIÓN Y CONTRACCIÓN (O(N) performance)
            $(document).on('click', '.tree-proceso-row', function () {
                const $row = $(this);
                const procId = $row.data('proc-id');
                const $icon = $row.find('.toggle-icon i');

                const isExpanded = $icon.text() === 'keyboard_arrow_down';

                if (isExpanded) {
                    // Contraer
                    $icon.text('keyboard_arrow_right');
                    $(`.child-of-${procId}`).addClass('d-none');
                } else {
                    // Expandir
                    $icon.text('keyboard_arrow_down');
                    $(`.child-of-${procId}`).removeClass('d-none');
                }
            });

            // DOBLE CLICK EN UNA FILA PARA EXPORTAR TRANSACCIONES DETALLADAS EN CSV
            $(document).on('dblclick', '.tree-producto-row', function () {
                const $row = $(this);
                const proceso = $row.data('proceso') || '';
                const producto = $row.data('producto') || '';

                descargarDetalleRaw($row, proceso, producto);
            });

            function descargarDetalleRaw($row, proceso, producto) {
                const originalCursor = $row.css('cursor');
                $row.css('cursor', 'wait');

                const isAllEmpresas = filtros.empresa.length === $('#filter-empresa .btn-filter').length;
                const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-detalle-consumo-resultado") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(','),
                        empresa: isAllEmpresas ? '' : filtros.empresa.join(','),
                        centro: isAllCentros ? '' : filtros.centro.join(','),
                        node_proceso: proceso,
                        node_producto: producto
                    },
                    success: function (resp) {
                        $row.css('cursor', originalCursor);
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

                            let filename = 'detalle_consumo_resultado';
                            if (proceso) filename += '_' + proceso.toLowerCase().replace(/\s+/g, '_');
                            if (producto) filename += '_' + producto.toLowerCase().replace(/\s+/g, '_');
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

            // Exportar tabla visible en un CSV compatible con Excel
            $(document).on('click', '#btn-export-excel', function () {
                const rows = [];
                const heads = [];

                heads.push('PRODUCTO;CONSUMO T Can Ppt;CONSUMO CostPpt;CONSUMO Costo KG;CONSUMO T Cant kg;CONSUMO Costo 50 KG;CONSUMO T Cant 50 kg;RESULTADO T Can Ppt;RESULTADO CostPpt;RESULTADO Costo KG;RESULTADO T Cant kg;RESULTADO Costo 50 KG;RESULTADO T Cant 50 kg');

                $('#tbody-consumo-resultado tr:visible').each(function () {
                    const cols = [];
                    $(this).find('td').each(function (idx) {
                        let text = $(this).text().trim();
                        if (idx === 0) {
                            text = text.replace(/^(remove|add|keyboard_arrow_down|keyboard_arrow_right)\s*/g, '').trim();
                        }
                        if (idx >= 1) {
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
                a.download = 'reporte_consumo_resultado_' + new Date().toISOString().slice(0, 10) + '.csv';
                a.click();
                URL.revokeObjectURL(url);
            });
        });
    </script>
@endpush
