$(document).ready(function () {
    "use strict";

    let filters = {
        anio: [],
        mes: [],
        empresa: [],
        sub_familia: [],
        centro: [],
        canal: [],
        tipo_cliente: []
    };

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
            $('#tbody-margen-cliente tr').removeClass('d-none');
            $('#tbody-margen-cliente .tree-toggle-icon').text('expand_more');
        });

        $('#btn-collapse-all').on('click', function () {
            $('#tbody-margen-cliente tr.tree-level-2').addClass('d-none');
            $('#tbody-margen-cliente .tree-toggle-icon').text('chevron_right');
        });

        $(document).on('click', '#tbody-margen-cliente tr.tree-level-1', function () {
            const $row = $(this);
            const prodId = $row.data('prod-id');
            const $icon = $row.find('.tree-toggle-icon');
            const isExpanded = $icon.text().trim() === 'expand_more';

            if (isExpanded) {
                $icon.text('chevron_right');
                $(`#tbody-margen-cliente tr.tree-level-2[data-prod-parent="${prodId}"]`).addClass('d-none');
            } else {
                $icon.text('expand_more');
                $(`#tbody-margen-cliente tr.tree-level-2[data-prod-parent="${prodId}"]`).removeClass('d-none');
            }
        });

        $(document).on('dblclick', '#tbody-margen-cliente tr', function () {
            const $row = $(this);
            const producto = $row.data('producto') || '';
            const cliente = $row.data('cliente') || '';
            exportarDetalle(producto, cliente);
        });

        $('#btn-export-excel').on('click', function () {
            exportarDetalle('', '');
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
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-margencliente',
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
        $('#tbody-margen-cliente').html(`
            <tr>
                <td colspan="8" class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <span class="ms-2">Cargando datos de Margen por Cliente...</span>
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
            url: (window.baseUrl || '') + '/ajax-listado-margen-cliente',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (data) {
                reportData = data || [];
                renderTree();
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar datos:', error);
                $('#tbody-margen-cliente').html(`
                    <tr>
                        <td colspan="8" class="text-center py-4 text-danger">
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
            $('#tbody-margen-cliente').html(`
                <tr>
                    <td colspan="8" class="text-center py-4 text-muted">
                        No se encontraron registros con los filtros seleccionados.
                    </td>
                </tr>
            `);
            return;
        }

        let grandVol50 = 0, grandVenta = 0, grandPrd = 0, grandGast = 0;

        // Agrupación: PRODUCTO -> CLIENTE
        const productos = {};

        reportData.forEach(row => {
            const prodKey = (row.nombre_producto || 'SIN PRODUCTO').trim();
            const cliKey = (row.cliente || 'SIN CLIENTE').trim();
            const vol50 = parseFloat(row.total_50kg) || 0;
            const venta = parseFloat(row.total_venta) || 0;
            const prd = parseFloat(row.total_prd) || 0;
            const gast = parseFloat(row.total_gast_venta) || 0;

            grandVol50 += vol50;
            grandVenta += venta;
            grandPrd += prd;
            grandGast += gast;

            if (!productos[prodKey]) {
                productos[prodKey] = {
                    vol50: 0, venta: 0, prd: 0, gast: 0,
                    clientes: []
                };
            }
            productos[prodKey].vol50 += vol50;
            productos[prodKey].venta += venta;
            productos[prodKey].prd += prd;
            productos[prodKey].gast += gast;

            productos[prodKey].clientes.push({
                nombre: cliKey,
                vol50, venta, prd, gast
            });
        });

        let tbodyHtml = '';
        let rowIdx = 0;

        Object.keys(productos).sort().forEach(prodKey => {
            const p = productos[prodKey];
            const prodId = 'prod-' + (rowIdx++);

            const pPVen50 = p.vol50 > 0 ? p.venta / p.vol50 : 0;
            const pPVenUnt = p.prd > 0 ? p.venta / p.prd : 0;
            const pGast50 = p.vol50 > 0 ? p.gast / p.vol50 : 0;

            // Nivel 1: Producto (expandible)
            tbodyHtml += `
                <tr class="tree-level-1" data-prod-id="${prodId}" data-producto="${escapeHtml(prodKey)}">
                    <td class="table-sticky-col text-start text-nowrap">
                        <i class="material-symbols-outlined tree-toggle-icon">chevron_right</i>
                        <span>${escapeHtml(prodKey)}</span>
                    </td>
                    <td class="text-start"></td>
                    <td class="num">${formatNum(p.vol50, 2)}</td>
                    <td class="num">${formatNum(p.venta, 0)}</td>
                    <td class="num">${formatNum(p.prd, 0)}</td>
                    <td class="num">${formatNum(pPVen50, 2)}</td>
                    <td class="num">${formatNum(pPVenUnt, 2)}</td>
                    <td class="num">${formatNum(pGast50, 2)}</td>
                </tr>
            `;

            // Nivel 2: Clientes (contraído con d-none)
            p.clientes.sort((a, b) => a.nombre.localeCompare(b.nombre)).forEach(cli => {
                const cPVen50 = cli.vol50 > 0 ? cli.venta / cli.vol50 : 0;
                const cPVenUnt = cli.prd > 0 ? cli.venta / cli.prd : 0;
                const cGast50 = cli.vol50 > 0 ? cli.gast / cli.vol50 : 0;

                tbodyHtml += `
                    <tr class="tree-level-2 d-none" data-prod-parent="${prodId}" data-producto="${escapeHtml(prodKey)}" data-cliente="${escapeHtml(cli.nombre)}">
                        <td class="table-sticky-col text-start"></td>
                        <td class="text-start text-nowrap">${escapeHtml(cli.nombre)}</td>
                        <td class="num">${formatNum(cli.vol50, 2)}</td>
                        <td class="num">${formatNum(cli.venta, 0)}</td>
                        <td class="num">${formatNum(cli.prd, 0)}</td>
                        <td class="num">${formatNum(cPVen50, 2)}</td>
                        <td class="num">${formatNum(cPVenUnt, 2)}</td>
                        <td class="num">${formatNum(cGast50, 2)}</td>
                    </tr>
                `;
            });
        });

        // Fila Total General
        const gPVen50 = grandVol50 > 0 ? grandVenta / grandVol50 : 0;
        const gPVenUnt = grandPrd > 0 ? grandVenta / grandPrd : 0;
        const gGast50 = grandVol50 > 0 ? grandGast / grandVol50 : 0;

        tbodyHtml += `
            <tr class="total-row">
                <td class="table-sticky-col text-start font-weight-bold">TOTAL GENERAL</td>
                <td class="text-start"></td>
                <td class="num font-weight-bold">${formatNum(grandVol50, 2)}</td>
                <td class="num font-weight-bold">${formatNum(grandVenta, 0)}</td>
                <td class="num font-weight-bold">${formatNum(grandPrd, 0)}</td>
                <td class="num font-weight-bold">${formatNum(gPVen50, 2)}</td>
                <td class="num font-weight-bold">${formatNum(gPVenUnt, 2)}</td>
                <td class="num font-weight-bold">${formatNum(gGast50, 2)}</td>
            </tr>
        `;

        $('#tbody-margen-cliente').html(tbodyHtml);
    }

    function exportarDetalle(producto, cliente) {
        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = (window.baseUrl || '') + '/ajax-exportar-detalle-margen-cliente';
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
            producto_clic: producto || '',
            cliente_clic: cliente || ''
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
