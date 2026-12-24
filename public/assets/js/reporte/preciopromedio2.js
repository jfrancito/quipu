$(document).ready(function () {
    "use strict";

    let filters = {
        anio: [],
        tipo_cliente: [],
        empresa: [],
        tipo_mercado: [],
        marca: []
    };

    const multiselect = {
        anio: false,
        tipo_cliente: false,
        empresa: true,
        tipo_mercado: true,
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

        // Empresa: todas por defecto
        $('#filter-empresa .btn-filter').each(function () {
            $(this).addClass('active');
            filters.empresa.push($(this).data('value').toString());
        });

        // Tipo Mercado: TODOS por defecto (Instrucción explícita del usuario)
        $('#filter-tipo_mercado .btn-filter').each(function () {
            $(this).addClass('active');
            filters.tipo_mercado.push($(this).data('value').toString());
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
    setupExportButton('btn-export-precio', 'tbl-precio-promedio-2', 'reporte_cantidades_equivalente_50kg');

    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter').length;
        const isAllTipoClientes = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter').length;
        const isAllTipoMercados = filters.tipo_mercado.length === $('#filter-tipo_mercado .btn-filter').length;
        const isAllMarcas = filters.marca.length === $('#filter-marca .btn-filter').length;

        $.ajax({
            url: window.baseUrl + '/ajax-filtros-dependientes-preciopromedio2',
            method: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                tipo_cliente: isAllTipoClientes ? '' : filters.tipo_cliente.join(','),
                tipo_mercado: isAllTipoMercados ? '' : filters.tipo_mercado.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                marca: isAllMarcas ? '' : filters.marca.join(',')
            },
            success: function (resp) {
                cargandoCascada = false;
                if (resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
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
        const url = window.baseUrl + '/ajax-listado-precio-promedio-2';

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter').length;
        const isAllTipoClientes = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter').length;
        const isAllTipoMercados = filters.tipo_mercado.length === $('#filter-tipo_mercado .btn-filter').length;
        const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;
        const isAllMarcas = filters.marca.length === $('#filter-marca .btn-filter').length;

        const data = {
            anio: isAllAnios ? '' : filters.anio.join(','),
            tipo_cliente: isAllTipoClientes ? '' : filters.tipo_cliente.join(','),
            tipo_mercado: isAllTipoMercados ? '' : filters.tipo_mercado.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            marca: isAllMarcas ? '' : filters.marca.join(','),
            _token: $('#token').val()
        };

        const loading = '<tr><td colspan="100" class="text-center py-5"><span class="spinner-border spinner-border-sm"></span> Cargando datos del reporte...</td></tr>';
        $('#tbl-precio-promedio-2 tbody').html(loading);

        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            success: function (response) {
                renderReport(response);
            },
            error: function () {
                $('#tbl-precio-promedio-2 tbody').html('<tr><td colspan="100" class="text-center text-danger py-4">Error al cargar datos</td></tr>');
            }
        });
    }

    function renderReport(data) {
        const $tbody = $('#tbl-precio-promedio-2 tbody');
        const $tfoot = $('#footer-totals');

        $tbody.empty();
        $tfoot.empty();

        if (!data || data.length === 0) {
            $tbody.append('<tr><td colspan="100" class="text-center py-4">No hay datos para los filtros seleccionados</td></tr>');
            return;
        }

        // 1. Calcular Gran Total 50KG (Suma global de Column 04)
        let grandTotalCantidad = 0;
        let grandTotalCant50kg = 0;

        data.forEach(item => {
            const cant = parseFloat(item.total_cantidad) || 0;
            const cant50kg = parseFloat(item.total_cant_50kg) || 0;

            grandTotalCantidad += cant;
            grandTotalCant50kg += cant50kg;
        });

        // 2. Estructura Jerárquica: Peso -> Productos
        const organized = {};

        data.forEach(item => {
            const pesoStr = item.peso_kilogramos !== null && item.peso_kilogramos !== undefined ? item.peso_kilogramos.toString() : 'S/P';
            const producto = item.producto_nombre || 'S/N';
            const cant = parseFloat(item.total_cantidad) || 0;
            const cant50kg = parseFloat(item.total_cant_50kg) || 0;

            if (!organized[pesoStr]) {
                organized[pesoStr] = {
                    totalCantidad: 0,
                    totalCant50kg: 0,
                    products: {}
                };
            }

            organized[pesoStr].totalCantidad += cant;
            organized[pesoStr].totalCant50kg += cant50kg;

            if (!organized[pesoStr].products[producto]) {
                organized[pesoStr].products[producto] = {
                    totalCantidad: 0,
                    totalCant50kg: 0
                };
            }

            organized[pesoStr].products[producto].totalCantidad += cant;
            organized[pesoStr].products[producto].totalCant50kg += cant50kg;
        });

        // Order Peso keys numerically
        const sortedPesos = Object.keys(organized).sort((a, b) => {
            const numA = parseFloat(a);
            const numB = parseFloat(b);
            if (isNaN(numA)) return 1;
            if (isNaN(numB)) return -1;
            return numA - numB;
        });

        // 3. Renderizar Filas Nivel 1 (Peso) y Nivel 2 (Producto)
        sortedPesos.forEach((peso, pIdx) => {
            const pesoData = organized[peso];
            const pId = `peso-${pIdx}`;

            const pesoPercent = grandTotalCant50kg > 0 ? (pesoData.totalCant50kg / grandTotalCant50kg) * 100 : 0;

            let pRow = `<tr class="peso-group toggle-row" data-target=".${pId}" style="cursor: pointer; background-color: #f8f9fa;">
                <td class="sticky-col-1 border-end-dark fw-bold"><i class="material-symbols-outlined fs-6 align-middle exp-icon">chevron_right</i> ${peso}</td>
                <td class="sticky-col-2 border-end-dark"></td>
                <td class="text-end fw-bold border-end dbl-click-export" data-peso_clic="${peso}">${formatNumber(pesoData.totalCantidad)}</td>
                <td class="text-end fw-bold border-end bg-light dbl-click-export" data-peso_clic="${peso}">${formatNumber(pesoData.totalCant50kg)}</td>
                <td class="text-end fw-bold bg-light dbl-click-export" data-peso_clic="${peso}">${pesoPercent.toFixed(2)}%</td>
            </tr>`;
            $tbody.append(pRow);

            // Render productos bajo este peso
            Object.keys(pesoData.products).sort().forEach(product => {
                const prodData = pesoData.products[product];
                const prodPercent = grandTotalCant50kg > 0 ? (prodData.totalCant50kg / grandTotalCant50kg) * 100 : 0;

                let prodRow = `<tr class="child-row ${pId}" style="display: none; background-color: #f0f4f7;">
                    <td class="sticky-col-1 border-end-dark"></td>
                    <td class="sticky-col-2 border-end-dark fs-12 text-muted">${product}</td>
                    <td class="text-end text-muted fs-11 border-end dbl-click-export" data-peso_clic="${peso}" data-producto_clic="${product}">${formatNumber(prodData.totalCantidad)}</td>
                    <td class="text-end text-muted fs-11 border-end bg-light dbl-click-export" data-peso_clic="${peso}" data-producto_clic="${product}">${formatNumber(prodData.totalCant50kg)}</td>
                    <td class="text-end text-muted fs-11 bg-light dbl-click-export" data-peso_clic="${peso}" data-producto_clic="${product}">${prodPercent.toFixed(2)}%</td>
                </tr>`;
                $tbody.append(prodRow);
            });
        });

        // 4. Renderizar Fila Total General
        let fRow = `<tr class="fw-bold bg-dark text-white">
            <td colspan="2" class="sticky-col-1 border-end-dark">Total general</td>
            <td class="text-end border-end dbl-click-export">${formatNumber(grandTotalCantidad)}</td>
            <td class="text-end border-end dbl-click-export">${formatNumber(grandTotalCant50kg)}</td>
            <td class="text-end dbl-click-export">100.00%</td>
        </tr>`;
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
            } else {
                $icon.text('expand_more');
                $(target).fadeIn('fast');
            }
        });

        $('.dbl-click-export').off('dblclick').on('dblclick', function () {
            const d = $(this).data();
            const url = window.baseUrl + '/ajax-exportar-detalle-precio-promedio-2';
            const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter').length;
            const isAllTipoClientes = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter').length;
            const isAllTipoMercados = filters.tipo_mercado.length === $('#filter-tipo_mercado .btn-filter').length;
            const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;
            const isAllMarcas = filters.marca.length === $('#filter-marca .btn-filter').length;

            const params = $.param({
                anio: isAllAnios ? '' : filters.anio.join(','),
                tipo_cliente: isAllTipoClientes ? '' : filters.tipo_cliente.join(','),
                tipo_mercado: isAllTipoMercados ? '' : filters.tipo_mercado.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                marca: isAllMarcas ? '' : filters.marca.join(','),
                peso_clic: d.peso_clic,
                producto_clic: d.producto_clic,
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
