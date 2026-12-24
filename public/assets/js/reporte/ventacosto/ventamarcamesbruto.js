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

        $('#filter-tipo_cliente .btn-filter').each(function () {
            $(this).addClass('active');
            filters.tipo_cliente.push($(this).data('value').toString());
        });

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

            $container.find('.btn-filter:not(.d-none)').addClass('active');
            filters[filterId] = [];
            $container.find('.btn-filter.active:not(.d-none)').each(function () {
                filters[filterId].push($(this).data('value').toString());
            });

            multiselect[filterId] = true;
            $(`.toggle-multiselect[data-filter="${filterId}"]`).removeClass('text-muted').addClass('text-primary');

            actualizarFiltrosCascada();
        });

        $('#btn-expand-all').on('click', function () {
            $('#tbody-venta-marca-mes tr').removeClass('d-none');
            $('#tbody-venta-marca-mes .tree-toggle-icon').text('expand_more');
        });

        $('#btn-collapse-all').on('click', function () {
            $('#tbody-venta-marca-mes tr.tree-level-2, #tbody-venta-marca-mes tr.tree-level-3').addClass('d-none');
            $('#tbody-venta-marca-mes .tree-toggle-icon').text('chevron_right');
        });

        $(document).on('click', '#tbody-venta-marca-mes tr', function (e) {
            const $row = $(this);
            const rowClass = $row.attr('class') || '';

            if (rowClass.includes('tree-level-1')) {
                const marcaId = $row.data('marca-id');
                const $icon = $row.find('.tree-toggle-icon');
                const isExpanded = $icon.text().trim() === 'expand_more';

                if (isExpanded) {
                    $icon.text('chevron_right');
                    $(`#tbody-venta-marca-mes tr[data-marca-parent="${marcaId}"]`).addClass('d-none');
                    $(`#tbody-venta-marca-mes tr[data-marca-parent="${marcaId}"] .tree-toggle-icon`).text('chevron_right');
                } else {
                    $icon.text('expand_more');
                    $(`#tbody-venta-marca-mes tr.tree-level-2[data-marca-parent="${marcaId}"]`).removeClass('d-none');
                }
            } else if (rowClass.includes('tree-level-2')) {
                const presId = $row.data('pres-id');
                const $icon = $row.find('.tree-toggle-icon');
                const isExpanded = $icon.text().trim() === 'expand_more';

                if (isExpanded) {
                    $icon.text('chevron_right');
                    $(`#tbody-venta-marca-mes tr.tree-level-3[data-pres-parent="${presId}"]`).addClass('d-none');
                } else {
                    $icon.text('expand_more');
                    $(`#tbody-venta-marca-mes tr.tree-level-3[data-pres-parent="${presId}"]`).removeClass('d-none');
                }
            }
        });

        $(document).on('dblclick', '#tbody-venta-marca-mes tr', function () {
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
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-ventamarcamesbruto',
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
        $('#tbody-venta-marca-mes').html(`
            <tr>
                <td colspan="29" class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <span class="ms-2">Cargando datos de Venta Marca por Mes...</span>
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
            url: (window.baseUrl || '') + '/ajax-listado-venta-marca-mes-bruto',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (data) {
                reportData = data || [];
                renderTree();
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar datos:', error);
                $('#tbody-venta-marca-mes').html(`
                    <tr>
                        <td colspan="29" class="text-center py-4 text-danger">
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
            $('#tbody-venta-marca-mes').html(`
                <tr>
                    <td colspan="29" class="text-center py-4 text-muted">
                        No se encontraron registros con los filtros seleccionados.
                    </td>
                </tr>
            `);
            return;
        }

        // Estructura: MARCA -> PRESENTACIÓN -> PRODUCTOS (con meses 1 a 12)
        const marcas = {};
        const grandTotMes = {};
        let grandTotAnualVol = 0, grandTotAnualVenta = 0;

        for (let m = 1; m <= 12; m++) {
            grandTotMes[m] = { vol50: 0, venta: 0 };
        }

        reportData.forEach(row => {
            const marcaKey = (row.marca || 'SIN MARCA').trim();
            const presKey = (row.presentacion || 'SIN PRESENTACION').trim();
            const prodKey = (row.nombre_producto || 'SIN PRODUCTO').trim();
            const mes = parseInt(row.mes, 10);
            const vol50 = parseFloat(row.total_50kg) || 0;
            const venta = parseFloat(row.total_venta) || 0;

            if (mes >= 1 && mes <= 12) {
                grandTotMes[mes].vol50 += vol50;
                grandTotMes[mes].venta += venta;
            }
            grandTotAnualVol += vol50;
            grandTotAnualVenta += venta;

            if (!marcas[marcaKey]) {
                marcas[marcaKey] = {
                    meses: initMeses(),
                    totVol: 0, totVenta: 0,
                    presentaciones: {}
                };
            }
            addMesData(marcas[marcaKey].meses, mes, vol50, venta);
            marcas[marcaKey].totVol += vol50;
            marcas[marcaKey].totVenta += venta;

            const mPres = marcas[marcaKey].presentaciones;
            if (!mPres[presKey]) {
                mPres[presKey] = {
                    meses: initMeses(),
                    totVol: 0, totVenta: 0,
                    productos: {}
                };
            }
            addMesData(mPres[presKey].meses, mes, vol50, venta);
            mPres[presKey].totVol += vol50;
            mPres[presKey].totVenta += venta;

            const pProds = mPres[presKey].productos;
            if (!pProds[prodKey]) {
                pProds[prodKey] = {
                    nombre: prodKey,
                    meses: initMeses(),
                    totVol: 0, totVenta: 0
                };
            }
            addMesData(pProds[prodKey].meses, mes, vol50, venta);
            pProds[prodKey].totVol += vol50;
            pProds[prodKey].totVenta += venta;
        });

        let tbodyHtml = '';
        let rowIdx = 0;

        Object.keys(marcas).sort().forEach(marcaKey => {
            const m = marcas[marcaKey];
            const marcaId = 'marca-' + (rowIdx++);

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
                    <td class="num font-weight-bold bg-light">${formatNum(m.totVol, 2)}</td>
                    <td class="num font-weight-bold bg-light">${formatNum(m.totVenta, 0)}</td>
                </tr>
            `;

            // Nivel 2: Presentaciones (contraído)
            Object.keys(m.presentaciones).sort().forEach(presKey => {
                const p = m.presentaciones[presKey];
                const presId = 'pres-' + (rowIdx++);

                tbodyHtml += `
                    <tr class="tree-level-2 d-none" data-marca-parent="${marcaId}" data-pres-id="${presId}" data-marca="${escapeHtml(marcaKey)}" data-presentacion="${escapeHtml(presKey)}">
                        <td class="table-sticky-col text-start"></td>
                        <td class="text-start text-nowrap">
                            <i class="material-symbols-outlined tree-toggle-icon">chevron_right</i>
                            <span>${escapeHtml(presKey)}</span>
                        </td>
                        <td class="text-start"></td>
                        ${renderMesesCells(p.meses)}
                        <td class="num font-weight-bold bg-light">${formatNum(p.totVol, 2)}</td>
                        <td class="num font-weight-bold bg-light">${formatNum(p.totVenta, 0)}</td>
                    </tr>
                `;

                // Nivel 3: Productos
                Object.keys(p.productos).sort().forEach(prodKey => {
                    const prod = p.productos[prodKey];

                    tbodyHtml += `
                        <tr class="tree-level-3 d-none" data-marca-parent="${marcaId}" data-pres-parent="${presId}" data-marca="${escapeHtml(marcaKey)}" data-presentacion="${escapeHtml(presKey)}" data-producto="${escapeHtml(prod.nombre)}">
                            <td class="table-sticky-col text-start"></td>
                            <td class="text-start"></td>
                            <td class="text-start text-nowrap">${escapeHtml(prod.nombre)}</td>
                            ${renderMesesCells(prod.meses)}
                            <td class="num font-weight-bold bg-light">${formatNum(prod.totVol, 2)}</td>
                            <td class="num font-weight-bold bg-light">${formatNum(prod.totVenta, 0)}</td>
                        </tr>
                    `;
                });
            });
        });

        // Fila Total Anual General
        tbodyHtml += `
            <tr class="total-row">
                <td class="table-sticky-col text-start font-weight-bold">TOTAL GENERAL</td>
                <td class="text-start"></td>
                <td class="text-start"></td>
                ${renderMesesCells(grandTotMes)}
                <td class="num font-weight-bold bg-primary text-white">${formatNum(grandTotAnualVol, 2)}</td>
                <td class="num font-weight-bold bg-primary text-white">${formatNum(grandTotAnualVenta, 0)}</td>
            </tr>
        `;

        $('#tbody-venta-marca-mes').html(tbodyHtml);
    }

    function initMeses() {
        const res = {};
        for (let m = 1; m <= 12; m++) {
            res[m] = { vol50: 0, venta: 0 };
        }
        return res;
    }

    function addMesData(mesesObj, mes, vol50, venta) {
        if (mes >= 1 && mes <= 12) {
            mesesObj[mes].vol50 += vol50;
            mesesObj[mes].venta += venta;
        }
    }

    function renderMesesCells(mesesObj) {
        let html = '';
        for (let m = 1; m <= 12; m++) {
            const vol = mesesObj[m]?.vol50 || 0;
            const vta = mesesObj[m]?.venta || 0;
            html += `
                <td class="num">${vol > 0 ? formatNum(vol, 2) : '-'}</td>
                <td class="num">${vta > 0 ? formatNum(vta, 0) : '-'}</td>
            `;
        }
        return html;
    }

    function exportarDetalle(marca, presentacion, producto, mes) {
        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllPresentaciones = filters.presentacion.length === $('#filter-presentacion .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = (window.baseUrl || '') + '/ajax-exportar-detalle-venta-marca-mes-bruto';
        form.target = '_blank';

        const fields = {
            _token: $('#token').val(),
            anio: filters.anio.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
            presentacion: isAllPresentaciones ? '' : filters.presentacion.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(','),
            marca_clic: marca || '',
            presentacion_clic: presentacion || '',
            producto_clic: producto || '',
            mes_clic: mes || ''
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
