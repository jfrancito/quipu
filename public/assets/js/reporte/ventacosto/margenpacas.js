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
    let cargandoCascada = false;

    init();

    function init() {
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio = [$primerAnio.data('value').toString()];
        }

        const currentMonth = (new Date().getMonth() + 1).toString();
        const $mesActual = $(`#filter-mes .btn-filter[data-value="${currentMonth}"]`);
        $('#filter-mes .btn-filter').removeClass('active');
        if ($mesActual.length) {
            $mesActual.addClass('active');
            filters.mes = [currentMonth];
        } else {
            const $primerMes = $('#filter-mes .btn-filter').first();
            if ($primerMes.length) {
                $primerMes.addClass('active');
                filters.mes = [$primerMes.data('value').toString()];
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

            filters[filterId] = [];
            $container.find('.btn-filter:not(.d-none)').each(function () {
                $(this).addClass('active');
                filters[filterId].push($(this).data('value').toString());
            });

            actualizarFiltrosCascada();
        });

        // Doble clic en fila para detalle
        $(document).on('dblclick', '#tbody-margen-pacas tr', function () {
            const producto = $(this).data('producto') || '';
            exportarDetalle(producto);
        });

        $('#btn-export-excel').on('click', function () {
            exportarDetalle('');
        });

        actualizarFiltrosCascada();
    }

    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;
        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-margenpacas',
            method: 'POST',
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
            success: function (resp) {
                cargandoCascada = false;
                if (resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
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
            let defaultVal = stringValores[0];
            if (filterId === 'mes') {
                const currentMonth = (new Date().getMonth() + 1).toString();
                defaultVal = stringValores.includes(currentMonth) ? currentMonth : stringValores[stringValores.length - 1];
            } else if (filterId === 'tipo_cliente') {
                defaultVal = stringValores.includes('TERCERO') ? 'TERCERO' : stringValores[0];
            }
            const $defaultBtn = $container.find(`.btn-filter[data-value="${defaultVal}"]`);
            $defaultBtn.addClass('active');
            filters[filterId] = [defaultVal];
        }
    }

    function loadReport() {
        $('#tbody-margen-pacas').html(`
            <tr>
                <td colspan="13" class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <span class="ms-2">Cargando datos de Margen Pacas...</span>
                </td>
            </tr>
        `);

        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;
        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;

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
            url: (window.baseUrl || '') + '/ajax-listado-margen-pacas',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (data) {
                reportData = data || [];
                renderTable();
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar datos:', error);
                $('#tbody-margen-pacas').html(`
                    <tr>
                        <td colspan="13" class="text-center py-4 text-danger">
                            <i class="material-symbols-outlined fs-5 align-middle">error</i>
                            Error al cargar datos.
                        </td>
                    </tr>
                `);
            }
        });
    }

    function renderTable() {
        if (!reportData || reportData.length === 0) {
            $('#tbody-margen-pacas').html(`
                <tr>
                    <td colspan="13" class="text-center py-4 text-muted">
                        No se encontraron registros con los filtros seleccionados.
                    </td>
                </tr>
            `);
            return;
        }

        let totVol = 0, totPrd = 0, totVenta = 0, totVentaNeta = 0, totCosto = 0;
        let totMargenOp = 0, totGastVenta = 0, totComVenta = 0, totMargenDGasto = 0;

        reportData.forEach(r => {
            const vol = parseFloat(r.total_50kg) || 0;
            const prd = parseFloat(r.total_prd) || 0;
            const venta = parseFloat(r.total_venta) || 0;
            const ventaNeta = parseFloat(r.total_venta_neta) || 0;
            const costo = parseFloat(r.total_costo) || 0;
            const gastVenta = parseFloat(r.total_gast_venta || r.gasto_venta) || 0;
            const comVenta = parseFloat(r.total_comision || r.comision_venta) || 0;
            const margenOp = ventaNeta - costo;
            const margenDGasto = margenOp - gastVenta - comVenta;

            totVol += vol;
            totPrd += prd;
            totVenta += venta;
            totVentaNeta += ventaNeta;
            totCosto += costo;
            totMargenOp += margenOp;
            totGastVenta += gastVenta;
            totComVenta += comVenta;
            totMargenDGasto += margenDGasto;
        });

        let tbodyHtml = '';

        reportData.forEach(r => {
            const vol = parseFloat(r.total_50kg) || 0;
            const part = totVol > 0 ? ((vol / totVol) * 100) : 0;
            const prd = parseFloat(r.total_prd) || 0;
            const venta = parseFloat(r.total_venta) || 0;
            const ventaNeta = parseFloat(r.total_venta_neta) || 0;
            const costo = parseFloat(r.total_costo) || 0;
            const gastVenta = parseFloat(r.total_gast_venta || r.gasto_venta) || 0;
            const comVenta = parseFloat(r.total_comision || r.comision_venta) || 0;
            const margenOp = ventaNeta - costo;
            const porcMargenOp = ventaNeta > 0 ? ((margenOp / ventaNeta) * 100) : 0;
            const margenDGasto = margenOp - gastVenta - comVenta;
            const porcMargenDGasto = ventaNeta > 0 ? ((margenDGasto / ventaNeta) * 100) : 0;

            tbodyHtml += `
                <tr data-producto="${escapeHtml(r.nombre_producto)}">
                    <td class="table-sticky-col text-start text-nowrap font-weight-bold">${escapeHtml(r.nombre_producto)}</td>
                    <td class="num">${formatNum(vol, 2)}</td>
                    <td class="num text-muted">${formatPorc(part)}</td>
                    <td class="num">${formatNum(prd, 0)}</td>
                    <td class="num">${formatNum(venta, 0)}</td>
                    <td class="num">${formatNum(ventaNeta, 0)}</td>
                    <td class="num">${formatNum(costo, 0)}</td>
                    <td class="num ${margenOp < 0 ? 'text-danger' : ''}">${formatNum(margenOp, 0)}</td>
                    <td class="num ${porcMargenOp < 0 ? 'text-danger' : ''}">${formatPorc(porcMargenOp)}</td>
                    <td class="num">${formatNum(gastVenta, 0)}</td>
                    <td class="num">${formatNum(comVenta, 0)}</td>
                    <td class="num ${margenDGasto < 0 ? 'text-danger' : ''}">${formatNum(margenDGasto, 0)}</td>
                    <td class="num font-weight-bold ${porcMargenDGasto < 0 ? 'text-danger' : ''}">${formatPorc(porcMargenDGasto)}</td>
                </tr>
            `;
        });

        // Fila Total
        const totPorcMargenOp = totVentaNeta > 0 ? ((totMargenOp / totVentaNeta) * 100) : 0;
        const totPorcMargenDGasto = totVentaNeta > 0 ? ((totMargenDGasto / totVentaNeta) * 100) : 0;

        tbodyHtml += `
            <tr class="total-row">
                <td class="table-sticky-col text-start font-weight-bold">TOTAL GENERAL</td>
                <td class="num font-weight-bold">${formatNum(totVol, 2)}</td>
                <td class="num font-weight-bold">100.00%</td>
                <td class="num font-weight-bold">${formatNum(totPrd, 0)}</td>
                <td class="num font-weight-bold">${formatNum(totVenta, 0)}</td>
                <td class="num font-weight-bold">${formatNum(totVentaNeta, 0)}</td>
                <td class="num font-weight-bold">${formatNum(totCosto, 0)}</td>
                <td class="num font-weight-bold ${totMargenOp < 0 ? 'text-danger' : ''}">${formatNum(totMargenOp, 0)}</td>
                <td class="num font-weight-bold ${totPorcMargenOp < 0 ? 'text-danger' : ''}">${formatPorc(totPorcMargenOp)}</td>
                <td class="num font-weight-bold">${formatNum(totGastVenta, 0)}</td>
                <td class="num font-weight-bold">${formatNum(totComVenta, 0)}</td>
                <td class="num font-weight-bold ${totMargenDGasto < 0 ? 'text-danger' : ''}">${formatNum(totMargenDGasto, 0)}</td>
                <td class="num font-weight-bold bg-primary text-white">${formatPorc(totPorcMargenDGasto)}</td>
            </tr>
        `;

        $('#tbody-margen-pacas').html(tbodyHtml);
    }

    function formatNum(val, decimals = 2) {
        if (val === null || val === undefined || isNaN(val) || val === 0) return '0';
        return parseFloat(val).toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    function formatPorc(val) {
        if (val === null || val === undefined || isNaN(val)) return '0.00%';
        return parseFloat(val).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + '%';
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

    function exportarDetalle(producto) {
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;
        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;

        const params = new URLSearchParams({
            anio: filters.anio.join(','),
            mes: isAllMeses ? '' : filters.mes.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(','),
            producto_clic: producto
        });

        window.location.href = (window.baseUrl || '') + '/ajax-exportar-detalle-margen-pacas?' + params.toString();
    }
});
