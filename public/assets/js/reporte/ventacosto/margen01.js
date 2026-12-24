$(document).ready(function () {
    "use strict";

    // Estado local de filtros seleccionados
    let filters = {
        anio: [],
        mes: [],
        empresa: [],
        sub_familia: [],
        centro: [],
        canal: [],
        tipo_cliente: []
    };

    // Configuración de modo multiselección por filtro (Regla 7 SKILL.md: anio y mes única por defecto)
    const multiselect = {
        anio: false,
        mes: false,
        empresa: true,
        sub_familia: true,
        centro: true,
        canal: true,
        tipo_cliente: true
    };

    let reportData = {
        porZona: [],
        porCanal: [],
        porMarca: []
    };
    let loadedTabs = {
        zona: false,
        canal: false,
        marca: false
    };
    let loadingTabs = {
        zona: false,
        canal: false,
        marca: false
    };
    let previousYears = [];
    let resetMesToLast = false;
    let cargandoCascada = false;

    init();

    function init() {
        // 1. Inicializar botones activos por defecto
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio = [$primerAnio.data('value').toString()];
            previousYears = [...filters.anio];
        }

        const $mesActivo = $('#filter-mes .btn-filter.active');
        if ($mesActivo.length) {
            filters.mes = [$mesActivo.data('value').toString()];
        } else {
            const $lastMes = $('#filter-mes .btn-filter').last();
            if ($lastMes.length) {
                $lastMes.addClass('active');
                filters.mes = [$lastMes.data('value').toString()];
            }
        }

        $('#filter-empresa .btn-filter').each(function () {
            $(this).addClass('active');
            filters.empresa.push($(this).data('value').toString());
        });

        $('#filter-sub_familia .btn-filter').each(function () {
            $(this).addClass('active');
            filters.sub_familia.push($(this).data('value').toString());
        });

        $('#filter-centro .btn-filter').each(function () {
            $(this).addClass('active');
            filters.centro.push($(this).data('value').toString());
        });

        $('#filter-canal .btn-filter').each(function () {
            $(this).addClass('active');
            filters.canal.push($(this).data('value').toString());
        });

        // 4. Por defecto Tipo Cliente todas seleccionadas
        $('#filter-tipo_cliente .btn-filter').each(function () {
            $(this).addClass('active');
            filters.tipo_cliente.push($(this).data('value').toString());
        });

        // 2. Aplicar clases de estado visual a los botones .toggle-multiselect
        Object.keys(multiselect).forEach(key => {
            const $btn = $(`.toggle-multiselect[data-filter="${key}"]`);
            if (multiselect[key]) {
                $btn.removeClass('text-muted').addClass('text-primary');
            } else {
                $btn.removeClass('text-primary').addClass('text-muted');
            }
        });

        // 3. Evento Click en Chips / Botones (.btn-filter)
        $(document).on('click', '.btn-filter', function () {
            const $btn = $(this);
            const parentId = $btn.closest('.filter-buttons').attr('id');
            if (!parentId) return;
            const filterId = parentId.replace('filter-', '');
            const valor = $btn.data('value').toString();

            const $container = $(`#filter-${filterId}`);
            const actives = $container.find('.btn-filter.active').length;

            // Regla de oro: Impedir que quede 0 seleccionados al hacer clic directo
            if ($btn.hasClass('active') && actives === 1) {
                return;
            }

            if (!multiselect[filterId]) {
                $container.find('.btn-filter').removeClass('active');
                $btn.addClass('active');
                filters[filterId] = [valor];
            } else {
                $btn.toggleClass('active');
                if ($btn.hasClass('active')) {
                    if (!filters[filterId].includes(valor)) filters[filterId].push(valor);
                } else {
                    filters[filterId] = filters[filterId].filter(v => v !== valor);
                }
            }

            actualizarFiltrosCascada();
        });

        // 4. Evento Click en Toggle Multiselección (.toggle-multiselect)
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
                    filters[filterId] = [$primerElemento.data('value').toString()];
                    actualizarFiltrosCascada();
                }
            }
        });

        // 5. Evento Click en Reset / Seleccionar Todos (.clear-filter)
        $(document).on('click', '.clear-filter', function (e) {
            e.stopPropagation();
            const filterId = $(this).data('filter');
            const $container = $(`#filter-${filterId}`);

            $container.find('.btn-filter:not(.d-none)').addClass('active');
            filters[filterId] = [];
            $container.find('.btn-filter.active:not(.d-none)').each(function () {
                filters[filterId].push($(this).data('value').toString());
            });

            multiselect[filterId] = true;
            $(`.toggle-multiselect[data-filter="${filterId}"]`).removeClass('text-muted').addClass('text-primary');

            actualizarFiltrosCascada();
        });

        // Expandir / Contraer Todo Clase
        $('#btn-expand-all-clase').on('click', function () {
            $('#tbody-margen01-clase .tree-level-2, #tbody-margen01-clase .tree-level-3').removeClass('d-none');
            $('#tbody-margen01-clase .tree-toggle-icon').text('expand_more');
        });

        $('#btn-collapse-all-clase').on('click', function () {
            $('#tbody-margen01-clase .tree-level-2, #tbody-margen01-clase .tree-level-3').addClass('d-none');
            $('#tbody-margen01-clase .tree-toggle-icon').text('chevron_right');
        });

        // Doble clic en celda: Zona
        $(document).on('dblclick', '#tbody-margen01-zona tr', function () {
            const zona = $(this).data('zona') || '';
            exportarDetalle('zona', zona, '', '', '', '');
        });

        // Doble clic en celda: Canal
        $(document).on('dblclick', '#tbody-margen01-canal tr', function () {
            const canal = $(this).data('canal') || '';
            exportarDetalle('canal', '', canal, '', '', '');
        });

        // Doble clic en celda: Clase / Calidad / Producto
        $(document).on('dblclick', '#tbody-margen01-clase tr', function () {
            const clase = $(this).data('clase') || '';
            const calidad = $(this).data('calidad') || '';
            const prod = $(this).data('producto') || '';
            exportarDetalle('clase', '', '', clase, calidad, prod);
        });

        // Botones exportar por sección
        $('.btn-export-section').on('click', function () {
            const seccion = $(this).data('seccion');
            exportarDetalle(seccion, '', '', '', '', '');
        });

        // Evento de cambio de pestaña (Lazy Loading por demanda)
        $('#pills-tab-margen01 button[data-bs-toggle="pill"]').on('shown.bs.tab', function (e) {
            const targetId = $(e.target).attr('id');
            let seccion = 'zona';
            if (targetId === 'tab-canal') seccion = 'canal';
            else if (targetId === 'tab-clase') seccion = 'marca';

            if (!loadedTabs[seccion]) {
                loadTabData(seccion);
            }
        });

        // Cargar por primera vez con cascada
        actualizarFiltrosCascada();
    }

    // 6. Actualizar Filtros en Cascada (AJAX)
    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const currentYearsStr = filters.anio.join(',');
        const previousYearsStr = previousYears.join(',');
        if (currentYearsStr !== previousYearsStr) {
            resetMesToLast = true;
            previousYears = [...filters.anio];
        }

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-margen01',
            type: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                mes: isAllMeses ? '' : filters.mes.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
                centro: isAllCentros ? '' : filters.centro.join(','),
                canal: isAllCanales ? '' : filters.canal.join(','),
                tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(',')
            },
            dataType: 'json',
            success: function (resp) {
                cargandoCascada = false;
                if (resp && resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
                    actualizarContenedorFiltro('mes', resp.meses, false);
                    actualizarContenedorFiltro('empresa', resp.empresas, false);
                    actualizarContenedorFiltro('sub_familia', resp.subfamilias, false);
                    actualizarContenedorFiltro('centro', resp.centros, false);
                    actualizarContenedorFiltro('canal', resp.canales, false);
                    actualizarContenedorFiltro('tipo_cliente', resp.tipos_clientes, false);
                }
                loadReport();
            },
            error: function () {
                cargandoCascada = false;
                loadReport();
            }
        });
    }

    // 7. Actualizar Visibilidad de Botones de Filtro según Cascada
    function actualizarContenedorFiltro(filterId, arrayValores, seleccionarTodos = false) {
        const $container = $(`#filter-${filterId}`);
        if (!$container.length) return;

        const stringValores = (arrayValores ?? []).map(v => v.toString());

        if (filterId === 'mes' && resetMesToLast && !multiselect['mes'] && stringValores.length > 0) {
            filters[filterId] = [stringValores[stringValores.length - 1]];
            resetMesToLast = false;
        }

        if (seleccionarTodos) {
            filters[filterId] = [];
        }

        $container.find('.btn-filter').each(function () {
            const $btn = $(this);
            const val = $btn.data('value').toString();

            if (stringValores.includes(val)) {
                $btn.removeClass('d-none');
                if (seleccionarTodos) {
                    $btn.addClass('active');
                    filters[filterId].push(val);
                } else {
                    if (filters[filterId].includes(val)) {
                        $btn.addClass('active');
                    } else {
                        $btn.removeClass('active');
                    }
                }
            } else {
                $btn.addClass('d-none').removeClass('active');
                filters[filterId] = filters[filterId].filter(v => v !== val);
            }
        });

        if (filters[filterId].length === 0 && stringValores.length > 0) {
            const defaultVal = filterId === 'mes' ? stringValores[stringValores.length - 1] : stringValores[0];
            const $defaultBtn = $container.find(`.btn-filter[data-value="${defaultVal}"]`);
            $defaultBtn.addClass('active');
            filters[filterId] = [defaultVal];
        }
    }

    function getActiveSection() {
        if ($('#tab-canal').hasClass('active')) return 'canal';
        if ($('#tab-clase').hasClass('active')) return 'marca';
        return 'zona';
    }

    function loadReport() {
        loadedTabs = { zona: false, canal: false, marca: false };
        reportData = { porZona: [], porCanal: [], porMarca: [] };

        const activeSec = getActiveSection();

        if (activeSec !== 'zona') {
            $('#tbody-margen01-zona').html(`
                <tr>
                    <td colspan="14" class="text-center py-4 text-muted">
                        <i class="material-symbols-outlined fs-6 align-middle me-1">touch_app</i> Haga clic en la pestaña para cargar los datos de Zona
                    </td>
                </tr>
            `);
        }
        if (activeSec !== 'canal') {
            $('#tbody-margen01-canal').html(`
                <tr>
                    <td colspan="14" class="text-center py-4 text-muted">
                        <i class="material-symbols-outlined fs-6 align-middle me-1">touch_app</i> Haga clic en la pestaña para cargar los datos de Canal
                    </td>
                </tr>
            `);
        }
        if (activeSec !== 'marca') {
            $('#tbody-margen01-clase').html(`
                <tr>
                    <td colspan="15" class="text-center py-4 text-muted">
                        <i class="material-symbols-outlined fs-6 align-middle me-1">touch_app</i> Haga clic en la pestaña para cargar los datos de Marca y Producto
                    </td>
                </tr>
            `);
        }

        loadTabData(activeSec);
    }

    function loadTabData(seccion) {
        if (loadingTabs[seccion]) return;
        loadingTabs[seccion] = true;

        const loadingHtmlZonaCanal = `
            <tr>
                <td colspan="14" class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <span class="ms-2">Cargando datos...</span>
                </td>
            </tr>
        `;
        const loadingHtmlMarca = `
            <tr>
                <td colspan="15" class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <span class="ms-2">Cargando datos de Marca y Producto...</span>
                </td>
            </tr>
        `;

        if (seccion === 'zona') $('#tbody-margen01-zona').html(loadingHtmlZonaCanal);
        else if (seccion === 'canal') $('#tbody-margen01-canal').html(loadingHtmlZonaCanal);
        else if (seccion === 'marca') $('#tbody-margen01-clase').html(loadingHtmlMarca);

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;

        const params = {
            _token: $('#token').val(),
            seccion: seccion,
            anio: filters.anio.join(','),
            mes: isAllMeses ? '' : filters.mes.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(',')
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-listado-margen-01',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (data) {
                loadingTabs[seccion] = false;
                loadedTabs[seccion] = true;

                if (data) {
                    if (seccion === 'zona') {
                        reportData.porZona = data.porZona || [];
                        renderZonaTable();
                    } else if (seccion === 'canal') {
                        reportData.porCanal = data.porCanal || [];
                        renderCanalTable();
                    } else if (seccion === 'marca') {
                        reportData.porMarca = data.porMarca || [];
                        renderClaseTable();
                    }
                }
            },
            error: function (xhr, status, error) {
                loadingTabs[seccion] = false;
                console.error(`Error al cargar datos de ${seccion}:`, error);
                const errorHtml = `
                    <tr>
                        <td colspan="${seccion === 'marca' ? 15 : 14}" class="text-center py-4 text-danger">
                            <i class="material-symbols-outlined fs-5 align-middle">error</i> Error al cargar datos.
                        </td>
                    </tr>
                `;
                if (seccion === 'zona') $('#tbody-margen01-zona').html(errorHtml);
                else if (seccion === 'canal') $('#tbody-margen01-canal').html(errorHtml);
                else if (seccion === 'marca') $('#tbody-margen01-clase').html(errorHtml);
            }
        });
    }

    // 1. RENDER ZONA
    function renderZonaTable() {
        const rows = reportData.porZona || [];
        if (rows.length === 0) {
            $('#tbody-margen01-zona').html(`<tr><td colspan="14" class="text-center py-4 text-muted">No se encontraron registros de Zona.</td></tr>`);
            return;
        }

        let grandVol50 = 0, grandPrd = 0, grandVenta = 0, grandVentaNeta = 0;
        let grandCosto = 0, grandGast = 0, grandCom = 0;

        rows.forEach(r => {
            grandVol50 += parseFloat(r.total_50kg) || 0;
            grandPrd += parseFloat(r.total_prd) || 0;
            grandVenta += parseFloat(r.total_venta) || 0;
            grandVentaNeta += parseFloat(r.total_venta_neta) || 0;
            grandCosto += parseFloat(r.total_costo) || 0;
            grandGast += parseFloat(r.total_gast_venta) || 0;
            grandCom += parseFloat(r.total_comision) || 0;
        });

        const grandMargOp = grandVentaNeta - grandCosto;
        const grandMargGasto = grandMargOp - grandGast - grandCom;

        let html = '';
        rows.forEach(r => {
            const vol50 = parseFloat(r.total_50kg) || 0;
            const prd = parseFloat(r.total_prd) || 0;
            const venta = parseFloat(r.total_venta) || 0;
            const vneta = parseFloat(r.total_venta_neta) || 0;
            const costo = parseFloat(r.total_costo) || 0;
            const gast = parseFloat(r.total_gast_venta) || 0;
            const com = parseFloat(r.total_comision) || 0;

            const partPct = grandVol50 > 0 ? (vol50 / grandVol50) * 100 : 0;
            const pVen50 = vol50 > 0 ? venta / vol50 : 0;
            const pVenN50 = vol50 > 0 ? vneta / vol50 : 0;
            const descPct = venta > 0 ? ((venta - vneta) / venta) * 100 : 0;
            const cUnt50 = vol50 > 0 ? costo / vol50 : 0;
            const margOp = vneta - costo;
            const margOpPct = vneta > 0 ? (margOp / vneta) * 100 : 0;
            const margGasto = margOp - gast - com;
            const margGastoPct = vneta > 0 ? (margGasto / vneta) * 100 : 0;

            html += `
                <tr data-zona="${r.zona}" title="Doble clic para descargar detalle de ${r.zona}">
                    <td class="table-sticky-col fw-bold">${r.zona}</td>
                    <td class="num">${formatNumber(vol50, 2)}</td>
                    <td class="num">${formatPercent(partPct)}</td>
                    <td class="num">${formatNumber(prd, 0)}</td>
                    <td class="num">${formatCurrency(venta)}</td>
                    <td class="num">${formatCurrency(vneta)}</td>
                    <td class="num">${formatCurrency(costo)}</td>
                    <td class="num">${formatCurrency(cUnt50)}</td>
                    <td class="num">${formatCurrency(margOp)}</td>
                    <td class="num ${margOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(margOpPct)}</td>
                    <td class="num">${formatCurrency(gast)}</td>
                    <td class="num">${formatCurrency(com)}</td>
                    <td class="num">${formatCurrency(margGasto)}</td>
                    <td class="num ${margGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(margGastoPct)}</td>
                </tr>
            `;
        });

        // Total Row
        html += renderSummaryRow('TOTAL ZONAS', grandVol50, grandPrd, grandVenta, grandVentaNeta, grandCosto, grandMargOp, grandGast, grandCom, grandMargGasto);
        $('#tbody-margen01-zona').html(html);
    }

    // 2. RENDER CANAL
    function renderCanalTable() {
        const rows = reportData.porCanal || [];
        if (rows.length === 0) {
            $('#tbody-margen01-canal').html(`<tr><td colspan="14" class="text-center py-4 text-muted">No se encontraron registros de Canal.</td></tr>`);
            return;
        }

        let grandVol50 = 0, grandPrd = 0, grandVenta = 0, grandVentaNeta = 0;
        let grandCosto = 0, grandGast = 0, grandCom = 0;

        rows.forEach(r => {
            grandVol50 += parseFloat(r.total_50kg) || 0;
            grandPrd += parseFloat(r.total_prd) || 0;
            grandVenta += parseFloat(r.total_venta) || 0;
            grandVentaNeta += parseFloat(r.total_venta_neta) || 0;
            grandCosto += parseFloat(r.total_costo) || 0;
            grandGast += parseFloat(r.total_gast_venta) || 0;
            grandCom += parseFloat(r.total_comision) || 0;
        });

        const grandMargOp = grandVentaNeta - grandCosto;
        const grandMargGasto = grandMargOp - grandGast - grandCom;

        let html = '';
        rows.forEach(r => {
            const vol50 = parseFloat(r.total_50kg) || 0;
            const prd = parseFloat(r.total_prd) || 0;
            const venta = parseFloat(r.total_venta) || 0;
            const vneta = parseFloat(r.total_venta_neta) || 0;
            const costo = parseFloat(r.total_costo) || 0;
            const gast = parseFloat(r.total_gast_venta) || 0;
            const com = parseFloat(r.total_comision) || 0;

            const partPct = grandVol50 > 0 ? (vol50 / grandVol50) * 100 : 0;
            const pVen50 = vol50 > 0 ? venta / vol50 : 0;
            const pVenN50 = vol50 > 0 ? vneta / vol50 : 0;
            const descPct = venta > 0 ? ((venta - vneta) / venta) * 100 : 0;
            const cUnt50 = vol50 > 0 ? costo / vol50 : 0;
            const margOp = vneta - costo;
            const margOpPct = vneta > 0 ? (margOp / vneta) * 100 : 0;
            const margGasto = margOp - gast - com;
            const margGastoPct = vneta > 0 ? (margGasto / vneta) * 100 : 0;

            html += `
                <tr data-canal="${r.canal}" title="Doble clic para descargar detalle de ${r.canal}">
                    <td class="table-sticky-col fw-bold">${r.canal}</td>
                    <td class="num">${formatNumber(vol50, 2)}</td>
                    <td class="num">${formatPercent(partPct)}</td>
                    <td class="num">${formatNumber(prd, 0)}</td>
                    <td class="num">${formatCurrency(venta)}</td>
                    <td class="num">${formatCurrency(vneta)}</td>
                    <td class="num">${formatCurrency(costo)}</td>
                    <td class="num">${formatCurrency(cUnt50)}</td>
                    <td class="num">${formatCurrency(margOp)}</td>
                    <td class="num ${margOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(margOpPct)}</td>
                    <td class="num">${formatCurrency(gast)}</td>
                    <td class="num">${formatCurrency(com)}</td>
                    <td class="num">${formatCurrency(margGasto)}</td>
                    <td class="num ${margGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(margGastoPct)}</td>
                </tr>
            `;
        });

        html += renderSummaryRow('TOTAL CANALES', grandVol50, grandPrd, grandVenta, grandVentaNeta, grandCosto, grandMargOp, grandGast, grandCom, grandMargGasto);
        $('#tbody-margen01-canal').html(html);
    }

    // 3. RENDER MARCA → PRODUCTO (ÁRBOL 2 NIVELES)
    function renderClaseTable() {
        const rows = reportData.porMarca || [];
        if (rows.length === 0) {
            $('#tbody-margen01-clase').html(`<tr><td colspan="15" class="text-center py-4 text-muted">No se encontraron registros de Marca.</td></tr>`);
            return;
        }

        let grandVol50 = 0, grandPrd = 0, grandVenta = 0, grandVentaNeta = 0;
        let grandCosto = 0, grandGast = 0, grandCom = 0;

        const marcas = {};

        rows.forEach(r => {
            const marcaKey = (r.marca || 'SIN MARCA').trim();
            const prodName = (r.nombre_producto || 'SIN PRODUCTO').trim();

            const vol50 = parseFloat(r.total_50kg) || 0;
            const prd   = parseFloat(r.total_prd) || 0;
            const venta = parseFloat(r.total_venta) || 0;
            const vneta = parseFloat(r.total_venta_neta) || 0;
            const costo = parseFloat(r.total_costo) || 0;
            const gast  = parseFloat(r.total_gast_venta) || 0;
            const com   = parseFloat(r.total_comision) || 0;

            grandVol50     += vol50;
            grandPrd       += prd;
            grandVenta     += venta;
            grandVentaNeta += vneta;
            grandCosto     += costo;
            grandGast      += gast;
            grandCom       += com;

            if (!marcas[marcaKey]) {
                marcas[marcaKey] = { vol50: 0, prd: 0, venta: 0, vneta: 0, costo: 0, gast: 0, com: 0, productos: [] };
            }
            marcas[marcaKey].vol50  += vol50;
            marcas[marcaKey].prd    += prd;
            marcas[marcaKey].venta  += venta;
            marcas[marcaKey].vneta  += vneta;
            marcas[marcaKey].costo  += costo;
            marcas[marcaKey].gast   += gast;
            marcas[marcaKey].com    += com;
            marcas[marcaKey].productos.push({ nombre: prodName, vol50, prd, venta, vneta, costo, gast, com });
        });

        const grandMargOp    = grandVentaNeta - grandCosto;
        const grandMargGasto = grandMargOp - grandGast - grandCom;

        let html = '';
        let rowIdx = 0;

        Object.keys(marcas).sort().forEach(marcaKey => {
            const m = marcas[marcaKey];
            const marcaId = 'marca-' + (rowIdx++);

            const partPct      = grandVol50 > 0 ? (m.vol50 / grandVol50) * 100 : 0;
            const cUnt50       = m.vol50 > 0 ? m.costo / m.vol50 : 0;
            const margOp       = m.vneta - m.costo;
            const margOpPct    = m.vneta > 0 ? (margOp / m.vneta) * 100 : 0;
            const margGasto    = margOp - m.gast - m.com;
            const margGastoPct = m.vneta > 0 ? (margGasto / m.vneta) * 100 : 0;

            // Nivel 1: Marca (expandible, contraído por defecto)
            html += `
                <tr class="tree-level-1" data-id="${marcaId}" data-clase="${marcaKey}" title="Doble clic para descargar detalle de ${marcaKey}">
                    <td class="table-sticky-col text-start tree-cell-toggle">
                        <i class="material-symbols-outlined tree-toggle-icon" data-target="${marcaId}">chevron_right</i>
                        <span class="fw-bold">${marcaKey}</span>
                    </td>
                    <td class="text-start"></td>
                    <td class="num">${formatNumber(m.vol50, 2)}</td>
                    <td class="num">${formatPercent(partPct)}</td>
                    <td class="num">${formatNumber(m.prd, 0)}</td>
                    <td class="num">${formatCurrency(m.venta)}</td>
                    <td class="num">${formatCurrency(m.vneta)}</td>
                    <td class="num">${formatCurrency(m.costo)}</td>
                    <td class="num">${formatCurrency(cUnt50)}</td>
                    <td class="num">${formatCurrency(margOp)}</td>
                    <td class="num ${margOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(margOpPct)}</td>
                    <td class="num">${formatCurrency(m.gast)}</td>
                    <td class="num">${formatCurrency(m.com)}</td>
                    <td class="num">${formatCurrency(margGasto)}</td>
                    <td class="num ${margGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(margGastoPct)}</td>
                </tr>
            `;

            // Nivel 2: Productos dentro de la marca (contraído d-none)
            m.productos.sort((a, b) => a.nombre.localeCompare(b.nombre)).forEach(p => {
                const prdPartPct      = grandVol50 > 0 ? (p.vol50 / grandVol50) * 100 : 0;
                const prdCUnt50       = p.vol50 > 0 ? p.costo / p.vol50 : 0;
                const prdMargOp       = p.vneta - p.costo;
                const prdMargOpPct    = p.vneta > 0 ? (prdMargOp / p.vneta) * 100 : 0;
                const prdMargGasto    = prdMargOp - p.gast - p.com;
                const prdMargGastoPct = p.vneta > 0 ? (prdMargGasto / p.vneta) * 100 : 0;

                html += `
                    <tr class="tree-level-2 parent-${marcaId} d-none" data-clase="${marcaKey}" data-producto="${p.nombre}" title="Doble clic para descargar detalle de ${p.nombre}">
                        <td class="table-sticky-col text-start text-muted ps-3" style="font-size: 0.78rem;">${marcaKey}</td>
                        <td class="text-start fw-medium text-dark ps-2">
                            <i class="material-symbols-outlined fs-6 align-middle text-muted me-1">inventory_2</i>
                            <span>${p.nombre}</span>
                        </td>
                        <td class="num">${formatNumber(p.vol50, 2)}</td>
                        <td class="num">${formatPercent(prdPartPct)}</td>
                        <td class="num">${formatNumber(p.prd, 0)}</td>
                        <td class="num">${formatCurrency(p.venta)}</td>
                        <td class="num">${formatCurrency(p.vneta)}</td>
                        <td class="num">${formatCurrency(p.costo)}</td>
                        <td class="num">${formatCurrency(prdCUnt50)}</td>
                        <td class="num">${formatCurrency(prdMargOp)}</td>
                        <td class="num ${prdMargOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(prdMargOpPct)}</td>
                        <td class="num">${formatCurrency(p.gast)}</td>
                        <td class="num">${formatCurrency(p.com)}</td>
                        <td class="num">${formatCurrency(prdMargGasto)}</td>
                        <td class="num ${prdMargGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(prdMargGastoPct)}</td>
                    </tr>
                `;
            });
        });

        // Fila Total
        const gCUnt50       = grandVol50 > 0 ? grandCosto / grandVol50 : 0;
        const gMargOpPct    = grandVentaNeta > 0 ? (grandMargOp / grandVentaNeta) * 100 : 0;
        const gMargGastoPct = grandVentaNeta > 0 ? (grandMargGasto / grandVentaNeta) * 100 : 0;

        html += `
            <tr class="total-row">
                <td class="table-sticky-col text-start fw-bold">TOTAL MARCAS</td>
                <td class="text-start"></td>
                <td class="num">${formatNumber(grandVol50, 2)}</td>
                <td class="num">100.00%</td>
                <td class="num">${formatNumber(grandPrd, 0)}</td>
                <td class="num">${formatCurrency(grandVenta)}</td>
                <td class="num">${formatCurrency(grandVentaNeta)}</td>
                <td class="num">${formatCurrency(grandCosto)}</td>
                <td class="num">${formatCurrency(gCUnt50)}</td>
                <td class="num">${formatCurrency(grandMargOp)}</td>
                <td class="num ${gMargOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(gMargOpPct)}</td>
                <td class="num">${formatCurrency(grandGast)}</td>
                <td class="num">${formatCurrency(grandCom)}</td>
                <td class="num">${formatCurrency(grandMargGasto)}</td>
                <td class="num ${gMargGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(gMargGastoPct)}</td>
            </tr>
        `;

        $('#tbody-margen01-clase').html(html);

        // Toggle expand/collapse
        $('#tbody-margen01-clase .tree-toggle-icon').off('click').on('click', function (e) {
            e.stopPropagation();
            const targetId   = $(this).data('target');
            const isExpanded = $(this).text() === 'expand_more';
            if (isExpanded) {
                $(this).text('chevron_right');
                $(`.parent-${targetId}`).addClass('d-none');
            } else {
                $(this).text('expand_more');
                $(`.tree-level-2.parent-${targetId}`).removeClass('d-none');
            }
        });

        // Click en fila nivel 1 delega al ícono
        $('#tbody-margen01-clase .tree-level-1').off('click').on('click', function (e) {
            if ($(e.target).hasClass('tree-toggle-icon')) return;
            $(this).find('.tree-toggle-icon').trigger('click');
        });
    }


    function renderSummaryRow(title, vol50, prd, venta, vneta, costo, margOp, gast, com, margGasto) {
        const pVen50 = vol50 > 0 ? venta / vol50 : 0;
        const pVenN50 = vol50 > 0 ? vneta / vol50 : 0;
        const descPct = venta > 0 ? ((venta - vneta) / venta) * 100 : 0;
        const cUnt50 = vol50 > 0 ? costo / vol50 : 0;
        const margOpPct = vneta > 0 ? (margOp / vneta) * 100 : 0;
        const margGastoPct = vneta > 0 ? (margGasto / vneta) * 100 : 0;

        return `
            <tr class="total-row">
                <td class="table-sticky-col text-uppercase">${title}</td>
                <td class="num">${formatNumber(vol50, 2)}</td>
                <td class="num">100.00%</td>
                <td class="num">${formatNumber(prd, 0)}</td>
                <td class="num">${formatCurrency(venta)}</td>
                <td class="num">${formatCurrency(vneta)}</td>
                <td class="num">${formatCurrency(costo)}</td>
                <td class="num">${formatCurrency(cUnt50)}</td>
                <td class="num">${formatCurrency(margOp)}</td>
                <td class="num ${margOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(margOpPct)}</td>
                <td class="num">${formatCurrency(gast)}</td>
                <td class="num">${formatCurrency(com)}</td>
                <td class="num">${formatCurrency(margGasto)}</td>
                <td class="num ${margGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(margGastoPct)}</td>
            </tr>
        `;
    }

    function exportarDetalle(seccion, zona, canal, clase, calidad, producto) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = (window.baseUrl || '') + '/descargar-margen-01-detalle';
        form.target = '_blank';

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;

        const params = {
            _token: $('#token').val(),
            seccion: seccion,
            zona_clic: zona,
            canal_clic: canal,
            clase_clic: clase,
            calidad_clic: calidad,
            producto_clic: producto,
            anio: filters.anio,
            mes: isAllMeses ? [] : filters.mes,
            empresa: isAllEmpresas ? [] : filters.empresa,
            sub_familia: isAllSubfamilias ? [] : filters.sub_familia,
            centro: isAllCentros ? [] : filters.centro,
            canal: isAllCanales ? [] : filters.canal,
            tipo_cliente: isAllTipos ? [] : filters.tipo_cliente
        };

        for (const key in params) {
            if (Array.isArray(params[key])) {
                params[key].forEach(val => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `${key}[]`;
                    input.value = val;
                    form.appendChild(input);
                });
            } else {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = params[key];
                form.appendChild(input);
            }
        }

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }

    function formatNumber(val, decimals = 2) {
        if (isNaN(val) || val === null) return '0.00';
        return Number(val).toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    function formatCurrency(val) {
        if (isNaN(val) || val === null) return 'S/ 0.00';
        return 'S/ ' + Number(val).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function formatPercent(val) {
        if (isNaN(val) || val === null) return '0.00%';
        return Number(val).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + '%';
    }
});
