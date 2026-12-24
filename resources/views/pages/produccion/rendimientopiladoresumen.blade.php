@extends('layouts.app')
@section('title', 'Rendimiento Pilado Resumen')
@section('page-title', 'Rendimiento Pilado Resumen')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Rendimiento Pilado Resumen</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i>
                    Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">
                Rendimiento Pilado Resumen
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
        /* Empresa, Centro y Tipo Proceso: scroll VERTICAL — mostrando 2 ítems */
        #filter-empresa, #filter-centro, #filter-tipoproceso {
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
        #filter-empresa .btn-filter, #filter-centro .btn-filter, #filter-tipoproceso .btn-filter {
            width: 100% !important;
            text-align: left;
            flex-shrink: 0;
            cursor: pointer;
        }
        #filter-empresa::-webkit-scrollbar, #filter-centro::-webkit-scrollbar, #filter-tipoproceso::-webkit-scrollbar {
            width: 4px;
            height: auto;
        }
        #filter-empresa::-webkit-scrollbar-thumb, #filter-centro::-webkit-scrollbar-thumb, #filter-tipoproceso::-webkit-scrollbar-thumb {
            background: #c8d8f0;
            border-radius: 4px;
        }
        /* Que todos los filter-box tengan el mismo alto mínimo */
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
                    <i class="material-symbols-outlined align-middle me-1">monitoring</i>
                    Rendimiento Pilado Resumen
                </h4>
                <div>
                    <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                        <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                    </span>
                </div>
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
                                <button class="btn btn-outline-primary btn-sm btn-filter"
                                    data-value="{{ $e->empresa_servicio_nombre }}"
                                    title="{{ $e->empresa_servicio_nombre }}">{{ $e->empresa_servicio_nombre }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Centro --}}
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
                                <button class="btn btn-outline-primary btn-sm btn-filter"
                                    data-value="{{ $c->centro_nombre }}"
                                    title="{{ $c->centro_nombre }}">{{ $c->centro_nombre }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filtro Tipo Proceso --}}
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
                            @foreach($tiposproceso as $t)
                                <button class="btn btn-outline-primary btn-sm btn-filter"
                                    data-value="{{ $t->tipo_proceso }}"
                                    title="{{ $t->tipo_proceso }}">{{ $t->tipo_proceso }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

            </div>

            {{-- Navegación Pestañas --}}
            <ul class="nav nav-tabs border-0 mb-4 gap-2" id="rendimiento-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill px-4 fw-bold shadow-sm active d-flex align-items-center" id="nav-zona-tab" data-bs-toggle="tab" data-bs-target="#nav-zona" type="button" role="tab" aria-controls="nav-zona" aria-selected="true">
                        <i class="material-symbols-outlined align-middle me-1">dashboard</i> RENDIMIENTO POR ZONA
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill px-4 fw-bold shadow-sm d-flex align-items-center" id="nav-acumulado-zona-tab" data-bs-toggle="tab" data-bs-target="#nav-acumulado-zona" type="button" role="tab" aria-controls="nav-acumulado-zona" aria-selected="false" tabindex="-1">
                        <i class="material-symbols-outlined align-middle me-1">calendar_month</i> RENDIMIENTO ACUMULADO POR ZONA
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill px-4 fw-bold shadow-sm d-flex align-items-center" id="nav-acumulado-calidad-tab" data-bs-toggle="tab" data-bs-target="#nav-acumulado-calidad" type="button" role="tab" aria-controls="nav-acumulado-calidad" aria-selected="false" tabindex="-1">
                        <i class="material-symbols-outlined align-middle me-1">payments</i> RENDIMIENTO ACUMULADO POR CALIDAD
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="rendimiento-tabs-content">
                {{-- TAB 1: RENDIMIENTO POR ZONA --}}
                <div class="tab-pane fade show active" id="nav-zona" role="tabpanel" aria-labelledby="nav-zona-tab">

            {{-- Tabla Rendimiento por Zona --}}
            <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                <h6 class="text-dark fw-bold mb-0">Detalle de Rendimiento por Zona</h6>
                <button class="btn btn-sm btn-success px-3" id="btn-export-rendimientozona">
                    <i class="ri-download-2-line align-middle"></i> EXPORTAR
                </button>
            </div>
            
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle shadow-sm mb-0 table-sm" id="tbl-rendimiento-zona" style="font-size: 13px;">
                    <thead class="bg-light">
                        <tr>
                            <th class="fw-semibold text-secondary">Zona</th>
                            <th class="fw-semibold text-secondary text-end">T P Seco 01</th>
                            <th class="fw-semibold text-secondary text-end">T Incorp kg</th>
                            <th class="fw-semibold text-secondary text-end">T Res KG</th>
                            <th class="fw-semibold text-secondary text-end">Rendimieto RPP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="5" class="text-center text-muted">Cargando datos...</td></tr>
                    </tbody>
                    <tfoot class="table-light fw-bold" style="background-color: #dbe4f0 !important;">
                    </tfoot>
                </table>
            </div>

            {{-- Tabla Matriz Rendimiento por Mes --}}
            <div class="d-flex justify-content-between align-items-center mb-2 mt-5">
                <h6 class="text-dark fw-bold mb-0">Rendimiento RPP por Mes</h6>
                <button class="btn btn-sm btn-success px-3" id="btn-export-rendimientomes">
                    <i class="ri-download-2-line align-middle"></i> EXPORTAR
                </button>
            </div>
            
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-hover align-middle shadow-sm mb-0 table-sm" id="tbl-rendimiento-mes" style="font-size: 13px;">
                    <thead class="bg-light">
                        <tr id="thead-rendimiento-mes">
                            <th class="fw-semibold text-secondary">Zona</th>
                            <th class="fw-semibold text-secondary text-end">Total general</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="2" class="text-center text-muted">Cargando datos...</td></tr>
                    </tbody>
                    <tfoot class="table-light fw-bold" style="background-color: #dbe4f0 !important;">
                    </tfoot>
                </table>
            </div>

            {{-- Tabla Matriz Rendimiento por Año y Mes --}}
            <div class="d-flex justify-content-between align-items-center mb-2 mt-5">
                <h6 class="text-dark fw-bold mb-0">Rendimiento RPP por Año y Mes</h6>
                <button class="btn btn-sm btn-success px-3" id="btn-export-rendimientoaniomes">
                    <i class="ri-download-2-line align-middle"></i> EXPORTAR
                </button>
            </div>
            
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-hover align-middle shadow-sm mb-0 table-sm" id="tbl-rendimiento-aniomes" style="font-size: 13px;">
                    <thead class="bg-light">
                        <tr id="thead-rendimiento-aniomes">
                            <th class="fw-semibold text-secondary">Año</th>
                            <th class="fw-semibold text-secondary text-end">Total general</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="2" class="text-center text-muted">Cargando datos...</td></tr>
                    </tbody>
                    <tfoot class="table-light fw-bold" style="background-color: #dbe4f0 !important;">
                    </tfoot>
                </table>
            </div>

                </div> {{-- Fin Tab 1 --}}

                {{-- TAB 2: RENDIMIENTO ACUMULADO POR ZONA (MESES) --}}
                <div class="tab-pane fade" id="nav-acumulado-zona" role="tabpanel" aria-labelledby="nav-acumulado-zona-tab">
                    
                    <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                        <h6 class="text-dark fw-bold mb-0">Rendimiento Acumulado por Zona (Mensual)</h6>
                        <button class="btn btn-sm btn-success px-3" id="btn-export-rendimientoacumuladomes">
                            <i class="ri-download-2-line align-middle"></i> EXPORTAR
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle shadow-sm mb-0 table-sm" id="tbl-rendimiento-acumuladomes" style="font-size: 13px;">
                            <thead class="bg-light">
                                <tr>
                                    <th class="fw-semibold text-secondary">Mes</th>
                                    <th class="fw-semibold text-secondary text-end">T P Seco 01</th>
                                    <th class="fw-semibold text-secondary text-end">T Incorp kg</th>
                                    <th class="fw-semibold text-secondary text-end">T Res KG</th>
                                    <th class="fw-semibold text-secondary text-end">Rendimiento RPP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td colspan="5" class="text-center text-muted">Cargando datos...</td></tr>
                            </tbody>
                            <tfoot class="table-light fw-bold" style="background-color: #dbe4f0 !important;">
                            </tfoot>
                        </table>
                    </div>

                </div> {{-- Fin Tab 2 --}}

                {{-- TAB 3: RENDIMIENTO ACUMULADO POR CALIDAD --}}
                <div class="tab-pane fade" id="nav-acumulado-calidad" role="tabpanel" aria-labelledby="nav-acumulado-calidad-tab">
                    <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                        <h6 class="text-dark fw-bold mb-0">Rendimiento Acumulado por Calidad</h6>
                        <button class="btn btn-sm btn-success px-3" id="btn-export-rendimientocalidad">
                            <i class="ri-download-2-line align-middle"></i> EXPORTAR
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle shadow-sm mb-0 table-sm text-nowrap" id="tbl-rendimiento-calidad" style="font-size: 13px;">
                            <thead class="bg-light">
                                <tr id="thead-rendimiento-calidad">
                                    <th class="fw-semibold text-secondary">Etiquetas de fila</th>
                                    <th class="fw-semibold text-secondary text-end">Total general</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td colspan="2" class="text-center text-muted">Cargando datos...</td></tr>
                            </tbody>
                            <tfoot class="table-light fw-bold" style="background-color: #dbe4f0 !important;">
                            </tfoot>
                        </table>
                    </div>
                </div> {{-- Fin Tab 3 --}}

            </div> {{-- Fin Tab Content --}}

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
            tipoproceso: []
        };

        const multiselect = {
            anio       : false,
            empresa    : true,
            centro     : true,
            tipoproceso: true
        };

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
            actualizarFiltrosCascada(centroCambiado);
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
                    actualizarFiltrosCascada(centroCambiado);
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
            actualizarFiltrosCascada(centroCambiado);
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

            $.ajax({
                url: '{{ url("/ajax-filtros-dependientes-rendimientopilado") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    anio: filtros.anio.join(','),
                    empresa: isAllEmpresas ? '' : filtros.empresa.join(','),
                    centro: isAllCentros ? '' : filtros.centro.join(','),
                    tipoproceso: isAllTipoprocesos ? '' : filtros.tipoproceso.join(',')
                },
                success: function (resp) {
                    cargandoCascada = false;
                    if (resp.success) {
                        actualizarContenedorFiltro('empresa', resp.empresas, centroCambiado);
                        actualizarContenedorFiltro('centro', resp.centros, false);
                        actualizarContenedorFiltro('tipoproceso', resp.tiposproceso, centroCambiado);
                    }
                    cargarDatos();
                    cargarDatosMes();
                    cargarDatosAnioMes();
                    cargarDatosAcumuladoMes();
                    cargarDatosAcumuladoCalidad();
                },
                error: function () {
                    cargandoCascada = false;
                    cargarDatos();
                    cargarDatosMes();
                    cargarDatosAnioMes();
                    cargarDatosAcumuladoMes();
                    cargarDatosAcumuladoCalidad();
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
        // CARGAR DATOS
        // ============================================================
        function cargarDatos() {
            const dataPost = {
                _token: '{{ csrf_token() }}',
                anio: filtros.anio.join(','),
                empresa: filtros.empresa.join(','),
                centro: filtros.centro.join(','),
                tipoproceso: filtros.tipoproceso.join(',')
            };

            $('#tbl-rendimiento-zona tbody').html('<tr><td colspan="5" class="text-center text-muted">Cargando datos...</td></tr>');
            $('#tbl-rendimiento-zona tfoot').empty();

            $.ajax({
                url: '{{ url("ajax-listado-rendimientozona") }}',
                type: 'POST',
                data: dataPost,
                success: function(res) {
                    if (res.success) {
                        let rowsHtml = '';
                        res.data.forEach(function(row) {
                            rowsHtml += `
                                <tr style="cursor: pointer;" title="Doble clic para descargar el detalle">
                                    <td>${row.zona}</td>
                                    <td class="text-end">${formatNumber(row.t_p_seco_01)}</td>
                                    <td class="text-end">${formatNumber(row.t_incorp_kg)}</td>
                                    <td class="text-end">${formatNumber(row.t_res_kg)}</td>
                                    <td class="text-end">${formatNumber(row.rendimiento_rpp)} %</td>
                                </tr>
                            `;
                        });

                        if (res.data.length === 0) {
                            rowsHtml = '<tr><td colspan="5" class="text-center text-muted">No se encontraron registros.</td></tr>';
                        }
                        
                        $('#tbl-rendimiento-zona tbody').html(rowsHtml);

                        if (res.totals && res.data.length > 0) {
                            let tfootHtml = `
                                <tr>
                                    <td>Total general</td>
                                    <td class="text-end">${formatNumber(res.totals.t_p_seco_01)}</td>
                                    <td class="text-end">${formatNumber(res.totals.t_incorp_kg)}</td>
                                    <td class="text-end">${formatNumber(res.totals.t_res_kg)}</td>
                                    <td class="text-end">${formatNumber(res.totals.rendimiento_rpp)} %</td>
                                </tr>
                            `;
                            $('#tbl-rendimiento-zona tfoot').html(tfootHtml);
                        }
                    } else {
                        $('#tbl-rendimiento-zona tbody').html('<tr><td colspan="5" class="text-center text-danger">Error al obtener datos</td></tr>');
                    }
                },
                error: function(err) {
                    console.error("Error ajax:", err);
                    $('#tbl-rendimiento-zona tbody').html('<tr><td colspan="5" class="text-center text-danger">Error de conexión</td></tr>');
                }
            });
        }

        // ============================================================
        // CARGAR DATOS MATRIZ MESES
        // ============================================================
        function cargarDatosMes() {
            const dataPost = {
                _token: '{{ csrf_token() }}',
                anio: filtros.anio.join(','),
                empresa: filtros.empresa.join(','),
                centro: filtros.centro.join(','),
                tipoproceso: filtros.tipoproceso.join(',')
            };

            $('#tbl-rendimiento-mes tbody').html('<tr><td colspan="100" class="text-center text-muted">Cargando datos...</td></tr>');
            $('#tbl-rendimiento-mes tfoot').empty();

            $.ajax({
                url: '{{ url("ajax-listado-rendimientomes") }}',
                type: 'POST',
                data: dataPost,
                success: function(res) {
                    if (res.success) {
                        // Construir thead dinámico
                        let theadHtml = '<th class="fw-semibold text-secondary">Zona</th>';
                        res.meses.forEach(function(m) {
                            theadHtml += `<th class="fw-semibold text-secondary text-end">${m}</th>`;
                        });
                        theadHtml += '<th class="fw-semibold text-secondary text-end">Total general</th>';
                        $('#thead-rendimiento-mes').html(theadHtml);

                        // Construir tbody dinámico
                        let rowsHtml = '';
                        res.data.forEach(function(row) {
                            rowsHtml += `<tr style="cursor: pointer;" title="Doble clic para descargar el detalle" class="row-zona-mes"><td>${row.zona}</td>`;
                            res.meses.forEach(function(m) {
                                let val = row['mes_' + m] || 0;
                                rowsHtml += `<td class="text-end">${formatNumber(val)} %</td>`;
                            });
                            rowsHtml += `<td class="text-end fw-bold">${formatNumber(row.total_general)} %</td></tr>`;
                        });

                        if (res.data.length === 0) {
                            rowsHtml = '<tr><td colspan="100" class="text-center text-muted">No se encontraron registros.</td></tr>';
                        }
                        $('#tbl-rendimiento-mes tbody').html(rowsHtml);

                        // Construir tfoot
                        if (res.data.length > 0 && res.totales) {
                            let tfootHtml = `<tr><td>Total general</td>`;
                            res.meses.forEach(function(m) {
                                let val = res.totales['mes_' + m] || 0;
                                tfootHtml += `<td class="text-end">${formatNumber(val)} %</td>`;
                            });
                            tfootHtml += `<td class="text-end">${formatNumber(res.totales.total_general)} %</td></tr>`;
                            $('#tbl-rendimiento-mes tfoot').html(tfootHtml);
                        }
                    } else {
                        $('#tbl-rendimiento-mes tbody').html('<tr><td colspan="100" class="text-center text-danger">Error al obtener datos</td></tr>');
                    }
                },
                error: function(err) {
                    console.error("Error ajax meses:", err);
                    $('#tbl-rendimiento-mes tbody').html('<tr><td colspan="100" class="text-center text-danger">Error de conexión</td></tr>');
                }
            });
        }

        // ============================================================
        // CARGAR DATOS MATRIZ AÑO Y MESES
        // ============================================================
        function cargarDatosAnioMes() {
            const dataPost = {
                _token: '{{ csrf_token() }}',
                anio: filtros.anio.join(','),
                empresa: filtros.empresa.join(','),
                centro: filtros.centro.join(','),
                tipoproceso: filtros.tipoproceso.join(',')
            };

            $('#tbl-rendimiento-aniomes tbody').html('<tr><td colspan="100" class="text-center text-muted">Cargando datos...</td></tr>');
            $('#tbl-rendimiento-aniomes tfoot').empty();

            $.ajax({
                url: '{{ url("ajax-listado-rendimientoaniomes") }}',
                type: 'POST',
                data: dataPost,
                success: function(res) {
                    if (res.success) {
                        // Construir thead dinámico
                        let theadHtml = '<th class="fw-semibold text-secondary">Año</th>';
                        res.meses.forEach(function(m) {
                            theadHtml += `<th class="fw-semibold text-secondary text-end">${m}</th>`;
                        });
                        theadHtml += '<th class="fw-semibold text-secondary text-end">Total general</th>';
                        $('#thead-rendimiento-aniomes').html(theadHtml);

                        // Construir tbody dinámico
                        let rowsHtml = '';
                        res.data.forEach(function(row) {
                            rowsHtml += `<tr style="cursor: pointer;" title="Doble clic para descargar el detalle" class="row-anio-mes"><td>${row.anio}</td>`;
                            res.meses.forEach(function(m) {
                                let val = row['mes_' + m];
                                let textVal = (val === null) ? '(en blanco)' : formatNumber(val) + ' %';
                                rowsHtml += `<td class="text-end">${textVal}</td>`;
                            });
                            let valTotal = row.total_general;
                            let textTotal = (valTotal === null) ? '(en blanco)' : formatNumber(valTotal) + ' %';
                            rowsHtml += `<td class="text-end fw-bold">${textTotal}</td></tr>`;
                        });

                        if (res.data.length === 0) {
                            rowsHtml = '<tr><td colspan="100" class="text-center text-muted">No se encontraron registros.</td></tr>';
                        }
                        $('#tbl-rendimiento-aniomes tbody').html(rowsHtml);

                        // Construir tfoot
                        if (res.data.length > 0 && res.totales) {
                            let tfootHtml = `<tr><td>Total general</td>`;
                            res.meses.forEach(function(m) {
                                let val = res.totales['mes_' + m];
                                let textVal = (val === null) ? '#¡NUM!' : formatNumber(val) + ' %';
                                tfootHtml += `<td class="text-end">${textVal}</td>`;
                            });
                            let valTotal = res.totales.total_general;
                            let textTotal = (valTotal === null) ? '#¡NUM!' : formatNumber(valTotal) + ' %';
                            tfootHtml += `<td class="text-end">${textTotal}</td></tr>`;
                            $('#tbl-rendimiento-aniomes tfoot').html(tfootHtml);
                        }
                    } else {
                        $('#tbl-rendimiento-aniomes tbody').html('<tr><td colspan="100" class="text-center text-danger">Error al obtener datos</td></tr>');
                    }
                },
                error: function(err) {
                    console.error("Error ajax año meses:", err);
                    $('#tbl-rendimiento-aniomes tbody').html('<tr><td colspan="100" class="text-center text-danger">Error de conexión</td></tr>');
                }
            });
        }

        // ============================================================
        // CARGAR DATOS TAB 2: ACUMULADO POR MES
        // ============================================================
        function cargarDatosAcumuladoMes() {
            const dataPost = {
                _token: '{{ csrf_token() }}',
                anio: filtros.anio.join(','),
                empresa: filtros.empresa.join(','),
                centro: filtros.centro.join(','),
                tipoproceso: filtros.tipoproceso.join(',')
            };

            $('#tbl-rendimiento-acumuladomes tbody').html('<tr><td colspan="5" class="text-center text-muted">Cargando datos...</td></tr>');
            $('#tbl-rendimiento-acumuladomes tfoot').empty();

            $.ajax({
                url: '{{ url("/ajax-listado-rendimientoacumuladomes") }}',
                type: 'POST',
                data: dataPost,
                success: function(res) {
                    if (res.success) {
                        let rowsHtml = '';
                        res.data.forEach(function(row) {
                            rowsHtml += `<tr style="cursor: pointer;" title="Doble clic para descargar el detalle" class="row-acumuladomes" data-mesnum="${row.mes_num}">
                                <td>${row.mes}</td>
                                <td class="text-end">${formatNumber(row.t_p_seco_01)}</td>
                                <td class="text-end">${formatNumber(row.t_incorp_kg)}</td>
                                <td class="text-end">${formatNumber(row.t_res_kg)}</td>
                                <td class="text-end fw-bold">${formatNumber(row.rendimiento_rpp)} %</td>
                            </tr>`;
                        });

                        if (res.data.length === 0) {
                            rowsHtml = '<tr><td colspan="5" class="text-center text-muted">No se encontraron registros.</td></tr>';
                        }
                        $('#tbl-rendimiento-acumuladomes tbody').html(rowsHtml);

                        if (res.data.length > 0 && res.totales) {
                            const tfootHtml = `<tr>
                                <td>Total general</td>
                                <td class="text-end">${formatNumber(res.totales.t_p_seco_01)}</td>
                                <td class="text-end">${formatNumber(res.totales.t_incorp_kg)}</td>
                                <td class="text-end">${formatNumber(res.totales.t_res_kg)}</td>
                                <td class="text-end fw-bold">${formatNumber(res.totales.rendimiento_rpp)} %</td>
                            </tr>`;
                            $('#tbl-rendimiento-acumuladomes tfoot').html(tfootHtml);
                        }
                    } else {
                        $('#tbl-rendimiento-acumuladomes tbody').html('<tr><td colspan="5" class="text-center text-danger">Error al obtener datos</td></tr>');
                    }
                },
                error: function(err) {
                    console.error("Error ajax acumulado mes:", err);
                    $('#tbl-rendimiento-acumuladomes tbody').html('<tr><td colspan="5" class="text-center text-danger">Error de conexión</td></tr>');
                }
            });
        }

        // ============================================================
        // CARGAR DATOS TAB 3: ACUMULADO POR CALIDAD
        // ============================================================
        function cargarDatosAcumuladoCalidad() {
            const dataPost = {
                _token: '{{ csrf_token() }}',
                anio: filtros.anio.join(','),
                empresa: filtros.empresa.join(','),
                centro: filtros.centro.join(','),
                tipoproceso: filtros.tipoproceso.join(',')
            };

            $('#tbl-rendimiento-calidad tbody').html('<tr><td colspan="100" class="text-center text-muted">Cargando datos...</td></tr>');
            
            $.ajax({
                url: '{{ url("/ajax-listado-rendimientocalidad") }}',
                type: 'POST',
                data: dataPost,
                success: function(res) {
                    if (res.success) {
                        // Construir thead dinámico
                        let theadHtml = `<th class="fw-semibold text-secondary">Etiquetas de fila</th>`;
                        res.columnas.forEach(function(col) {
                            theadHtml += `<th class="fw-semibold text-secondary text-end">${col}</th>`;
                        });
                        theadHtml += `<th class="fw-semibold text-secondary text-end">Total general</th>`;
                        $('#thead-rendimiento-calidad').html(theadHtml);

                        // Construir tbody
                        let rowsHtml = '';
                        res.data.forEach(function(row) {
                            rowsHtml += `<tr style="cursor: pointer;" title="Doble clic para descargar el detalle" class="row-calidad" data-mesnum="${row.mes_num}">
                                <td>${row.mes}</td>`;
                            
                            res.columnas.forEach(function(col) {
                                let val = row.calidades[col];
                                let textVal = (val === 0 || val === null || val === undefined) ? '' : formatNumber(val) + ' %';
                                rowsHtml += `<td class="text-end">${textVal}</td>`;
                            });

                            let valFila = row.total_general_fila;
                            let textTotal = (valFila === null) ? '' : formatNumber(valFila) + ' %';
                            rowsHtml += `<td class="text-end fw-bold">${textTotal}</td></tr>`;
                        });

                        if (res.data.length === 0) {
                            rowsHtml = '<tr><td colspan="100" class="text-center text-muted">No se encontraron registros.</td></tr>';
                        }
                        $('#tbl-rendimiento-calidad tbody').html(rowsHtml);

                        // Construir tfoot
                        if (res.data.length > 0 && res.totales) {
                            let tfootHtml = `<tr><td>Total general</td>`;
                            res.columnas.forEach(function(col) {
                                let val = res.totales.calidades[col];
                                let textVal = (val === 0 || val === null || val === undefined) ? '' : formatNumber(val) + ' %';
                                tfootHtml += `<td class="text-end">${textVal}</td>`;
                            });
                            let valGlobal = res.totales.total_general_global;
                            let textGlobal = (valGlobal === null) ? '' : formatNumber(valGlobal) + ' %';
                            tfootHtml += `<td class="text-end fw-bold">${textGlobal}</td></tr>`;
                            $('#tbl-rendimiento-calidad tfoot').html(tfootHtml);
                        } else {
                            $('#tbl-rendimiento-calidad tfoot').empty();
                        }
                    } else {
                        $('#tbl-rendimiento-calidad tbody').html('<tr><td colspan="100" class="text-center text-danger">Error al obtener datos</td></tr>');
                    }
                },
                error: function(err) {
                    console.error("Error ajax acumulado calidad:", err);
                    $('#tbl-rendimiento-calidad tbody').html('<tr><td colspan="100" class="text-center text-danger">Error de conexión</td></tr>');
                }
            });
        }

        function formatNumber(num) {
            return Number(num).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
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

            // Centro: todos
            $('#filter-centro .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.centro.push($(this).data('value').toString());
            });

            // Tipo de Proceso: todos
            $('#filter-tipoproceso .btn-filter').each(function () {
                $(this).addClass('active');
                filtros.tipoproceso.push($(this).data('value').toString());
            });

            // Año: el más reciente
            const $primerAnio = $('#filter-anio .btn-filter').first();
            if ($primerAnio.length) {
                $primerAnio.addClass('active');
                filtros.anio.push($primerAnio.data('value').toString());
                actualizarFiltrosCascada();
            }
        });

        // ============================================================
        // EXPORTAR TABLA GENERAL A EXCEL
        // ============================================================
        $('#btn-export-rendimientozona').on('click', function () {
            const rows  = [];
            const heads = [];

            // Leer cabeceras
            $('#tbl-rendimiento-zona thead th').each(function () {
                heads.push('"' + $(this).text().trim() + '"');
            });

            // Leer filas del tbody
            $('#tbl-rendimiento-zona tbody tr').each(function () {
                if ($(this).find('td').length > 1) { // saltar fila de cargando
                    const cols = [];
                    $(this).find('td').each(function () {
                        let val = $(this).text().trim();
                        val = val.replace(/,/g, '');
                        val = val.replace(/%/g, '');
                        cols.push('"' + val + '"');
                    });
                    rows.push(cols.join(';'));
                }
            });

            // Leer fila del tfoot
            $('#tbl-rendimiento-zona tfoot tr').each(function () {
                const cols = [];
                $(this).find('td').each(function () {
                    let val = $(this).text().trim();
                    val = val.replace(/,/g, '');
                    val = val.replace(/%/g, '');
                    cols.push('"' + val + '"');
                });
                rows.push(cols.join(';'));
            });

            const bom = '\uFEFF';
            const csv = bom + heads.join(';') + '\n' + rows.join('\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `rendimiento_por_zona_${new Date().toISOString().slice(0,10)}.csv`;
            a.click();
            URL.revokeObjectURL(url);
        });

        // ============================================================
        // EXPORTAR DETALLE POR ZONA (DOBLE CLIC)
        // ============================================================
        $(document).on('dblclick', '#tbl-rendimiento-zona tbody tr', function () {
            const $row = $(this);
            const textZona = $row.find('td').first().text().trim();
            
            if (textZona === 'Cargando datos...' || textZona === 'No se encontraron registros.' || textZona === '') {
                return;
            }

            const originalCursor = $row.css('cursor');
            $row.css('cursor', 'wait');

            const dataPost = {
                _token: '{{ csrf_token() }}',
                anio: filtros.anio.join(','),
                empresa: filtros.empresa.join(','),
                centro: filtros.centro.join(','),
                tipoproceso: filtros.tipoproceso.join(','),
                node_zona: textZona
            };

            $.ajax({
                url: '{{ url("/ajax-detalle-rendimientozona") }}',
                method: 'POST',
                data: dataPost,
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
                        
                        const zonaStr = textZona.toLowerCase().replace(/\s+/g, '_');
                        a.download = `detalle_rendimiento_${zonaStr}_${new Date().toISOString().slice(0,10)}.csv`;
                        
                        a.click();
                        URL.revokeObjectURL(url);
                    } else {
                        alert('No se encontraron transacciones detalladas para esta Zona.');
                    }
                },
                error: function (xhr) {
                    $row.css('cursor', originalCursor);
                    alert('Error al descargar el detalle: ' + (xhr.responseJSON?.message ?? 'Error de red'));
                }
            });
        });

        // ============================================================
        // EXPORTAR TABLA MESES A EXCEL
        // ============================================================
        $('#btn-export-rendimientomes').on('click', function () {
            const rows  = [];
            const heads = [];

            // Leer cabeceras
            $('#tbl-rendimiento-mes thead th').each(function () {
                heads.push('"' + $(this).text().trim() + '"');
            });

            // Leer filas del tbody
            $('#tbl-rendimiento-mes tbody tr').each(function () {
                if ($(this).find('td').length > 1) { // saltar fila de cargando
                    const cols = [];
                    $(this).find('td').each(function () {
                        let val = $(this).text().trim();
                        val = val.replace(/,/g, '');
                        val = val.replace(/%/g, '');
                        cols.push('"' + val + '"');
                    });
                    rows.push(cols.join(';'));
                }
            });

            // Leer fila del tfoot
            $('#tbl-rendimiento-mes tfoot tr').each(function () {
                const cols = [];
                $(this).find('td').each(function () {
                    let val = $(this).text().trim();
                    val = val.replace(/,/g, '');
                    val = val.replace(/%/g, '');
                    cols.push('"' + val + '"');
                });
                rows.push(cols.join(';'));
            });

            const bom = '\uFEFF';
            const csv = bom + heads.join(';') + '\n' + rows.join('\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `rendimiento_por_mes_${new Date().toISOString().slice(0,10)}.csv`;
            a.click();
            URL.revokeObjectURL(url);
        });

        // ============================================================
        // EXPORTAR TABLA AÑO Y MESES A EXCEL
        // ============================================================
        $('#btn-export-rendimientoaniomes').on('click', function () {
            const rows  = [];
            const heads = [];

            $('#tbl-rendimiento-aniomes thead th').each(function () {
                heads.push('"' + $(this).text().trim() + '"');
            });

            $('#tbl-rendimiento-aniomes tbody tr').each(function () {
                if ($(this).find('td').length > 1) {
                    const cols = [];
                    $(this).find('td').each(function () {
                        let val = $(this).text().trim();
                        val = val.replace(/,/g, '');
                        val = val.replace(/%/g, '');
                        cols.push('"' + val + '"');
                    });
                    rows.push(cols.join(';'));
                }
            });

            $('#tbl-rendimiento-aniomes tfoot tr').each(function () {
                const cols = [];
                $(this).find('td').each(function () {
                    let val = $(this).text().trim();
                    val = val.replace(/,/g, '');
                    val = val.replace(/%/g, '');
                    cols.push('"' + val + '"');
                });
                rows.push(cols.join(';'));
            });

            const bom = '\uFEFF';
            const csv = bom + heads.join(';') + '\n' + rows.join('\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `rendimiento_por_anio_mes_${new Date().toISOString().slice(0,10)}.csv`;
            a.click();
            URL.revokeObjectURL(url);
        });

        // ============================================================
        // DOBLE CLIC PARA EXPORTAR DETALLES: TABLA ZONA-MES
        // ============================================================
        $(document).on('dblclick', '.row-zona-mes', function () {
            const $row = $(this);
            const textZona = $row.find('td:first').text().trim();
            
            const originalCursor = $row.css('cursor');
            $row.css('cursor', 'wait');

            const dataPost = {
                _token: '{{ csrf_token() }}',
                anio: filtros.anio.join(','),
                empresa: filtros.empresa.join(','),
                tipoproceso: filtros.tipoproceso.join(','),
                node_zona: textZona
            };

            $.ajax({
                url: '{{ url("/ajax-detalle-rendimientozona") }}',
                method: 'POST',
                data: dataPost,
                success: function (res) {
                    $row.css('cursor', originalCursor);
                    if (res.success && res.data.length > 0) {
                        const rows = [];
                        const heads = ["ORIGEN", "CODIGO", "NUMERO_PRODUCCION", "FECHA", "ZONA", "EMPRESA", "CLIENTE", "TIPO_PROCESO", "CLASE", "SUBFAMILIA", "UNIDAD_MEDIDA", "CANTIDAD_CALCULADA", "COSTO_TOTAL_MATERIAL"];
                        
                        res.data.forEach(function (d) {
                            const cols = [];
                            heads.forEach(function (h) {
                                let key = h.toLowerCase();
                                let val = d[key] !== null && d[key] !== undefined ? d[key] : '';
                                cols.push('"' + String(val).replace(/"/g, '""') + '"');
                            });
                            rows.push(cols.join(';'));
                        });

                        const bom = '\uFEFF';
                        const csv = bom + heads.join(';') + '\n' + rows.join('\n');
                        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        const zonaStr = textZona.toLowerCase().replace(/\s+/g, '_');
                        a.download = `detalle_rendimiento_${zonaStr}_${new Date().toISOString().slice(0,10)}.csv`;
                        a.click();
                        URL.revokeObjectURL(url);
                    } else {
                        alert('No se encontraron transacciones detalladas para esta Zona.');
                    }
                },
                error: function (xhr) {
                    $row.css('cursor', originalCursor);
                    alert('Error al descargar el detalle: ' + (xhr.responseJSON?.message ?? 'Error de red'));
                }
            });
        });

        // ============================================================
        // DOBLE CLIC PARA EXPORTAR DETALLES: TABLA AÑO-MES
        // ============================================================
        $(document).on('dblclick', '.row-anio-mes', function () {
            const $row = $(this);
            const textAnio = $row.find('td:first').text().trim();
            
            const originalCursor = $row.css('cursor');
            $row.css('cursor', 'wait');

            const dataPost = {
                _token: '{{ csrf_token() }}',
                empresa: filtros.empresa.join(','),
                centro: filtros.centro.join(','),
                tipoproceso: filtros.tipoproceso.join(','),
                node_anio: textAnio
            };

            $.ajax({
                url: '{{ url("/ajax-detalle-rendimientoanio") }}',
                method: 'POST',
                data: dataPost,
                success: function (res) {
                    $row.css('cursor', originalCursor);
                    if (res.success && res.data.length > 0) {
                        const rows = [];
                        const heads = ["ORIGEN", "CODIGO", "NUMERO_PRODUCCION", "FECHA", "ZONA", "EMPRESA", "CLIENTE", "TIPO_PROCESO", "CLASE", "SUBFAMILIA", "UNIDAD_MEDIDA", "CANTIDAD_CALCULADA", "COSTO_TOTAL_MATERIAL"];
                        
                        res.data.forEach(function (d) {
                            const cols = [];
                            heads.forEach(function (h) {
                                let key = h.toLowerCase();
                                let val = d[key] !== null && d[key] !== undefined ? d[key] : '';
                                cols.push('"' + String(val).replace(/"/g, '""') + '"');
                            });
                            rows.push(cols.join(';'));
                        });

                        const bom = '\uFEFF';
                        const csv = bom + heads.join(';') + '\n' + rows.join('\n');
                        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = `detalle_rendimiento_anio_${textAnio}_${new Date().toISOString().slice(0,10)}.csv`;
                        a.click();
                        URL.revokeObjectURL(url);
                    } else {
                        alert('No se encontraron transacciones detalladas para este Año.');
                    }
                },
                error: function (xhr) {
                    $row.css('cursor', originalCursor);
                    alert('Error al descargar el detalle: ' + (xhr.responseJSON?.message ?? 'Error de red'));
                }
            });
        });

        // ============================================================
        // EXPORTAR TABLA ACUMULADO MENSUAL (TAB 2) A EXCEL
        // ============================================================
        $('#btn-export-rendimientoacumuladomes').on('click', function () {
            const rows  = [];
            const heads = [];

            $('#tbl-rendimiento-acumuladomes thead th').each(function () {
                heads.push('"' + $(this).text().trim() + '"');
            });

            $('#tbl-rendimiento-acumuladomes tbody tr').each(function () {
                if ($(this).find('td').length > 1) {
                    const cols = [];
                    $(this).find('td').each(function () {
                        let val = $(this).text().trim();
                        val = val.replace(/,/g, '');
                        val = val.replace(/%/g, '');
                        cols.push('"' + val + '"');
                    });
                    rows.push(cols.join(';'));
                }
            });

            $('#tbl-rendimiento-acumuladomes tfoot tr').each(function () {
                const cols = [];
                $(this).find('td').each(function () {
                    let val = $(this).text().trim();
                    val = val.replace(/,/g, '');
                    val = val.replace(/%/g, '');
                    cols.push('"' + val + '"');
                });
                rows.push(cols.join(';'));
            });

            const bom = '\uFEFF';
            const csv = bom + heads.join(';') + '\n' + rows.join('\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `rendimiento_acumulado_mensual_${new Date().toISOString().slice(0,10)}.csv`;
            a.click();
            URL.revokeObjectURL(url);
        });

        // ============================================================
        // DOBLE CLIC PARA EXPORTAR DETALLES: TABLA ACUMULADO MENSUAL (TAB 2)
        // ============================================================
        $(document).on('dblclick', '.row-acumuladomes', function () {
            const $row = $(this);
            const numMes = $row.data('mesnum');
            const textMes = $row.find('td:first').text().trim();
            
            const originalCursor = $row.css('cursor');
            $row.css('cursor', 'wait');

            const dataPost = {
                _token: '{{ csrf_token() }}',
                anio: filtros.anio.join(','),
                empresa: filtros.empresa.join(','),
                centro: filtros.centro.join(','),
                tipoproceso: filtros.tipoproceso.join(','),
                node_mes: numMes
            };

            $.ajax({
                url: '{{ url("/ajax-detalle-rendimientoacumuladomes") }}',
                method: 'POST',
                data: dataPost,
                success: function (res) {
                    $row.css('cursor', originalCursor);
                    if (res.success && res.data.length > 0) {
                        const rows = [];
                        const heads = ["ORIGEN", "CODIGO", "NUMERO_PRODUCCION", "FECHA", "ZONA", "EMPRESA", "CLIENTE", "TIPO_PROCESO", "CLASE", "SUBFAMILIA", "UNIDAD_MEDIDA", "CANTIDAD_CALCULADA", "COSTO_TOTAL_MATERIAL"];
                        
                        res.data.forEach(function (d) {
                            const cols = [];
                            heads.forEach(function (h) {
                                let key = h.toLowerCase();
                                let val = d[key] !== null && d[key] !== undefined ? d[key] : '';
                                cols.push('"' + String(val).replace(/"/g, '""') + '"');
                            });
                            rows.push(cols.join(';'));
                        });

                        const bom = '\uFEFF';
                        const csv = bom + heads.join(';') + '\n' + rows.join('\n');
                        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = `detalle_rendimiento_${textMes.toLowerCase()}_${new Date().toISOString().slice(0,10)}.csv`;
                        a.click();
                        URL.revokeObjectURL(url);
                    } else {
                        alert(`No se encontraron transacciones detalladas para ${textMes}.`);
                    }
                },
                error: function (xhr) {
                    $row.css('cursor', originalCursor);
                    alert('Error al descargar el detalle: ' + (xhr.responseJSON?.message ?? 'Error de red'));
                }
            });
        });

        // ============================================================
        // EXPORTAR TABLA ACUMULADO POR CALIDAD (TAB 3) A EXCEL
        // ============================================================
        $('#btn-export-rendimientocalidad').on('click', function () {
            const rows  = [];
            const heads = [];

            $('#tbl-rendimiento-calidad thead th').each(function () {
                heads.push('"' + $(this).text().trim() + '"');
            });

            $('#tbl-rendimiento-calidad tbody tr').each(function () {
                if ($(this).find('td').length > 1) {
                    const cols = [];
                    $(this).find('td').each(function () {
                        let val = $(this).text().trim();
                        val = val.replace(/,/g, '');
                        val = val.replace(/%/g, '');
                        cols.push('"' + val + '"');
                    });
                    rows.push(cols.join(';'));
                }
            });

            $('#tbl-rendimiento-calidad tfoot tr').each(function () {
                const cols = [];
                $(this).find('td').each(function () {
                    let val = $(this).text().trim();
                    val = val.replace(/,/g, '');
                    val = val.replace(/%/g, '');
                    cols.push('"' + val + '"');
                });
                rows.push(cols.join(';'));
            });

            const bom = '\uFEFF';
            const csv = bom + heads.join(';') + '\n' + rows.join('\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `rendimiento_acumulado_calidad_${new Date().toISOString().slice(0,10)}.csv`;
            a.click();
            URL.revokeObjectURL(url);
        });

        // ============================================================
        // DOBLE CLIC PARA EXPORTAR DETALLES: TABLA ACUMULADO POR CALIDAD (TAB 3)
        // ============================================================
        $(document).on('dblclick', '.row-calidad', function () {
            const $row = $(this);
            const numMes = $row.data('mesnum');
            const textMes = $row.find('td:first').text().trim();
            
            const originalCursor = $row.css('cursor');
            $row.css('cursor', 'wait');

            const dataPost = {
                _token: '{{ csrf_token() }}',
                anio: filtros.anio.join(','),
                empresa: filtros.empresa.join(','),
                centro: filtros.centro.join(','),
                tipoproceso: filtros.tipoproceso.join(','),
                node_mes: numMes
            };

            $.ajax({
                url: '{{ url("/ajax-detalle-rendimientocalidad") }}',
                method: 'POST',
                data: dataPost,
                success: function (res) {
                    $row.css('cursor', originalCursor);
                    if (res.success && res.data.length > 0) {
                        const rows = [];
                        const heads = ["ORIGEN", "CODIGO", "NUMERO_PRODUCCION", "FECHA", "ZONA", "EMPRESA", "CLIENTE", "TIPO_PROCESO", "CLASE", "CLASE_2", "SUBFAMILIA", "UNIDAD_MEDIDA", "CANTIDAD_CALCULADA", "COSTO_TOTAL_MATERIAL"];
                        
                        res.data.forEach(function (d) {
                            const cols = [];
                            heads.forEach(function (h) {
                                let key = (h === "CLASE_2") ? "clase_nombre_2" : h.toLowerCase();
                                let val = d[key] !== null && d[key] !== undefined ? d[key] : '';
                                cols.push('"' + String(val).replace(/"/g, '""') + '"');
                            });
                            rows.push(cols.join(';'));
                        });

                        const bom = '\uFEFF';
                        const csv = bom + heads.join(';') + '\n' + rows.join('\n');
                        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = `detalle_calidad_${textMes.toLowerCase()}_${new Date().toISOString().slice(0,10)}.csv`;
                        a.click();
                        URL.revokeObjectURL(url);
                    } else {
                        alert(`No se encontraron transacciones detalladas para ${textMes}.`);
                    }
                },
                error: function (xhr) {
                    $row.css('cursor', originalCursor);
                    alert('Error al descargar el detalle: ' + (xhr.responseJSON?.message ?? 'Error de red'));
                }
            });
        });
    </script>
@endpush
