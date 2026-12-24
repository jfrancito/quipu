$(document).ready(function () {
    "use strict";

    let filters = {
        anio: [],
        empresa: [],
        sub_familia: [],
        centro: [],
        canal: [],
        tipo_cliente: []
    };

    const multiselect = {
        anio: false,
        empresa: true,
        sub_familia: true,
        centro: true,
        canal: true,
        tipo_cliente: true
    };

    const nombresMeses = {
        1: 'Enero', 2: 'Febrero', 3: 'Marzo', 4: 'Abril',
        5: 'Mayo', 6: 'Junio', 7: 'Julio', 8: 'Agosto',
        9: 'Septiembre', 10: 'Octubre', 11: 'Noviembre', 12: 'Diciembre'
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

        $(document).on('dblclick', '#tbody-resumen-margen tr', function () {
            const mes = $(this).data('mes') || '';
            exportarDetalle(mes);
        });

        $('#btn-export-excel').on('click', function () {
            exportarDetalle('');
        });

        actualizarFiltrosCascada();
    }

    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-resumenmargen',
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
            const defaultVal = stringValores.includes('TERCERO') && filterId === 'tipo_cliente' ? 'TERCERO' : stringValores[0];
            const $defaultBtn = $container.find(`.btn-filter[data-value="${defaultVal}"]`);
            $defaultBtn.addClass('active');
            filters[filterId] = [defaultVal];
        }
    }

    function loadReport() {
        $('#tbody-resumen-margen').html(`
            <tr>
                <td colspan="13" class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <span class="ms-2">Cargando datos de Resumen Margen...</span>
                </td>
            </tr>
        `);

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;

        const params = {
            _token: $('#token').val(),
            anio: filters.anio.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(',')
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-listado-resumen-margen',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (data) {
                reportData = data || [];
                renderTable();
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar datos:', error);
                $('#tbody-resumen-margen').html(`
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
            $('#tbody-resumen-margen').html(`
                <tr>
                    <td colspan="13" class="text-center py-4 text-muted">
                        No se encontraron registros con los filtros seleccionados.
                    </td>
                </tr>
            `);
            return;
        }

        let grandVol50 = 0, grandPrd = 0, grandVenta = 0, grandVentaNeta = 0;
        let grandCosto = 0, grandGast = 0, grandCom = 0;

        const mesMap = {};
        reportData.forEach(row => {
            const m = parseInt(row.mes, 10);
            if (!m) return;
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

            mesMap[m] = { vol50, prd, venta, vneta, costo, gast, com };
        });

        let tbodyHtml = '';

        for (let m = 1; m <= 12; m++) {
            const item = mesMap[m] || { vol50: 0, prd: 0, venta: 0, vneta: 0, costo: 0, gast: 0, com: 0 };
            const mesNombre = nombresMeses[m] || ('Mes ' + m);
            const partPct = grandVol50 > 0 ? (item.vol50 / grandVol50) * 100 : 0;
            const margOp = item.vneta - item.costo;
            const margOpPct = item.vneta > 0 ? (margOp / item.vneta) * 100 : 0;
            const margGasto = margOp - item.gast - item.com;
            const margGastoPct = item.vneta > 0 ? (margGasto / item.vneta) * 100 : 0;

            tbodyHtml += `
                <tr class="month-row" data-mes="${m}">
                    <td class="table-sticky-col text-start text-nowrap font-weight-bold">
                        <span>${escapeHtml(mesNombre)}</span>
                    </td>
                    <td class="num">${formatNum(item.vol50, 2)}</td>
                    <td class="num">${formatNum(partPct, 2)}%</td>
                    <td class="num">${formatNum(item.prd, 0)}</td>
                    <td class="num">${formatNum(item.venta, 0)}</td>
                    <td class="num">${formatNum(item.vneta, 0)}</td>
                    <td class="num">${formatNum(item.costo, 0)}</td>
                    <td class="num">${formatNum(margOp, 0)}</td>
                    <td class="num">${formatNum(margOpPct, 2)}%</td>
                    <td class="num">${formatNum(item.gast, 0)}</td>
                    <td class="num">${formatNum(item.com, 0)}</td>
                    <td class="num">${formatNum(margGasto, 0)}</td>
                    <td class="num">${formatNum(margGastoPct, 2)}%</td>
                </tr>
            `;
        }

        // Fila Total Anual
        const grandMargOp = grandVentaNeta - grandCosto;
        const grandMargGasto = grandMargOp - grandGast - grandCom;
        const gMargOpPct = grandVentaNeta > 0 ? (grandMargOp / grandVentaNeta) * 100 : 0;
        const gMargGastoPct = grandVentaNeta > 0 ? (grandMargGasto / grandVentaNeta) * 100 : 0;

        tbodyHtml += `
            <tr class="total-row">
                <td class="table-sticky-col text-start font-weight-bold">TOTAL ANUAL</td>
                <td class="num font-weight-bold">${formatNum(grandVol50, 2)}</td>
                <td class="num font-weight-bold">100.00%</td>
                <td class="num font-weight-bold">${formatNum(grandPrd, 0)}</td>
                <td class="num font-weight-bold">${formatNum(grandVenta, 0)}</td>
                <td class="num font-weight-bold">${formatNum(grandVentaNeta, 0)}</td>
                <td class="num font-weight-bold">${formatNum(grandCosto, 0)}</td>
                <td class="num font-weight-bold">${formatNum(grandMargOp, 0)}</td>
                <td class="num font-weight-bold">${formatNum(gMargOpPct, 2)}%</td>
                <td class="num font-weight-bold">${formatNum(grandGast, 0)}</td>
                <td class="num font-weight-bold">${formatNum(grandCom, 0)}</td>
                <td class="num font-weight-bold">${formatNum(grandMargGasto, 0)}</td>
                <td class="num font-weight-bold">${formatNum(gMargGastoPct, 2)}%</td>
            </tr>
        `;

        $('#tbody-resumen-margen').html(tbodyHtml);
    }

    function exportarDetalle(mes) {
        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = (window.baseUrl || '') + '/ajax-exportar-detalle-resumen-margen';
        form.target = '_blank';

        const fields = {
            _token: $('#token').val(),
            anio: filters.anio.join(','),
            mes_clic: mes || '',
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(',')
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
