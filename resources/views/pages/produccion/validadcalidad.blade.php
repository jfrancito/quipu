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
        .tree-produccion-row {
            background-color: #ffffff !important;
            font-weight: 600 !important;
            cursor: pointer;
            color: #334155;
        }
        .tree-clase2-row {
            background-color: #ffffff !important;
            font-weight: 600 !important;
            cursor: pointer;
            color: #475569;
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
                <div class="col-md-3">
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
                <div class="col-md-3">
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
                <div class="col-md-2">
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
                            @foreach($tiposproceso as $t)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $t }}" title="{{ $t }}">{{ $t }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABLA DE RESULTADOS -->
            <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                <h5 class="fw-bold text-dark mb-0">Detalle de Validar de Calidad</h5>
                <button id="btn-export-excel" class="btn btn-success text-white py-2 px-3 fs-14 fw-medium rounded hover-bg d-flex align-items-center gap-2">
                    <i class="material-symbols-outlined fs-18">download</i>
                    EXPORTAR
                </button>
            </div>
            <div class="table-responsive border rounded-3">
                        <table class="table table-bordered align-middle mb-0" id="tbl-validad-calidad">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="text-start">PROCESO</th>
                                    <th rowspan="2" class="text-start">NRO_PRODUCCION</th>
                                    <th rowspan="2" class="text-start">PRODUCTO.CLASE2</th>
                                    <th rowspan="2" class="text-start">NOM_PRODUCTO</th>
                                    <th colspan="3" class="bg-light text-primary fw-bold">TIPO CONSUMO</th>
                                    <th colspan="3" class="bg-light text-success fw-bold">RESULTADO</th>
                                </tr>
                                <tr class="double-header">
                                    <th class="bg-light text-primary">T Can Ppt</th>
                                    <th class="bg-light text-primary">T Cant kg</th>
                                    <th class="bg-light text-primary">T Cant 50 kg</th>
                                    <th class="bg-light text-success">T Can Ppt</th>
                                    <th class="bg-light text-success">T Cant kg</th>
                                    <th class="bg-light text-success">T Cant 50 kg</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-validad-calidad">
                                <tr>
                                    <td colspan="10" class="text-center py-4 text-muted">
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

            // Establecer valores iniciales por defecto (Mismo comportamiento que Costo Promedio / Rendimiento Detalle)
            // Centro: CHICLAYO
            filtros.centro = [];
            $('#filter-centro .btn-filter').removeClass('active');
            const $btnCentroReset = $('#filter-centro .btn-filter[data-value="CHICLAYO"]');
            if ($btnCentroReset.length) {
                $btnCentroReset.addClass('active');
                filtros.centro.push('CHICLAYO');
            } else {
                filtros.centro.push('CHICLAYO');
            }

            // Tipo Proceso: AÑEJAMIENTO
            filtros.tipoproceso = [];
            $('#filter-tipoproceso .btn-filter').removeClass('active');
            const $btnAnejamientoReset = $('#filter-tipoproceso .btn-filter[data-value="AÑEJAMIENTO"]');
            if ($btnAnejamientoReset.length) {
                $btnAnejamientoReset.addClass('active');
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
                        const anioCambiado = (filterId === 'anio');
                        actualizarFiltrosCascada(centroCambiado, anioCambiado);
                    }
                }
            });

            // Limpiar filtro individual (Select All)
            $(document).on('click', '.clear-filter', function (e) {
                e.stopPropagation();
                const filterId = $(this).data('filter');

                multiselect[filterId] = true;
                $(`.toggle-multiselect[data-filter="${filterId}"]`).removeClass('text-muted').addClass('text-primary');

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

            // ACTUALIZACIÓN DE FILTROS EN CASCADA

            function actualizarFiltrosCascada(centroCambiado = false, anioCambiado = false) {
                if (cargandoCascada) return;
                cargandoCascada = true;

                const isAllEmpresas = filtros.empresa.length === $('#filter-empresa .btn-filter').length;
                const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;
                const isAllTipoprocesos = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-filtros-dependientes-validadcalidad") }}',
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
                            actualizarContenedorFiltro('tipoproceso', resp.tipoproceso, centroCambiado);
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

            // CARGAR DATOS
            function cargarDatos() {
                const $tbody = $('#tbody-validad-calidad');
                $tbody.html(`
                    <tr>
                        <td colspan="10" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            Cargando datos del reporte...
                        </td>
                    </tr>
                `);

                const isAllEmpresas = filtros.empresa.length === $('#filter-empresa .btn-filter').length;
                const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;
                const isAllTipoprocesos = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-listado-validad-calidad") }}',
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
                        <td colspan="10" class="text-center text-danger py-4">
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
                const $tbody = $('#tbody-validad-calidad');
                $tbody.empty();

                if (!data || data.length === 0) {
                    $tbody.html(`
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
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
                    const prodNum = (row.numero_produccion || 'SIN NRO').trim();
                    const clase2 = (row.clase_nombre_2 || 'SIN CLASE').trim();
                    const prodName = (row.producto_nombre || 'SIN NOMBRE').trim();
                    const mov = (row.tipo_movimiento || '').trim().toUpperCase();

                    const cantPpt = parseFloat(row.total_cant_ppt) || 0;
                    const cantKg = parseFloat(row.total_cant_kg) || 0;

                    if (!tree[proc]) {
                        tree[proc] = {
                            cantPptConsumo: 0, cantKgConsumo: 0,
                            cantPptResultado: 0, cantKgResultado: 0,
                            producciones: {}
                        };
                    }

                    if (!tree[proc].producciones[prodNum]) {
                        tree[proc].producciones[prodNum] = {
                            cantPptConsumo: 0, cantKgConsumo: 0,
                            cantPptResultado: 0, cantKgResultado: 0,
                            clases: {}
                        };
                    }

                    if (!tree[proc].producciones[prodNum].clases[clase2]) {
                        tree[proc].producciones[prodNum].clases[clase2] = {
                            cantPptConsumo: 0, cantKgConsumo: 0,
                            cantPptResultado: 0, cantKgResultado: 0,
                            productos: {}
                        };
                    }

                    if (!tree[proc].producciones[prodNum].clases[clase2].productos[prodName]) {
                        tree[proc].producciones[prodNum].clases[clase2].productos[prodName] = {
                            cantPptConsumo: 0, cantKgConsumo: 0,
                            cantPptResultado: 0, cantKgResultado: 0
                        };
                    }

                    const nodeProd = tree[proc].producciones[prodNum].clases[clase2].productos[prodName];
                    const nodeClase = tree[proc].producciones[prodNum].clases[clase2];
                    const nodeProduccion = tree[proc].producciones[prodNum];
                    const nodeProceso = tree[proc];

                    if (mov === 'CONSUMO') {
                        nodeProd.cantPptConsumo += cantPpt;
                        nodeProd.cantKgConsumo += cantKg;

                        nodeClase.cantPptConsumo += cantPpt;
                        nodeClase.cantKgConsumo += cantKg;

                        nodeProduccion.cantPptConsumo += cantPpt;
                        nodeProduccion.cantKgConsumo += cantKg;

                        nodeProceso.cantPptConsumo += cantPpt;
                        nodeProceso.cantKgConsumo += cantKg;
                    } else if (mov === 'RESULTADO') {
                        nodeProd.cantPptResultado += cantPpt;
                        nodeProd.cantKgResultado += cantKg;

                        nodeClase.cantPptResultado += cantPpt;
                        nodeClase.cantKgResultado += cantKg;

                        nodeProduccion.cantPptResultado += cantPpt;
                        nodeProduccion.cantKgResultado += cantKg;

                        nodeProceso.cantPptResultado += cantPpt;
                        nodeProceso.cantKgResultado += cantKg;
                    }
                });

                let html = '';
                let procIdx = 0;

                let grandTotalPptConsumo = 0;
                let grandTotalKgConsumo = 0;
                let grandTotalPptResultado = 0;
                let grandTotalKgResultado = 0;

                const sortedProcesos = Object.keys(tree).sort();

                sortedProcesos.forEach(procName => {
                    procIdx++;
                    const procNode = tree[procName];
                    const procId = `proc-${procIdx}`;

                    grandTotalPptConsumo += procNode.cantPptConsumo;
                    grandTotalKgConsumo += procNode.cantKgConsumo;
                    grandTotalPptResultado += procNode.cantPptResultado;
                    grandTotalKgResultado += procNode.cantKgResultado;

                    // 1. Fila de PROCESO
                    html += `
                        <tr class="tree-row tree-proceso-row align-middle" data-proc-id="${procId}" data-node-type="proceso" data-proceso="${procName}">
                            <td class="ps-2 text-uppercase text-nowrap">
                                <i class="material-symbols-outlined align-middle fs-16 me-1 toggle-icon text-primary">keyboard_arrow_right</i>
                                ${procName}
                            </td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <!-- CONSUMO -->
                            <td class="text-end text-primary fw-bold">${formatNumber(procNode.cantPptConsumo)}</td>
                            <td class="text-end text-primary fw-bold">${formatNumber(procNode.cantKgConsumo)}</td>
                            <td class="text-end text-primary fw-bold">${formatNumber(procNode.cantKgConsumo / 50)}</td>
                            <!-- RESULTADO -->
                            <td class="text-end text-success fw-bold">${formatNumber(procNode.cantPptResultado)}</td>
                            <td class="text-end text-success fw-bold">${formatNumber(procNode.cantKgResultado)}</td>
                            <td class="text-end text-success fw-bold">${formatNumber(procNode.cantKgResultado / 50)}</td>
                        </tr>
                    `;

                    let prodIdx = 0;
                    const sortedProducciones = Object.keys(procNode.producciones).sort();

                    sortedProducciones.forEach(prodNum => {
                        prodIdx++;
                        const prodNode = procNode.producciones[prodNum];
                        const prodId = `${procId}-prod-${prodIdx}`;

                        // 2. Fila de PRODUCCION
                        html += `
                            <tr class="tree-row tree-produccion-row align-middle child-of-${procId}" style="display: none;" data-proc-parent="${procId}" data-prod-id="${prodId}" data-node-type="produccion" data-proceso="${procName}" data-produccion="${prodNum}">
                                <td></td>
                                <td class="ps-3 text-uppercase text-nowrap">
                                    <i class="material-symbols-outlined align-middle fs-16 me-1 toggle-icon text-primary">keyboard_arrow_right</i>
                                    ${prodNum}
                                </td>
                                <td></td>
                                <td></td>
                                <!-- CONSUMO -->
                                <td class="text-end text-primary fw-bold">${formatNumber(prodNode.cantPptConsumo)}</td>
                                <td class="text-end text-primary fw-bold">${formatNumber(prodNode.cantKgConsumo)}</td>
                                <td class="text-end text-primary fw-bold">${formatNumber(prodNode.cantKgConsumo / 50)}</td>
                                <!-- RESULTADO -->
                                <td class="text-end text-success fw-bold">${formatNumber(prodNode.cantPptResultado)}</td>
                                <td class="text-end text-success fw-bold">${formatNumber(prodNode.cantKgResultado)}</td>
                                <td class="text-end text-success fw-bold">${formatNumber(prodNode.cantKgResultado / 50)}</td>
                            </tr>
                        `;

                        let claseIdx = 0;
                        const sortedClases = Object.keys(prodNode.clases).sort();

                        sortedClases.forEach(claseName => {
                            claseIdx++;
                            const claseNode = prodNode.clases[claseName];
                            const claseId = `${prodId}-clase-${claseIdx}`;

                            // 3. Fila de CLASE
                            html += `
                                <tr class="tree-row tree-clase2-row align-middle child-of-${procId} child-of-${prodId}" style="display: none;" data-proc-parent="${procId}" data-prod-parent="${prodId}" data-clase-id="${claseId}" data-node-type="clase2" data-proceso="${procName}" data-produccion="${prodNum}" data-clase2="${claseName}">
                                    <td></td>
                                    <td></td>
                                    <td class="ps-4 text-uppercase text-nowrap">
                                        <i class="material-symbols-outlined align-middle fs-16 me-1 toggle-icon text-primary">keyboard_arrow_right</i>
                                        ${claseName}
                                    </td>
                                    <td></td>
                                    <!-- CONSUMO -->
                                    <td class="text-end text-primary fw-bold">${formatNumber(claseNode.cantPptConsumo)}</td>
                                    <td class="text-end text-primary fw-bold">${formatNumber(claseNode.cantKgConsumo)}</td>
                                    <td class="text-end text-primary fw-bold">${formatNumber(claseNode.cantKgConsumo / 50)}</td>
                                    <!-- RESULTADO -->
                                    <td class="text-end text-success fw-bold">${formatNumber(claseNode.cantPptResultado)}</td>
                                    <td class="text-end text-success fw-bold">${formatNumber(claseNode.cantKgResultado)}</td>
                                    <td class="text-end text-success fw-bold">${formatNumber(claseNode.cantKgResultado / 50)}</td>
                                </tr>
                            `;

                            // 4. Filas de PRODUCTO (Hojas)
                            const sortedProductos = Object.keys(claseNode.productos).sort();
                            sortedProductos.forEach(prodName => {
                                const prodVal = claseNode.productos[prodName];

                                html += `
                                    <tr class="tree-row tree-producto-row align-middle child-of-${procId} child-of-${prodId} child-of-${claseId}" style="display: none;" data-proc-parent="${procId}" data-prod-parent="${prodId}" data-clase-parent="${claseId}" data-node-type="producto" data-proceso="${procName}" data-produccion="${prodNum}" data-clase2="${claseName}" data-producto="${prodName}">
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td class="ps-5 text-nowrap">${prodName}</td>
                                        <!-- CONSUMO -->
                                        <td class="text-end text-primary">${formatNumber(prodVal.cantPptConsumo)}</td>
                                        <td class="text-end text-primary">${formatNumber(prodVal.cantKgConsumo)}</td>
                                        <td class="text-end text-primary">${formatNumber(prodVal.cantKgConsumo / 50)}</td>
                                        <!-- RESULTADO -->
                                        <td class="text-end text-success">${formatNumber(prodVal.cantPptResultado)}</td>
                                        <td class="text-end text-success">${formatNumber(prodVal.cantKgResultado)}</td>
                                        <td class="text-end text-success">${formatNumber(prodVal.cantKgResultado / 50)}</td>
                                    </tr>
                                `;
                            });
                        });
                    });
                });

                // Fila Total General
                html += `
                    <tr class="grand-total-row align-middle sticky-bottom table-secondary" style="bottom: 0;">
                        <td class="ps-2 text-nowrap fw-bold">Total general</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <!-- CONSUMO -->
                        <td class="text-end text-primary fw-bold">${formatNumber(grandTotalPptConsumo)}</td>
                        <td class="text-end text-primary fw-bold">${formatNumber(grandTotalKgConsumo)}</td>
                        <td class="text-end text-primary fw-bold">${formatNumber(grandTotalKgConsumo / 50)}</td>
                        <!-- RESULTADO -->
                        <td class="text-end text-success fw-bold">${formatNumber(grandTotalPptResultado)}</td>
                        <td class="text-end text-success fw-bold">${formatNumber(grandTotalKgResultado)}</td>
                        <td class="text-end text-success fw-bold">${formatNumber(grandTotalKgResultado / 50)}</td>
                    </tr>
                `;

                $tbody.html(html);
            }

            // Click para expandir/colapsar al hacer clic en los procesos, producciones y clases
            $(document).on('click', '#tbody-validad-calidad tr.tree-proceso-row', function (e) {
                if ($(e.target).closest('a, button').length) return;

                const $row = $(this);
                const procId = $row.data('proc-id');
                const $icon = $row.find('.toggle-icon');

                if ($icon.text().trim() === 'keyboard_arrow_right') {
                    $icon.text('keyboard_arrow_down');
                    $('.tree-produccion-row.child-of-' + procId).show();
                } else {
                    $icon.text('keyboard_arrow_right');
                    $('.child-of-' + procId).hide();
                    $('.child-of-' + procId).find('.toggle-icon').text('keyboard_arrow_right');
                }
            });

            $(document).on('click', '#tbody-validad-calidad tr.tree-produccion-row', function (e) {
                if ($(e.target).closest('a, button').length) return;

                const $row = $(this);
                const prodId = $row.data('prod-id');
                const $icon = $row.find('.toggle-icon');

                if ($icon.text().trim() === 'keyboard_arrow_right') {
                    $icon.text('keyboard_arrow_down');
                    $('.tree-clase2-row.child-of-' + prodId).show();
                } else {
                    $icon.text('keyboard_arrow_right');
                    $('.child-of-' + prodId).hide();
                    $('.child-of-' + prodId).find('.toggle-icon').text('keyboard_arrow_right');
                }
            });

            $(document).on('click', '#tbody-validad-calidad tr.tree-clase2-row', function (e) {
                if ($(e.target).closest('a, button').length) return;

                const $row = $(this);
                const claseId = $row.data('clase-id');
                const $icon = $row.find('.toggle-icon');

                if ($icon.text().trim() === 'keyboard_arrow_right') {
                    $icon.text('keyboard_arrow_down');
                    $('.tree-producto-row.child-of-' + claseId).show();
                } else {
                    $icon.text('keyboard_arrow_right');
                    $('.child-of-' + claseId).hide();
                }
            });

            // Doble click para exportar el detalle
            $(document).on('dblclick', '#tbody-validad-calidad tr', function () {
                const $row = $(this);
                if ($row.hasClass('grand-total-row')) {
                    descargarDetalleExcel('', '', '', '', $row);
                    return;
                }

                const nodeType = $row.data('node-type');
                if (!nodeType) return;

                const proceso = $row.data('proceso') || '';
                const produccion = $row.data('produccion') || '';
                const clase2 = $row.data('clase2') || '';
                const producto = $row.data('producto') || '';

                descargarDetalleExcel(proceso, produccion, clase2, producto, $row);
            });

            function descargarDetalleExcel(proceso, produccion, clase2, producto, $row) {
                const originalCursor = $row.css('cursor');
                $row.css('cursor', 'wait');

                const isAllEmpresas = filtros.empresa.length === $('#filter-empresa .btn-filter').length;
                const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;
                const isAllTipoprocesos = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-detalle-validad-calidad") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(','),
                        empresa: isAllEmpresas ? '' : filtros.empresa.join(','),
                        centro: isAllCentros ? '' : filtros.centro.join(','),
                        tipoproceso: isAllTipoprocesos ? '' : filtros.tipoproceso.join(','),
                        node_proceso: proceso,
                        node_produccion: produccion,
                        node_clase2: clase2,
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

                            let filename = 'detalle_validad';
                            if (proceso) filename += '_' + proceso.toLowerCase().replace(/\s+/g, '_');
                            if (produccion) filename += '_' + produccion.toLowerCase().replace(/\s+/g, '_');
                            if (clase2) filename += '_' + clase2.toLowerCase().replace(/\s+/g, '_');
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

            // Exportar tabla visible
            $(document).on('click', '#btn-export-excel', function () {
                const rows = [];
                const heads = [];

                heads.push('PROCESO;NRO_PRODUCCION;PRODUCTO.CLASE2;NOM_PRODUCTO;TIPO CONSUMO T Can Ppt;TIPO CONSUMO T Cant kg;TIPO CONSUMO T Cant 50 kg;RESULTADO T Can Ppt;RESULTADO T Cant kg;RESULTADO T Cant 50 kg');

                $('#tbody-validad-calidad tr:visible').each(function () {
                    const cols = [];
                    $(this).find('td').each(function (idx) {
                        let text = $(this).text().trim();
                        if (idx < 3) {
                            text = text.replace(/^(remove|add|keyboard_arrow_down|keyboard_arrow_right)\s*/g, '').trim();
                        }
                        if (idx >= 4) {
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
                a.download = 'reporte_validad_calidad_' + new Date().toISOString().slice(0, 10) + '.csv';
                a.click();
                URL.revokeObjectURL(url);
            });
        });
    </script>
@endpush
