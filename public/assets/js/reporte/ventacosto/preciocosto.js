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

    let reportData = [];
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

        // Acciones de tabla
        $('#btn-expand-all').on('click', function () {
            $('.tree-level-2, .tree-level-3').removeClass('d-none');
            $('.tree-toggle-icon').text('expand_more');
        });

        $('#btn-collapse-all').on('click', function () {
            $('.tree-level-2, .tree-level-3').addClass('d-none');
            $('.tree-toggle-icon').text('chevron_right');
        });

        $(document).on('dblclick', '#tbody-precio-costo tr', function () {
            const peso = $(this).data('peso') !== undefined ? $(this).data('peso').toString() : '';
            const marca = $(this).data('marca') || '';
            const prod = $(this).data('producto') || '';
            exportarDetalle(peso, marca, prod);
        });

        $('#btn-export-excel').on('click', function () {
            exportarDetalle('', '', '');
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
        const isAllSubFamilias = $('#filter-sub_familia').length ? (filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length) : true;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-preciocosto',
            type: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                mes: isAllMeses ? '' : filters.mes.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                sub_familia: isAllSubFamilias ? '' : filters.sub_familia.join(','),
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
                    if ($('#filter-sub_familia').length) actualizarContenedorFiltro('sub_familia', resp.subfamilias, false);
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

    function loadReport() {
        $('#tbody-precio-costo').html(`
            <tr>
                <td colspan="13" class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <span class="ms-2">Cargando datos de Precio - Costo...</span>
                </td>
            </tr>
        `);

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubFamilias = $('#filter-sub_familia').length ? (filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length) : true;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;

        const params = {
            _token: $('#token').val(),
            anio: filters.anio.join(','),
            mes: isAllMeses ? '' : filters.mes.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            sub_familia: isAllSubFamilias ? '' : filters.sub_familia.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(',')
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-listado-precio-costo',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (data) {
                reportData = data || [];
                renderTree();
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar datos:', error);
                $('#tbody-precio-costo').html(`
                    <tr>
                        <td colspan="15" class="text-center py-4 text-danger">
                            <i class="material-symbols-outlined fs-5 align-middle">error</i>
                            Error al cargar datos.
                        </td>
                    </tr>
                `);
            }
        });
    }

    function renderTree() {
        if (!reportData || reportData.length === 0) {
            $('#tbody-precio-costo').html(`
                <tr>
                    <td colspan="15" class="text-center py-4 text-muted">
                        No se encontraron registros con los filtros seleccionados.
                    </td>
                </tr>
            `);
            actualizarKPIs(0, 0, 0, 0, 0);
            return;
        }

        let grandVol50 = 0, grandPrd = 0, grandVenta = 0, grandVentaNeta = 0;
        let grandCosto = 0, grandGast = 0, grandCom = 0;

        // Agrupación jerárquica: PESO -> MARCA -> PRODUCTOS
        const pesos = {};

        reportData.forEach(row => {
            const pesoKey = (row.peso !== null && row.peso !== undefined && row.peso !== '') ? row.peso.toString().trim() : '0';
            const marcaKey = (row.marca || 'SIN MARCA').trim();
            const vol50 = parseFloat(row.total_50kg) || 0;
            const prd = parseFloat(row.total_prd) || 0;
            const venta = parseFloat(row.total_venta) || 0;
            const vneta = parseFloat(row.total_venta_neta) || 0;
            const costo = parseFloat(row.total_costo) || 0;
            const gast = parseFloat(row.total_gast_venta) || 0;
            const com = parseFloat(row.total_comision) || 0;

            grandVol50 += vol50;
            grandPrd += prd;
            grandVenta += venta;
            grandVentaNeta += vneta;
            grandCosto += costo;
            grandGast += gast;
            grandCom += com;

            if (!pesos[pesoKey]) {
                pesos[pesoKey] = {
                    vol50: 0, prd: 0, venta: 0, vneta: 0, costo: 0, gast: 0, com: 0,
                    marcas: {}
                };
            }

            pesos[pesoKey].vol50 += vol50;
            pesos[pesoKey].prd += prd;
            pesos[pesoKey].venta += venta;
            pesos[pesoKey].vneta += vneta;
            pesos[pesoKey].costo += costo;
            pesos[pesoKey].gast += gast;
            pesos[pesoKey].com += com;

            if (!pesos[pesoKey].marcas[marcaKey]) {
                pesos[pesoKey].marcas[marcaKey] = {
                    vol50: 0, prd: 0, venta: 0, vneta: 0, costo: 0, gast: 0, com: 0,
                    productos: []
                };
            }

            pesos[pesoKey].marcas[marcaKey].vol50 += vol50;
            pesos[pesoKey].marcas[marcaKey].prd += prd;
            pesos[pesoKey].marcas[marcaKey].venta += venta;
            pesos[pesoKey].marcas[marcaKey].vneta += vneta;
            pesos[pesoKey].marcas[marcaKey].costo += costo;
            pesos[pesoKey].marcas[marcaKey].gast += gast;
            pesos[pesoKey].marcas[marcaKey].com += com;

            pesos[pesoKey].marcas[marcaKey].productos.push({
                nombre: row.nombre_producto,
                vol50, prd, venta, vneta, costo, gast, com
            });
        });

        // KPIs removidos según requerimiento del usuario
        let tbodyHtml = '';
        let rowIdx = 0;

        // Ordenar pesos numéricamente
        const sortedPesos = Object.keys(pesos).sort((a, b) => parseFloat(a) - parseFloat(b));

        sortedPesos.forEach(pesoKey => {
            const p = pesos[pesoKey];
            const pesoId = 'p-' + (rowIdx++);
            const labelPeso = (parseFloat(pesoKey) > 0 ? parseFloat(pesoKey) + ' KG' : 'SIN PESO');

            const pVen50 = p.vol50 > 0 ? p.venta / p.vol50 : 0;
            const pVenUnt = p.prd > 0 ? p.venta / p.prd : 0;
            const descPct = p.venta > 0 ? ((p.venta - p.vneta) / p.venta) * 100 : 0;
            const pVenUntN = p.prd > 0 ? p.vneta / p.prd : 0;
            const cUnt = p.prd > 0 ? p.costo / p.prd : 0;
            const margOp = p.vneta - p.costo;
            const margOpPct = p.vneta > 0 ? (margOp / p.vneta) * 100 : 0;
            const gastUnt = p.prd > 0 ? p.gast / p.prd : 0;
            const comUnt = p.prd > 0 ? p.com / p.prd : 0;
            const margGasto = margOp - p.gast - p.com;
            const margGastoPct = p.vneta > 0 ? (margGasto / p.vneta) * 100 : 0;

            // Fila Nivel 1: Presentación / Peso (inicia contraído)
            tbodyHtml += `
                <tr class="tree-level-1" data-id="${pesoId}" data-peso="${pesoKey}" title="Doble clic para descargar detalle de ${labelPeso}">
                    <td class="table-sticky-col text-start tree-cell-toggle">
                        <i class="material-symbols-outlined tree-toggle-icon" data-target="${pesoId}">chevron_right</i>
                        <span class="fw-bold">${labelPeso}</span>
                    </td>
                    <td class="text-start"></td>
                    <td class="text-start"></td>
                    <td class="num">${formatNumber(p.vol50, 2)}</td>
                    <td class="num">${formatCurrency(pVen50)}</td>
                    <td class="num">${formatCurrency(pVenUnt)}</td>
                    <td class="num">${formatPercent(descPct)}</td>
                    <td class="num">${formatCurrency(pVenUntN)}</td>
                    <td class="num">${formatCurrency(cUnt)}</td>
                    <td class="num ${margOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(margOpPct)}</td>
                    <td class="num">${formatCurrency(gastUnt)}</td>
                    <td class="num">${formatCurrency(comUnt)}</td>
                    <td class="num ${margGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(margGastoPct)}</td>
                </tr>
            `;

            // Nivel 2: Marcas dentro de este peso (inicia contraído con d-none)
            Object.keys(p.marcas).sort().forEach(marcaKey => {
                const m = p.marcas[marcaKey];
                const marcaId = pesoId + '-m-' + (rowIdx++);

                const mPVen50 = m.vol50 > 0 ? m.venta / m.vol50 : 0;
                const mPVenUnt = m.prd > 0 ? m.venta / m.prd : 0;
                const mDescPct = m.venta > 0 ? ((m.venta - m.vneta) / m.venta) * 100 : 0;
                const mPVenUntN = m.prd > 0 ? m.vneta / m.prd : 0;
                const mCUnt = m.prd > 0 ? m.costo / m.prd : 0;
                const mMargOp = m.vneta - m.costo;
                const mMargOpPct = m.vneta > 0 ? (mMargOp / m.vneta) * 100 : 0;
                const mGastUnt = m.prd > 0 ? m.gast / m.prd : 0;
                const mComUnt = m.prd > 0 ? m.com / m.prd : 0;
                const mMargGasto = mMargOp - m.gast - m.com;
                const mMargGastoPct = m.vneta > 0 ? (mMargGasto / m.vneta) * 100 : 0;

                tbodyHtml += `
                    <tr class="tree-level-2 parent-${pesoId} d-none" data-id="${marcaId}" data-parent="${pesoId}" data-peso="${pesoKey}" data-marca="${marcaKey}" title="Doble clic para detalle de ${marcaKey}">
                        <td class="table-sticky-col text-start text-muted ps-3" style="font-size: 0.78rem;">${labelPeso}</td>
                        <td class="text-start tree-cell-toggle">
                            <i class="material-symbols-outlined tree-toggle-icon" data-target="${marcaId}">chevron_right</i>
                            <span class="fw-bold">${marcaKey}</span>
                        </td>
                        <td class="text-start"></td>
                        <td class="num">${formatNumber(m.vol50, 2)}</td>
                        <td class="num">${formatCurrency(mPVen50)}</td>
                        <td class="num">${formatCurrency(mPVenUnt)}</td>
                        <td class="num">${formatPercent(mDescPct)}</td>
                        <td class="num">${formatCurrency(mPVenUntN)}</td>
                        <td class="num">${formatCurrency(mCUnt)}</td>
                        <td class="num ${mMargOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(mMargOpPct)}</td>
                        <td class="num">${formatCurrency(mGastUnt)}</td>
                        <td class="num">${formatCurrency(mComUnt)}</td>
                        <td class="num ${mMargGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(mMargGastoPct)}</td>
                    </tr>
                `;

                // Nivel 3: Productos dentro de la marca (inicia contraído con d-none)
                m.productos.sort((a, b) => a.nombre.localeCompare(b.nombre)).forEach(prod => {
                    const prdPVen50 = prod.vol50 > 0 ? prod.venta / prod.vol50 : 0;
                    const prdPVenUnt = prod.prd > 0 ? prod.venta / prod.prd : 0;
                    const prdDescPct = prod.venta > 0 ? ((prod.venta - prod.vneta) / prod.venta) * 100 : 0;
                    const prdPVenUntN = prod.prd > 0 ? prod.vneta / prod.prd : 0;
                    const prdCUnt = prod.prd > 0 ? prod.costo / prod.prd : 0;
                    const prdMargOp = prod.vneta - prod.costo;
                    const prdMargOpPct = prod.vneta > 0 ? (prdMargOp / prod.vneta) * 100 : 0;
                    const prdGastUnt = prod.prd > 0 ? prod.gast / prod.prd : 0;
                    const prdComUnt = prod.prd > 0 ? prod.com / prod.prd : 0;
                    const prdMargGasto = prdMargOp - prod.gast - prod.com;
                    const prdMargGastoPct = prod.vneta > 0 ? (prdMargGasto / prod.vneta) * 100 : 0;

                    tbodyHtml += `
                        <tr class="tree-level-3 parent-${marcaId} parent-${pesoId} d-none" data-peso="${pesoKey}" data-marca="${marcaKey}" data-producto="${prod.nombre}" title="Doble clic para descargar detalle de ${prod.nombre}">
                            <td class="table-sticky-col text-start text-muted ps-3" style="font-size: 0.75rem;">${labelPeso}</td>
                            <td class="text-start text-muted ps-3" style="font-size: 0.78rem;">${marcaKey}</td>
                            <td class="text-start fw-medium text-dark ps-2">
                                <i class="material-symbols-outlined fs-6 align-middle text-muted me-1">inventory_2</i>
                                <span>${prod.nombre}</span>
                            </td>
                            <td class="num">${formatNumber(prod.vol50, 2)}</td>
                            <td class="num">${formatCurrency(prdPVen50)}</td>
                            <td class="num">${formatCurrency(prdPVenUnt)}</td>
                            <td class="num">${formatPercent(prdDescPct)}</td>
                            <td class="num">${formatCurrency(prdPVenUntN)}</td>
                            <td class="num">${formatCurrency(prdCUnt)}</td>
                            <td class="num ${prdMargOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(prdMargOpPct)}</td>
                            <td class="num">${formatCurrency(prdGastUnt)}</td>
                            <td class="num">${formatCurrency(prdComUnt)}</td>
                            <td class="num ${prdMargGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(prdMargGastoPct)}</td>
                        </tr>
                    `;
                });
            });
        });

        // Fila Total General
        const grandMargOp = grandVentaNeta - grandCosto;
        const grandMargGasto = grandMargOp - grandGast - grandCom;
        const gPVen50 = grandVol50 > 0 ? grandVenta / grandVol50 : 0;
        const gPVenUnt = grandPrd > 0 ? grandVenta / grandPrd : 0;
        const gDescPct = grandVenta > 0 ? ((grandVenta - grandVentaNeta) / grandVenta) * 100 : 0;
        const gPVenUntN = grandPrd > 0 ? grandVentaNeta / grandPrd : 0;
        const gCUnt = grandPrd > 0 ? grandCosto / grandPrd : 0;
        const gMargOpPct = grandVentaNeta > 0 ? (grandMargOp / grandVentaNeta) * 100 : 0;
        const gGastUnt = grandPrd > 0 ? grandGast / grandPrd : 0;
        const gComUnt = grandPrd > 0 ? grandCom / grandPrd : 0;
        const gMargGastoPct = grandVentaNeta > 0 ? (grandMargGasto / grandVentaNeta) * 100 : 0;

        tbodyHtml += `
            <tr class="total-row">
                <td class="table-sticky-col text-start fw-bold">TOTAL GENERAL</td>
                <td class="text-start"></td>
                <td class="text-start"></td>
                <td class="num">${formatNumber(grandVol50, 2)}</td>
                <td class="num">${formatCurrency(gPVen50)}</td>
                <td class="num">${formatCurrency(gPVenUnt)}</td>
                <td class="num">${formatPercent(gDescPct)}</td>
                <td class="num">${formatCurrency(gPVenUntN)}</td>
                <td class="num">${formatCurrency(gCUnt)}</td>
                <td class="num ${gMargOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(gMargOpPct)}</td>
                <td class="num">${formatCurrency(gGastUnt)}</td>
                <td class="num">${formatCurrency(gComUnt)}</td>
                <td class="num ${gMargGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(gMargGastoPct)}</td>
            </tr>
        `;

        $('#tbody-precio-costo').html(tbodyHtml);

        // Click en íconos de expansión
        $('.tree-toggle-icon').off('click').on('click', function (e) {
            e.stopPropagation();
            const targetId = $(this).data('target');
            const isExpanded = $(this).text() === 'expand_more';

            if (isExpanded) {
                $(this).text('chevron_right');
                $(`.parent-${targetId}`).addClass('d-none');
                $(`.parent-${targetId} .tree-toggle-icon`).text('chevron_right');
            } else {
                $(this).text('expand_more');
                if (targetId.startsWith('p-') && !targetId.includes('-m-')) {
                    $(`.tree-level-2.parent-${targetId}`).removeClass('d-none');
                } else {
                    $(`.tree-level-3.parent-${targetId}`).removeClass('d-none');
                }
            }
        });

        // Click en fila de nivel 1 para expandir/contraer
        $('.tree-level-1').off('click').on('click', function (e) {
            if ($(e.target).hasClass('tree-toggle-icon')) return;
            $(this).find('.tree-toggle-icon').trigger('click');
        });

        // Click en fila de nivel 2 para expandir/contraer
        $('.tree-level-2').off('click').on('click', function (e) {
            if ($(e.target).hasClass('tree-toggle-icon')) return;
            $(this).find('.tree-toggle-icon').trigger('click');
        });
    }

    function exportarDetalle(peso, marca, producto) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = (window.baseUrl || '') + '/descargar-precio-costo-detalle';
        form.target = '_blank';

        const params = {
            _token: $('#token').val(),
            peso_clic: peso,
            marca_clic: marca,
            producto_clic: producto,
            anio: filters.anio,
            mes: filters.mes,
            empresa: filters.empresa,
            sub_familia: filters.sub_familia,
            centro: filters.centro,
            canal: filters.canal,
            tipo_cliente: filters.tipo_cliente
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
