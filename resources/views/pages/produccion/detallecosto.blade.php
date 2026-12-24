@extends('layouts.app')
@section('title', 'Detalle de Costo')
@section('page-title', 'Detalle de Costo')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Detalle de Costo</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Detalle de Costo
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
        #filter-clase2,
        #filter-marca,
        #filter-tipoproceso,
        #filter-clase,
        #filter-tipo {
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
        #filter-clase2 .btn-filter,
        #filter-marca .btn-filter,
        #filter-tipoproceso .btn-filter,
        #filter-clase .btn-filter,
        #filter-tipo .btn-filter {
            width: 100% !important;
            text-align: left;
            flex-shrink: 0;
            cursor: pointer;
        }

        .filter-box {
            min-height: 90px;
        }

        /* Tree row styling */
        .tree-producto-row {
            background-color: #f8fafc !important;
            font-weight: 700 !important;
            cursor: pointer;
            color: #1e293b;
        }
        .tree-proceso-row {
            background-color: #f1f5f9 !important;
            font-weight: 600 !important;
            cursor: pointer;
            color: #334155;
        }
        .tree-centro-row {
            background-color: #ffffff !important;
            color: #475569;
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
        #tbl-detalle-costo th:first-child,
        #tbl-detalle-costo td:first-child {
            width: 350px;
            min-width: 350px;
            max-width: 350px;
            white-space: normal;
            word-break: break-word;
        }
        #tbl-detalle-costo th:nth-child(2),
        #tbl-detalle-costo td:nth-child(2) {
            width: 180px;
            min-width: 180px;
            max-width: 180px;
            white-space: normal;
            word-break: break-word;
        }
        #tbl-detalle-costo th:nth-child(3),
        #tbl-detalle-costo td:nth-child(3) {
            width: 150px;
            min-width: 150px;
            max-width: 150px;
            white-space: normal;
            word-break: break-word;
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
                    Detalle de Costo
                </h4>
                <div class="d-flex gap-2 align-items-center">
                    <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill h-100 d-flex align-items-center">
                        <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                    </span>
                </div>
            </div>

            <!-- Fila 1 de Filtros -->
            <div class="row align-items-stretch g-3 mb-3">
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

                <!-- Clase 2 -->
                <div class="col-md-3">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Clase 2
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="clase2" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="clase2" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-clase2">
                            @foreach($clases2 as $c)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $c }}" title="{{ $c }}">{{ $c }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Marca -->
                <div class="col-md-3">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Marca
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="marca" title="Seleccionar todas">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="marca" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-marca">
                            @foreach($marcas as $ma)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $ma }}" title="{{ $ma }}">{{ $ma }}</button>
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
            </div>

            <!-- Fila 2 de Filtros -->
            <div class="row align-items-stretch g-3 mb-4">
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
                            @foreach($meses as $m)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $m }}">{{ $m }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Clase -->
                <div class="col-md-3">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Clase
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="clase" title="Seleccionar todas">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="clase" title="Selección múltiple">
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

                <!-- Tipo -->
                <div class="col-md-3">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0">Tipo
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="tipo" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="tipo" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-tipo">
                            @foreach($tipos as $ti)
                                <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $ti }}" title="{{ $ti }}">{{ $ti }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABLA DE RESULTADOS -->
            <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                <h5 class="fw-bold text-dark mb-0">Detalle de Costo</h5>
                <button id="btn-export-excel" class="btn btn-success text-white py-2 px-3 fs-14 fw-medium rounded hover-bg d-flex align-items-center gap-2">
                    <i class="material-symbols-outlined fs-18">download</i>
                    EXPORTAR
                </button>
            </div>
            <div class="table-responsive border rounded-3">
                <table class="table table-bordered align-middle mb-0" id="tbl-detalle-costo">
                    <thead>
                        <!-- Se generará dinámicamente en JavaScript -->
                    </thead>
                    <tbody id="tbody-detalle-costo">
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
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
                clase2: [],
                marca: [],
                tipoproceso: [],
                clase: [],
                tipo: []
            };

            const multiselect = {
                anio: false,
                mes: false,
                empresa: true,
                clase2: true,
                marca: true,
                tipoproceso: true,
                clase: false,
                tipo: false
            };

            let cargandoCascada = false;
            let currentDays = []; // Días que figuran en los datos actuales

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

            // Mes: el más reciente
            const $ultimoMes = $('#filter-mes .btn-filter').last();
            if ($ultimoMes.length) {
                $ultimoMes.addClass('active');
                filtros.mes.push($ultimoMes.data('value').toString());
            }

            // Empresa: todas
            $('#filter-empresa .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.empresa.push($(this).data('value').toString());
            });

            // Clase 2: todas
            $('#filter-clase2 .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.clase2.push($(this).data('value').toString());
            });

            // Marca: todas
            $('#filter-marca .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.marca.push($(this).data('value').toString());
            });

            // Tipo de Proceso: todos
            $('#filter-tipoproceso .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.tipoproceso.push($(this).data('value').toString());
            });

            // Clase: ARROZ por defecto
            $('#filter-clase .btn-filter').removeClass('active');
            const $btnClaseDef = $('#filter-clase .btn-filter[data-value="ARROZ"]');
            if ($btnClaseDef.length) {
                $btnClaseDef.addClass('active');
                filtros.clase.push('ARROZ');
            } else {
                const $firstClase = $('#filter-clase .btn-filter').first();
                if ($firstClase.length) {
                    $firstClase.addClass('active');
                    filtros.clase.push($firstClase.data('value').toString());
                }
            }

            // Tipo: RESULTADO por defecto
            $('#filter-tipo .btn-filter').removeClass('active');
            const $btnTipoDef = $('#filter-tipo .btn-filter[data-value="RESULTADO"]');
            if ($btnTipoDef.length) {
                $btnTipoDef.addClass('active');
                filtros.tipo.push('RESULTADO');
            } else {
                const $firstTipo = $('#filter-tipo .btn-filter').first();
                if ($firstTipo.length) {
                    $firstTipo.addClass('active');
                    filtros.tipo.push($firstTipo.data('value').toString());
                }
            }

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

                const anioCambiado = (filterId === 'anio');
                actualizarFiltrosCascada(false, anioCambiado);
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

                        actualizarFiltrosCascada(false, false);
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

                const anioCambiado = (filterId === 'anio');
                actualizarFiltrosCascada(false, anioCambiado);
            });

            // ACTUALIZACIÓN DE FILTROS EN CASCADA
            function actualizarFiltrosCascada(centroCambiado = false, anioCambiado = false) {
                if (cargandoCascada) return;
                cargandoCascada = true;

                const isAllEmpresas = filtros.empresa.length === $('#filter-empresa .btn-filter').length;
                const isAllClases2 = filtros.clase2.length === $('#filter-clase2 .btn-filter').length;
                const isAllMarcas = filtros.marca.length === $('#filter-marca .btn-filter').length;
                const isAllTiposproceso = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;
                const isAllClases = filtros.clase.length === $('#filter-clase .btn-filter').length;
                const isAllTipos = filtros.tipo.length === $('#filter-tipo .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-filtros-dependientes-detallecosto") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(','),
                        empresa: isAllEmpresas ? '' : filtros.empresa.join(','),
                        clase2: isAllClases2 ? '' : filtros.clase2.join(','),
                        marca: isAllMarcas ? '' : filtros.marca.join(','),
                        tipoproceso: isAllTiposproceso ? '' : filtros.tipoproceso.join(','),
                        clase: isAllClases ? '' : filtros.clase.join(','),
                        tipo: isAllTipos ? '' : filtros.tipo.join(',')
                    },
                    success: function (resp) {
                        cargandoCascada = false;
                        if (resp.success) {
                            actualizarContenedorFiltro('anio', resp.anios, false);
                            actualizarContenedorFiltro('mes', resp.meses, false, anioCambiado);
                            actualizarContenedorFiltro('empresa', resp.empresas, false);
                            actualizarContenedorFiltro('clase2', resp.clases2, false);
                            actualizarContenedorFiltro('marca', resp.marcas, false);
                            actualizarContenedorFiltro('tipoproceso', resp.tipoproceso, false);
                            actualizarContenedorFiltro('clase', resp.clases, false);
                            actualizarContenedorFiltro('tipo', resp.tipos, false);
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
                const $tbody = $('#tbody-detalle-costo');
                $tbody.html(`
                    <tr>
                        <td colspan="4" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            Cargando datos...
                        </td>
                    </tr>
                `);

                const isAllEmpresas = filtros.empresa.length === $('#filter-empresa .btn-filter').length;
                const isAllClases2 = filtros.clase2.length === $('#filter-clase2 .btn-filter').length;
                const isAllMarcas = filtros.marca.length === $('#filter-marca .btn-filter').length;
                const isAllTiposproceso = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;
                const isAllClases = filtros.clase.length === $('#filter-clase .btn-filter').length;
                const isAllTipos = filtros.tipo.length === $('#filter-tipo .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-listado-detalle-costo") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(','),
                        empresa: isAllEmpresas ? '' : filtros.empresa.join(','),
                        clase2: isAllClases2 ? '' : filtros.clase2.join(','),
                        marca: isAllMarcas ? '' : filtros.marca.join(','),
                        tipoproceso: isAllTiposproceso ? '' : filtros.tipoproceso.join(','),
                        clase: isAllClases ? '' : filtros.clase.join(','),
                        tipo: isAllTipos ? '' : filtros.tipo.join(',')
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
                        <td colspan="4" class="text-center text-danger py-4">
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
                const $tbody = $('#tbody-detalle-costo');
                $tbody.empty();

                if (!data || data.length === 0) {
                    $('#tbl-detalle-costo thead').html(`
                        <tr>
                            <th class="text-start">NOM_PRODUCTO</th>
                            <th class="text-start">PROCESO</th>
                            <th class="text-start">CENTRO</th>
                        </tr>
                    `);
                    $tbody.html(`
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">
                                <i class="material-symbols-outlined fs-4 d-block mb-1">search_off</i>
                                No se encontraron registros para los filtros seleccionados.
                            </td>
                        </tr>
                    `);
                    return;
                }

                // Estructurar los datos en un árbol jerárquico
                const tree = {};
                const uniqueDays = new Set();

                data.forEach(row => {
                    const prodName = (row.producto_nombre || 'SIN NOMBRE').trim();
                    const proc = (row.tipo_proceso || 'SIN PROCESO').trim();
                    const centro = (row.centro_nombre || 'SIN CENTRO').trim();
                    const dia = parseInt(row.dia) || 1;
                    const costo = parseFloat(row.total_costo) || 0;
                    const cantPpt = parseFloat(row.total_cant_ppt) || 0;

                    uniqueDays.add(dia);

                    if (!tree[prodName]) {
                        tree[prodName] = {
                            costoDia: {}, cantPptDia: {},
                            procesos: {}
                        };
                    }

                    if (!tree[prodName].procesos[proc]) {
                        tree[prodName].procesos[proc] = {
                            costoDia: {}, cantPptDia: {},
                            centros: {}
                        };
                    }

                    if (!tree[prodName].procesos[proc].centros[centro]) {
                        tree[prodName].procesos[proc].centros[centro] = {
                            costoDia: {}, cantPptDia: {}
                        };
                    }

                    // Acumular
                    const nodeProd = tree[prodName];
                    const nodeProc = tree[prodName].procesos[proc];
                    const nodeCentro = tree[prodName].procesos[proc].centros[centro];

                    // Centro
                    nodeCentro.costoDia[dia] = (nodeCentro.costoDia[dia] || 0) + costo;
                    nodeCentro.cantPptDia[dia] = (nodeCentro.cantPptDia[dia] || 0) + cantPpt;

                    // Proceso
                    nodeProc.costoDia[dia] = (nodeProc.costoDia[dia] || 0) + costo;
                    nodeProc.cantPptDia[dia] = (nodeProc.cantPptDia[dia] || 0) + cantPpt;

                    // Producto
                    nodeProd.costoDia[dia] = (nodeProd.costoDia[dia] || 0) + costo;
                    nodeProd.cantPptDia[dia] = (nodeProd.cantPptDia[dia] || 0) + cantPpt;
                });

                const sortedDays = Array.from(uniqueDays).sort((a, b) => a - b);
                currentDays = sortedDays; // Guardar días actuales para la exportación

                // 1. Renderizar cabecera de la tabla
                let theadHtml = `
                    <tr>
                        <th rowspan="2" class="text-start">NOM_PRODUCTO</th>
                        <th rowspan="2" class="text-start">PROCESO</th>
                        <th rowspan="2" class="text-start">CENTRO</th>
                        <th colspan="${sortedDays.length}" class="bg-light text-primary fw-bold">DÍAS</th>
                        <th rowspan="2" class="bg-light text-primary fw-bold">TOTAL</th>
                    </tr>
                    <tr class="double-header">
                `;
                sortedDays.forEach(d => {
                    theadHtml += `<th class="bg-light text-primary">${d}</th>`;
                });
                theadHtml += `</tr>`;
                $('#tbl-detalle-costo thead').html(theadHtml);

                let html = '';
                let prodIdx = 0;

                // Totales generales por día
                const grandTotalCostoDia = {};
                const grandTotalPptDia = {};
                sortedDays.forEach(d => {
                    grandTotalCostoDia[d] = 0;
                    grandTotalPptDia[d] = 0;
                });

                Object.keys(tree).sort().forEach(prodName => {
                    const prodNode = tree[prodName];
                    const prodId = 'prod_' + prodIdx++;

                    sortedDays.forEach(d => {
                        grandTotalCostoDia[d] += (prodNode.costoDia[d] || 0);
                        grandTotalPptDia[d] += (prodNode.cantPptDia[d] || 0);
                    });

                    const prodCostoSum = Object.values(prodNode.costoDia).reduce((a, b) => a + b, 0);
                    const prodPptSum = Object.values(prodNode.cantPptDia).reduce((a, b) => a + b, 0);
                    const prodTotalRatio = prodPptSum > 0 ? (prodCostoSum / prodPptSum) : null;

                    // Fila de nivel 1: NOM_PRODUCTO
                    html += `
                        <tr class="tree-row tree-producto-row align-middle" data-prod-id="${prodId}" data-node-type="producto" data-producto="${prodName}">
                            <td class="text-start">
                                <span class="toggle-icon me-1 text-primary"><i class="material-symbols-outlined fs-16 align-middle">keyboard_arrow_right</i></span>
                                ${prodName}
                            </td>
                            <td></td>
                            <td></td>
                    `;
                    sortedDays.forEach(d => {
                        const val = prodNode.cantPptDia[d] > 0 ? (prodNode.costoDia[d] / prodNode.cantPptDia[d]) : null;
                        html += `<td class="text-end fw-bold text-dark">${formatNumber(val)}</td>`;
                    });
                    html += `<td class="text-end fw-bold text-primary">${formatNumber(prodTotalRatio)}</td>`;
                    html += `</tr>`;

                    let procIdx = 0;
                    Object.keys(prodNode.procesos).sort().forEach(procName => {
                        const procNode = prodNode.procesos[procName];
                        const procId = prodId + '_proc_' + procIdx++;

                        const procCostoSum = Object.values(procNode.costoDia).reduce((a, b) => a + b, 0);
                        const procPptSum = Object.values(procNode.cantPptDia).reduce((a, b) => a + b, 0);
                        const procTotalRatio = procPptSum > 0 ? (procCostoSum / procPptSum) : null;

                        // Fila de nivel 2: PROCESO (inicia colapsada con d-none)
                        html += `
                            <tr class="tree-row tree-proceso-row align-middle child-of-${prodId} d-none" data-proc-id="${procId}" data-node-type="proceso" data-producto="${prodName}" data-proceso="${procName}">
                                <td></td>
                                <td class="text-start ps-3">
                                    <span class="toggle-icon me-1 text-primary"><i class="material-symbols-outlined fs-16 align-middle">keyboard_arrow_right</i></span>
                                    ${procName}
                                </td>
                                <td></td>
                        `;
                        sortedDays.forEach(d => {
                            const val = procNode.cantPptDia[d] > 0 ? (procNode.costoDia[d] / procNode.cantPptDia[d]) : null;
                            html += `<td class="text-end fw-medium text-dark">${formatNumber(val)}</td>`;
                        });
                        html += `<td class="text-end fw-medium text-primary">${formatNumber(procTotalRatio)}</td>`;
                        html += `</tr>`;

                        // Fila de nivel 3: CENTRO (hojas finales - inicia colapsada con d-none)
                        Object.keys(procNode.centros).sort().forEach(centroName => {
                            const centroNode = procNode.centros[centroName];

                            const centroCostoSum = Object.values(centroNode.costoDia).reduce((a, b) => a + b, 0);
                            const centroPptSum = Object.values(centroNode.cantPptDia).reduce((a, b) => a + b, 0);
                            const centroTotalRatio = centroPptSum > 0 ? (centroCostoSum / centroPptSum) : null;

                            html += `
                                <tr class="tree-row tree-centro-row align-middle child-of-${prodId} child-of-${procId} d-none" 
                                    data-node-type="centro" 
                                    data-producto="${prodName}" 
                                    data-proceso="${procName}"
                                    data-centro="${centroName}"
                                    style="cursor: double-click;" title="Doble click para exportar transacciones detalladas">
                                    <td></td>
                                    <td></td>
                                    <td class="text-start">${centroName}</td>
                            `;
                            sortedDays.forEach(d => {
                                const val = centroNode.cantPptDia[d] > 0 ? (centroNode.costoDia[d] / centroNode.cantPptDia[d]) : null;
                                html += `<td class="text-end">${formatNumber(val)}</td>`;
                            });
                            html += `<td class="text-end fw-semibold text-primary">${formatNumber(centroTotalRatio)}</td>`;
                            html += `</tr>`;
                        });
                    });
                });



                $tbody.html(html);
            }

            // GESTIÓN DEL ÁRBOL EN EXPANSIÓN Y CONTRACCIÓN (O(N))
            $(document).on('click', '.tree-producto-row', function () {
                const $row = $(this);
                const prodId = $row.data('prod-id');
                const $icon = $row.find('.toggle-icon i');

                const isExpanded = $icon.text() === 'keyboard_arrow_down';

                if (isExpanded) {
                    $icon.text('keyboard_arrow_right');
                    // Ocultar todos los procesos e hijos de este producto
                    $(`.child-of-${prodId}`).addClass('d-none');
                    // Reiniciar también los íconos de procesos hijos
                    $(`.child-of-${prodId}.tree-proceso-row`).find('.toggle-icon i').text('keyboard_arrow_right');
                } else {
                    $icon.text('keyboard_arrow_down');
                    // Mostrar procesos de este producto
                    $(`.child-of-${prodId}.tree-proceso-row`).removeClass('d-none');
                }
            });

            $(document).on('click', '.tree-proceso-row', function () {
                const $row = $(this);
                const procId = $row.data('proc-id');
                const $icon = $row.find('.toggle-icon i');

                const isExpanded = $icon.text() === 'keyboard_arrow_down';

                if (isExpanded) {
                    $icon.text('keyboard_arrow_right');
                    $(`.child-of-${procId}`).addClass('d-none');
                } else {
                    $icon.text('keyboard_arrow_down');
                    $(`.child-of-${procId}`).removeClass('d-none');
                }
            });

            // DOBLE CLICK EN UNA FILA PARA EXPORTAR DETALLE RAW (CSV)
            $(document).on('dblclick', '.tree-centro-row', function () {
                const $row = $(this);
                const producto = $row.data('producto') || '';
                const proceso = $row.data('proceso') || '';
                const centro = $row.data('centro') || '';

                descargarDetalleRaw($row, producto, proceso, centro);
            });

            function descargarDetalleRaw($row, producto, proceso, centro) {
                const originalCursor = $row.css('cursor');
                $row.css('cursor', 'wait');

                const isAllEmpresas = filtros.empresa.length === $('#filter-empresa .btn-filter').length;
                const isAllClases2 = filtros.clase2.length === $('#filter-clase2 .btn-filter').length;
                const isAllMarcas = filtros.marca.length === $('#filter-marca .btn-filter').length;
                const isAllTiposproceso = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;
                const isAllClases = filtros.clase.length === $('#filter-clase .btn-filter').length;
                const isAllTipos = filtros.tipo.length === $('#filter-tipo .btn-filter').length;

                $.ajax({
                    url: '{{ url("/ajax-detalle-detalle-costo") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        anio: filtros.anio.join(','),
                        mes: filtros.mes.join(','),
                        empresa: isAllEmpresas ? '' : filtros.empresa.join(','),
                        clase2: isAllClases2 ? '' : filtros.clase2.join(','),
                        marca: isAllMarcas ? '' : filtros.marca.join(','),
                        tipoproceso: isAllTiposproceso ? '' : filtros.tipoproceso.join(','),
                        clase: isAllClases ? '' : filtros.clase.join(','),
                        tipo: isAllTipos ? '' : filtros.tipo.join(','),
                        node_producto: producto,
                        node_proceso: proceso,
                        node_centro: centro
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

                            let filename = 'detalle_costos_raw';
                            if (producto) filename += '_' + producto.toLowerCase().replace(/\s+/g, '_');
                            if (proceso) filename += '_' + proceso.toLowerCase().replace(/\s+/g, '_');
                            if (centro) filename += '_' + centro.toLowerCase().replace(/\s+/g, '_');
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

                let header = 'PRODUCTO;PROCESO;CENTRO';
                currentDays.forEach(d => {
                    header += ';DIA_' + d;
                });
                header += ';TOTAL';
                heads.push(header);

                $('#tbody-detalle-costo tr:visible').each(function () {
                    const cols = [];
                    $(this).find('td').each(function (idx) {
                        let text = $(this).text().trim();
                        if (idx < 3) {
                            text = text.replace(/^(remove|add|keyboard_arrow_down|keyboard_arrow_right)\s*/g, '').trim();
                        } else {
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
                a.download = 'reporte_detalle_costos_' + new Date().toISOString().slice(0, 10) + '.csv';
                a.click();
                URL.revokeObjectURL(url);
            });
        });
    </script>
@endpush
