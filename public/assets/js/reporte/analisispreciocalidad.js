$(document).ready(function () {
    let filters = {
        anio: [],
        calidad: []
    };

    const multiselect = {
        anio: false,
        calidad: true
    };

    let previousYears = [];
    let cargandoCascada = false;

    init();

    function init() {
        // Año: el más reciente
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio.push($primerAnio.data('value').toString());
        }

        // Calidad: todas
        $('#filter-calidad .btn-filter').each(function () {
            $(this).addClass('active');
            filters.calidad.push($(this).data('value').toString());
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
            previousYears = [...filters.anio];
        }

        $.ajax({
            url: window.baseUrl + '/ajax-filtros-dependientes-analisispreciocalidad',
            method: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(',')
            },
            success: function (resp) {
                cargandoCascada = false;
                if (resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
                    actualizarContenedorFiltro('calidad', resp.calidades, false);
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
            const defaultVal = stringValores[0];
            const $defaultBtn = $container.find(`.btn-filter[data-value="${defaultVal}"]`);
            $defaultBtn.addClass('active');
            filters[filterId] = [defaultVal];
        }
    }

    function loadReport() {
        if (filters.anio.length === 0) return;

        const isAllCalidades = filters.calidad.length === $('#filter-calidad .btn-filter').length;
        const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;

        const data = {
            anio: isAllAnios ? '' : filters.anio.join(','),
            calidades: isAllCalidades ? '' : filters.calidad.join(','),
            _token: $('#token').val()
        };

        const loading = '<tr><td colspan="4" class="text-center py-5">Cargando...</td></tr>';
        $('#tbl-analisis-pesos tbody, #tbl-analisis-precios tbody').html(loading);

        $.ajax({
            url: window.baseUrl + '/ajax-listado-analisis-precio-calidad',
            type: 'POST',
            data: data,
            success: function (response) {
                renderTable('tbl-analisis-pesos', response, 'peso');
                renderTable('tbl-analisis-precios', response, 'precio');
            }
        });
    }

    function renderTable(tableId, data, metricType) {
        const $table = $(`#${tableId}`);
        const $headerQuals = $table.find('.header-calidades');
        const $headerMetrics = $table.find('.header-metrics');
        const $tbody = $table.find('tbody');
        const $tfoot = $table.find('.footer-analisis');

        $headerQuals.find('th:gt(1)').remove();
        $headerMetrics.empty();
        $tbody.empty();
        $tfoot.empty();

        if (data.length === 0) {
            $tbody.append('<tr><td colspan="10" class="text-center">No hay datos</td></tr>');
            return;
        }

        const qualityOrder = ['EXTRA', 'SUPERIOR', 'CORRIENTE', 'POPULAR'];
        const selectedQualities = [...filters.calidad].sort((a, b) => {
            const idxA = qualityOrder.indexOf(a.toUpperCase());
            const idxB = qualityOrder.indexOf(b.toUpperCase());
            if (idxA !== -1 && idxB !== -1) return idxA - idxB;
            if (idxA !== -1) return -1;
            if (idxB !== -1) return 1;
            return a.localeCompare(b);
        });
        selectedQualities.forEach(q => {
            $headerQuals.append(`<th colspan="2" class="text-center border-start border-white-50">${q}</th>`);
            if (metricType === 'peso') {
                $headerMetrics.append(`<th class="fs-10 text-center" style="width:70px;">Húmedo</th><th class="fs-10 text-center border-end" style="width:70px;">Seco</th>`);
            } else {
                $headerMetrics.append(`<th class="fs-10 text-center" style="width:60px;">P. Unit. H</th><th class="fs-10 text-center border-end" style="width:60px;">P. Unit. S</th>`);
            }
        });

        // Totals Column
        $headerQuals.append(`<th colspan="2" class="text-center opacity-75">T. GRAL</th>`);
        if (metricType === 'peso') {
            $headerMetrics.append(`<th class="fs-10 text-center" style="width:80px;">Húmedo</th><th class="fs-10 text-center" style="width:80px;">Seco</th>`);
        } else {
            $headerMetrics.append(`<th class="fs-10 text-center" style="width:80px;">P. Unit. H</th><th class="fs-10 text-center" style="width:80px;">P. Unit. S</th>`);
        }

        const organized = {}; // { year: { month: { quality: { h, s, imp } } } }
        data.forEach(item => {
            const y = item.anio_compra, m = item.mes_numero_compra, q = item.calidad;
            if (!organized[y]) organized[y] = {};
            if (!organized[y][m]) organized[y][m] = {};
            organized[y][m][q] = { h: parseFloat(item.total_peso_humedo) || 0, s: parseFloat(item.total_peso_seco) || 0, imp: parseFloat(item.total_importe) || 0 };
        });

        const monthNames = ["", "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];

        Object.keys(organized).sort().reverse().forEach((year, yIdx) => {
            const yearId = `year-${tableId}-${yIdx}`;

            // Year Summary Row
            let yearRow = `<tr class="centro-group toggle-row" data-target=".${yearId}" style="cursor: pointer;">`;
            yearRow += `<td class="sticky-col-1 border-end-dark"><i class="material-symbols-outlined fs-6 align-middle exp-icon">chevron_right</i> ${year}</td>`;
            yearRow += `<td class="sticky-col-2 border-end-dark text-center"><span class="badge bg-light text-dark border">AÑO</span></td>`;

            let yH_total = 0, yS_total = 0, yImp_total = 0;

            selectedQualities.forEach(q => {
                let qH = 0, qS = 0, qImp = 0;
                for (let m = 1; m <= 12; m++) {
                    const d = (organized[year][m] && organized[year][m][q]) || { h: 0, s: 0, imp: 0 };
                    qH += d.h; qS += d.s; qImp += d.imp;
                }
                yH_total += qH; yS_total += qS; yImp_total += qImp;

                if (metricType === 'peso') {
                    yearRow += `<td class="text-end fw-bold bg-metric-h dbl-click-export" data-anio="${year}" data-calidad="${q}" title="Doble clic para ver detalle">${formatNumber(qH, 0)}</td><td class="text-end fw-bold border-end bg-metric-s dbl-click-export" data-anio="${year}" data-calidad="${q}" title="Doble clic para ver detalle">${formatNumber(qS, 2)}</td>`;
                } else {
                    const puH = qH > 0 ? qImp / qH : 0, puS = qS > 0 ? qImp / qS : 0;
                    yearRow += `<td class="text-end text-primary-value bg-metric-h dbl-click-export" data-anio="${year}" data-calidad="${q}" title="Doble clic para ver detalle">${formatNumber(puH, 2)}</td><td class="text-end text-primary-value border-end bg-metric-s dbl-click-export" data-anio="${year}" data-calidad="${q}" title="Doble clic para ver detalle">${formatNumber(puS, 2)}</td>`;
                }
            });

            if (metricType === 'peso') {
                yearRow += `<td class="text-end fw-bold dbl-click-export" data-anio="${year}" title="Doble clic para ver detalle">${formatNumber(yH_total, 0)}</td><td class="text-end fw-bold dbl-click-export" data-anio="${year}" title="Doble clic para ver detalle">${formatNumber(yS_total, 2)}</td>`;
            } else {
                const yPuH = yH_total > 0 ? yImp_total / yH_total : 0, yPuS = yS_total > 0 ? yImp_total / yS_total : 0;
                yearRow += `<td class="text-end text-primary-value dbl-click-export" data-anio="${year}" title="Doble clic para ver detalle">${formatNumber(yPuH, 2)}</td><td class="text-end text-primary-value dbl-click-export" data-anio="${year}" title="Doble clic para ver detalle">${formatNumber(yPuS, 2)}</td>`;
            }
            yearRow += `</tr>`;
            $tbody.append(yearRow);

            // Months Rows
            for (let m = 1; m <= 12; m++) {
                let mH_total = 0, mS_total = 0, mImp_total = 0;
                let hasData = false;
                selectedQualities.forEach(q => { if (organized[year][m] && organized[year][m][q]) hasData = true; });
                if (!hasData) continue;

                let monthRow = `<tr class="child-row ${yearId}">`;
                monthRow += `<td class="sticky-col-1 border-end-dark"></td>`;
                monthRow += `<td class="sticky-col-2 border-end-dark ps-3 text-muted-value">${monthNames[m]}</td>`;

                selectedQualities.forEach(q => {
                    const d = (organized[year][m] && organized[year][m][q]) || { h: 0, s: 0, imp: 0 };
                    mH_total += d.h; mS_total += d.s; mImp_total += d.imp;
                    if (metricType === 'peso') {
                        monthRow += `<td class="text-end text-muted-value dbl-click-export" data-anio="${year}" data-mes="${m}" data-calidad="${q}" title="Doble clic para ver detalle">${formatNumber(d.h, 0)}</td><td class="text-end text-muted-value border-end dbl-click-export" data-anio="${year}" data-mes="${m}" data-calidad="${q}" title="Doble clic para ver detalle">${formatNumber(d.s, 2)}</td>`;
                    } else {
                        const puH = d.h > 0 ? d.imp / d.h : 0, puS = d.s > 0 ? d.imp / d.s : 0;
                        monthRow += `<td class="text-end text-primary-value dbl-click-export" data-anio="${year}" data-mes="${m}" data-calidad="${q}" title="Doble clic para ver detalle">${formatNumber(puH, 2)}</td><td class="text-end text-primary-value border-end dbl-click-export" data-anio="${year}" data-mes="${m}" data-calidad="${q}" title="Doble clic para ver detalle">${formatNumber(puS, 2)}</td>`;
                    }
                });

                if (metricType === 'peso') {
                    monthRow += `<td class="text-end opacity-75 dbl-click-export" data-anio="${year}" data-mes="${m}" title="Doble clic para ver detalle">${formatNumber(mH_total, 0)}</td><td class="text-end opacity-75 dbl-click-export" data-anio="${year}" data-mes="${m}" title="Doble clic para ver detalle">${formatNumber(mS_total, 2)}</td>`;
                } else {
                    const mPuH = mH_total > 0 ? mImp_total / mH_total : 0, mPuS = mS_total > 0 ? mImp_total / mS_total : 0;
                    monthRow += `<td class="text-end text-primary-value opacity-75 dbl-click-export" data-anio="${year}" data-mes="${m}" title="Doble clic para ver detalle">${formatNumber(mPuH, 2)}</td><td class="text-end text-primary-value opacity-75 dbl-click-export" data-anio="${year}" data-mes="${m}" title="Doble clic para ver detalle">${formatNumber(mPuS, 2)}</td>`;
                }
                monthRow += `</tr>`;
                $tbody.append(monthRow);
            }
        });

        // Global Footer
        let footH_total = 0, footS_total = 0, footImp_total = 0;
        let footRow = `<td class="sticky-col-1 border-end-dark" colspan="2">TOTAL ACUMULADO</td>`;

        selectedQualities.forEach(q => {
            let qH = 0, qS = 0, qImp = 0;
            data.forEach(item => { if (item.calidad === q) { qH += parseFloat(item.total_peso_humedo) || 0; qS += parseFloat(item.total_peso_seco) || 0; qImp += parseFloat(item.total_importe) || 0; } });
            footH_total += qH; footS_total += qS; footImp_total += qImp;

            if (metricType === 'peso') {
                footRow += `<td class="text-end">${formatNumber(qH, 0)}</td><td class="text-end opacity-75 border-end">${formatNumber(qS, 2)}</td>`;
            } else {
                const puH = qH > 0 ? qImp / qH : 0, puS = qS > 0 ? qImp / qS : 0;
                footRow += `<td class="text-end">${formatNumber(puH, 2)}</td><td class="text-end opacity-75 border-end">${formatNumber(puS, 2)}</td>`;
            }
        });

        if (metricType === 'peso') {
            footRow += `<td class="text-end fw-bold">${formatNumber(footH_total, 0)}</td><td class="text-end fw-bold">${formatNumber(footS_total, 2)}</td>`;
        } else {
            const gPuH = footH_total > 0 ? footImp_total / footH_total : 0, gPuS = footS_total > 0 ? footImp_total / footS_total : 0;
            footRow += `<td class="text-end fw-bold">${formatNumber(gPuH, 2)}</td><td class="text-end fw-bold">${formatNumber(gPuS, 2)}</td>`;
        }
        $tfoot.append(footRow);

        attachTableEvents(tableId);
    }

    function attachTableEvents(tableId) {
        $(`#${tableId} .toggle-row`).off('click').on('click', function () {
            const target = $(this).data('target');
            const $icon = $(this).find('.exp-icon');
            const isCollapsing = !$(this).hasClass('collapsed');

            $(this).toggleClass('collapsed');

            if (isCollapsing) {
                $icon.text('chevron_right');
                $(target).fadeOut('fast');
            } else {
                $icon.text('expand_more');
                $(target).fadeIn('fast');
            }
        });

        // Initialize: expanded by default so monthly rows match Excel immediately
        $(`#${tableId} .toggle-row`).removeClass('collapsed').find('.exp-icon').text('expand_more');
        $(`#${tableId} .child-row`).show();

        $(`#${tableId} .dbl-click-export`).off('dblclick').on('dblclick', function (e) {
            e.stopPropagation();
            const d = $(this).data();
            const url = window.baseUrl + '/ajax-exportar-detalle-analisis';
            const params = {
                anio: d.anio,
                mes: d.mes,
                calidad: d.calidad,
                _token: $('#token').val()
            };
            window.location.href = url + '?' + $.param(params);
        });
    }

    function formatNumber(num, decimals = 2) {
        if (num === 0) return '-';
        return num.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    }

    setupExportButton('btn-export-pesos', 'tbl-analisis-pesos', 'analisis_pesos_calidad');
    setupExportButton('btn-export-precios', 'tbl-analisis-precios', 'analisis_precios_calidad');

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
