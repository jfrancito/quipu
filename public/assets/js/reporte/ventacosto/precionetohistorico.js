$(document).ready(function () {
    "use strict";

    let filters = {
        anio: [],
        empresa: [],
        sub_familia: [],
        presentacion: [],
        centro: [],
        canal: [],
        tipo_cliente: []
    };

    const multiselect = {
        anio: false,
        empresa: true,
        sub_familia: true,
        presentacion: true,
        centro: true,
        canal: true,
        tipo_cliente: true
    };

    let reportData = [];
    let cargandoCascada = false;

    init();

    function init() {
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio = [$primerAnio.data('value').toString()];
        }

        $('#filter-empresa .btn-filter').each(function () {
            $(this).addClass('active');
            filters.empresa.push($(this).data('value').toString());
        });

        $('#filter-sub_familia .btn-filter').each(function () {
            $(this).addClass('active');
            filters.sub_familia.push($(this).data('value').toString());
        });

        $('#filter-presentacion .btn-filter').each(function () {
            $(this).addClass('active');
            filters.presentacion.push($(this).data('value').toString());
        });

        $('#filter-centro .btn-filter').each(function () {
            $(this).addClass('active');
            filters.centro.push($(this).data('value').toString());
        });

        $('#filter-canal .btn-filter').each(function () {
            $(this).addClass('active');
            filters.canal.push($(this).data('value').toString());
        });

        const $terceroBtn = $('#filter-tipo_cliente .btn-filter[data-value="TERCERO"]');
        if ($terceroBtn.length) {
            $('#filter-tipo_cliente .btn-filter').removeClass('active');
            $terceroBtn.addClass('active');
            filters.tipo_cliente = ['TERCERO'];
        } else {
            $('#filter-tipo_cliente .btn-filter').each(function () {
                $(this).addClass('active');
                filters.tipo_cliente.push($(this).data('value').toString());
            });
        }

        Object.keys(multiselect).forEach(key => {
            const $btn = $(`.toggle-multiselect[data-filter="${key}"]`);
            if (multiselect[key]) {
                $btn.removeClass('text-muted').addClass('text-primary');
            } else {
                $btn.removeClass('text-primary').addClass('text-muted');
            }
        });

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

        $(document).on('click', '.clear-filter', function (e) {
            e.stopPropagation();
            const filterId = $(this).data('filter');
            const $container = $(`#filter-${filterId}`);

            filters[filterId] = [];
            $container.find('.btn-filter:not(.d-none)').each(function () {
                $(this).addClass('active');
                filters[filterId].push($(this).data('value').toString());
            });

            actualizarFiltrosCascada();
        });

        $('#btn-expand-all').on('click', function () {
            $('#tbody-precio-neto-historico tr.tree-level-2, #tbody-precio-neto-historico tr.tree-level-3').removeClass('d-none');
            $('#tbody-precio-neto-historico .tree-toggle-icon').text('expand_more');
        });

        $('#btn-collapse-all').on('click', function () {
            $('#tbody-precio-neto-historico tr.tree-level-2, #tbody-precio-neto-historico tr.tree-level-3').addClass('d-none');
            $('#tbody-precio-neto-historico .tree-toggle-icon').text('chevron_right');
        });

        $(document).on('click', '#tbody-precio-neto-historico tr.tree-level-1', function (e) {
            const marcaId = $(this).data('marca-id');
            const $icon = $(this).find('.tree-toggle-icon');
            const isExpanded = $icon.text() === 'expand_more';

            if (isExpanded) {
                $icon.text('chevron_right');
                $(`#tbody-precio-neto-historico tr[data-marca-parent="${marcaId}"]`).addClass('d-none');
                $(`#tbody-precio-neto-historico tr[data-marca-parent="${marcaId}"] .tree-toggle-icon`).text('chevron_right');
            } else {
                $icon.text('expand_more');
                $(`#tbody-precio-neto-historico tr.tree-level-2[data-marca-parent="${marcaId}"]`).removeClass('d-none');
            }
        });

        $(document).on('click', '#tbody-precio-neto-historico tr.tree-level-2', function (e) {
            e.stopPropagation();
            const presId = $(this).data('pres-id');
            const $icon = $(this).find('.tree-toggle-icon');
            const isExpanded = $icon.text() === 'expand_more';

            if (isExpanded) {
                $icon.text('chevron_right');
                $(`#tbody-precio-neto-historico tr.tree-level-3[data-pres-parent="${presId}"]`).addClass('d-none');
            } else {
                $icon.text('expand_more');
                $(`#tbody-precio-neto-historico tr.tree-level-3[data-pres-parent="${presId}"]`).removeClass('d-none');
            }
        });

        // Doble clic para detalle
        $(document).on('dblclick', '#tbody-precio-neto-historico tr', function () {
            const $row = $(this);
            const marca = $row.data('marca') || '';
            const pres = $row.data('presentacion') || '';
            const producto = $row.data('producto') || '';
            exportarDetalle(marca, pres, producto, '');
        });

        $('#btn-export-excel').on('click', function () {
            exportarDetalle('', '', '', '');
        });

        actualizarFiltrosCascada();
    }

    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllPresentaciones = filters.presentacion.length === $('#filter-presentacion .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-precionetohistorico',
            method: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
                presentacion: isAllPresentaciones ? '' : filters.presentacion.join(','),
                centro: isAllCentros ? '' : filters.centro.join(','),
                canal: isAllCanales ? '' : filters.canal.join(','),
                tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(',')
            },
            success: function (resp) {
                cargandoCascada = false;
                if (resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
                    actualizarContenedorFiltro('empresa', resp.empresas, false);
                    actualizarContenedorFiltro('sub_familia', resp.subfamilias, false);
                    actualizarContenedorFiltro('presentacion', resp.presentaciones, false);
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
            const defaultVal = stringValores.includes('TERCERO') && filterId === 'tipo_cliente' ? 'TERCERO' : stringValores[0];
            const $defaultBtn = $container.find(`.btn-filter[data-value="${defaultVal}"]`);
            $defaultBtn.addClass('active');
            filters[filterId] = [defaultVal];
        }
    }

    function loadReport() {
        $('#tbody-precio-neto-historico').html(`
            <tr>
                <td colspan="16" class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <span class="ms-2">Cargando datos de Precio Neto Histórico por Mes...</span>
                </td>
            </tr>
        `);

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllPresentaciones = filters.presentacion.length === $('#filter-presentacion .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;

        const params = {
            _token: $('#token').val(),
            anio: filters.anio.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
            presentacion: isAllPresentaciones ? '' : filters.presentacion.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(',')
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-listado-precio-neto-historico',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (data) {
                reportData = data || [];
                renderTree();
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar datos:', error);
                $('#tbody-precio-neto-historico').html(`
                    <tr>
                        <td colspan="16" class="text-center py-4 text-danger">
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
            $('#tbody-precio-neto-historico').html(`
                <tr>
                    <td colspan="16" class="text-center py-4 text-muted">
                        No se encontraron registros con los filtros seleccionados.
                    </td>
                </tr>
            `);
            return;
        }

        // Estructura: MARCA -> PRESENTACIÓN -> PRODUCTOS (con meses 1 a 12)
        const marcas = {};
        const grandTotMes = {};
        let grandTotAnualPrd = 0, grandTotAnualVentaNeta = 0;

        for (let m = 1; m <= 12; m++) {
            grandTotMes[m] = { prd: 0, ventaNeta: 0 };
        }

        reportData.forEach(row => {
            const marcaKey = (row.marca || 'SIN MARCA').trim();
            const presKey = (row.presentacion || 'SIN PRESENTACION').trim();
            const prodKey = (row.nombre_producto || 'SIN PRODUCTO').trim();
            const mes = parseInt(row.mes, 10);
            const prd = parseFloat(row.total_prd) || 0;
            const ventaNeta = parseFloat(row.total_venta_neta) || 0;

            if (mes >= 1 && mes <= 12) {
                grandTotMes[mes].prd += prd;
                grandTotMes[mes].ventaNeta += ventaNeta;
            }
            grandTotAnualPrd += prd;
            grandTotAnualVentaNeta += ventaNeta;

            if (!marcas[marcaKey]) {
                marcas[marcaKey] = {
                    meses: initMeses(),
                    totPrd: 0, totVentaNeta: 0,
                    presentaciones: {}
                };
            }
            addMesData(marcas[marcaKey].meses, mes, prd, ventaNeta);
            marcas[marcaKey].totPrd += prd;
            marcas[marcaKey].totVentaNeta += ventaNeta;

            const mPres = marcas[marcaKey].presentaciones;
            if (!mPres[presKey]) {
                mPres[presKey] = {
                    meses: initMeses(),
                    totPrd: 0, totVentaNeta: 0,
                    productos: {}
                };
            }
            addMesData(mPres[presKey].meses, mes, prd, ventaNeta);
            mPres[presKey].totPrd += prd;
            mPres[presKey].totVentaNeta += ventaNeta;

            const pProds = mPres[presKey].productos;
            if (!pProds[prodKey]) {
                pProds[prodKey] = {
                    nombre: prodKey,
                    meses: initMeses(),
                    totPrd: 0, totVentaNeta: 0
                };
            }
            addMesData(pProds[prodKey].meses, mes, prd, ventaNeta);
            pProds[prodKey].totPrd += prd;
            pProds[prodKey].totVentaNeta += ventaNeta;
        });

        let tbodyHtml = '';
        let rowIdx = 0;

        Object.keys(marcas).sort().forEach(marcaKey => {
            const m = marcas[marcaKey];
            const marcaId = 'marca-' + (rowIdx++);
            const pVenUntAnual = m.totPrd > 0 ? (m.totVentaNeta / m.totPrd) : 0;

            // Nivel 1: Marca
            tbodyHtml += `
                <tr class="tree-level-1" data-marca-id="${marcaId}" data-marca="${escapeHtml(marcaKey)}">
                    <td class="table-sticky-col text-start text-nowrap">
                        <i class="material-symbols-outlined tree-toggle-icon">chevron_right</i>
                        <span>${escapeHtml(marcaKey)}</span>
                    </td>
                    <td class="text-start"></td>
                    <td class="text-start"></td>
                    ${renderMesesCells(m.meses)}
                    <td class="num font-weight-bold bg-light">${formatNum(pVenUntAnual, 2)}</td>
                </tr>
            `;

            // Nivel 2: Presentaciones (contraído)
            Object.keys(m.presentaciones).sort().forEach(presKey => {
                const p = m.presentaciones[presKey];
                const presId = 'pres-' + (rowIdx++);
                const pVenUntPres = p.totPrd > 0 ? (p.totVentaNeta / p.totPrd) : 0;

                tbodyHtml += `
                    <tr class="tree-level-2 d-none" data-marca-parent="${marcaId}" data-pres-id="${presId}" data-marca="${escapeHtml(marcaKey)}" data-presentacion="${escapeHtml(presKey)}">
                        <td class="table-sticky-col text-start"></td>
                        <td class="text-start text-nowrap">
                            <i class="material-symbols-outlined tree-toggle-icon">chevron_right</i>
                            <span>${escapeHtml(presKey)}</span>
                        </td>
                        <td class="text-start"></td>
                        ${renderMesesCells(p.meses)}
                        <td class="num font-weight-bold bg-light">${formatNum(pVenUntPres, 2)}</td>
                    </tr>
                `;

                // Nivel 3: Productos
                Object.keys(p.productos).sort().forEach(prodKey => {
                    const prod = p.productos[prodKey];
                    const pVenUntProd = prod.totPrd > 0 ? (prod.totVentaNeta / prod.totPrd) : 0;

                    tbodyHtml += `
                        <tr class="tree-level-3 d-none" data-marca-parent="${marcaId}" data-pres-parent="${presId}" data-marca="${escapeHtml(marcaKey)}" data-presentacion="${escapeHtml(presKey)}" data-producto="${escapeHtml(prod.nombre)}">
                            <td class="table-sticky-col text-start"></td>
                            <td class="text-start"></td>
                            <td class="text-start text-nowrap">${escapeHtml(prod.nombre)}</td>
                            ${renderMesesCells(prod.meses)}
                            <td class="num font-weight-bold bg-light">${formatNum(pVenUntProd, 2)}</td>
                        </tr>
                    `;
                });
            });
        });

        // Fila Total Anual General
        const pVenUntTotalGen = grandTotAnualPrd > 0 ? (grandTotAnualVentaNeta / grandTotAnualPrd) : 0;
        tbodyHtml += `
            <tr class="total-row">
                <td class="table-sticky-col text-start font-weight-bold">TOTAL GENERAL</td>
                <td class="text-start"></td>
                <td class="text-start"></td>
                ${renderMesesCells(grandTotMes)}
                <td class="num font-weight-bold bg-primary text-white">${formatNum(pVenUntTotalGen, 2)}</td>
            </tr>
        `;

        $('#tbody-precio-neto-historico').html(tbodyHtml);
    }

    function initMeses() {
        const res = {};
        for (let m = 1; m <= 12; m++) {
            res[m] = { prd: 0, ventaNeta: 0 };
        }
        return res;
    }

    function addMesData(mesesObj, mes, prd, ventaNeta) {
        if (mes >= 1 && mes <= 12) {
            mesesObj[mes].prd += prd;
            mesesObj[mes].ventaNeta += ventaNeta;
        }
    }

    function renderMesesCells(mesesObj) {
        let html = '';
        for (let m = 1; m <= 12; m++) {
            const data = mesesObj[m] || { prd: 0, ventaNeta: 0 };
            const pVenUnt = data.prd > 0 ? (data.ventaNeta / data.prd) : null;
            const formatted = pVenUnt !== null ? formatNum(pVenUnt, 2) : '-';
            html += `<td class="num" data-mes="${m}">${formatted}</td>`;
        }
        return html;
    }

    function formatNum(val, decimals = 2) {
        if (val === null || val === undefined || isNaN(val) || val === 0) return '-';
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

    function exportarDetalle(marca, pres, producto, mes) {
        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllPresentaciones = filters.presentacion.length === $('#filter-presentacion .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;

        const params = new URLSearchParams({
            anio: filters.anio.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
            presentacion: isAllPresentaciones ? '' : filters.presentacion.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(','),
            marca_clic: marca,
            presentacion_clic: pres,
            producto_clic: producto,
            mes_clic: mes
        });

        window.location.href = (window.baseUrl || '') + '/ajax-exportar-detalle-precio-neto-historico?' + params.toString();
    }
});
