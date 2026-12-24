$(document).ready(function () {
    "use strict";

    let filters = {
        anio: [],
        mes: [],
        tipo_cliente: [],
        tipo_mercado: [],
        empresa: [],
        marca: []
    };

    const multiselect = {
        anio: false,
        mes: false,
        tipo_cliente: false,
        tipo_mercado: false,
        empresa: true,
        marca: true
    };

    let previousYears = [];
    let resetMesToLast = false;
    let cargandoCascada = false;

    init();

    function init() {
        // 1. Inicializar botones activos por defecto
        // Año: el más reciente (primer elemento)
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio.push($primerAnio.data('value').toString());
        }

        // Mes: mes actual o el último mes disponible
        const currentMonth = (new Date().getMonth() + 1).toString();
        const $targetMes = $(`#filter-mes .btn-filter[data-value="${currentMonth}"]`);
        if ($targetMes.length) {
            $targetMes.addClass('active');
            filters.mes.push(currentMonth);
        } else {
            const $lastMes = $('#filter-mes .btn-filter').last();
            if ($lastMes.length) {
                $lastMes.addClass('active');
                filters.mes.push($lastMes.data('value').toString());
            }
        }

        // Empresa: todas activas por defecto
        $('#filter-empresa .btn-filter').each(function () {
            $(this).addClass('active');
            filters.empresa.push($(this).data('value').toString());
        });

        // Marca: todas activas por defecto
        $('#filter-marca .btn-filter').each(function () {
            $(this).addClass('active');
            filters.marca.push($(this).data('value').toString());
        });

        // Tipo Cliente: TERCERO por defecto, o primero si no existe
        let terceroEncontrado = false;
        $('#filter-tipo_cliente .btn-filter').each(function () {
            const val = $(this).data('value').toString().trim().toUpperCase();
            if (val === 'TERCERO') {
                $(this).addClass('active');
                filters.tipo_cliente.push($(this).data('value').toString());
                terceroEncontrado = true;
            }
        });
        if (!terceroEncontrado) {
            const $primerTipo = $('#filter-tipo_cliente .btn-filter').first();
            if ($primerTipo.length) {
                $primerTipo.addClass('active');
                filters.tipo_cliente.push($primerTipo.data('value').toString());
            }
        }

        // Tipo Mercado: MODERNO por defecto, o primero si no existe
        let modernoEncontrado = false;
        $('#filter-tipo_mercado .btn-filter').each(function () {
            const val = $(this).data('value').toString().trim().toUpperCase();
            if (val === 'MODERNO') {
                $(this).addClass('active');
                filters.tipo_mercado.push($(this).data('value').toString());
                modernoEncontrado = true;
            }
        });
        if (!modernoEncontrado) {
            const $primerMercado = $('#filter-tipo_mercado .btn-filter').first();
            if ($primerMercado.length) {
                $primerMercado.addClass('active');
                filters.tipo_mercado.push($primerMercado.data('value').toString());
            }
        }

        // 2. Aplicar estados visuales iniciales a botones toggle multiselect
        Object.keys(multiselect).forEach(key => {
            const $btn = $(`.toggle-multiselect[data-filter="${key}"]`);
            if (multiselect[key]) {
                $btn.removeClass('text-muted').addClass('text-primary');
            } else {
                $btn.removeClass('text-primary').addClass('text-muted');
            }
        });

        // 3. Evento Click en Chips / Botones de Filtro (.btn-filter)
        $(document).on('click', '.btn-filter', function () {
            const $btn = $(this);
            const parentId = $btn.closest('.filter-buttons').attr('id');
            if (!parentId) return;
            const filterId = parentId.replace('filter-', '');
            const valor = $btn.data('value').toString();

            const $container = $(`#filter-${filterId}`);
            const actives = $container.find('.btn-filter.active').length;

            // Impedir que quede 0 seleccionados en clic directo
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

        // Cargar reporte por primera vez resolviendo la cascada
        actualizarFiltrosCascada();
    }

    // Export functionality
    setupExportButton('btn-export-precio-diario', 'tbl-precio-promedio-diario', 'reporte_precio_promedio_diario');

    // Actualizar Filtros en Cascada
    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const currentYearsStr = filters.anio.join(',');
        const previousYearsStr = previousYears.join(',');
        if (currentYearsStr !== previousYearsStr) {
            resetMesToLast = true;
            previousYears = [...filters.anio];
        }

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter').length;
        const isAllTipoClientes = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter').length;
        const isAllTipoMercados = filters.tipo_mercado.length === $('#filter-tipo_mercado .btn-filter').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter').length;
        const isAllMarcas = filters.marca.length === $('#filter-marca .btn-filter').length;

        $.ajax({
            url: window.baseUrl + '/ajax-filtros-dependientes-preciopromediodiario',
            method: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                mes: isAllMeses ? '' : filters.mes.join(','),
                tipo_cliente: isAllTipoClientes ? '' : filters.tipo_cliente.join(','),
                tipo_mercado: isAllTipoMercados ? '' : filters.tipo_mercado.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                marca: isAllMarcas ? '' : filters.marca.join(',')
            },
            success: function (resp) {
                cargandoCascada = false;
                if (resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
                    actualizarContenedorFiltro('mes', resp.meses, false);
                    actualizarContenedorFiltro('tipo_cliente', resp.tipos_clientes, false);
                    actualizarContenedorFiltro('tipo_mercado', resp.tipos_mercados, false);
                    actualizarContenedorFiltro('empresa', resp.empresas, false);
                    actualizarContenedorFiltro('marca', resp.marcas, false);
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
        const url = window.baseUrl + '/ajax-listado-precio-promedio-diario';

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter').length;
        const isAllTipoClientes = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter').length;
        const isAllTipoMercados = filters.tipo_mercado.length === $('#filter-tipo_mercado .btn-filter').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter').length;
        const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;
        const isAllMarcas = filters.marca.length === $('#filter-marca .btn-filter').length;

        const data = {
            anio: isAllAnios ? '' : filters.anio.join(','),
            mes: isAllMeses ? '' : filters.mes.join(','),
            tipo_cliente: isAllTipoClientes ? '' : filters.tipo_cliente.join(','),
            tipo_mercado: isAllTipoMercados ? '' : filters.tipo_mercado.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            marca: isAllMarcas ? '' : filters.marca.join(','),
            _token: $('#token').val()
        };

        const loading = '<tr><td colspan="100" class="text-center py-5"><span class="spinner-border spinner-border-sm"></span> Cargando datos de precios diarios...</td></tr>';
        $('#tbl-precio-promedio-diario tbody').html(loading);

        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            success: function (response) {
                renderReport(response);
            },
            error: function () {
                $('#tbl-precio-promedio-diario tbody').html('<tr><td colspan="100" class="text-center text-danger py-4">Error al cargar datos</td></tr>');
            }
        });
    }

    function renderReport(data) {
        const $headerDays = $('#header-days');
        const $headerMetrics = $('#header-metrics-diario');
        const $tbody = $('#tbl-precio-promedio-diario tbody');
        const $tfoot = $('#footer-totals-diario');

        // Limpiar headers dinámicos
        $headerDays.find('th:gt(2)').remove();
        $headerMetrics.empty();
        $tbody.empty();
        $tfoot.empty();

        if (data.length === 0) {
            $tbody.append('<tr><td colspan="100" class="text-center py-4">No hay datos para los filtros seleccionados</td></tr>');
            return;
        }

        // Obtener días presentes en los datos
        const daysPresent = [...new Set(data.map(item => parseInt(item.dia)))].sort((a, b) => a - b);

        daysPresent.forEach(d => {
            $headerDays.append(`<th class="text-center border-start">${d}</th>`);
            $headerMetrics.append(`<th class="text-end bg-light-green fs-10 border-end">S/.</th>`);
        });

        // Totales de la derecha
        $headerDays.append(`<th class="text-center border-start bg-light">PROMEDIO</th>`);
        $headerMetrics.append(`<th class="text-end fw-bold bg-light fs-10 border-end">S/.</th>`);

        // Estructura de datos jerárquica: Peso -> Producto -> Cliente
        const organized = {};
        const grandTotalsByDay = { importe: {}, cantidad: {} };
        const grandTotalCounts = { importe: 0, cantidad: 0 };

        data.forEach(item => {
            const peso = item.peso_kilogramos || 'S/P';
            const product = item.producto_nombre || 'S/N';
            const cliente = item.cliente_nombre || 'S/N';
            const dia = parseInt(item.dia);

            const importe = parseFloat(item.total_importe) || 0;
            const cantidad = parseFloat(item.total_cantidad) || 0;

            if (!organized[peso]) {
                organized[peso] = { days: {}, products: {} };
            }
            if (!organized[peso].days[dia]) organized[peso].days[dia] = { importe: 0, cantidad: 0 };
            organized[peso].days[dia].importe += importe;
            organized[peso].days[dia].cantidad += cantidad;

            if (!organized[peso].products[product]) {
                organized[peso].products[product] = { days: {}, clientes: {} };
            }
            if (!organized[peso].products[product].days[dia]) organized[peso].products[product].days[dia] = { importe: 0, cantidad: 0 };
            organized[peso].products[product].days[dia].importe += importe;
            organized[peso].products[product].days[dia].cantidad += cantidad;

            if (!organized[peso].products[product].clientes[cliente]) {
                organized[peso].products[product].clientes[cliente] = { days: {} };
            }
            if (!organized[peso].products[product].clientes[cliente].days[dia]) organized[peso].products[product].clientes[cliente].days[dia] = { importe: 0, cantidad: 0 };
            organized[peso].products[product].clientes[cliente].days[dia].importe += importe;
            organized[peso].products[product].clientes[cliente].days[dia].cantidad += cantidad;

            if (!grandTotalsByDay.importe[dia]) grandTotalsByDay.importe[dia] = 0;
            if (!grandTotalsByDay.cantidad[dia]) grandTotalsByDay.cantidad[dia] = 0;
            grandTotalsByDay.importe[dia] += importe;
            grandTotalsByDay.cantidad[dia] += cantidad;

            grandTotalCounts.importe += importe;
            grandTotalCounts.cantidad += cantidad;
        });

        const calcPromedio = (importe, cantidad) => (cantidad > 0) ? (importe / cantidad) : 0;

        // Calcular promedios generales
        Object.keys(organized).forEach(peso => {
            const pesoData = organized[peso];
            let pImp = 0, pCant = 0;
            Object.values(pesoData.days).forEach(d => { pImp += d.importe; pCant += d.cantidad; });
            pesoData.promGeneral = calcPromedio(pImp, pCant);

            Object.keys(pesoData.products).forEach(product => {
                const prodData = pesoData.products[product];
                let prImp = 0, prCant = 0;
                Object.values(prodData.days).forEach(d => { prImp += d.importe; prCant += d.cantidad; });
                prodData.promGeneral = calcPromedio(prImp, prCant);

                Object.keys(prodData.clientes).forEach(cliente => {
                    const cliData = prodData.clientes[cliente];
                    let cImp = 0, cCant = 0;
                    Object.values(cliData.days).forEach(d => { cImp += d.importe; cCant += d.cantidad; });
                    cliData.promGeneral = calcPromedio(cImp, cCant);
                });
            });
        });

        // Renderizar filas
        Object.keys(organized).sort((a, b) => parseFloat(a) - parseFloat(b)).forEach((peso, pIdx) => {
            const pesoData = organized[peso];
            const pId = `peso-d-${pIdx}`;

            let pRow = `<tr class="peso-group toggle-row" data-target=".${pId}" style="cursor: pointer; background-color: #f8f9fa;">
                <td class="sticky-col-1 border-end-dark fw-bold"><i class="material-symbols-outlined fs-6 align-middle exp-icon">chevron_right</i> ${peso}</td>
                <td class="sticky-col-2 border-end-dark"></td>
                <td class="sticky-col-3 border-end-dark"></td>`;

            daysPresent.forEach(d => {
                const dData = pesoData.days[d];
                const precio = dData ? calcPromedio(dData.importe, dData.cantidad) : 0;
                pRow += `<td class="text-end fw-bold dbl-click-export" data-peso_clic="${peso}" data-dia_clic="${d}" title="Doble clic para ver detalle">${precio > 0 ? formatNumber(precio) : '-'}</td>`;
            });
            pRow += `<td class="text-end fw-bold bg-light dbl-click-export" data-peso_clic="${peso}" title="Doble clic para ver detalle">${formatNumber(pesoData.promGeneral)}</td>`;
            pRow += `</tr>`;
            $tbody.append(pRow);

            Object.keys(pesoData.products).sort().forEach((product, prodIdx) => {
                const prodData = pesoData.products[product];
                const prodId = `${pId}-prod-${prodIdx}`;

                let prodRow = `<tr class="child-row ${pId} toggle-row" data-target=".${prodId}" style="display: none; cursor: pointer; background-color: #f0f4f7;">
                    <td class="sticky-col-1 border-end-dark"></td>
                    <td class="sticky-col-2 border-end-dark fs-12"><i class="material-symbols-outlined fs-6 align-middle exp-icon">chevron_right</i> ${product}</td>
                    <td class="sticky-col-3 border-end-dark"></td>`;

                daysPresent.forEach(d => {
                    const dData = prodData.days[d];
                    const precio = dData ? calcPromedio(dData.importe, dData.cantidad) : 0;
                    prodRow += `<td class="text-end text-muted-value fs-11 dbl-click-export" data-peso_clic="${peso}" data-producto_clic="${product}" data-dia_clic="${d}" title="Doble clic para ver detalle">${precio > 0 ? formatNumber(precio) : '-'}</td>`;
                });
                prodRow += `<td class="text-end text-muted-value fs-11 bg-light dbl-click-export" data-peso_clic="${peso}" data-producto_clic="${product}" title="Doble clic para ver detalle">${formatNumber(prodData.promGeneral)}</td>`;
                prodRow += `</tr>`;
                $tbody.append(prodRow);

                Object.keys(prodData.clientes).sort().forEach(cliente => {
                    const cliData = prodData.clientes[cliente];
                    let cliRow = `<tr class="grandchild-row ${prodId}" style="display: none;">
                        <td class="sticky-col-1 border-end-dark"></td>
                        <td class="sticky-col-2 border-end-dark"></td>
                        <td class="sticky-col-3 border-end-dark fs-11 text-muted">${cliente}</td>`;

                    daysPresent.forEach(d => {
                        const dData = cliData.days[d];
                        const precio = dData ? calcPromedio(dData.importe, dData.cantidad) : 0;
                        cliRow += `<td class="text-end text-muted fs-10 dbl-click-export" data-peso_clic="${peso}" data-producto_clic="${product}" data-cliente_clic="${cliente}" data-dia_clic="${d}" title="Doble clic para ver detalle">${precio > 0 ? formatNumber(precio) : '-'}</td>`;
                    });
                    cliRow += `<td class="text-end text-muted fs-10 bg-light dbl-click-export" data-peso_clic="${peso}" data-producto_clic="${product}" data-cliente_clic="${cliente}" title="Doble clic para ver detalle">${formatNumber(cliData.promGeneral)}</td>`;
                    cliRow += `</tr>`;
                    $tbody.append(cliRow);
                });
            });
        });

        // Footer Totals
        let fRow = `<tr class="fw-bold bg-dark text-white">
            <td colspan="3" class="sticky-col-1 border-end-dark">Promedio General</td>`;
        daysPresent.forEach(d => {
            const prom = calcPromedio(grandTotalsByDay.importe[d], grandTotalsByDay.cantidad[d]);
            fRow += `<td class="text-end dbl-click-export" data-dia_clic="${d}" title="Doble clic para ver detalle">${formatNumber(prom)}</td>`;
        });
        fRow += `<td class="text-end dbl-click-export" title="Doble clic para ver detalle">${formatNumber(calcPromedio(grandTotalCounts.importe, grandTotalCounts.cantidad))}</td>`;
        fRow += `</tr>`;
        $tfoot.append(fRow);

        attachTableEvents();
    }

    function attachTableEvents() {
        $('.toggle-row').off('click').on('click', function (e) {
            if ($(e.target).hasClass('dbl-click-export') || $(e.target).closest('.dbl-click-export').length) return;
            const $row = $(this), target = $row.data('target'), $icon = $row.find('.exp-icon').first();
            if ($icon.text() === 'expand_more') {
                $icon.text('chevron_right');
                $(target).fadeOut('fast');
                $(target).find('.exp-icon').text('chevron_right');
                $(target).each(function () { const sub = $(this).data('target'); if (sub) $(sub).hide(); });
            } else {
                $icon.text('expand_more');
                $(target).fadeIn('fast');
            }
        });

        $('.dbl-click-export').off('dblclick').on('dblclick', function () {
            const d = $(this).data();
            const url = window.baseUrl + '/ajax-exportar-detalle-precio-promedio-diario';
            const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter').length;
            const isAllTipoClientes = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter').length;
            const isAllTipoMercados = filters.tipo_mercado.length === $('#filter-tipo_mercado .btn-filter').length;
            const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter').length;
            const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;
            const isAllMarcas = filters.marca.length === $('#filter-marca .btn-filter').length;

            const params = $.param({
                anio: isAllAnios ? '' : filters.anio.join(','),
                mes: isAllMeses ? '' : filters.mes.join(','),
                tipo_cliente: isAllTipoClientes ? '' : filters.tipo_cliente.join(','),
                tipo_mercado: isAllTipoMercados ? '' : filters.tipo_mercado.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                marca: isAllMarcas ? '' : filters.marca.join(','),
                peso_clic: d.peso_clic,
                producto_clic: d.producto_clic,
                cliente_clic: d.cliente_clic,
                dia_clic: d.dia_clic,
                _token: $('#token').val()
            });
            window.location.href = url + '?' + params;
        });
    }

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

    function formatNumber(num, decimals = 2) {
        if (num === null || num === undefined || isNaN(num) || num === 0) return '0.00';
        return parseFloat(num).toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    }
});
