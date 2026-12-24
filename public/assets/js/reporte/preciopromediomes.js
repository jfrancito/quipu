$(document).ready(function () {
    "use strict";

    let filters = {
        anio: [],
        tipo_cliente: [],
        empresa: [],
        marca: []
    };

    const multiselect = {
        anio: false,
        tipo_cliente: true,
        empresa: true,
        marca: true
    };

    let cargandoCascada = false;

    init();

    function init() {
        // 1. Inicializar activos por defecto
        // Año: el más reciente (primer elemento)
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio.push($primerAnio.data('value').toString());
        }

        // Tipo Cliente: todos por defecto
        $('#filter-tipo_cliente .btn-filter').each(function () {
            $(this).addClass('active');
            filters.tipo_cliente.push($(this).data('value').toString());
        });

        // Empresa: todas por defecto
        $('#filter-empresa .btn-filter').each(function () {
            $(this).addClass('active');
            filters.empresa.push($(this).data('value').toString());
        });

        // Marca: todas por defecto
        $('#filter-marca .btn-filter').each(function () {
            $(this).addClass('active');
            filters.marca.push($(this).data('value').toString());
        });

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

        actualizarFiltrosCascada();
    }

    // Export functionality
    setupExportButton('btn-export-precio', 'tbl-precio-promedio-mes', 'reporte_precio_promedio_mes');

    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter').length;
        const isAllTipoClientes = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter').length;
        const isAllMarcas = filters.marca.length === $('#filter-marca .btn-filter').length;

        $.ajax({
            url: window.baseUrl + '/ajax-filtros-dependientes-preciopromediomes',
            method: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                tipo_cliente: isAllTipoClientes ? '' : filters.tipo_cliente.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                marca: isAllMarcas ? '' : filters.marca.join(',')
            },
            success: function (resp) {
                cargandoCascada = false;
                if (resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
                    actualizarContenedorFiltro('tipo_cliente', resp.tipos_clientes, false);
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
        const url = window.baseUrl + '/ajax-listado-precio-promedio-mes';

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter').length;
        const isAllTipoClientes = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter').length;
        const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;
        const isAllMarcas = filters.marca.length === $('#filter-marca .btn-filter').length;

        const data = {
            anio: isAllAnios ? '' : filters.anio.join(','),
            tipo_cliente: isAllTipoClientes ? '' : filters.tipo_cliente.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            marca: isAllMarcas ? '' : filters.marca.join(','),
            _token: $('#token').val()
        };

        const loading = '<tr><td colspan="100" class="text-center py-5"><span class="spinner-border spinner-border-sm"></span> Cargando datos de precios...</td></tr>';
        $('#tbl-precio-promedio-mes tbody').html(loading);

        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            success: function (response) {
                renderReport(response);
            },
            error: function () {
                $('#tbl-precio-promedio-mes tbody').html('<tr><td colspan="100" class="text-center text-danger py-4">Error al cargar datos</td></tr>');
            }
        });
    }

    const monthNamesShort = ["", "ENE", "FEB", "MAR", "ABR", "MAY", "JUN", "JUL", "AGO", "SET", "OCT", "NOV", "DIC"];

    function renderReport(data) {
        const $headerMonths = $('#header-months');
        const $headerMetrics = $('#header-metrics');
        const $tbody = $('#tbl-precio-promedio-mes tbody');
        const $tfoot = $('#footer-totals');

        // Limpiar headers dinámicos
        $headerMonths.find('th:gt(2)').remove();
        $headerMetrics.empty();
        $tbody.empty();
        $tfoot.empty();

        if (data.length === 0) {
            $tbody.append('<tr><td colspan="100" class="text-center py-4">No hay datos para los filtros seleccionados</td></tr>');
            return;
        }

        // Obtener meses presentes en los datos
        const monthsPresent = [...new Set(data.map(item => parseInt(item.mes)))].sort((a, b) => a - b);

        monthsPresent.forEach(m => {
            $headerMonths.append(`<th class="text-center border-start">${monthNamesShort[m]}</th>`);
            $headerMetrics.append(`<th class="text-end bg-light-green fs-10 border-end">Precio Prom. S/.</th>`);
        });

        // Totales de la derecha
        $headerMonths.append(`<th class="text-center border-start bg-light">PROMEDIO GRAL</th>`);
        $headerMetrics.append(`<th class="text-end fw-bold bg-light fs-10 border-end">Precio Prom. S/.</th>`);

        // Estructura de datos jerárquica: Peso -> Producto -> Cliente
        const organized = {};
        const grandTotalsByMonth = { importe: {}, cantidad: {} };
        const grandTotalCounts = { importe: 0, cantidad: 0 };

        data.forEach(item => {
            const peso = item.peso_kilogramos || 'S/P';
            const product = item.producto_nombre || 'S/N';
            const cliente = item.cliente_nombre || 'S/N';
            const mes = parseInt(item.mes);

            const importe = parseFloat(item.total_importe) || 0;
            const cantidad = parseFloat(item.total_cantidad) || 0;

            if (!organized[peso]) {
                organized[peso] = { months: {}, products: {} };
            }
            if (!organized[peso].months[mes]) organized[peso].months[mes] = { importe: 0, cantidad: 0 };
            organized[peso].months[mes].importe += importe;
            organized[peso].months[mes].cantidad += cantidad;

            if (!organized[peso].products[product]) {
                organized[peso].products[product] = { months: {}, clientes: {} };
            }
            if (!organized[peso].products[product].months[mes]) organized[peso].products[product].months[mes] = { importe: 0, cantidad: 0 };
            organized[peso].products[product].months[mes].importe += importe;
            organized[peso].products[product].months[mes].cantidad += cantidad;

            if (!organized[peso].products[product].clientes[cliente]) {
                organized[peso].products[product].clientes[cliente] = { months: {} };
            }
            if (!organized[peso].products[product].clientes[cliente].months[mes]) organized[peso].products[product].clientes[cliente].months[mes] = { importe: 0, cantidad: 0 };
            organized[peso].products[product].clientes[cliente].months[mes].importe += importe;
            organized[peso].products[product].clientes[cliente].months[mes].cantidad += cantidad;

            if (!grandTotalsByMonth.importe[mes]) grandTotalsByMonth.importe[mes] = 0;
            if (!grandTotalsByMonth.cantidad[mes]) grandTotalsByMonth.cantidad[mes] = 0;

            grandTotalsByMonth.importe[mes] += importe;
            grandTotalsByMonth.cantidad[mes] += cantidad;

            grandTotalCounts.importe += importe;
            grandTotalCounts.cantidad += cantidad;
        });

        const calcPromedio = (importe, cantidad) => (cantidad > 0) ? (importe / cantidad) : 0;

        Object.keys(organized).forEach(peso => {
            const pesoData = organized[peso];
            let pesoTotalImporte = 0, pesoTotalCantidad = 0;
            Object.values(pesoData.months).forEach(m => {
                pesoTotalImporte += m.importe;
                pesoTotalCantidad += m.cantidad;
            });
            pesoData.promGeneral = calcPromedio(pesoTotalImporte, pesoTotalCantidad);

            Object.keys(pesoData.products).forEach(product => {
                const prodData = pesoData.products[product];
                let prodTotalImporte = 0, prodTotalCantidad = 0;
                Object.values(prodData.months).forEach(m => {
                    prodTotalImporte += m.importe;
                    prodTotalCantidad += m.cantidad;
                });
                prodData.promGeneral = calcPromedio(prodTotalImporte, prodTotalCantidad);

                Object.keys(prodData.clientes).forEach(cliente => {
                    const clienteData = prodData.clientes[cliente];
                    let cliTotalImporte = 0, cliTotalCantidad = 0;
                    Object.values(clienteData.months).forEach(m => {
                        cliTotalImporte += m.importe;
                        cliTotalCantidad += m.cantidad;
                    });
                    clienteData.promGeneral = calcPromedio(cliTotalImporte, cliTotalCantidad);
                });
            });
        });

        Object.keys(organized).sort((a, b) => parseFloat(a) - parseFloat(b)).forEach((peso, pIdx) => {
            const pesoData = organized[peso];
            const pId = `peso-${pIdx}`;

            let pRow = `<tr class="peso-group toggle-row" data-target=".${pId}" style="cursor: pointer; background-color: #f8f9fa;">
                <td class="sticky-col-1 border-end-dark fw-bold"><i class="material-symbols-outlined fs-6 align-middle exp-icon">chevron_right</i> ${peso}</td>
                <td class="sticky-col-2 border-end-dark"></td>
                <td class="sticky-col-3 border-end-dark"></td>`;

            monthsPresent.forEach(m => {
                const mData = pesoData.months[m];
                const precio = mData ? calcPromedio(mData.importe, mData.cantidad) : 0;
                pRow += `<td class="text-end fw-bold dbl-click-export" data-peso_clic="${peso}" data-mes_clic="${m}" title="Doble clic para ver detalle">${precio > 0 ? formatNumber(precio) : '-'}</td>`;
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

                monthsPresent.forEach(m => {
                    const mData = prodData.months[m];
                    const precio = mData ? calcPromedio(mData.importe, mData.cantidad) : 0;
                    prodRow += `<td class="text-end text-muted-value fs-11 dbl-click-export" data-peso_clic="${peso}" data-producto_clic="${product}" data-mes_clic="${m}" title="Doble clic para ver detalle">${precio > 0 ? formatNumber(precio) : '-'}</td>`;
                });

                prodRow += `<td class="text-end text-muted-value fs-11 bg-light dbl-click-export" data-peso_clic="${peso}" data-producto_clic="${product}" title="Doble clic para ver detalle">${formatNumber(prodData.promGeneral)}</td>`;
                prodRow += `</tr>`;
                $tbody.append(prodRow);

                Object.keys(prodData.clientes).sort().forEach(cliente => {
                    const clienteData = prodData.clientes[cliente];
                    let clienteRow = `<tr class="grandchild-row ${prodId}" style="display: none;">
                        <td class="sticky-col-1 border-end-dark"></td>
                        <td class="sticky-col-2 border-end-dark"></td>
                        <td class="sticky-col-3 border-end-dark fs-11 text-muted">${cliente}</td>`;

                    monthsPresent.forEach(m => {
                        const mData = clienteData.months[m];
                        const precio = mData ? calcPromedio(mData.importe, mData.cantidad) : 0;
                        clienteRow += `<td class="text-end text-muted fs-10 dbl-click-export" data-peso_clic="${peso}" data-producto_clic="${product}" data-cliente_clic="${cliente}" data-mes_clic="${m}" title="Doble clic para ver detalle">${precio > 0 ? formatNumber(precio) : '-'}</td>`;
                    });

                    clienteRow += `<td class="text-end text-muted fs-10 bg-light dbl-click-export" data-peso_clic="${peso}" data-producto_clic="${product}" data-cliente_clic="${cliente}" title="Doble clic para ver detalle">${formatNumber(clienteData.promGeneral)}</td>`;
                    clienteRow += `</tr>`;
                    $tbody.append(clienteRow);
                });
            });
        });

        let fRow = `<tr class="fw-bold bg-dark text-white">
            <td colspan="3" class="sticky-col-1 border-end-dark">Promedio General</td>`;

        monthsPresent.forEach(m => {
            const importe = grandTotalsByMonth.importe[m] || 0;
            const cantidad = grandTotalsByMonth.cantidad[m] || 0;
            const promedio = calcPromedio(importe, cantidad);
            fRow += `<td class="text-end dbl-click-export" data-mes_clic="${m}" title="Doble clic para ver detalle">${formatNumber(promedio)}</td>`;
        });

        const promedioGlobal = calcPromedio(grandTotalCounts.importe, grandTotalCounts.cantidad);
        fRow += `<td class="text-end dbl-click-export" title="Doble clic para ver detalle">${formatNumber(promedioGlobal)}</td>`;
        fRow += `</tr>`;
        $tfoot.append(fRow);

        attachTableEvents();
    }

    function attachTableEvents() {
        $('.toggle-row').off('click').on('click', function (e) {
            if ($(e.target).hasClass('dbl-click-export') || $(e.target).closest('.dbl-click-export').length) return;

            const $row = $(this);
            const target = $row.data('target');
            const $icon = $row.find('.exp-icon').first();
            const isCollapsing = $icon.text() === 'expand_more';

            if (isCollapsing) {
                $icon.text('chevron_right');
                $(target).fadeOut('fast');
                $(target).find('.exp-icon').text('chevron_right');
                $(target).each(function () {
                    const subTarget = $(this).data('target');
                    if (subTarget) $(subTarget).hide();
                });
            } else {
                $icon.text('expand_more');
                $(target).fadeIn('fast');
            }
        });

        $('.dbl-click-export').off('dblclick').on('dblclick', function () {
            const d = $(this).data();
            const url = window.baseUrl + '/ajax-exportar-detalle-precio-promedio-mes';
            const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter').length;
            const isAllTipoClientes = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter').length;
            const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;
            const isAllMarcas = filters.marca.length === $('#filter-marca .btn-filter').length;

            const params = $.param({
                anio: isAllAnios ? '' : filters.anio.join(','),
                tipo_cliente: isAllTipoClientes ? '' : filters.tipo_cliente.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                marca: isAllMarcas ? '' : filters.marca.join(','),
                peso_clic: d.peso_clic,
                producto_clic: d.producto_clic,
                cliente_clic: d.cliente_clic,
                mes_clic: d.mes_clic,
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
