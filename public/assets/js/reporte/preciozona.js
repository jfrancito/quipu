$(document).ready(function () {
    "use strict";

    let filters = {
        anio: [],
        mes: [],
        centro: []
    };

    const multiselect = {
        anio: false,
        mes: false,
        centro: true
    };

    let previousYears = [];
    let resetMesToLast = false;
    let cargandoCascada = false;

    init();

    function init() {
        // Año: el más reciente
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio.push($primerAnio.data('value').toString());
        }

        // Mes: el último mes de la lista
        const $lastMes = $('#filter-mes .btn-filter').last();
        if ($lastMes.length) {
            $lastMes.addClass('active');
            filters.mes.push($lastMes.data('value').toString());
        }

        // Centro: todos
        $('#filter-centro .btn-filter').each(function () {
            $(this).addClass('active');
            filters.centro.push($(this).data('value').toString());
        });

        // Inicializar estados visuales de multiselect
        Object.keys(multiselect).forEach(key => {
            const $btn = $(`.toggle-multiselect[data-filter="${key}"]`);
            if (multiselect[key]) {
                $btn.removeClass('text-muted').addClass('text-primary');
            } else {
                $btn.removeClass('text-primary').addClass('text-muted');
            }
        });

        // EVENTOS DE CLICK EN CHIPS DE FILTRO
        $(document).on('click', '.btn-filter', function () {
            const $btn = $(this);
            const parentId = $btn.closest('.filter-buttons').attr('id');
            if (!parentId) return;
            const filterId = parentId.replace('filter-', '');
            const valor = $btn.data('value').toString();

            const $container = $(`#filter-${filterId}`);
            const actives = $container.find('.btn-filter.active').length;
            if ($btn.hasClass('active') && actives === 1) {
                return; // Impedir que quede vacío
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

        // Limpiar filtro (seleccionar todos)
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

        // Cargar datos por primera vez resolviendo la cascada
        actualizarFiltrosCascada();
    }

    // ACTUALIZACIÓN DE FILTROS EN CASCADA
    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const currentYearsStr = filters.anio.join(',');
        const previousYearsStr = previousYears.join(',');
        if (currentYearsStr !== previousYearsStr) {
            resetMesToLast = true;
            previousYears = [...filters.anio];
        }

        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter').length;

        $.ajax({
            url: window.baseUrl + '/ajax-filtros-dependientes-preciozona',
            method: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                mes: isAllMeses ? '' : filters.mes.join(','),
                centro: isAllCentros ? '' : filters.centro.join(',')
            },
            success: function (resp) {
                cargandoCascada = false;
                if (resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
                    actualizarContenedorFiltro('mes', resp.meses, false);
                    actualizarContenedorFiltro('centro', resp.centros, false);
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
            const defaultVal = filterId === 'mes' ? stringValores[stringValores.length - 1] : stringValores[0];
            const $defaultBtn = $container.find(`.btn-filter[data-value="${defaultVal}"]`);
            $defaultBtn.addClass('active');
            filters[filterId] = [defaultVal];
        }
    }

    function loadReport() {
        const url = window.baseUrl + '/ajax-listado-precio-zona';

        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter').length;
        const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;

        const data = {
            anio: isAllAnios ? '' : filters.anio.join(','),
            mes: isAllMeses ? '' : filters.mes.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            _token: $('#token').val()
        };

        const loading = '<tr><td colspan="10" class="text-center py-5"><span class="spinner-border spinner-border-sm"></span> Cargando reporte por zonas...</td></tr>';
        $('#tbl-precio-zona tbody').html(loading);

        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            success: function (response) {
                renderReport(response);
            }
        });

        loadComparisonReport();
    }

    function renderReport(data) {
        const $tbody = $('#tbl-precio-zona tbody');
        $tbody.empty();

        if (data.length === 0) {
            $tbody.append('<tr><td colspan="6" class="text-center">No hay registros</td></tr>');
            resetTotals();
            return;
        }

        const grouped = {};
        let gH = 0, gImp = 0;

        data.forEach(item => {
            const h = parseFloat(item.total_peso_humedo) || 0;
            const imp = parseFloat(item.total_importe) || 0;
            gH += h; gImp += imp;

            const y = item.anio_compra;
            const c = item.centro_acopio_nombre;

            if (!grouped[y]) grouped[y] = { totalH: 0, totalImp: 0, centros: {} };
            const yearObj = grouped[y];
            yearObj.totalH += h;
            yearObj.totalImp += imp;

            if (!yearObj.centros[c]) yearObj.centros[c] = { totalH: 0, totalImp: 0, empresas: [] };
            const centerObj = yearObj.centros[c];
            centerObj.totalH += h;
            centerObj.totalImp += imp;
            centerObj.empresas.push(item);
        });

        Object.keys(grouped).sort((a, b) => b - a).forEach((year, yIdx) => {
            const yearObj = grouped[year];
            const yPUnit = yearObj.totalH > 0 ? yearObj.totalImp / yearObj.totalH : 0;
            const yearId = `year-${yIdx}`;

            $tbody.append(`
                <tr class="centro-group toggle-row" data-target=".${yearId}" style="cursor: pointer;">
                    <td class="sticky-col-1 border-end-dark fw-bold"><i class="material-symbols-outlined fs-6 align-middle exp-icon">expand_more</i> ${year}</td>
                    <td class="sticky-col-2 border-end-dark"></td>
                    <td class="sticky-col-3 border-end-dark text-center"><span class="badge bg-light text-dark border">AÑO</span></td>
                    <td class="text-end fw-bold text-primary-value bg-metric-h">${formatNumber(yPUnit, 2)}</td>
                    <td class="text-end fw-bold">${formatNumber(yearObj.totalH, 0)}</td>
                    <td class="text-end fw-bold">${formatNumber(yearObj.totalImp, 0)}</td>
                </tr>
            `);

            Object.keys(yearObj.centros).sort().forEach((centerName, cIdx) => {
                const centerObj = yearObj.centros[centerName];
                const cPUnit = centerObj.totalH > 0 ? centerObj.totalImp / centerObj.totalH : 0;
                const centerId = `${yearId}-c-${cIdx}`;

                $tbody.append(`
                    <tr class="variedad-group toggle-row ${yearId}" data-target=".${centerId}" style="cursor: pointer;">
                        <td class="sticky-col-1 border-end-dark"></td>
                        <td class="sticky-col-2 border-end-dark fw-semibold"><i class="material-symbols-outlined fs-6 align-middle exp-icon">expand_more</i> ${centerName}</td>
                        <td class="sticky-col-3 border-end-dark text-center"><span class="badge bg-light text-dark border">CENTRO</span></td>
                        <td class="text-end text-primary-value">${formatNumber(cPUnit, 2)}</td>
                        <td class="text-end">${formatNumber(centerObj.totalH, 0)}</td>
                        <td class="text-end">${formatNumber(centerObj.totalImp, 0)}</td>
                    </tr>
                `);

                centerObj.empresas.forEach(item => {
                    const iH = parseFloat(item.total_peso_humedo) || 0;
                    const iImp = parseFloat(item.total_importe) || 0;
                    const iPUnit = iH > 0 ? iImp / iH : 0;
                    const empresaNombre = item.empresa_nombre || 'SIN EMPRESA';

                    $tbody.append(`
                        <tr class="child-row ${centerId} dbl-click-export" data-centro="${centerName}" data-empresa="${empresaNombre}" data-anio="${year}" title="Doble clic para ver detalle">
                            <td class="sticky-col-1 border-end-dark"></td>
                            <td class="sticky-col-2 border-end-dark"></td>
                            <td class="sticky-col-3 border-end-dark ps-3 text-muted-value">${empresaNombre}</td>
                            <td class="text-end text-primary-value">${formatNumber(iPUnit, 2)}</td>
                            <td class="text-end text-muted-value">${formatNumber(iH, 0)}</td>
                            <td class="text-end text-muted-value">${formatNumber(iImp, 0)}</td>
                        </tr>
                    `);
                });
            });
        });

        const gPUnit = gH > 0 ? gImp / gH : 0;
        $('#total-p-unt-h').text(formatNumber(gPUnit, 2));
        $('#total-peso-h').text(formatNumber(gH, 0));
        $('#total-compra').text(formatNumber(gImp, 0));

        attachTableEvents('tbl-precio-zona');
    }

    function loadComparisonReport() {
        if (filters.anio.length === 0) return;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter').length;
        const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;

        $.ajax({
            url: window.baseUrl + '/ajax-comparativo-precios-mensual',
            type: 'POST',
            data: {
                anio: isAllAnios ? '' : filters.anio.join(','),
                centro: isAllCentros ? '' : filters.centro.join(','),
                _token: $('#token').val()
            },
            success: function (response) { renderComparisonReport(response); }
        });
    }

    function renderComparisonReport(data) {
        const $headerCenters = $('#comp-header-centers');
        const $headerMetrics = $('#comp-header-metrics');
        const $tbody = $('#tbl-comparativo-precios tbody');
        const $tfoot = $('#comp-footer');

        $headerCenters.find('th:gt(0)').remove();
        $headerMetrics.empty();
        $tbody.empty();
        $tfoot.empty();

        if (data.length === 0) {
            $tbody.append('<tr><td colspan="10" class="text-center">No hay datos comparativos</td></tr>');
            return;
        }

        const centers = new Set();
        const organized = {}; // { mes: { centro: { h, s, imp } } }
        data.forEach(item => {
            centers.add(item.centro_acopio_nombre);
            if (!organized[item.mes_numero_compra]) organized[item.mes_numero_compra] = {};
            organized[item.mes_numero_compra][item.centro_acopio_nombre] = {
                h: parseFloat(item.total_peso_humedo) || 0,
                s: parseFloat(item.total_peso_seco) || 0,
                imp: parseFloat(item.total_importe) || 0
            };
        });

        const sortedCenters = Array.from(centers).sort();
        sortedCenters.forEach(c => {
            $headerCenters.append(`<th colspan="2" class="text-center border-start border-white-50">${c}</th>`);
            $headerMetrics.append(`<th class="fs-9" style="width:50px;">P. Unit. H</th><th class="fs-9 border-end" style="width:50px;">P. Unit. S</th>`);
        });

        // Add TOTAL column
        $headerCenters.append(`<th colspan="2" class="text-center opacity-75">T. GRAL</th>`);
        $headerMetrics.append(`<th class="fs-9" style="width:60px;">P. Unit. H</th><th class="fs-9 border-end" style="width:60px;">P. Unit. S</th>`);

        const monthNames = ["", "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];

        for (let m = 1; m <= 12; m++) {
            let rowHtml = `<tr><td class="fw-bold sticky-col-1 border-end-dark">${monthNames[m]}</td>`;
            let mH = 0, mS = 0, mImp = 0;

            sortedCenters.forEach(c => {
                const info = (organized[m] && organized[m][c]) || { h: 0, s: 0, imp: 0 };
                const puH = info.h > 0 ? info.imp / info.h : 0;
                const puS = info.s > 0 ? info.imp / info.s : 0;
                mH += info.h; mS += info.s; mImp += info.imp;
                rowHtml += `<td class="text-end text-primary-value fs-10 bg-metric-h dbl-click-export" data-centro="${c}" data-month="${m}" title="Doble clic para ver detalle">${puH > 0 ? formatNumber(puH, 2) : '-'}</td>`;
                rowHtml += `<td class="text-end text-muted-value fs-10 border-end bg-metric-s">${puS > 0 ? formatNumber(puS, 2) : '-'}</td>`;
            });

            const gPuH = mH > 0 ? mImp / mH : 0;
            const gPuS = mS > 0 ? mImp / mS : 0;
            rowHtml += `<td class="text-end fw-bold">${gPuH > 0 ? formatNumber(gPuH, 2) : '-'}</td>`;
            rowHtml += `<td class="text-end fw-bold border-end">${gPuS > 0 ? formatNumber(gPuS, 2) : '-'}</td></tr>`;
            $tbody.append(rowHtml);
        }

        // Footer Totals
        let footerHtml = `<td class="sticky-col-1 border-end-dark">PROM. ANUAL</td>`;
        let totalYearH = 0, totalYearS = 0, totalYearImp = 0;
        let centersAnnual = {}; // { centro: { h, s, imp } }

        data.forEach(item => {
            if (!centersAnnual[item.centro_acopio_nombre]) centersAnnual[item.centro_acopio_nombre] = { h: 0, s: 0, imp: 0 };
            const a = centersAnnual[item.centro_acopio_nombre];
            a.h += parseFloat(item.total_peso_humedo) || 0;
            a.s += parseFloat(item.total_peso_seco) || 0;
            a.imp += parseFloat(item.total_importe) || 0;
            totalYearH += parseFloat(item.total_peso_humedo) || 0;
            totalYearS += parseFloat(item.total_peso_seco) || 0;
            totalYearImp += parseFloat(item.total_importe) || 0;
        });

        sortedCenters.forEach(c => {
            const a = centersAnnual[c] || { h: 0, s: 0, imp: 0 };
            const puH = a.h > 0 ? a.imp / a.h : 0;
            const puS = a.s > 0 ? a.imp / a.s : 0;
            footerHtml += `<td class="text-end">${puH > 0 ? formatNumber(puH, 2) : '-'}</td>`;
            footerHtml += `<td class="text-end opacity-75 border-end">${puS > 0 ? formatNumber(puS, 2) : '-'}</td>`;
        });

        footerHtml += `<td class="text-end fw-bold">${totalYearH > 0 ? formatNumber(totalYearImp / totalYearH, 2) : '-'}</td>`;
        footerHtml += `<td class="text-end fw-bold opacity-75">${totalYearS > 0 ? formatNumber(totalYearImp / totalYearS, 2) : '-'}</td>`;
        $tfoot.append(footerHtml);

        attachComparisonEvents();
    }

    function attachTableEvents(tableId) {
        $(`#${tableId} .toggle-row`).off('click').on('click', function () {
            const $row = $(this);
            const target = $row.data('target');
            const $icon = $row.find('.exp-icon');
            const isCollapsing = !$row.hasClass('collapsed');

            $row.toggleClass('collapsed');

            if (isCollapsing) {
                // Collapse this level
                $icon.text('chevron_right');
                const $targetRows = $(target);
                $targetRows.fadeOut('fast').addClass('collapsed');

                // Recursively collapse sub-toggles inside the hidden rows
                $targetRows.each(function () {
                    if ($(this).hasClass('toggle-row')) {
                        const subTarget = $(this).data('target');
                        $(this).find('.exp-icon').text('chevron_right');
                        $(subTarget).fadeOut('fast').addClass('collapsed');
                    }
                });
            } else {
                $icon.text('expand_more');
                $(target).fadeIn('fast');
            }
        });

        // Initialize: expanded by default so Año -> Centro -> Empresa is visible immediately like Excel
        $(`#${tableId} .toggle-row`).removeClass('collapsed').find('.exp-icon').text('expand_more');
        $(`#${tableId} .variedad-group, #${tableId} .child-row`).show();

        $(`#${tableId} tbody tr`).off('dblclick').on('dblclick', function () {
            const d = $(this).data();
            exportToExcel(d.centro, d.anio, d.empresa);
        });
    }

    function attachComparisonEvents() {
        $('#tbl-comparativo-precios tbody td[data-month]').css('cursor', 'pointer').on('dblclick', function () {
            const d = $(this).data();
            const url = window.baseUrl + '/ajax-exportar-detalle-resumen-calidad';
            const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;

            const params = $.param({
                anio: isAllAnios ? '' : filters.anio.join(','),
                mes: d.month,
                centro: d.centro,
                _token: $('#token').val()
            });
            window.location.href = url + '?' + params;
        });
    }

    function exportToExcel(centro = null, anio = null, empresa = null) {
        const url = window.baseUrl + '/ajax-exportar-detalle-precio-zona';
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter').length;
        const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;

        const params = $.param({
            anio: isAllAnios ? '' : filters.anio.join(','),
            mes: isAllMeses ? '' : filters.mes.join(','),
            centro_filtro: isAllCentros ? '' : filters.centro.join(','),
            anio_clic: anio,
            centro: centro,
            empresa: empresa,
            _token: $('#token').val()
        });
        window.location.href = url + '?' + params;
    }

    function formatNumber(num, decimals = 2) { return num.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }); }
    function resetTotals() { $('#total-p-unt-h').text('0.00'); $('#total-peso-h, #total-compra').text('0'); }

    // Export Toggles
    setupExportButton('btn-export-price-zona', 'tbl-precio-zona', 'resumen_precio_zona');
    setupExportButton('btn-export-comparison', 'tbl-comparativo-precios', 'comparativo_mensual_precios');

    function setupExportButton(btnId, tableId, filename) {
        $(`#${btnId}`).off('click').on('click', function () {
            let csv = ['\uFEFF'];
            $(`#${tableId} thead tr`).each(function () { let r = []; $(this).find('th').each(function () { r.push('"' + $(this).text().trim() + '"'); }); csv.push(r.join(';')); });
            $(`#${tableId} tbody tr:visible`).each(function () { let r = []; $(this).find('td').each(function () { let t = $(this).text().trim().replace(/expand_more|chevron_right/g, ''); r.push('"' + t + '"'); }); csv.push(r.join(';')); });
            $(`#${tableId} tfoot tr`).each(function () { let r = []; $(this).find('td').each(function () { r.push('"' + $(this).text().trim() + '"'); }); csv.push(r.join(';')); });
            const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement("a"); link.setAttribute("href", URL.createObjectURL(blob)); link.setAttribute("download", `${filename}.csv`); link.click();
        });
    }
});
