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

    // Configuración de modo multiselección por filtro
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
            const actives = $container.find('.btn-filter.active:not(.d-none)').length;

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

        // 4. Toggle Multiselección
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

        // 5. Clear / Select All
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

        // 6. Expandir / Contraer Todo
        $('#btn-expand-all').on('click', function () {
            $('#tbody-margen-presentacion tr').removeClass('d-none');
            $('#tbody-margen-presentacion .tree-toggle-icon').text('expand_more');
        });

        $('#btn-collapse-all').on('click', function () {
            $('#tbody-margen-presentacion tr.tree-level-2, #tbody-margen-presentacion tr.tree-level-3, #tbody-margen-presentacion tr.tree-level-4').addClass('d-none');
            $('#tbody-margen-presentacion .tree-toggle-icon').text('chevron_right');
        });

        // 7. Click en fila / chevron para expandir / contraer
        $(document).on('click', '#tbody-margen-presentacion tr', function (e) {
            const $row = $(this);
            const rowClass = $row.attr('class') || '';

            if (rowClass.includes('tree-level-1')) {
                const presId = $row.data('pres-id');
                const $icon = $row.find('.tree-toggle-icon');
                const isExpanded = $icon.text().trim() === 'expand_more';

                if (isExpanded) {
                    $icon.text('chevron_right');
                    $(`#tbody-margen-presentacion tr[data-pres-parent="${presId}"]`).addClass('d-none');
                    $(`#tbody-margen-presentacion tr[data-pres-parent="${presId}"] .tree-toggle-icon`).text('chevron_right');
                } else {
                    $icon.text('expand_more');
                    $(`#tbody-margen-presentacion tr.tree-level-2[data-pres-parent="${presId}"]`).removeClass('d-none');
                }
            } else if (rowClass.includes('tree-level-2')) {
                const pesoId = $row.data('peso-id');
                const $icon = $row.find('.tree-toggle-icon');
                const isExpanded = $icon.text().trim() === 'expand_more';

                if (isExpanded) {
                    $icon.text('chevron_right');
                    $(`#tbody-margen-presentacion tr[data-peso-parent="${pesoId}"]`).addClass('d-none');
                    $(`#tbody-margen-presentacion tr[data-peso-parent="${pesoId}"] .tree-toggle-icon`).text('chevron_right');
                } else {
                    $icon.text('expand_more');
                    $(`#tbody-margen-presentacion tr.tree-level-3[data-peso-parent="${pesoId}"]`).removeClass('d-none');
                }
            } else if (rowClass.includes('tree-level-3')) {
                const claseId = $row.data('clase-id');
                const $icon = $row.find('.tree-toggle-icon');
                const isExpanded = $icon.text().trim() === 'expand_more';

                if (isExpanded) {
                    $icon.text('chevron_right');
                    $(`#tbody-margen-presentacion tr.tree-level-4[data-clase-parent="${claseId}"]`).addClass('d-none');
                } else {
                    $icon.text('expand_more');
                    $(`#tbody-margen-presentacion tr.tree-level-4[data-clase-parent="${claseId}"]`).removeClass('d-none');
                }
            }
        });

        // 8. Doble clic para exportar detalle
        $(document).on('dblclick', '#tbody-margen-presentacion tr', function () {
            const $row = $(this);
            const presentacion = $row.data('presentacion') || '';
            const peso = $row.data('peso') !== undefined ? $row.data('peso') : '';
            const clase = $row.data('clase') || '';
            const producto = $row.data('producto') || '';

            exportarDetalle(presentacion, peso, clase, producto);
        });

        $('#btn-export-excel').on('click', function () {
            exportarDetalle('', '', '', '');
        });

        actualizarFiltrosCascada();
    }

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

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-margenpresentacion',
            method: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
                centro: isAllCentros ? '' : filters.centro.join(','),
                canal: isAllCanales ? '' : filters.canal.join(','),
                tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(',')
            },
            success: function (resp) {
                cargandoCascada = false;
                if (resp.success) {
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
            const defaultVal = filterId === 'mes' ? stringValores[stringValores.length - 1] : (stringValores.includes('TERCERO') && filterId === 'tipo_cliente' ? 'TERCERO' : stringValores[0]);
            const $defaultBtn = $container.find(`.btn-filter[data-value="${defaultVal}"]`);
            $defaultBtn.addClass('active');
            filters[filterId] = [defaultVal];
        }
    }

    function loadReport() {
        $('#tbody-margen-presentacion').html(`
            <tr>
                <td colspan="20" class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <span class="ms-2">Cargando datos de Margen por Presentación...</span>
                </td>
            </tr>
        `);

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;

        const params = {
            _token: $('#token').val(),
            anio: filters.anio.join(','),
            mes: isAllMeses ? '' : filters.mes.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(',')
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-listado-margen-presentacion',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (data) {
                reportData = data || [];
                renderTree();
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar datos:', error);
                $('#tbody-margen-presentacion').html(`
                    <tr>
                        <td colspan="20" class="text-center py-4 text-danger">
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
            $('#tbody-margen-presentacion').html(`
                <tr>
                    <td colspan="20" class="text-center py-4 text-muted">
                        No se encontraron registros con los filtros seleccionados.
                    </td>
                </tr>
            `);
            return;
        }

        let grandVol50 = 0, grandPrd = 0, grandVenta = 0, grandVentaNeta = 0;
        let grandCosto = 0, grandGast = 0, grandCom = 0;

        // Agrupación: PRESENTACIÓN -> PESO -> CLASE -> PRODUCTO
        const presentaciones = {};

        reportData.forEach(row => {
            const presKey = (row.presentacion || 'SIN PRESENTACION').trim();
            const pesoKey = (row.peso !== null && row.peso !== undefined && row.peso !== '') ? row.peso.toString().trim() : '0';
            const claseKey = (row.clase || 'SIN CLASE').trim();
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

            if (!presentaciones[presKey]) {
                presentaciones[presKey] = {
                    vol50: 0, prd: 0, venta: 0, vneta: 0, costo: 0, gast: 0, com: 0,
                    pesos: {}
                };
            }
            presentaciones[presKey].vol50 += vol50;
            presentaciones[presKey].prd += prd;
            presentaciones[presKey].venta += venta;
            presentaciones[presKey].vneta += vneta;
            presentaciones[presKey].costo += costo;
            presentaciones[presKey].gast += gast;
            presentaciones[presKey].com += com;

            const pPesos = presentaciones[presKey].pesos;
            if (!pPesos[pesoKey]) {
                pPesos[pesoKey] = {
                    vol50: 0, prd: 0, venta: 0, vneta: 0, costo: 0, gast: 0, com: 0,
                    clases: {}
                };
            }
            pPesos[pesoKey].vol50 += vol50;
            pPesos[pesoKey].prd += prd;
            pPesos[pesoKey].venta += venta;
            pPesos[pesoKey].vneta += vneta;
            pPesos[pesoKey].costo += costo;
            pPesos[pesoKey].gast += gast;
            pPesos[pesoKey].com += com;

            const pClases = pPesos[pesoKey].clases;
            if (!pClases[claseKey]) {
                pClases[claseKey] = {
                    vol50: 0, prd: 0, venta: 0, vneta: 0, costo: 0, gast: 0, com: 0,
                    productos: []
                };
            }
            pClases[claseKey].vol50 += vol50;
            pClases[claseKey].prd += prd;
            pClases[claseKey].venta += venta;
            pClases[claseKey].vneta += vneta;
            pClases[claseKey].costo += costo;
            pClases[claseKey].gast += gast;
            pClases[claseKey].com += com;

            pClases[claseKey].productos.push({
                nombre: row.nombre_producto,
                vol50, prd, venta, vneta, costo, gast, com
            });
        });

        const grandMargOp = grandVentaNeta - grandCosto;
        const grandMargGasto = grandMargOp - grandGast - grandCom;

        let tbodyHtml = '';
        let rowIdx = 0;

        Object.keys(presentaciones).sort().forEach(presKey => {
            const p = presentaciones[presKey];
            const presId = 'p-' + (rowIdx++);

            const pPartPct = grandVol50 > 0 ? (p.vol50 / grandVol50) * 100 : 0;
            const pPVen50 = p.vol50 > 0 ? p.venta / p.vol50 : 0;
            const pPVenUnt = p.prd > 0 ? p.venta / p.prd : 0;
            const pDescPct = p.venta > 0 ? ((p.venta - p.vneta) / p.venta) * 100 : 0;
            const pCUnt = p.prd > 0 ? p.costo / p.prd : 0;
            const pMargOp = p.vneta - p.costo;
            const pMargOpPct = p.vneta > 0 ? (pMargOp / p.vneta) * 100 : 0;
            const pMargGasto = pMargOp - p.gast - p.com;
            const pMargGastoPct = p.vneta > 0 ? (pMargGasto / p.vneta) * 100 : 0;

            // Nivel 1: Presentación
            tbodyHtml += `
                <tr class="tree-level-1" data-pres-id="${presId}" data-presentacion="${escapeHtml(presKey)}">
                    <td class="table-sticky-col text-start text-nowrap">
                        <i class="material-symbols-outlined tree-toggle-icon">chevron_right</i>
                        <span>${escapeHtml(presKey)}</span>
                    </td>
                    <td class="text-start"></td>
                    <td class="text-start"></td>
                    <td class="text-start"></td>
                    <td class="num">${formatNum(p.vol50, 2)}</td>
                    <td class="num text-muted">${formatNum(pPartPct, 2)}%</td>
                    <td class="num">${formatNum(p.prd, 0)}</td>
                    <td class="num">${formatNum(p.venta, 0)}</td>
                    <td class="num">${formatNum(pPVen50, 2)}</td>
                    <td class="num">${formatNum(pPVenUnt, 2)}</td>
                    <td class="num">${formatNum(p.vneta, 0)}</td>
                    <td class="num">${formatNum(pDescPct, 2)}%</td>
                    <td class="num">${formatNum(p.costo, 0)}</td>
                    <td class="num">${formatNum(pCUnt, 2)}</td>
                    <td class="num">${formatNum(pMargOp, 0)}</td>
                    <td class="num">${formatNum(pMargOpPct, 2)}%</td>
                    <td class="num">${formatNum(p.gast, 0)}</td>
                    <td class="num">${formatNum(p.com, 0)}</td>
                    <td class="num">${formatNum(pMargGasto, 0)}</td>
                    <td class="num">${formatNum(pMargGastoPct, 2)}%</td>
                </tr>
            `;

            // Nivel 2: Pesos (contraído con d-none)
            Object.keys(p.pesos).sort((a, b) => parseFloat(a) - parseFloat(b)).forEach(pesoKey => {
                const peso = p.pesos[pesoKey];
                const pesoId = 'peso-' + (rowIdx++);

                const pesoPartPct = grandVol50 > 0 ? (peso.vol50 / grandVol50) * 100 : 0;
                const pesoPVen50 = peso.vol50 > 0 ? peso.venta / peso.vol50 : 0;
                const pesoPVenUnt = peso.prd > 0 ? peso.venta / peso.prd : 0;
                const pesoDescPct = peso.venta > 0 ? ((peso.venta - peso.vneta) / peso.venta) * 100 : 0;
                const pesoCUnt = peso.prd > 0 ? peso.costo / peso.prd : 0;
                const pesoMargOp = peso.vneta - peso.costo;
                const pesoMargOpPct = peso.vneta > 0 ? (pesoMargOp / peso.vneta) * 100 : 0;
                const pesoMargGasto = pesoMargOp - peso.gast - peso.com;
                const pesoMargGastoPct = peso.vneta > 0 ? (pesoMargGasto / peso.vneta) * 100 : 0;

                tbodyHtml += `
                    <tr class="tree-level-2 d-none" data-pres-parent="${presId}" data-peso-id="${pesoId}" data-presentacion="${escapeHtml(presKey)}" data-peso="${escapeHtml(pesoKey)}">
                        <td class="table-sticky-col text-start"></td>
                        <td class="text-start text-nowrap">
                            <i class="material-symbols-outlined tree-toggle-icon">chevron_right</i>
                            <span>${escapeHtml(pesoKey)} KG</span>
                        </td>
                        <td class="text-start"></td>
                        <td class="text-start"></td>
                        <td class="num">${formatNum(peso.vol50, 2)}</td>
                        <td class="num text-muted">${formatNum(pesoPartPct, 2)}%</td>
                        <td class="num">${formatNum(peso.prd, 0)}</td>
                        <td class="num">${formatNum(peso.venta, 0)}</td>
                        <td class="num">${formatNum(pesoPVen50, 2)}</td>
                        <td class="num">${formatNum(pesoPVenUnt, 2)}</td>
                        <td class="num">${formatNum(peso.vneta, 0)}</td>
                        <td class="num">${formatNum(pesoDescPct, 2)}%</td>
                        <td class="num">${formatNum(peso.costo, 0)}</td>
                        <td class="num">${formatNum(pesoCUnt, 2)}</td>
                        <td class="num">${formatNum(pesoMargOp, 0)}</td>
                        <td class="num">${formatNum(pesoMargOpPct, 2)}%</td>
                        <td class="num">${formatNum(peso.gast, 0)}</td>
                        <td class="num">${formatNum(peso.com, 0)}</td>
                        <td class="num">${formatNum(pesoMargGasto, 0)}</td>
                        <td class="num">${formatNum(pesoMargGastoPct, 2)}%</td>
                    </tr>
                `;

                // Nivel 3: Clases (contraído)
                Object.keys(peso.clases).sort().forEach(claseKey => {
                    const c = peso.clases[claseKey];
                    const claseId = 'clase-' + (rowIdx++);

                    const cPartPct = grandVol50 > 0 ? (c.vol50 / grandVol50) * 100 : 0;
                    const cPVen50 = c.vol50 > 0 ? c.venta / c.vol50 : 0;
                    const cPVenUnt = c.prd > 0 ? c.venta / c.prd : 0;
                    const cDescPct = c.venta > 0 ? ((c.venta - c.vneta) / c.venta) * 100 : 0;
                    const cCUnt = c.prd > 0 ? c.costo / c.prd : 0;
                    const cMargOp = c.vneta - c.costo;
                    const cMargOpPct = c.vneta > 0 ? (cMargOp / c.vneta) * 100 : 0;
                    const cMargGasto = cMargOp - c.gast - c.com;
                    const cMargGastoPct = c.vneta > 0 ? (cMargGasto / c.vneta) * 100 : 0;

                    tbodyHtml += `
                        <tr class="tree-level-3 d-none" data-pres-parent="${presId}" data-peso-parent="${pesoId}" data-clase-id="${claseId}" data-presentacion="${escapeHtml(presKey)}" data-peso="${escapeHtml(pesoKey)}" data-clase="${escapeHtml(claseKey)}">
                            <td class="table-sticky-col text-start"></td>
                            <td class="text-start"></td>
                            <td class="text-start text-nowrap">
                                <i class="material-symbols-outlined tree-toggle-icon">chevron_right</i>
                                <span>${escapeHtml(claseKey)}</span>
                            </td>
                            <td class="text-start"></td>
                            <td class="num">${formatNum(c.vol50, 2)}</td>
                            <td class="num text-muted">${formatNum(cPartPct, 2)}%</td>
                            <td class="num">${formatNum(c.prd, 0)}</td>
                            <td class="num">${formatNum(c.venta, 0)}</td>
                            <td class="num">${formatNum(cPVen50, 2)}</td>
                            <td class="num">${formatNum(cPVenUnt, 2)}</td>
                            <td class="num">${formatNum(c.vneta, 0)}</td>
                            <td class="num">${formatNum(cDescPct, 2)}%</td>
                            <td class="num">${formatNum(c.costo, 0)}</td>
                            <td class="num">${formatNum(cCUnt, 2)}</td>
                            <td class="num">${formatNum(cMargOp, 0)}</td>
                            <td class="num">${formatNum(cMargOpPct, 2)}%</td>
                            <td class="num">${formatNum(c.gast, 0)}</td>
                            <td class="num">${formatNum(c.com, 0)}</td>
                            <td class="num">${formatNum(cMargGasto, 0)}</td>
                            <td class="num">${formatNum(cMargGastoPct, 2)}%</td>
                        </tr>
                    `;

                    // Nivel 4: Productos
                    c.productos.sort((a, b) => a.nombre.localeCompare(b.nombre)).forEach(prod => {
                        const prodPartPct = grandVol50 > 0 ? (prod.vol50 / grandVol50) * 100 : 0;
                        const prodPVen50 = prod.vol50 > 0 ? prod.venta / prod.vol50 : 0;
                        const prodPVenUnt = prod.prd > 0 ? prod.venta / prod.prd : 0;
                        const prodDescPct = prod.venta > 0 ? ((prod.venta - prod.vneta) / prod.venta) * 100 : 0;
                        const prodCUnt = prod.prd > 0 ? prod.costo / prod.prd : 0;
                        const prodMargOp = prod.vneta - prod.costo;
                        const prodMargOpPct = prod.vneta > 0 ? (prodMargOp / prod.vneta) * 100 : 0;
                        const prodMargGasto = prodMargOp - prod.gast - prod.com;
                        const prodMargGastoPct = prod.vneta > 0 ? (prodMargGasto / prod.vneta) * 100 : 0;

                        tbodyHtml += `
                            <tr class="tree-level-4 d-none" data-pres-parent="${presId}" data-peso-parent="${pesoId}" data-clase-parent="${claseId}" data-presentacion="${escapeHtml(presKey)}" data-peso="${escapeHtml(pesoKey)}" data-clase="${escapeHtml(claseKey)}" data-producto="${escapeHtml(prod.nombre)}">
                                <td class="table-sticky-col text-start"></td>
                                <td class="text-start"></td>
                                <td class="text-start"></td>
                                <td class="text-start text-nowrap">${escapeHtml(prod.nombre)}</td>
                                <td class="num">${formatNum(prod.vol50, 2)}</td>
                                <td class="num text-muted">${formatNum(prodPartPct, 2)}%</td>
                                <td class="num">${formatNum(prod.prd, 0)}</td>
                                <td class="num">${formatNum(prod.venta, 0)}</td>
                                <td class="num">${formatNum(prodPVen50, 2)}</td>
                                <td class="num">${formatNum(prodPVenUnt, 2)}</td>
                                <td class="num">${formatNum(prod.vneta, 0)}</td>
                                <td class="num">${formatNum(prodDescPct, 2)}%</td>
                                <td class="num">${formatNum(prod.costo, 0)}</td>
                                <td class="num">${formatNum(prodCUnt, 2)}</td>
                                <td class="num">${formatNum(prodMargOp, 0)}</td>
                                <td class="num">${formatNum(prodMargOpPct, 2)}%</td>
                                <td class="num">${formatNum(prod.gast, 0)}</td>
                                <td class="num">${formatNum(prod.com, 0)}</td>
                                <td class="num">${formatNum(prodMargGasto, 0)}</td>
                                <td class="num">${formatNum(prodMargGastoPct, 2)}%</td>
                            </tr>
                        `;
                    });
                });
            });
        });

        // Fila Total
        const gPVen50 = grandVol50 > 0 ? grandVenta / grandVol50 : 0;
        const gPVenUnt = grandPrd > 0 ? grandVenta / grandPrd : 0;
        const gDescPct = grandVenta > 0 ? ((grandVenta - grandVentaNeta) / grandVenta) * 100 : 0;
        const gCUnt = grandPrd > 0 ? grandCosto / grandPrd : 0;
        const gMargOpPct = grandVentaNeta > 0 ? (grandMargOp / grandVentaNeta) * 100 : 0;
        const gMargGastoPct = grandVentaNeta > 0 ? (grandMargGasto / grandVentaNeta) * 100 : 0;

        tbodyHtml += `
            <tr class="total-row">
                <td class="table-sticky-col text-start font-weight-bold">TOTAL GENERAL</td>
                <td class="text-start"></td>
                <td class="text-start"></td>
                <td class="text-start"></td>
                <td class="num font-weight-bold">${formatNum(grandVol50, 2)}</td>
                <td class="num font-weight-bold">100.00%</td>
                <td class="num font-weight-bold">${formatNum(grandPrd, 0)}</td>
                <td class="num font-weight-bold">${formatNum(grandVenta, 0)}</td>
                <td class="num font-weight-bold">${formatNum(gPVen50, 2)}</td>
                <td class="num font-weight-bold">${formatNum(gPVenUnt, 2)}</td>
                <td class="num font-weight-bold">${formatNum(grandVentaNeta, 0)}</td>
                <td class="num font-weight-bold">${formatNum(gDescPct, 2)}%</td>
                <td class="num font-weight-bold">${formatNum(grandCosto, 0)}</td>
                <td class="num font-weight-bold">${formatNum(gCUnt, 2)}</td>
                <td class="num font-weight-bold">${formatNum(grandMargOp, 0)}</td>
                <td class="num font-weight-bold">${formatNum(gMargOpPct, 2)}%</td>
                <td class="num font-weight-bold">${formatNum(grandGast, 0)}</td>
                <td class="num font-weight-bold">${formatNum(grandCom, 0)}</td>
                <td class="num font-weight-bold">${formatNum(grandMargGasto, 0)}</td>
                <td class="num font-weight-bold">${formatNum(gMargGastoPct, 2)}%</td>
            </tr>
        `;

        $('#tbody-margen-presentacion').html(tbodyHtml);
    }

    function exportarDetalle(presentacion, peso, clase, producto) {
        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = (window.baseUrl || '') + '/ajax-exportar-detalle-margen-presentacion';
        form.target = '_blank';

        const fields = {
            _token: $('#token').val(),
            anio: filters.anio.join(','),
            mes: isAllMeses ? '' : filters.mes.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(','),
            presentacion_clic: presentacion || '',
            peso_clic: peso || '',
            clase_clic: clase || '',
            producto_clic: producto || ''
        };

        for (const [key, value] of Object.entries(fields)) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = value;
            form.appendChild(input);
        }

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }

    function formatNum(val, decimals = 0) {
        if (val === null || val === undefined || isNaN(val)) return '0';
        return parseFloat(val).toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
});
