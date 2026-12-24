@extends('layouts.app')
@section('title', 'Resultado de Producción')
@section('page-title', 'Resultado de Producción')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Resultado de Producción</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Resultado de Producción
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
        }
        .filter-scroll::-webkit-scrollbar {
            height: 4px;
        }
        .filter-scroll::-webkit-scrollbar-thumb {
            background: #c8d8f0;
            border-radius: 4px;
        }
        /* Empresa: scroll VERTICAL — cada chip en su propia línea */
        #filter-empresa {
            flex-direction: column !important;
            flex-wrap: nowrap !important;
            overflow-x: hidden !important;
            overflow-y: auto !important;
            max-height: 130px;
            align-items: flex-start;
            padding-right: 4px;
            padding-bottom: 0;
        }
        #filter-empresa .btn-filter {
            width: 100% !important;     /* ancho completo de la cajita */
            text-align: left;
        }
        #filter-empresa::-webkit-scrollbar {
            width: 4px;
            height: auto;
        }
        #filter-empresa::-webkit-scrollbar-thumb {
            background: #c8d8f0;
            border-radius: 4px;
        }
        /* Centro, Tipo Proceso y Cliente: scroll VERTICAL — mostrando 2 ítems */
        #filter-centro, #filter-tipoproceso, #filter-cliente {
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
        #filter-centro .btn-filter, #filter-tipoproceso .btn-filter, #filter-cliente .btn-filter {
            width: 100% !important;
            text-align: left;
            flex-shrink: 0;
        }
        #filter-centro::-webkit-scrollbar, #filter-tipoproceso::-webkit-scrollbar, #filter-cliente::-webkit-scrollbar {
            width: 4px;
            height: auto;
        }
        #filter-centro::-webkit-scrollbar-thumb, #filter-tipoproceso::-webkit-scrollbar-thumb, #filter-cliente::-webkit-scrollbar-thumb {
            background: #c8d8f0;
            border-radius: 4px;
        }
        /* Que todos los filter-box tengan el mismo alto mínimo */
        .filter-box {
            min-height: 90px;
        }
        /* Filas de centros clickeables */
        .center-row {
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .center-row:hover {
            background-color: #f1f5f9 !important;
        }
        /* Cabecera del modal */
        #modal-detalle-produccion .modal-header {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%) !important;
            color: #fff !important;
        }

        /* Pivot tree styles */
        .tree-cliente-row {
            background-color: #f8fafc !important;
            font-weight: 700 !important;
            cursor: pointer;
        }
        .tree-centro-row {
            background-color: #ffffff !important;
            font-weight: 600 !important;
            cursor: pointer;
        }
        .tree-subfamilia-row {
            background-color: #ffffff !important;
            font-weight: 600 !important;
            cursor: pointer;
        }
        .tree-unidad-row {
            background-color: #ffffff !important;
        }
        .subtotal-subfamilia-row {
            background-color: #fdfdfd !important;
            font-weight: 600 !important;
            color: #475569 !important;
            border-bottom: 1px dashed #cbd5e1 !important;
        }
        .subtotal-centro-row {
            background-color: #f8fafc !important;
            font-weight: 700 !important;
            color: #1e293b !important;
            border-bottom: 1px solid #94a3b8 !important;
        }
        .subtotal-cliente-row {
            background-color: #f1f5f9 !important;
            font-weight: 700 !important;
            color: #0f172a !important;
            border-top: 1px solid #94a3b8 !important;
            border-bottom: 2px solid #64748b !important;
        }
        .grand-total-row {
            font-weight: 800 !important;
            background-color: #cbd5e1 !important;
            color: #0f172a !important;
            border-bottom: 3px double #475569 !important;
        }
        .toggle-icon {
            user-select: none;
            transition: transform 0.2s ease;
        }
        .toggle-icon:hover {
            transform: scale(1.15);
        }
    </style>
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">

            {{-- Encabezado --}}
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">precision_manufacturing</i>
                    Resultado de Producción
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

            {{-- Filtros fila 1 --}}
            <div class="row mb-4 align-items-stretch g-2">

                {{-- Filtro Año --}}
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
                                <button class="btn btn-outline-primary btn-sm btn-filter"
                                    data-value="{{ $a->anio }}">{{ $a->anio }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Empresa de Servicio --}}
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
                                <button class="btn btn-outline-primary btn-sm btn-filter"
                                    data-value="{{ $e->empresa_servicio_nombre }}"
                                    title="{{ $e->empresa_servicio_nombre }}">{{ $e->empresa_servicio_nombre }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Centro --}}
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
                                <button class="btn btn-outline-primary btn-sm btn-filter"
                                    data-value="{{ $c->centro_nombre }}"
                                    title="{{ $c->centro_nombre }}">{{ $c->centro_nombre }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Tipo Proceso --}}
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
                                <button class="btn btn-outline-primary btn-sm btn-filter"
                                    data-value="{{ $t->tipo_proceso }}"
                                    title="{{ $t->tipo_proceso }}">{{ $t->tipo_proceso }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Cliente --}}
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
                            @foreach($clientes as $cl)
                                <button class="btn btn-outline-primary btn-sm btn-filter"
                                    data-value="{{ $cl->cliente_nombre }}"
                                    title="{{ $cl->cliente_nombre }}">{{ $cl->cliente_nombre }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

            </div>

            {{-- Tabla de resultados --}}
            <div class="d-flex justify-content-between align-items-center mb-3 mt-3">
                <h5 class="text-secondary fw-bold mb-0">Detalle de Resultado por Producción</h5>
                <button id="btn-export-produccion" class="btn btn-success btn-sm shadow-sm">
                    <i class="material-symbols-outlined align-middle fs-6">download</i> EXPORTAR
                </button>
            </div>

            <div class="table-responsive">
                <table id="tbl-resultado-produccion" class="table table-hover align-middle fs-13 mb-0">
                    <thead class="table-dark sticky-top">
                        <tr>
                            <th>Mes</th>
                            <th>Centro</th>
                            <th class="text-end" style="width: 20%;">T P Seco 01</th>
                            <th class="text-end" style="width: 20%;">T Incorp kg</th>
                            <th class="text-end" style="width: 20%;">Suma de TCosto</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-resultado-produccion">
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                <i class="material-symbols-outlined fs-4 d-block mb-1">filter_list</i>
                                Seleccione un filtro para cargar los datos
                              </td>
                          </tr>
                    </tbody>
                </table>
            </div>

            {{-- Filtro Fila 2: Mes (Ingresos) - Afecta solo a la tabla RESULTADO PRODUCCION (INGRESOS) --}}
            <div class="row mb-4 mt-5 pt-4 border-top align-items-stretch g-2">
                <div class="col-md-12">
                    <div class="filter-box p-2 border rounded h-100 d-flex flex-column" style="min-height: auto;">
                        <h6 class="filter-title mb-2 flex-shrink-0">Mes (Ingresos) <small class="text-muted fw-normal fs-12 ms-1">(Afecta solo a la tabla RESULTADO PRODUCCION (INGRESOS))</small>
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="mes" title="Seleccionar todos">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="mes" title="Selección múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-mes">
                            <button class="btn btn-outline-primary btn-sm btn-filter" data-value="1">Ene</button>
                            <button class="btn btn-outline-primary btn-sm btn-filter" data-value="2">Feb</button>
                            <button class="btn btn-outline-primary btn-sm btn-filter" data-value="3">Mar</button>
                            <button class="btn btn-outline-primary btn-sm btn-filter" data-value="4">Abr</button>
                            <button class="btn btn-outline-primary btn-sm btn-filter" data-value="5">May</button>
                            <button class="btn btn-outline-primary btn-sm btn-filter" data-value="6">Jun</button>
                            <button class="btn btn-outline-primary btn-sm btn-filter" data-value="7">Jul</button>
                            <button class="btn btn-outline-primary btn-sm btn-filter" data-value="8">Ago</button>
                            <button class="btn btn-outline-primary btn-sm btn-filter" data-value="9">Sep</button>
                            <button class="btn btn-outline-primary btn-sm btn-filter" data-value="10">Oct</button>
                            <button class="btn btn-outline-primary btn-sm btn-filter" data-value="11">Nov</button>
                            <button class="btn btn-outline-primary btn-sm btn-filter" data-value="12">Dic</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tabla de resultados 2: RESULTADO PRODUCCION (INGRESOS) --}}
            <div class="d-flex justify-content-between align-items-center mb-3 mt-3">
                <h5 class="text-secondary fw-bold mb-0">RESULTADO PRODUCCION (INGRESOS)</h5>
                <button id="btn-export-ingresos" class="btn btn-success btn-sm shadow-sm">
                    <i class="material-symbols-outlined align-middle fs-6">download</i> EXPORTAR
                </button>
            </div>

            <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                <table id="tbl-resultado-ingresos" class="table table-hover align-middle fs-13 mb-0">
                    <thead class="table-dark sticky-top">
                        <tr>
                            <th>CLIENTE</th>
                            <th>CENTRO</th>
                            <th>PRODUCTO.Sub Familia</th>
                            <th>UNIDAD</th>
                            <th class="text-end" style="width: 15%;">T Res Ppt</th>
                            <th class="text-end" style="width: 12%;">Cost Ppt</th>
                            <th class="text-end" style="width: 15%;">T Cost Res</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-resultado-ingresos">
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="material-symbols-outlined fs-4 d-block mb-1">filter_list</i>
                                Seleccione un filtro para cargar los datos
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
        // ============================================================
        // ESTADO DE FILTROS
        // ============================================================
        const filtros = {
            anio       : [],
            empresa    : [],
            centro     : [],
            tipoproceso: [],
            cliente    : [],
            mes        : []
        };

        const multiselect = {
            anio       : false,
            empresa    : true,
            centro     : true,
            tipoproceso: true,
            cliente    : true,
            mes        : false
        };

        // ============================================================
        // UTILIDADES
        // ============================================================
        function formatNumber(v, dec = 2) {
            const n = parseFloat(v);
            return isNaN(n) ? '0.00' : n.toLocaleString('es-PE', { minimumFractionDigits: dec, maximumFractionDigits: dec });
        }

        // ============================================================
        // FILTROS — BOTONES TIPO CHIP
        // ============================================================
        $(document).on('click', '.btn-filter', function () {
            const $btn     = $(this);
            const filterId = $btn.closest('.filter-buttons').attr('id').replace('filter-', '');
            const valor    = $btn.data('value').toString();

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
            if (filterId === 'mes') {
                cargarDatosIngresos();
            } else {
                actualizarFiltrosCascada(centroCambiado);
            }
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
                    if (filterId === 'mes') {
                        cargarDatosIngresos();
                    } else {
                        actualizarFiltrosCascada(centroCambiado);
                    }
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
            $(`#filter-${filterId} .btn-filter:not(.d-none)`).each(function() {
                $(this).addClass('active');
                nuevosValores.push($(this).data('value').toString());
            });

            filtros[filterId] = nuevosValores;
            
            const centroCambiado = (filterId === 'centro');
            if (filterId === 'mes') {
                cargarDatosIngresos();
            } else {
                actualizarFiltrosCascada(centroCambiado);
            }
        });

        // ============================================================
        // ACTUALIZACIÓN DE FILTROS EN CASCADA (DEPENDIENTES)
        // ============================================================
        let cargandoCascada = false;

        function actualizarFiltrosCascada(centroCambiado = false) {
            if (cargandoCascada) return;
            cargandoCascada = true;

            const isAllEmpresas = filtros.empresa.length === $('#filter-empresa .btn-filter').length;
            const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;
            const isAllTipoprocesos = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;
            const isAllClientes = filtros.cliente.length === $('#filter-cliente .btn-filter').length;

            $.ajax({
                url: '{{ url("/ajax-filtros-dependientes-produccion") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    anio: filtros.anio.join(','),
                    empresa: isAllEmpresas ? '' : filtros.empresa.join(','),
                    centro: isAllCentros ? '' : filtros.centro.join(','),
                    tipoproceso: isAllTipoprocesos ? '' : filtros.tipoproceso.join(','),
                    cliente: isAllClientes ? '' : filtros.cliente.join(',')
                },
                success: function (resp) {
                    cargandoCascada = false;
                    if (resp.success) {
                        actualizarContenedorFiltro('empresa', resp.empresas, centroCambiado);
                        actualizarContenedorFiltro('centro', resp.centros, false);
                        actualizarContenedorFiltro('tipoproceso', resp.tiposproceso, centroCambiado);
                        actualizarContenedorFiltro('cliente', resp.clientes, centroCambiado);
                    }
                    cargarDatos();
                    cargarDatosIngresos();
                },
                error: function () {
                    cargandoCascada = false;
                    cargarDatos();
                    cargarDatosIngresos();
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
                        if (!filtros[filterId].includes(val)) {
                            filtros[filterId].push(val);
                        }
                    }
                } else {
                    $btn.addClass('d-none');
                    if ($btn.hasClass('active')) {
                        $btn.removeClass('active');
                    }
                    filtros[filterId] = filtros[filterId].filter(v => v !== val);
                }
            });
        }

        // ============================================================
        // CARGA DE DATOS AJAX (INGRESOS - SEGUNDA TABLA)
        // ============================================================
        function cargarDatosIngresos() {
            const $tbody = $('#tbody-resultado-ingresos');

            $tbody.html(`
                <tr>
                    <td colspan="7" class="text-center py-4">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        Cargando datos de ingresos...
                    </td>
                </tr>
            `);

            $.ajax({
                url: '{{ url("/ajax-listado-resultado-ingresos") }}',
                method: 'POST',
                data: {
                    _token      : '{{ csrf_token() }}',
                    anio        : filtros.anio.join(','),
                    empresa     : filtros.empresa.join(','),
                    centro      : filtros.centro.join(','),
                    tipoproceso : filtros.tipoproceso.join(','),
                    cliente     : filtros.cliente.join(','),
                    mes         : filtros.mes.join(',')
                },
                success: function (resp) {
                    if (resp.success) {
                        renderTablaIngresos(resp.data);
                    } else {
                        mostrarErrorIngresos($tbody, 'Error al obtener los datos de ingresos');
                    }
                },
                error: function (xhr) {
                    mostrarErrorIngresos($tbody, xhr.responseJSON?.message ?? 'Error de conexión');
                }
            });
        }

        function renderTablaIngresos(data) {
            const $tbody = $('#tbody-resultado-ingresos');
            $tbody.empty();

            if (!data || data.length === 0) {
                $tbody.html(`
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <i class="material-symbols-outlined fs-4 d-block mb-1">search_off</i>
                            No hay datos para los filtros seleccionados
                        </td>
                    </tr>
                `);
                return;
            }

            // 1. Agrupar datos en árbol jerárquico
            const tree = {};
            data.forEach(item => {
                const cli = item.cliente_nombre || 'SIN CLIENTE';
                const cen = item.centro_nombre || 'SIN CENTRO';
                const sub = item.subfamilia_nombre || 'SIN SUBFAMILIA';
                const uni = item.unidad_medida || 'SIN UNIDAD';
                const cant = parseFloat(item.total_cantidad_producto) || 0;
                const costo = parseFloat(item.total_costo_total_material) || 0;

                if (!tree[cli]) {
                    tree[cli] = {
                        name: cli,
                        cant: 0,
                        costo: 0,
                        centros: {}
                    };
                }
                tree[cli].cant += cant;
                tree[cli].costo += costo;

                if (!tree[cli].centros[cen]) {
                    tree[cli].centros[cen] = {
                        name: cen,
                        cant: 0,
                        costo: 0,
                        subfamilias: {}
                    };
                }
                tree[cli].centros[cen].cant += cant;
                tree[cli].centros[cen].costo += costo;

                if (!tree[cli].centros[cen].subfamilias[sub]) {
                    tree[cli].centros[cen].subfamilias[sub] = {
                        name: sub,
                        cant: 0,
                        costo: 0,
                        unidades: []
                    };
                }
                tree[cli].centros[cen].subfamilias[sub].cant += cant;
                tree[cli].centros[cen].subfamilias[sub].costo += costo;

                tree[cli].centros[cen].subfamilias[sub].unidades.push({
                    name: uni,
                    cant: cant,
                    costo: costo
                });
            });

            // 2. Renderizar filas en orden
            let html = '';
            let cliIdx = 0;
            let grandTotalCant = 0;
            let grandTotalCosto = 0;

            const sortedClientes = Object.keys(tree).sort();

            sortedClientes.forEach(cliName => {
                cliIdx++;
                const cliNode = tree[cliName];
                const cliId = `cli-${cliIdx}`;

                grandTotalCant += cliNode.cant;
                grandTotalCosto += cliNode.costo;

                const cliCostAvg = cliNode.cant > 0 ? (cliNode.costo / cliNode.cant) : 0;

                // Fila CLIENTE (Nivel 1)
                html += `
                    <tr class="tree-row tree-cliente tree-cliente-row align-middle" data-cli-id="${cliId}" data-node-type="cliente" data-cliente="${cliName}" style="cursor: pointer;">
                        <td class="ps-2 text-uppercase text-dark text-nowrap">
                            <i class="material-symbols-outlined align-middle fs-16 me-1 toggle-icon text-primary" style="cursor:pointer; user-select:none;">keyboard_arrow_right</i>
                            ${cliName}
                        </td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td class="text-end text-primary fw-bold text-nowrap">${formatNumber(cliNode.cant)}</td>
                        <td class="text-end text-success fw-bold text-nowrap">${formatNumber(cliCostAvg)}</td>
                        <td class="text-end text-danger fw-bold text-nowrap">${formatNumber(cliNode.costo)}</td>
                    </tr>
                `;

                let cenIdx = 0;
                const sortedCentros = Object.keys(cliNode.centros).sort();

                sortedCentros.forEach(cenName => {
                    cenIdx++;
                    const cenNode = cliNode.centros[cenName];
                    const cenId = `${cliId}-cen-${cenIdx}`;
                    
                    const cenCostAvg = cenNode.cant > 0 ? (cenNode.costo / cenNode.cant) : 0;

                    // Fila CENTRO (Nivel 2)
                    html += `
                        <tr class="tree-row tree-centro tree-centro-row align-middle" data-cli-parent="${cliId}" data-cen-id="${cenId}" data-node-type="centro" data-cliente="${cliName}" data-centro="${cenName}" style="cursor: pointer;">
                            <td></td>
                            <td class="ps-3 text-uppercase text-dark text-nowrap">
                                <i class="material-symbols-outlined align-middle fs-16 me-1 toggle-icon text-primary" style="cursor:pointer; user-select:none;">keyboard_arrow_right</i>
                                ${cenName}
                            </td>
                            <td></td>
                            <td></td>
                            <td class="text-end text-primary fw-bold text-nowrap">${formatNumber(cenNode.cant)}</td>
                            <td class="text-end text-success fw-bold text-nowrap">${formatNumber(cenCostAvg)}</td>
                            <td class="text-end text-danger fw-bold text-nowrap">${formatNumber(cenNode.costo)}</td>
                        </tr>
                    `;

                    let subIdx = 0;
                    const sortedSubfamilias = Object.keys(cenNode.subfamilias).sort();

                    sortedSubfamilias.forEach(subName => {
                        subIdx++;
                        const subNode = cenNode.subfamilias[subName];
                        const subId = `${cenId}-sub-${subIdx}`;
                        
                        const subCostAvg = subNode.cant > 0 ? (subNode.costo / subNode.cant) : 0;

                        // Fila Sub Familia (Nivel 3)
                        html += `
                            <tr class="tree-row tree-subfamilia tree-subfamilia-row align-middle" data-cli-parent="${cliId}" data-cen-parent="${cenId}" data-sub-id="${subId}" data-node-type="subfamilia" data-cliente="${cliName}" data-centro="${cenName}" data-subfamilia="${subName}" style="cursor: pointer;">
                                <td></td>
                                <td></td>
                                <td class="ps-4 text-uppercase text-dark text-nowrap">
                                    <i class="material-symbols-outlined align-middle fs-16 me-1 toggle-icon text-primary" style="cursor:pointer; user-select:none;">keyboard_arrow_right</i>
                                    ${subName}
                                </td>
                                <td></td>
                                <td class="text-end text-primary fw-semibold text-nowrap">${formatNumber(subNode.cant)}</td>
                                <td class="text-end text-success fw-semibold text-nowrap">${formatNumber(subCostAvg)}</td>
                                <td class="text-end text-danger fw-semibold text-nowrap">${formatNumber(subNode.costo)}</td>
                            </tr>
                        `;

                        // Filas UNIDAD (hojas, Nivel 4)
                        subNode.unidades.forEach(uniNode => {
                            const costAvg = uniNode.cant > 0 ? (uniNode.costo / uniNode.cant) : 0;
                            html += `
                                <tr class="tree-row tree-unidad tree-unidad-row align-middle" data-cli-parent="${cliId}" data-cen-parent="${cenId}" data-sub-parent="${subId}" data-node-type="unidad" data-cliente="${cliName}" data-centro="${cenName}" data-subfamilia="${subName}" data-unidad="${uniNode.name}" style="cursor: pointer;">
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td class="ps-5 text-secondary text-nowrap">${uniNode.name}</td>
                                    <td class="text-end text-primary fw-medium text-nowrap">${formatNumber(uniNode.cant)}</td>
                                    <td class="text-end text-success fw-medium text-nowrap">${formatNumber(costAvg)}</td>
                                    <td class="text-end text-danger fw-medium text-nowrap">${formatNumber(uniNode.costo)}</td>
                                </tr>
                            `;
                        });
                    });
                });
            });

            // Fila Total General
            const grandCostAvg = grandTotalCant > 0 ? (grandTotalCosto / grandTotalCant) : 0;
            html += `
                <tr class="grand-total-row fw-bold table-secondary align-middle sticky-bottom" style="bottom: 0;">
                    <td class="ps-2 text-nowrap">Total general</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td class="text-end text-primary text-nowrap">${formatNumber(grandTotalCant)}</td>
                    <td class="text-end text-success text-nowrap">${formatNumber(grandCostAvg)}</td>
                    <td class="text-end text-danger text-nowrap">${formatNumber(grandTotalCosto)}</td>
                </tr>
            `;

            $tbody.html(html);

            // Nodos cargados totalmente expandidos por defecto
            actualizarVisibilidadFilas();
        }

        function mostrarErrorIngresos($tbody, msg) {
            $tbody.html(`
                <tr>
                    <td colspan="7" class="text-center text-danger py-4">
                        <i class="material-symbols-outlined fs-4 d-block mb-1">error</i>
                        ${msg}
                    </td>
                </tr>
            `);
        }

        // Lógica de visibilidad jerárquica reactiva
        function actualizarVisibilidadFilas() {
            $('#tbody-resultado-ingresos tr').each(function() {
                const $row = $(this);

                // El total general y las filas cliente siempre se muestran
                if ($row.hasClass('grand-total-row') || $row.hasClass('tree-cliente')) {
                    $row.show();
                    return;
                }

                const cliParent = $row.attr('data-cli-parent');
                const cenParent = $row.attr('data-cen-parent');
                const subParent = $row.attr('data-sub-parent');

                let visible = true;

                // Verificar cliente
                if (cliParent) {
                    const $cliHeader = $(`.tree-cliente[data-cli-id="${cliParent}"]`);
                    const cliExpanded = $cliHeader.find('.toggle-icon').text().trim() === 'keyboard_arrow_down';
                    if (!cliExpanded) {
                        visible = false;
                    }
                }

                // Verificar centro
                if (visible && cenParent) {
                    const $cenHeader = $(`.tree-centro[data-cen-id="${cenParent}"]`);
                    const cenExpanded = $cenHeader.find('.toggle-icon').text().trim() === 'keyboard_arrow_down';
                    if (!cenExpanded) {
                        visible = false;
                    }
                }

                // Verificar subfamilia
                if (visible && subParent) {
                    const $subHeader = $(`.tree-subfamilia[data-sub-id="${subParent}"]`);
                    const subExpanded = $subHeader.find('.toggle-icon').text().trim() === 'keyboard_arrow_down';
                    if (!subExpanded) {
                        visible = false;
                    }
                }

                if (visible) {
                    $row.show();
                } else {
                    $row.hide();
                }
            });
        }

        // Manejador click para expandir/colapsar al hacer clic en las filas cabeceras de árbol
        $(document).on('click', '#tbody-resultado-ingresos tr.tree-cliente, #tbody-resultado-ingresos tr.tree-centro, #tbody-resultado-ingresos tr.tree-subfamilia', function(e) {
            if ($(e.target).closest('a, button').length) return;

            const $icon = $(this).find('.toggle-icon');
            if ($icon.length) {
                if ($icon.text().trim() === 'keyboard_arrow_down') {
                    $icon.text('keyboard_arrow_right');
                } else {
                    $icon.text('keyboard_arrow_down');
                }
                actualizarVisibilidadFilas();
            }
        });

        // Manejador doble click para exportar el detalle completo de transacciones (toda la data)
        $(document).on('dblclick', '#tbody-resultado-ingresos tr', function () {
            const $row = $(this);
            // Si es la fila de total general, descargamos todo
            if ($row.hasClass('grand-total-row')) {
                descargarDetalleIngresosExcel('', '', '', '', $row);
                return;
            }

            const nodeType = $row.data('node-type');
            if (!nodeType) return; // Ignorar si no tiene tipo (ej: fila de error o vacía)

            const cliente = $row.data('cliente') || '';
            const centro = $row.data('centro') || '';
            const subfamilia = $row.data('subfamilia') || '';
            const unidad = $row.data('unidad') || '';

            descargarDetalleIngresosExcel(cliente, centro, subfamilia, unidad, $row);
        });

        function descargarDetalleIngresosExcel(cliente, centro, subfamilia, unidad, $row) {
            const originalCursor = $row.css('cursor');
            $row.css('cursor', 'wait');

            $.ajax({
                url: '{{ url("/ajax-detalle-ingresos") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    anio: filtros.anio.join(','),
                    empresa: filtros.empresa.join(','),
                    tipoproceso: filtros.tipoproceso.join(','),
                    cliente: filtros.cliente.join(','),
                    centro: filtros.centro.join(','),
                    mes: filtros.mes.join(','),
                    node_cliente: cliente,
                    node_centro: centro,
                    node_subfamilia: subfamilia,
                    node_unidad: unidad
                },
                success: function (resp) {
                    $row.css('cursor', originalCursor);
                    if (resp.success && resp.data.length > 0) {
                        const keys = Object.keys(resp.data[0]);
                        const heads = keys.map(key => {
                            return key
                                .replace(/_/g, ' ')
                                .replace(/\b\w/g, c => c.toUpperCase());
                        });

                        const rows = [];
                        resp.data.forEach(row => {
                            const cols = keys.map(key => {
                                let val = row[key];
                                if (val === null || val === undefined) {
                                    return '';
                                }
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

                        // Generación de nombre descriptivo
                        let filename = 'detalle_ingresos';
                        if (cliente) filename += '_' + cliente.toLowerCase().replace(/\s+/g, '_');
                        if (centro) filename += '_' + centro.toLowerCase().replace(/\s+/g, '_');
                        if (subfamilia) filename += '_' + subfamilia.toLowerCase().replace(/\s+/g, '_');
                        if (unidad) filename += '_' + unidad.toLowerCase().replace(/\s+/g, '_');
                        filename += '_' + new Date().toISOString().slice(0,10) + '.csv';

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

        // EXPORTAR TABLA INGRESOS (visibles y formateados)
        $(document).on('click', '#btn-export-ingresos', function () {
            const rows  = [];
            const heads = [];

            $('#tbl-resultado-ingresos thead tr th').each(function () {
                heads.push($(this).text().trim());
            });

            $('#tbody-resultado-ingresos tr:visible').each(function () {
                const cols = [];
                $(this).find('td').each(function (idx) {
                    let text = $(this).text().trim();
                    if (idx < 3) {
                        text = text.replace(/^(remove|add|keyboard_arrow_down|keyboard_arrow_right)\s*/g, '').trim();
                    }
                    cols.push(text);
                });
                if (cols.length > 1) rows.push(cols.join(';'));
            });

            if (!rows.length) { alert('No hay datos para exportar.'); return; }

            const bom  = '\uFEFF';
            const csv  = bom + heads.join(';') + '\n' + rows.join('\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url  = URL.createObjectURL(blob);
            const a    = document.createElement('a');
            a.href     = url;
            a.download = 'resultado_produccion_ingresos_' + new Date().toISOString().slice(0,10) + '.csv';
            a.click();
            URL.revokeObjectURL(url);
        });

        // ============================================================
        // CARGA DE DATOS AJAX
        // ============================================================
        function cargarDatos() {
            const $tbody = $('#tbody-resultado-produccion');

            $tbody.html(`
                <tr>
                    <td colspan="5" class="text-center py-4">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        Cargando datos...
                    </td>
                </tr>
            `);

            $.ajax({
                url: '{{ url("/ajax-listado-resultado-produccion") }}',
                method: 'POST',
                data: {
                    _token      : '{{ csrf_token() }}',
                    anio        : filtros.anio.join(','),
                    empresa     : filtros.empresa.join(','),
                    centro      : filtros.centro.join(','),
                    tipoproceso : filtros.tipoproceso.join(','),
                    cliente     : filtros.cliente.join(',')
                },
                success: function (resp) {
                    if (resp.success) {
                        renderTabla(resp.data);
                    } else {
                        mostrarError($tbody, 'Error al obtener los datos');
                    }
                },
                error: function (xhr) {
                    mostrarError($tbody, xhr.responseJSON?.message ?? 'Error de conexión');
                }
            });
        }

        // ============================================================
        // RENDER DE TABLA (ESTRUCTURA DE EXPANDIBLES PIVOTADA)
        // ============================================================
        function renderTabla(data) {
            const $tbody = $('#tbody-resultado-produccion');
            $tbody.empty();

            if (!data || data.length === 0) {
                $tbody.html(`
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            <i class="material-symbols-outlined fs-4 d-block mb-1">search_off</i>
                            No hay datos para los filtros seleccionados
                        </td>
                    </tr>
                `);
                return;
            }

            // Agrupar datos por Mes
            const groups = {};
            data.forEach(row => {
                const mesKey = row.mes_numero;
                if (!groups[mesKey]) {
                    groups[mesKey] = {
                        mes_nombre: row.mes_nombre,
                        mes_numero: row.mes_numero,
                        centros: []
                    };
                }
                groups[mesKey].centros.push(row);
            });

            let grandTotalSeco = 0;
            let grandTotalIncorp = 0;
            let grandTotalCosto = 0;

            // Ordenar los meses de forma ascendente
            const sortedMonthKeys = Object.keys(groups).sort((a, b) => parseInt(a) - parseInt(b));

            sortedMonthKeys.forEach(monthKey => {
                const group = groups[monthKey];
                
                let monthTotalSeco = 0;
                let monthTotalIncorp = 0;
                let monthTotalCosto = 0;

                // Primero calculamos los totales del mes
                group.centros.forEach(row => {
                    monthTotalSeco += parseFloat(row.t_p_seco_01) || 0;
                    monthTotalIncorp += parseFloat(row.t_incorp_kg) || 0;
                    monthTotalCosto += parseFloat(row.suma_tcosto) || 0;
                });

                // 1. Fila de Encabezado de Mes (Expandible - Contraido por defecto con Totales en línea)
                $tbody.append(`
                    <tr class="month-header table-light border-bottom fw-bold text-dark" data-month="${group.mes_numero}" style="cursor: pointer;">
                        <td>
                            <i class="material-symbols-outlined align-middle fs-5 me-1 toggle-icon">keyboard_arrow_right</i>
                            ${group.mes_nombre}
                        </td>
                        <td></td>
                        <td class="text-end text-dark">${formatNumber(monthTotalSeco)}</td>
                        <td class="text-end text-dark">${formatNumber(monthTotalIncorp)}</td>
                        <td class="text-end text-dark">${formatNumber(monthTotalCosto)}</td>
                    </tr>
                `);

                // 2. Filas de Centros bajo este Mes (Ocultas por defecto)
                group.centros.forEach(row => {
                    const seco = parseFloat(row.t_p_seco_01) || 0;
                    const incorp = parseFloat(row.t_incorp_kg) || 0;
                    const costo = parseFloat(row.suma_tcosto) || 0;

                    $tbody.append(`
                        <tr class="center-row" data-parent-month="${group.mes_numero}" title="Doble click para descargar detalle en Excel" style="display: none;">
                            <td></td>
                            <td class="ps-3 text-secondary fw-semibold">${row.centro_nombre ?? ''}</td>
                            <td class="text-end fw-semibold text-primary">${formatNumber(seco)}</td>
                            <td class="text-end fw-semibold text-success">${formatNumber(incorp)}</td>
                            <td class="text-end fw-semibold text-danger">${formatNumber(costo)}</td>
                        </tr>
                    `);
                });

                grandTotalSeco += monthTotalSeco;
                grandTotalIncorp += monthTotalIncorp;
                grandTotalCosto += monthTotalCosto;
            });

            // 4. Fila de Total General
            $tbody.append(`
                <tr class="grand-total-row fw-bold table-secondary">
                    <td colspan="2" class="ps-2">Total general</td>
                    <td class="text-end text-dark">${formatNumber(grandTotalSeco)}</td>
                    <td class="text-end text-dark">${formatNumber(grandTotalIncorp)}</td>
                    <td class="text-end text-dark">${formatNumber(grandTotalCosto)}</td>
                </tr>
            `);
        }

        // ============================================================
        // EVENTO DOBLE CLICK EN FILA DE CENTRO (DESCARGAR EXCEL DETALLE)
        // ============================================================
        // ============================================================
        // EVENTO DOBLE CLICK EN FILA (DESCARGAR EXCEL DETALLE)
        // ============================================================
        $(document).on('dblclick', '#tbody-resultado-produccion tr', function () {
            const $row = $(this);
            
            if ($row.hasClass('grand-total-row')) {
                descargarDetalleExcel('', '', 'Total General', $row);
                return;
            }
            
            if ($row.hasClass('month-header')) {
                const monthId = $row.data('month');
                const mesNombre = $row.find('td').first().text().replace(/add|remove|keyboard_arrow_down|keyboard_arrow_right/g, '').trim();
                descargarDetalleExcel(monthId, '', mesNombre, $row);
                return;
            }
            
            if ($row.hasClass('center-row')) {
                const centro = $row.find('td').eq(1).text().trim();
                const monthId = $row.data('parent-month');
                // Buscar nombre del mes a partir de su header correspondiente
                const mesNombre = $(`.month-header[data-month="${monthId}"] td`).first().text().replace(/add|remove|keyboard_arrow_down|keyboard_arrow_right/g, '').trim();
                descargarDetalleExcel(monthId, centro, mesNombre, $row);
                return;
            }
        });

        function descargarDetalleExcel(monthId, centro, mesNombre, $row) {
            // Cambiar cursor para indicar que está procesando
            const originalCursor = $row.css('cursor');
            $row.css('cursor', 'wait');

            $.ajax({
                url: '{{ url("/ajax-detalle-produccion") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    anio: filtros.anio.join(','),
                    empresa: filtros.empresa.join(','),
                    tipoproceso: filtros.tipoproceso.join(','),
                    cliente: filtros.cliente.join(','),
                    centro: centro || filtros.centro.join(','),
                    mes_numero: monthId
                },
                success: function (resp) {
                    $row.css('cursor', originalCursor);
                    if (resp.success && resp.data.length > 0) {
                        // Obtener todas las columnas devueltas por la base de datos de manera dinámica
                        const keys = Object.keys(resp.data[0]);

                        // Crear cabeceras más amigables (ej. "tipo_proceso" -> "Tipo Proceso")
                        const heads = keys.map(key => {
                            return key
                                .replace(/_/g, ' ')
                                .replace(/\b\w/g, c => c.toUpperCase());
                        });

                        const rows = [];
                        resp.data.forEach(row => {
                            const cols = keys.map(key => {
                                let val = row[key];
                                if (val === null || val === undefined) {
                                    return '';
                                }
                                val = String(val);
                                // Escapar textos que contengan punto y coma, comillas o saltos de línea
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
                        
                        const centroStr = centro ? centro.toLowerCase().replace(/\s+/g, '_') : 'todos';
                        const mesStr = mesNombre ? mesNombre.toLowerCase().replace(/\s+/g, '_') : 'todos';
                        a.download = `detalle_produccion_${centroStr}_${mesStr}_${new Date().toISOString().slice(0,10)}.csv`;
                        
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

        // ============================================================
        // EVENTO PARA EXPANDIR / COLAPSAR MESES
        // ============================================================
        $(document).on('click', '.month-header', function (e) {
            // Evitar colapsar si hace dblclick o similar
            const monthId = $(this).data('month');
            const $childRows = $(`.center-row[data-parent-month="${monthId}"]`);
            const $icon = $(this).find('.toggle-icon');

            if ($childRows.is(':visible')) {
                $childRows.fadeOut(100);
                $icon.text('keyboard_arrow_right');
            } else {
                $childRows.fadeIn(100);
                $icon.text('keyboard_arrow_down');
            }
        });

        function mostrarError($tbody, msg) {
            $tbody.html(`
                <tr>
                    <td colspan="5" class="text-center text-danger py-4">
                        <i class="material-symbols-outlined fs-4 d-block mb-1">error</i>
                        ${msg}
                    </td>
                </tr>
            `);
        }

        // ============================================================
        // EXPORTAR
        // ============================================================
        $('#btn-export-produccion').on('click', function () {
            const rows  = [];
            const heads = [];

            $('#tbl-resultado-produccion thead tr th').each(function () {
                heads.push($(this).text().trim());
            });

            $('#tbody-resultado-produccion tr').each(function () {
                const cols = [];
                $(this).find('td').each(function (idx) {
                    let text = $(this).text().trim();
                    if (idx === 0) {
                        text = text.replace(/keyboard_arrow_down|keyboard_arrow_right/g, '').trim();
                    }
                    cols.push(text);
                });
                if (cols.length > 1) rows.push(cols.join(';'));
            });

            if (!rows.length) { alert('No hay datos para exportar.'); return; }

            const bom  = '\uFEFF';
            const csv  = bom + heads.join(';') + '\n' + rows.join('\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url  = URL.createObjectURL(blob);
            const a    = document.createElement('a');
            a.href     = url;
            a.download = 'resultado_produccion_' + new Date().toISOString().slice(0,10) + '.csv';
            a.click();
            URL.revokeObjectURL(url);
        });

        // ============================================================
        // INICIO — Preselecciones por defecto
        // ============================================================
        $(function () {
            // Mes (Ingresos): solo el mes actual por defecto
            const currentMonth = (new Date().getMonth() + 1).toString();
            $('#filter-mes .btn-filter').each(function () {
                const val = $(this).data('value').toString();
                if (val === currentMonth) {
                    $(this).addClass('active');
                    filtros.mes.push(val);
                }
            });

            // Empresa: todas
            $('#filter-empresa .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.empresa.push($(this).data('value').toString());
            });

            // Centro: CHICLAYO
            const $chiclayo = $('#filter-centro .btn-filter').filter(function () {
                return $(this).data('value').toString().toUpperCase() === 'CHICLAYO';
            });
            const $defaultCentro = $chiclayo.length ? $chiclayo : $('#filter-centro .btn-filter').first();
            $defaultCentro.addClass('active');
            filtros.centro.push($defaultCentro.data('value').toString());

            // Tipo de Proceso: todos
            $('#filter-tipoproceso .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.tipoproceso.push($(this).data('value').toString());
            });

            // Cliente: todos
            $('#filter-cliente .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.cliente.push($(this).data('value').toString());
            });

            // Año: el más reciente
            const $primerAnio = $('#filter-anio .btn-filter').first();
            if ($primerAnio.length) {
                $primerAnio.addClass('active');
                filtros.anio.push($primerAnio.data('value').toString());
                actualizarFiltrosCascada();
            }
        });
    </script>
@endpush
