$(document).ready(function () {
    "use strict";

    // 1. Estado de Filtros Interactivos
    let filters = {
        anio: [],
        empresa: [],
        centro: [],
        canal: [],
        tipo_cliente: []
    };

    // Configuración de modo multiselección
    const multiselect = {
        anio: false,         // Única por defecto
        empresa: true,       // Múltiple por defecto
        centro: true,        // Múltiple por defecto
        canal: true,         // Múltiple por defecto
        tipo_cliente: true   // Múltiple por defecto (con valor TERCERO por defecto)
    };

    let previousYears = [];
    let cargandoCascada = false;

    init();

    function init() {
        // 1. Inicializar botones activos por defecto
        // Año: sólo el más reciente (primer elemento)
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio.push($primerAnio.data('value').toString());
        }

        // Empresa: todas activas por defecto
        $('#filter-empresa .btn-filter').each(function () {
            $(this).addClass('active');
            filters.empresa.push($(this).data('value').toString());
        });

        // Centro: todos activos por defecto
        $('#filter-centro .btn-filter').each(function () {
            $(this).addClass('active');
            filters.centro.push($(this).data('value').toString());
        });

        // Canal: todos activos por defecto
        $('#filter-canal .btn-filter').each(function () {
            $(this).addClass('active');
            filters.canal.push($(this).data('value').toString());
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

            // Regla: Impedir que quede 0 seleccionados en clic directo
            if ($btn.hasClass('active') && actives === 1) {
                return;
            }

            if (!multiselect[filterId]) {
                // Modo Selección Única
                $container.find('.btn-filter').removeClass('active');
                $btn.addClass('active');
                filters[filterId] = [valor];
            } else {
                // Modo Selección Múltiple
                $btn.toggleClass('active');
                if ($btn.hasClass('active')) {
                    if (!filters[filterId].includes(valor)) filters[filterId].push(valor);
                } else {
                    filters[filterId] = filters[filterId].filter(v => v !== valor);
                }
            }

            if (filterId === 'anio') {
                actualizarFiltrosCascada();
            } else {
                loadReport();
            }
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

                    if (filterId === 'anio') {
                        actualizarFiltrosCascada();
                    } else {
                        loadReport();
                    }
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

            if (filterId === 'anio') {
                actualizarFiltrosCascada();
            } else {
                loadReport();
            }
        });

        // Configurar botón de exportación general
        setupExportButton('btn-export-margen', 'tbl-margen-acumulado', 'reporte_margen_acumulado');

        // Cargar reporte de inmediato al inicio
        loadReport();
    }

    // 6. Actualizar Filtros en Cascada (AJAX)
    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter').length;
        const isAllTipoClientes = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter').length;

        $.ajax({
            url: window.baseUrl + '/ajax-filtros-dependientes-margenacumulado',
            method: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                centro: isAllCentros ? '' : filters.centro.join(','),
                canal: isAllCanales ? '' : filters.canal.join(','),
                tipo_cliente: isAllTipoClientes ? '' : filters.tipo_cliente.join(',')
            },
            success: function (resp) {
                cargandoCascada = false;
                if (resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
                    actualizarContenedorFiltro('empresa', resp.empresas, false);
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

        // Fallback si quedó vacío tras ocultar no disponibles
        if (filters[filterId].length === 0 && stringValores.length > 0) {
            const defaultVal = stringValores[0];
            const $defaultBtn = $container.find(`.btn-filter[data-value="${defaultVal}"]`);
            $defaultBtn.addClass('active');
            filters[filterId] = [defaultVal];
        }
    }

    // 7. Carga de Datos del Reporte
    function loadReport() {
        const url = window.baseUrl + '/ajax-listado-margen-acumulado';

        const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;
        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter').length;
        const isAllTipoClientes = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter').length;

        const data = {
            anio: isAllAnios ? '' : filters.anio.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipoClientes ? '' : filters.tipo_cliente.join(','),
            _token: $('#token').val()
        };

        const loading = '<tr><td colspan="100" class="text-center py-5"><span class="spinner-border spinner-border-sm text-primary"></span> Cargando datos de margen operativo...</td></tr>';
        $('#tbl-margen-acumulado tbody').html(loading);

        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            success: function (response) {
                renderReport(response);
            },
            error: function (xhr) {
                $('#tbl-margen-acumulado tbody').html('<tr><td colspan="100" class="text-center text-danger py-4">Error al cargar datos del reporte</td></tr>');
            }
        });
    }

    // 8. Renderizado del Reporte Matriz
    function renderReport(data) {
        const $headerMonths = $('#header-months');
        const $headerMetrics = $('#header-metrics');
        const $tbody = $('#tbl-margen-acumulado tbody');
        const $tfoot = $('#footer-totals');

        // Limpiar headers dinámicos
        $headerMonths.find('th:gt(1)').remove();
        $headerMetrics.empty();
        $tbody.empty();
        $tfoot.empty();

        if (!data || data.length === 0) {
            $headerMonths.append('<th class="text-center border-start">Mes</th>');
            $tbody.append('<tr><td colspan="100" class="text-center py-4 text-muted">No hay datos para los filtros seleccionados</td></tr>');
            return;
        }

        // Meses presentes ordenados numéricamente (1..12)
        const monthsPresent = [...new Set(data.map(item => parseInt(item.mes)))].filter(m => !isNaN(m)).sort((a, b) => a - b);

        if (monthsPresent.length === 0) {
            $headerMonths.append('<th class="text-center border-start">Mes</th>');
            $tbody.append('<tr><td colspan="100" class="text-center py-4 text-muted">No hay datos de meses para mostrar</td></tr>');
            return;
        }

        // Cabecera superior "Mes" abarcando todos los meses + 1 para "Total"
        $headerMonths.append(`<th colspan="${monthsPresent.length + 1}" class="text-center border-start">Mes</th>`);

        // Cabecera de números de mes (1, 2, 3...) y Total
        monthsPresent.forEach(m => {
            $headerMetrics.append(`<th class="text-center" style="min-width: 68px;">${m}</th>`);
        });
        $headerMetrics.append(`<th class="text-center bg-light border-start fw-bold" style="min-width: 76px;">Total</th>`);

        // Estructura de agregación en árbol
        const tree = {};
        const grandTotalsByMonth = {};
        let grandTotalVenta = 0;
        let grandTotalCosto = 0;

        data.forEach(row => {
            const sf = (row.sub_familia || 'SIN SUBFAMILIA').toString().trim();
            const prod = (row.nombre_producto || 'SIN PRODUCTO').toString().trim();
            const m = parseInt(row.mes);
            const venta = parseFloat(row.total_venta_neta ?? row.total_venta) || 0;
            const costo = parseFloat(row.total_costo) || 0;

            if (!tree[sf]) {
                tree[sf] = {
                    totalVenta: 0,
                    totalCosto: 0,
                    months: {},
                    products: {}
                };
            }
            if (!tree[sf].months[m]) {
                tree[sf].months[m] = { venta: 0, costo: 0 };
            }
            tree[sf].totalVenta += venta;
            tree[sf].totalCosto += costo;
            tree[sf].months[m].venta += venta;
            tree[sf].months[m].costo += costo;

            if (!tree[sf].products[prod]) {
                tree[sf].products[prod] = {
                    totalVenta: 0,
                    totalCosto: 0,
                    months: {}
                };
            }
            if (!tree[sf].products[prod].months[m]) {
                tree[sf].products[prod].months[m] = { venta: 0, costo: 0 };
            }
            tree[sf].products[prod].totalVenta += venta;
            tree[sf].products[prod].totalCosto += costo;
            tree[sf].products[prod].months[m].venta += venta;
            tree[sf].products[prod].months[m].costo += costo;

            if (!grandTotalsByMonth[m]) {
                grandTotalsByMonth[m] = { venta: 0, costo: 0 };
            }
            grandTotalsByMonth[m].venta += venta;
            grandTotalsByMonth[m].costo += costo;
            grandTotalVenta += venta;
            grandTotalCosto += costo;
        });

        // 9. Construcción del cuerpo de la tabla
        let sIdx = 0;
        const subfamiliasOrdenadas = Object.keys(tree).sort();

        subfamiliasOrdenadas.forEach(sf => {
            sIdx++;
            const sfData = tree[sf];
            const childTargetClass = `subfam-child-${sIdx}`;

            // Fila Padre (SubFamilia) - Contraído por defecto con ícono add_box (+)
            let parentRow = `<tr class="subfamilia-group toggle-row" data-target=".${childTargetClass}" title="Haga clic para expandir o contraer">
                <td class="sticky-col-1 border-end-dark">
                    <i class="material-symbols-outlined exp-icon">add_box</i> ${sf}
                </td>
                <td class="sticky-col-2 border-end-dark"></td>`;

            monthsPresent.forEach(m => {
                const mData = sfData.months[m];
                const ratio = mData ? calcRatio(mData.venta, mData.costo) : null;
                const formatted = formatRatio(ratio);
                const isNeg = ratio !== null && ratio < 0;

                parentRow += `<td class="text-end fw-bold dbl-click-export ${isNeg ? 'val-negativo' : ''}"
                    data-subfamilia_clic="${sf}"
                    data-mes_clic="${m}"
                    title="Doble clic para exportar detalle">${formatted}</td>`;
            });

            // Total de la SubFamilia
            const sfTotalRatio = calcRatio(sfData.totalVenta, sfData.totalCosto);
            const formattedSfTotal = formatRatio(sfTotalRatio);
            const isNegSfTotal = sfTotalRatio !== null && sfTotalRatio < 0;

            parentRow += `<td class="text-end fw-bold bg-light border-start dbl-click-export ${isNegSfTotal ? 'val-negativo' : ''}"
                data-subfamilia_clic="${sf}"
                title="Doble clic para exportar detalle">${formattedSfTotal}</td>`;
            parentRow += `</tr>`;

            $tbody.append(parentRow);

            // Filas Hijas (NombreProducto) - Ocultas por defecto (style="display: none;")
            const productosOrdenados = Object.keys(sfData.products).sort();

            productosOrdenados.forEach(prod => {
                const prodData = sfData.products[prod];

                let childRow = `<tr class="child-row ${childTargetClass}" style="display: none;">
                    <td class="sticky-col-1 border-end-dark"></td>
                    <td class="sticky-col-2 border-end-dark">${prod}</td>`;

                monthsPresent.forEach(m => {
                    const mData = prodData.months[m];
                    const ratio = mData ? calcRatio(mData.venta, mData.costo) : null;
                    const formatted = formatRatio(ratio);
                    const isNeg = ratio !== null && ratio < 0;

                    childRow += `<td class="text-end dbl-click-export ${isNeg ? 'val-negativo' : ''}"
                        data-subfamilia_clic="${sf}"
                        data-producto_clic="${prod}"
                        data-mes_clic="${m}"
                        title="Doble clic para exportar detalle">${formatted}</td>`;
                });

                // Total del Producto
                const prodTotalRatio = calcRatio(prodData.totalVenta, prodData.totalCosto);
                const formattedProdTotal = formatRatio(prodTotalRatio);
                const isNegProdTotal = prodTotalRatio !== null && prodTotalRatio < 0;

                childRow += `<td class="text-end bg-light border-start dbl-click-export ${isNegProdTotal ? 'val-negativo' : ''}"
                    data-subfamilia_clic="${sf}"
                    data-producto_clic="${prod}"
                    title="Doble clic para exportar detalle">${formattedProdTotal}</td>`;
                childRow += `</tr>`;

                $tbody.append(childRow);
            });
        });

        // 10. Pie de Tabla (Total General)
        let footerRow = `<tr class="fw-bold">
            <td class="sticky-col-1 border-end-dark">Total</td>
            <td class="sticky-col-2 border-end-dark"></td>`;

        monthsPresent.forEach(m => {
            const gtM = grandTotalsByMonth[m];
            const mRatio = gtM ? calcRatio(gtM.venta, gtM.costo) : null;
            const formatted = formatRatio(mRatio);
            const isNeg = mRatio !== null && mRatio < 0;

            footerRow += `<td class="text-end dbl-click-export ${isNeg ? 'val-negativo' : ''}"
                data-mes_clic="${m}"
                title="Doble clic para exportar detalle">${formatted}</td>`;
        });

        // Total general acumulado
        const grandRatio = calcRatio(grandTotalVenta, grandTotalCosto);
        const formattedGrand = formatRatio(grandRatio);
        const isNegGrand = grandRatio !== null && grandRatio < 0;

        footerRow += `<td class="text-end border-start dbl-click-export ${isNegGrand ? 'val-negativo' : ''}"
            title="Doble clic para exportar detalle">${formattedGrand}</td>`;
        footerRow += `</tr>`;

        $tfoot.append(footerRow);

        // Adjuntar eventos a la tabla renderizada
        attachTableEvents();
    }

    // 11. Eventos de la Tabla
    function attachTableEvents() {
        // Expandir / Contraer SubFamilia
        $('.toggle-row').off('click').on('click', function () {
            const $row = $(this);
            const target = $row.data('target');
            const $icon = $row.find('.exp-icon');
            const isExpanded = $icon.text() === 'indeterminate_check_box';

            if (isExpanded) {
                $icon.text('add_box');
                $(target).fadeOut('fast');
            } else {
                $icon.text('indeterminate_check_box');
                $(target).fadeIn('fast');
            }
        });

        // Doble Clic para Exportar Detalle Transaccional
        $('.dbl-click-export').off('dblclick').on('dblclick', function () {
            const d = $(this).data();
            const url = window.baseUrl + '/ajax-exportar-detalle-margen-acumulado';

            const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;
            const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter').length;
            const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter').length;
            const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter').length;
            const isAllTipoClientes = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter').length;

            const params = $.param({
                anio: isAllAnios ? '' : filters.anio.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                centro: isAllCentros ? '' : filters.centro.join(','),
                canal: isAllCanales ? '' : filters.canal.join(','),
                tipo_cliente: isAllTipoClientes ? '' : filters.tipo_cliente.join(','),
                sub_familia_clic: d.subfamilia_clic || '',
                producto_clic: d.producto_clic || '',
                mes_clic: d.mes_clic || '',
                _token: $('#token').val()
            });

            window.location.href = url + '?' + params;
        });
    }

    // 12. Funciones de Cálculo y Formateo
    function calcRatio(venta, costo) {
        if (venta === null || venta === undefined || venta === 0) return null;
        const margenOp = venta - costo;
        return margenOp / venta;
    }

    function formatRatio(ratio) {
        if (ratio === null || ratio === undefined || isNaN(ratio)) return '';
        // Exactamente 2 decimales según requerimiento (ej. 0.14, 0.15, -0.32)
        return ratio.toFixed(2);
    }

    // 13. Exportación de la Matriz Tabular Visible a Excel/CSV
    function setupExportButton(btnId, tableId, filename) {
        $(`#${btnId}`).off('click').on('click', function () {
            let csv = ['\uFEFF'];

            // Cabeceras
            $(`#${tableId} thead tr`).each(function () {
                let r = [];
                $(this).find('th').each(function () {
                    r.push('"' + $(this).text().trim().replace(/"/g, '""') + '"');
                });
                if (r.length > 0) csv.push(r.join(';'));
            });

            // Filas del cuerpo (todas las filas con datos, incluso contraídas)
            $(`#${tableId} tbody tr`).each(function () {
                let r = [];
                $(this).find('td').each(function () {
                    let t = $(this).text().trim().replace(/add_box|indeterminate_check_box/g, '').trim();
                    r.push('"' + t.replace(/"/g, '""') + '"');
                });
                if (r.length > 0) csv.push(r.join(';'));
            });

            // Pie de tabla
            $(`#${tableId} tfoot tr`).each(function () {
                let r = [];
                $(this).find('td').each(function () {
                    r.push('"' + $(this).text().trim().replace(/"/g, '""') + '"');
                });
                if (r.length > 0) csv.push(r.join(';'));
            });

            const blob = new Blob([csv.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement("a");
            link.setAttribute("href", URL.createObjectURL(blob));
            link.setAttribute("download", `${filename}_${new Date().toISOString().slice(0, 10)}.csv`);
            link.click();
        });
    }
});
