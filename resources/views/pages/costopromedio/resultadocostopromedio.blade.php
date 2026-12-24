@extends('layouts.app')
@section('title', 'Costo Promedio')
@section('page-title', 'Costo Promedio')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Costo Promedio</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Costo Promedio
            </li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <style>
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
        /* Centro, Tipo Proceso, Clase y Cliente: scroll VERTICAL */
        #filter-centro, #filter-tipoproceso, #filter-clase, #filter-cliente {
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
        #filter-centro .btn-filter, #filter-tipoproceso .btn-filter, #filter-clase .btn-filter, #filter-cliente .btn-filter {
            width: 100% !important;
            text-align: left;
            flex-shrink: 0;
        }
        #filter-centro::-webkit-scrollbar, #filter-tipoproceso::-webkit-scrollbar, #filter-clase::-webkit-scrollbar, #filter-cliente::-webkit-scrollbar {
            width: 4px;
            height: auto;
        }
        #filter-centro::-webkit-scrollbar-thumb, #filter-tipoproceso::-webkit-scrollbar-thumb, #filter-clase::-webkit-scrollbar-thumb, #filter-cliente::-webkit-scrollbar-thumb {
            background: #c8d8f0;
            border-radius: 4px;
        }
        /* Año y Mes: scroll HORIZONTAL explícito */
        #filter-anio, #filter-mes {
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            overflow-x: auto !important;
            overflow-y: hidden !important;
        }
        #filter-anio .btn-filter, #filter-mes .btn-filter {
            width: auto !important;
            text-align: center;
            display: inline-block !important;
        }
        .filter-box {
            min-height: 90px;
        }
    </style>
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">

            {{-- Encabezado --}}
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">payments</i>
                    Costo Promedio
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

            {{-- Filtros en Cascada - Fila 1 --}}
            <div class="row mb-3 align-items-stretch g-3">

                {{-- Filtro Año --}}
                <div class="col-md-2">
                    <div class="filter-box p-3 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0 fw-bold">Año
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter" data-filter="anio" title="Limpiar Filtro">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect me-2 text-muted" data-filter="anio" title="Selección Múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-anio">
                            @foreach($anios as $a)
                                @php
                                    $isDefaultYear = ($a->anio == $defAnio);
                                @endphp
                                <button class="btn btn-outline-primary btn-sm btn-filter {{ $isDefaultYear ? 'active' : '' }}"
                                    data-value="{{ $a->anio }}">{{ $a->anio }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Mes --}}
                <div class="col-md-4">
                    <div class="filter-box p-3 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0 fw-bold">Mes
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter" data-filter="mes" title="Limpiar Filtro">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect me-2 text-muted" data-filter="mes" title="Selección Múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-mes">
                            @php
                                $defaultMonth = $defMes;
                                $mesesNombres = [
                                    1=>'Ene', 2=>'Feb', 3=>'Mar', 4=>'Abr',
                                    5=>'May', 6=>'Jun', 7=>'Jul', 8=>'Ago',
                                    9=>'Sep', 10=>'Oct', 11=>'Nov', 12=>'Dic'
                                ];
                            @endphp
                            @foreach($mesesNombres as $num => $nom)
                                <button class="btn btn-outline-primary btn-sm btn-filter {{ ($num == $defaultMonth) ? 'active' : '' }}"
                                    data-value="{{ $num }}">{{ $nom }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Cliente --}}
                <div class="col-md-3">
                    <div class="filter-box p-3 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0 fw-bold">Cliente
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter" data-filter="cliente" title="Limpiar Filtro">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect me-2 text-primary" data-filter="cliente" title="Selección Múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-cliente">
                            @foreach($clientes as $cl)
                                <button class="btn btn-outline-primary btn-sm btn-filter active"
                                    data-value="{{ $cl->cliente_nombre }}"
                                    title="{{ $cl->cliente_nombre }}">{{ $cl->cliente_nombre }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Clase --}}
                <div class="col-md-3">
                    <div class="filter-box p-3 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0 fw-bold">Clase
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter" data-filter="clase" title="Limpiar Filtro">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect me-2 text-primary" data-filter="clase" title="Selección Múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-clase">
                            @foreach($clases as $cl)
                                @php
                                    $isDefault = ($cl->clase_nombre == 'ARROZ' || $cl->clase_nombre == 'SUB_PROD');
                                @endphp
                                <button class="btn btn-outline-primary btn-sm btn-filter {{ $isDefault ? 'active' : '' }}"
                                    data-value="{{ $cl->clase_nombre }}"
                                    title="{{ $cl->clase_nombre }}">{{ $cl->clase_nombre }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

            </div>

            {{-- Filtros en Cascada - Fila 2 --}}
            <div class="row mb-4 align-items-stretch g-3">

                {{-- Filtro Centro --}}
                <div class="col-md-6">
                    <div class="filter-box p-3 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0 fw-bold">Centro
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter" data-filter="centro" title="Limpiar Filtro">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect me-2 text-primary" data-filter="centro" title="Selección Múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-centro">
                            @foreach($centros as $c)
                                <button class="btn btn-outline-primary btn-sm btn-filter active"
                                    data-value="{{ $c->centro_nombre }}"
                                    title="{{ $c->centro_nombre }}">{{ $c->centro_nombre }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Tipo de Proceso --}}
                <div class="col-md-6">
                    <div class="filter-box p-3 border rounded h-100 d-flex flex-column">
                        <h6 class="filter-title mb-2 flex-shrink-0 fw-bold">Tipo de Proceso
                            <button class="btn btn-sm btn-link p-0 float-end clear-filter" data-filter="tipoproceso" title="Limpiar Filtro">
                                <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                            </button>
                            <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect me-2 text-primary" data-filter="tipoproceso" title="Selección Múltiple">
                                <i class="material-symbols-outlined fs-6">checklist</i>
                            </button>
                        </h6>
                        <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-tipoproceso">
                            @foreach($tiposproceso as $t)
                                <button class="btn btn-outline-primary btn-sm btn-filter active"
                                    data-value="{{ $t->tipo_proceso }}"
                                    title="{{ $t->tipo_proceso }}">{{ $t->tipo_proceso }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

            </div>

            {{-- Tabla de resultados --}}
            <div class="d-flex justify-content-between align-items-center mb-3 mt-4 border-top pt-4">
                <h5 class="text-secondary fw-bold mb-0">Detalle de Costo Promedio</h5>
                <div class="d-flex align-items-center">
                    <span id="telemetry-badge" class="badge bg-light text-dark fw-normal fs-12 border px-2 py-1 me-2"></span>
                    <button id="btn-export-costopromedio" class="btn btn-success btn-sm shadow-sm">
                        <i class="material-symbols-outlined align-middle fs-6">download</i> EXPORTAR
                    </button>
                </div>
            </div>

            <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                <table id="tbl-costo-promedio" class="table table-hover align-middle fs-13 mb-0">
                    <thead class="table-dark sticky-top">
                        <tr>
                            <th rowspan="2" class="align-middle">NOM_PRODUCTO</th>
                            <th colspan="2" class="text-center">CONSUMO</th>
                            <th colspan="2" class="text-center">RESULTADO</th>
                            <th colspan="2" class="text-center">TOTALES</th>
                        </tr>
                        <tr>
                            <th class="text-end" style="width: 13%;">T Cant 50 kg</th>
                            <th class="text-end" style="width: 13%;">C Total</th>
                            <th class="text-end" style="width: 13%;">T Cant 50 kg</th>
                            <th class="text-end" style="width: 13%;">C Total</th>
                            <th class="text-end" style="width: 13%;">Total T Cant 50 kg</th>
                            <th class="text-end" style="width: 15%;">Total C Total</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-costo-promedio">
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                Cargando datos de costo promedio...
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
            mes        : [],
            cliente    : [],
            clase      : [],
            centro     : [],
            tipoproceso: []
        };

        const multiselect = {
            anio       : false,
            mes        : false,
            cliente    : true,
            clase      : true,
            centro     : true,
            tipoproceso: true
        };

        let ultimoAnioSeleccionado = '';
        let xhrCascada = null;
        let xhrDatos = null;

        // ============================================================
        // UTILIDADES
        // ============================================================
        function formatNumber(v, dec = 2) {
            const n = parseFloat(v);
            return isNaN(n) ? '0.00' : n.toLocaleString('es-PE', { minimumFractionDigits: dec, maximumFractionDigits: dec });
        }

        $(document).ready(function() {
            // Inicializar arreglos de filtros a partir de los botones con la clase 'active' por defecto
            $('#filter-anio .btn-filter.active').each(function() {
                filtros.anio.push($(this).data('value').toString());
            });
            $('#filter-mes .btn-filter.active').each(function() {
                filtros.mes.push($(this).data('value').toString());
            });
            $('#filter-cliente .btn-filter.active').each(function() {
                filtros.cliente.push($(this).data('value').toString());
            });
            $('#filter-clase .btn-filter.active').each(function() {
                filtros.clase.push($(this).data('value').toString());
            });
            $('#filter-centro .btn-filter.active').each(function() {
                filtros.centro.push($(this).data('value').toString());
            });
            $('#filter-tipoproceso .btn-filter.active').each(function() {
                filtros.tipoproceso.push($(this).data('value').toString());
            });
            
            ultimoAnioSeleccionado = filtros.anio.join(',');

            // No disparamos la cascada inicial en la carga para evitar que réplicas de datos
            // desincronizadas alteren el mes/año por defecto ya renderizado por el backend.
            cargarDatos();
        });

        // ============================================================
        // ACCIONES DE FILTRADO
        // ============================================================
        $(document).on('click', '.btn-filter', function (e) {
            const $btn     = $(this);
            const $container = $btn.closest('.filter-buttons');
            const filterId = $container.attr('id').replace('filter-', '');
            const valor    = $btn.data('value').toString();
            const isMulti  = multiselect[filterId];

            const isCurrentlyActive = $btn.hasClass('active');

            if (isCurrentlyActive) {
                // Intentando deseleccionar. Validar que no sea el único activo
                const activeCount = $container.find('.btn-filter.active').length;
                if (activeCount <= 1) {
                    // Impedir que quede vacío, pero re-disparar para permitir reintentar si falló
                    actualizarFiltrosCascada();
                    return;
                }
                $btn.removeClass('active');
                filtros[filterId] = filtros[filterId].filter(v => v !== valor);
            } else {
                // Seleccionando
                if (!isMulti) {
                    // Modo selección única: apagar el resto
                    $container.find('.btn-filter').removeClass('active');
                    filtros[filterId] = [];
                }
                $btn.addClass('active');
                if (!filtros[filterId].includes(valor)) {
                    filtros[filterId].push(valor);
                }
            }

            // Disparar recarga / cascada
            actualizarFiltrosCascada();
        });

        // Conmutación de Selección Múltiple
        $(document).on('click', '.toggle-multiselect', function (e) {
            e.stopPropagation();
            const $toggleBtn = $(this);
            const filterId   = $toggleBtn.data('filter');
            const $container = $(`#filter-${filterId}`);

            // Cambiar estado
            multiselect[filterId] = !multiselect[filterId];

            if (multiselect[filterId]) {
                // Activar modo multiselect
                $toggleBtn.removeClass('text-muted').addClass('text-primary');
            } else {
                // Desactivar modo multiselect (pasar a selección única)
                $toggleBtn.removeClass('text-primary').addClass('text-muted');

                // Quedarse únicamente con el primer elemento activo actual (o el primer visible si ninguno)
                const $activeBtns = $container.find('.btn-filter.active');
                let $toKeep = null;
                if ($activeBtns.length > 0) {
                    $toKeep = $activeBtns.first();
                } else {
                    $toKeep = $container.find('.btn-filter:not(.d-none)').first();
                }

                if ($toKeep && $toKeep.length) {
                    $container.find('.btn-filter').removeClass('active');
                    $toKeep.addClass('active');
                    filtros[filterId] = [$toKeep.data('value').toString()];

                    // Recargar cascada/datos
                    actualizarFiltrosCascada();
                }
            }
        });

        // Limpiar filtro individual (Seleccionar todos y activar multiselect)
        $(document).on('click', '.clear-filter', function (e) {
            e.stopPropagation();
            const filterId = $(this).data('filter');
            
            // Forzar selección múltiple activa
            multiselect[filterId] = true;
            $(`.toggle-multiselect[data-filter="${filterId}"]`).removeClass('text-muted').addClass('text-primary');

            // Activar todos los botones visibles
            const $visibleBtns = $(`#filter-${filterId} .btn-filter:not(.d-none)`);
            $visibleBtns.addClass('active');

            // Actualizar arreglo de filtros
            filtros[filterId] = [];
            $visibleBtns.each(function() {
                filtros[filterId].push($(this).data('value').toString());
            });

            // Recargar
            actualizarFiltrosCascada();
        });

        // ============================================================
        // ACTUALIZACIÓN DE FILTROS EN CASCADA (DEPENDIENTES)
        // ============================================================
        function actualizarFiltrosCascada() {
            if (xhrCascada) {
                xhrCascada.abort();
            }

            // Mostrar el spinner de carga en la tabla inmediatamente
            const $tbody = $('#tbody-costo-promedio');
            $tbody.html(`
                <tr>
                    <td colspan="7" class="text-center py-4">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        Cargando datos de costo promedio...
                    </td>
                </tr>
            `);

            $('#telemetry-badge').html('<span class="spinner-border spinner-border-sm text-secondary me-1" style="width: 12px; height: 12px;" role="status"></span> Sincronizando filtros...');

            const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;
            const isAllTipoprocesos = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;
            const isAllClases = filtros.clase.length === $('#filter-clase .btn-filter').length;
            const isAllClientes = filtros.cliente.length === $('#filter-cliente .btn-filter').length;

            const actualAnioSeleccionado = filtros.anio.join(',');
            const anioCambiado = (actualAnioSeleccionado !== ultimoAnioSeleccionado);
            ultimoAnioSeleccionado = actualAnioSeleccionado;

            xhrCascada = $.ajax({
                url: '{{ url("/ajax-filtros-dependientes-costopromedio") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    anio: filtros.anio.join(','),
                    mes: filtros.mes.join(','),
                    cliente: isAllClientes ? '' : filtros.cliente.join(','),
                    clase: isAllClases ? '' : filtros.clase.join(','),
                    centro: isAllCentros ? '' : filtros.centro.join(','),
                    tipoproceso: isAllTipoprocesos ? '' : filtros.tipoproceso.join(',')
                },
                success: function (resp) {
                    if (resp.success) {
                        actualizarContenedorMes(resp.meses, resp.defMes, anioCambiado);
                        actualizarContenedorFiltro('centro', resp.centros);
                        actualizarContenedorFiltro('tipoproceso', resp.tiposproceso);
                        actualizarContenedorFiltro('clase', resp.clases);
                        actualizarContenedorFiltro('cliente', resp.clientes);
                    }
                    cargarDatos();
                },
                error: function (xhr, textStatus) {
                    if (textStatus === 'abort') return;
                    let errorMsg = 'Error al actualizar filtros dependientes.';
                    let errorDetails = '';
                    if (xhr.status === 0) {
                        errorMsg = 'No se pudo conectar al servidor de filtros. Verifica tu conexión de red.';
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    } else {
                        errorMsg = 'Error ' + xhr.status + ': ' + xhr.statusText;
                    }
                    $('#telemetry-badge').html('<span class="text-danger fw-bold"><i class="material-symbols-outlined align-middle fs-13 me-1">report</i> Error de filtros</span>');
                    mostrarError($tbody, errorMsg, errorDetails);
                },
                complete: function () {
                    xhrCascada = null;
                }
            });
        }

        function actualizarContenedorMes(arrayMeses, defMes, anioCambiado) {
            const $container = $('#filter-mes');
            if (!$container.length) return;

            const stringMeses = (arrayMeses ?? []).map(v => v.toString());

            // 1. Ocultar meses que no tienen datos para el año seleccionado
            $container.find('.btn-filter').each(function () {
                const $btn = $(this);
                const val = $btn.data('value').toString();

                if (stringMeses.includes(val)) {
                    $btn.removeClass('d-none');
                } else {
                    $btn.addClass('d-none');
                    if ($btn.hasClass('active')) {
                        $btn.removeClass('active');
                    }
                    filtros.mes = filtros.mes.filter(v => v !== val);
                }
            });

            // 2. SOLO si el año cambió explícitamente, preseleccionar el último mes con datos.
            // Nunca tocar la selección de mes si el usuario la eligió manualmente.
            if (anioCambiado) {
                $container.find('.btn-filter').removeClass('active');
                filtros.mes = [];
                if (defMes) {
                    const defMesStr = defMes.toString();
                    const $defBtn = $container.find(`.btn-filter[data-value="${defMesStr}"]:not(.d-none)`);
                    if ($defBtn.length) {
                        $defBtn.addClass('active');
                        filtros.mes.push(defMesStr);
                    }
                }
            }

            // 3. Si después de ocultar meses sin data, el mes activo ya no existe → preseleccionar defMes
            if (filtros.mes.length === 0 && defMes) {
                const defMesStr = defMes.toString();
                const $defBtn = $container.find(`.btn-filter[data-value="${defMesStr}"]:not(.d-none)`);
                if ($defBtn.length) {
                    $defBtn.addClass('active');
                    filtros.mes.push(defMesStr);
                }
            }
        }

        function actualizarContenedorFiltro(filterId, arrayValores) {
            const $container = $(`#filter-${filterId}`);
            if (!$container.length) return;

            const stringValores = (arrayValores ?? []).map(v => v.toString());

            // Determinar si TODOS los botones visibles de este filtro estaban seleccionados antes del cambio
            // O si antes no había ningún botón visible (estaba vacío o d-none)
            const $visibleBtnsBefore = $container.find('.btn-filter').not('.d-none');
            const $activeVisibleBtnsBefore = $visibleBtnsBefore.filter('.active');
            const shouldSelectAll = ($visibleBtnsBefore.length === 0 || $visibleBtnsBefore.length === $activeVisibleBtnsBefore.length);

            // 1. Mostrar/ocultar botones y actualizar filtros
            $container.find('.btn-filter').each(function () {
                const $btn = $(this);
                const val = $btn.data('value').toString();

                if (stringValores.includes(val)) {
                    $btn.removeClass('d-none');
                    // Si todos estaban seleccionados, activamos los nuevos mostrados
                    if (shouldSelectAll) {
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

            // 2. Si el filtro quedó sin selección activa (pero hay botones visibles), activar el primero
            if (filtros[filterId].length === 0 && stringValores.length > 0) {
                const $firstVisible = $container.find('.btn-filter:not(.d-none)').first();
                if ($firstVisible.length) {
                    $firstVisible.addClass('active');
                    filtros[filterId].push($firstVisible.data('value').toString());
                }
            }
        }

        // ============================================================
        // CARGA DE DATOS AJAX (REPORTE COSTO PROMEDIO)
        // ============================================================
        function cargarDatos() {
            const $tbody = $('#tbody-costo-promedio');

            // Si algún filtro tiene 0 elementos seleccionados, mostramos que no hay datos
            // de manera local e inmediata sin sobrecargar el servidor
            if (filtros.anio.length === 0 || 
                filtros.mes.length === 0 || 
                filtros.centro.length === 0 || 
                filtros.tipoproceso.length === 0 || 
                filtros.clase.length === 0 || 
                filtros.cliente.length === 0) {
                
                $tbody.html(`
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <i class="material-symbols-outlined fs-4 d-block mb-1">search_off</i>
                            No hay datos para los filtros seleccionados
                        </td>
                    </tr>
                `);
                $('#telemetry-badge').html('Filtro vacío');
                return;
            }

            $tbody.html(`
                <tr>
                    <td colspan="7" class="text-center py-4">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        Cargando datos de costo promedio...
                    </td>
                </tr>
            `);

            $('#telemetry-badge').html('<span class="spinner-border spinner-border-sm text-secondary me-1" style="width: 12px; height: 12px;" role="status"></span> Consultando datos...');

            const isAllCentros = filtros.centro.length === $('#filter-centro .btn-filter').length;
            const isAllTipoprocesos = filtros.tipoproceso.length === $('#filter-tipoproceso .btn-filter').length;
            const isAllClases = filtros.clase.length === $('#filter-clase .btn-filter').length;
            const isAllClientes = filtros.cliente.length === $('#filter-cliente .btn-filter').length;

            if (xhrDatos) {
                xhrDatos.abort();
            }

            xhrDatos = $.ajax({
                url: '{{ url("/ajax-listado-costopromedio") }}',
                method: 'POST',
                data: {
                    _token     : '{{ csrf_token() }}',
                    anio       : filtros.anio.join(','),
                    mes        : filtros.mes.join(','),
                    cliente    : isAllClientes ? '' : filtros.cliente.join(','),
                    clase      : isAllClases ? '' : filtros.clase.join(','),
                    centro     : isAllCentros ? '' : filtros.centro.join(','),
                    tipoproceso: isAllTipoprocesos ? '' : filtros.tipoproceso.join(',')
                },
                success: function (resp) {
                    if (resp.success) {
                        renderTablaCosto(resp.data);
                        $('#telemetry-badge').html('Cargado en ' + resp.time_ms + ' ms (' + resp.data.length + ' registros)');
                    } else {
                        let errorMsg = resp.message ?? 'Error al obtener los datos de costo promedio';
                        $('#telemetry-badge').html('<span class="text-danger fw-bold"><i class="material-symbols-outlined align-middle fs-13 me-1">report</i> Error de datos</span>');
                        mostrarError($tbody, errorMsg);
                    }
                },
                error: function (xhr, textStatus) {
                    if (textStatus === 'abort') return;
                    let errorMsg = 'Error de conexión con el servidor.';
                    let errorDetails = '';
                    if (xhr.status === 0) {
                        errorMsg = 'No se pudo conectar al servidor. Verifica que el servidor de base de datos esté encendido y tengas conexión de red.';
                    } else if (xhr.status === 504) {
                        errorMsg = 'Gateway Timeout: La consulta a la base de datos tardó demasiado y el servidor de base de datos cerró la conexión.';
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                        if (xhr.responseJSON.file) {
                            errorDetails = 'Archivo: ' + xhr.responseJSON.file + ' (Línea ' + xhr.responseJSON.line + ')';
                        }
                    } else {
                        errorMsg = 'Error ' + xhr.status + ': ' + xhr.statusText;
                    }
                    $('#telemetry-badge').html('<span class="text-danger fw-bold"><i class="material-symbols-outlined align-middle fs-13 me-1">report</i> Error de consulta</span>');
                    mostrarError($tbody, errorMsg, errorDetails);
                },
                complete: function () {
                    xhrDatos = null;
                }
            });
        }

        function renderTablaCosto(data) {
            const $tbody = $('#tbody-costo-promedio');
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

            let html = '';
            let totalConsumoCant = 0;
            let totalConsumoCosto = 0;
            let totalResultadoCant = 0;
            let totalResultadoCosto = 0;
            let totalGeneralCant = 0;
            let totalGeneralCosto = 0;

            data.forEach(item => {
                const pName = item.producto_nombre || 'SIN NOMBRE';
                const cCant = parseFloat(item.consumo_cant) || 0;
                const cCosto = parseFloat(item.consumo_costo) || 0;
                const rCant = parseFloat(item.resultado_cant) || 0;
                const rCosto = parseFloat(item.resultado_costo) || 0;
                const tCant = parseFloat(item.total_cant) || 0;
                const tCosto = parseFloat(item.total_costo) || 0;

                totalConsumoCant += cCant;
                totalConsumoCosto += cCosto;
                totalResultadoCant += rCant;
                totalResultadoCosto += rCosto;
                totalGeneralCant += tCant;
                totalGeneralCosto += tCosto;

                html += `
                    <tr class="product-row" style="cursor: pointer;" title="Doble clic para descargar detalle" data-producto="${pName}">
                        <td class="ps-2 fw-semibold text-dark text-nowrap">${pName}</td>
                        <td class="text-end text-nowrap">${formatNumber(cCant)}</td>
                        <td class="text-end text-nowrap">${formatNumber(cCosto)}</td>
                        <td class="text-end text-nowrap">${formatNumber(rCant)}</td>
                        <td class="text-end text-nowrap">${formatNumber(rCosto)}</td>
                        <td class="text-end text-primary fw-bold text-nowrap">${formatNumber(tCant)}</td>
                        <td class="text-end text-danger fw-bold text-nowrap">${formatNumber(tCosto)}</td>
                    </tr>
                `;
            });

            // Fila de Totales Generales
            html += `
                <tr class="table-secondary fw-bold align-middle sticky-bottom grand-total-row" style="bottom: 0; border-top: 2px solid #64748b; cursor: pointer;" title="Doble clic para descargar TODO el detalle">
                    <td class="ps-2">TOTAL</td>
                    <td class="text-end text-nowrap">${formatNumber(totalConsumoCant)}</td>
                    <td class="text-end text-nowrap">${formatNumber(totalConsumoCosto)}</td>
                    <td class="text-end text-nowrap">${formatNumber(totalResultadoCant)}</td>
                    <td class="text-end text-nowrap">${formatNumber(totalResultadoCosto)}</td>
                    <td class="text-end text-primary text-nowrap">${formatNumber(totalGeneralCant)}</td>
                    <td class="text-end text-danger text-nowrap">${formatNumber(totalGeneralCosto)}</td>
                </tr>
            `;

            $tbody.html(html);
        }

        function mostrarError($tbody, msg, details = null) {
            let htmlError = `
                <tr>
                    <td colspan="7" class="text-center text-danger py-4">
                        <i class="material-symbols-outlined fs-4 d-block mb-1">error</i>
                        <strong>Error al cargar los datos</strong><br>
                        <span class="fs-12">${msg}</span>
            `;
            if (details) {
                htmlError += `<br><small class="text-muted fs-11">${details}</small>`;
            }
            htmlError += `
                    </td>
                </tr>
            `;
            $tbody.html(htmlError);
        }

        // ============================================================
        // EVENTO DOBLE CLICK EN FILA (DESCARGAR EXCEL DETALLE)
        // ============================================================
        $(document).on('dblclick', '#tbody-costo-promedio tr', function () {
            const $row = $(this);
            
            let nodeProducto = '';
            
            if ($row.hasClass('table-secondary')) {
                // Total general -> exportar todo (nodeProducto vacío)
            } else if ($row.find('td').first().text() !== '') {
                nodeProducto = $row.find('td').first().text().trim();
            } else {
                return; // Fila de loading o error
            }

            descargarDetalleExcel(nodeProducto, $row);
        });

        function descargarDetalleExcel(nodeProducto, $row) {
            const originalCursor = $row.css('cursor');
            $row.css('cursor', 'wait');

            $.ajax({
                url: '{{ url("/ajax-detalle-costopromedio") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    anio: filtros.anio.join(','),
                    mes: filtros.mes.join(','),
                    cliente: filtros.cliente.join(','),
                    clase: filtros.clase.join(','),
                    centro: filtros.centro.join(','),
                    tipoproceso: filtros.tipoproceso.join(','),
                    node_producto: nodeProducto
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
                        
                        const productoStr = nodeProducto ? nodeProducto.toLowerCase().replace(/\s+/g, '_') : 'todos';
                        a.download = `detalle_costopromedio_${productoStr}_${new Date().toISOString().slice(0,10)}.csv`;
                        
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
        // EXPORTAR RESUMEN (BOTÓN)
        // ============================================================
        $('#btn-export-costopromedio').on('click', function () {
            const rows  = [];
            const heads = [];

            // Leer cabeceras de 2 niveles
            let h1 = [];
            let h2 = [];
            $('#tbl-costo-promedio thead tr').eq(0).find('th').each(function() {
                const text = $(this).text().trim();
                const colspan = $(this).attr('colspan') ? parseInt($(this).attr('colspan')) : 1;
                for (let i = 0; i < colspan; i++) {
                    h1.push(text);
                }
            });
            $('#tbl-costo-promedio thead tr').eq(1).find('th').each(function() {
                h2.push($(this).text().trim());
            });

            // Combinar h1 y h2
            // El primer td del thead es "NOM_PRODUCTO" (rowspan 2)
            heads.push("NOM_PRODUCTO");
            for(let i=0; i<h2.length; i++){
                // Indice compensado porque h1 tiene NOM_PRODUCTO en la primera pos
                heads.push(h1[i+1] + ' ' + h2[i]);
            }

            $('#tbody-costo-promedio tr:visible').each(function () {
                const cols = [];
                $(this).find('td').each(function (idx) {
                    let text = $(this).text().trim();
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
            a.download = 'resumen_costopromedio_' + new Date().toISOString().slice(0,10) + '.csv';
            a.click();
            URL.revokeObjectURL(url);
        });

    </script>
@endpush
