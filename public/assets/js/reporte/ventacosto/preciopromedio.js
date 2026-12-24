$(document).ready(function () {
    "use strict";

    // 1. Estado de Filtros Interactivos (excel-slicer-filters)
    let filters = {
        anio: [],
        empresa: [],
        centro: [],
        tipo_cliente: []
    };

    const multiselect = {
        anio: false,         // Selección única por defecto
        empresa: true,       // Selección múltiple por defecto
        centro: true,        // Selección múltiple por defecto
        tipo_cliente: false  // Selección única por defecto (TERCERO en Excel)
    };

    let reportData = { porSubFamilia: [], porCalidad: [] };
    let currentMode = 'bruto'; // 'bruto' o 'neto'
    let cargandoCascada = false;
    let collapsedMarkets = {}; // Control de colapso por tabla y tipo de mercado

    init();

    function init() {
        // 1. Inicializar botones de filtro por defecto
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio = [$primerAnio.data('value').toString()];
        }

        $('#filter-empresa .btn-filter').each(function () {
            $(this).addClass('active');
            filters.empresa.push($(this).data('value').toString());
        });

        $('#filter-centro .btn-filter').each(function () {
            $(this).addClass('active');
            filters.centro.push($(this).data('value').toString());
        });

        const $terceroBtn = $('#filter-tipo_cliente .btn-filter[data-value="TERCERO"]');
        if ($terceroBtn.length) {
            $('#filter-tipo_cliente .btn-filter').removeClass('active');
            $terceroBtn.addClass('active');
            filters.tipo_cliente = ['TERCERO'];
        } else {
            const $primerTc = $('#filter-tipo_cliente .btn-filter').first();
            if ($primerTc.length) {
                $primerTc.addClass('active');
                filters.tipo_cliente = [$primerTc.data('value').toString()];
            }
        }

        // 2. Aplicar clases de estado visual a los botones .toggle-multiselect
        Object.keys(multiselect).forEach(key => {
            const $btn = $(`.toggle-multiselect[data-filter="${key}"]`);
            if (multiselect[key]) {
                $btn.removeClass('text-muted').addClass('text-primary');
            } else {
                $btn.removeClass('text-primary').addClass('text-muted');
            }
        });

        // 3. Evento Click en Chips / Botones (.btn-filter)
        $(document).on('click', '.btn-filter', function () {
            const $btn = $(this);
            const parentId = $btn.closest('.filter-buttons').attr('id');
            if (!parentId) return;
            const filterId = parentId.replace('filter-', '');
            const valor = $btn.data('value').toString();

            const $container = $(`#filter-${filterId}`);
            const actives = $container.find('.btn-filter.active:not(.d-none)').length;

            // Regla de oro: Impedir que quede 0 seleccionados al hacer clic directo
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

            multiselect[filterId] = true;
            $(`.toggle-multiselect[data-filter="${filterId}"]`).removeClass('text-muted').addClass('text-primary');

            $container.find('.btn-filter:not(.d-none)').addClass('active');
            filters[filterId] = [];
            $container.find('.btn-filter.active:not(.d-none)').each(function () {
                filters[filterId].push($(this).data('value').toString());
            });

            if (filterId === 'anio') {
                actualizarFiltrosCascada();
            } else {
                loadReport();
            }
        });

        // 6. Cambio de Pestaña Bruto / Neto
        $('#pills-tab-precio button[data-bs-toggle="pill"]').on('shown.bs.tab', function (e) {
            currentMode = $(e.target).data('mode');
            renderAllMatrices();
        });

        // 7. Expandir / Colapsar Grupos de Mercado (Tree Level 1)
        $(document).on('click', '.tr-market-header', function () {
            const tableId = $(this).closest('table').attr('id');
            const marketKey = $(this).data('market');
            const collapseKey = tableId + '_' + marketKey;

            const isCurrentCollapsed = collapsedMarkets[collapseKey] !== undefined ? collapsedMarkets[collapseKey] : true;
            collapsedMarkets[collapseKey] = !isCurrentCollapsed;

            const $table = $('#' + tableId);
            const $children = $table.find(`tr.tr-child-${marketKey}`);
            const $subtotal = $table.find(`tr.tr-subtotal-${marketKey}`);
            const $icon = $(this).find('.tree-toggle-icon');

            if (collapsedMarkets[collapseKey]) {
                $children.addClass('d-none');
                $subtotal.addClass('d-none');
                $icon.text('chevron_right');
            } else {
                $children.removeClass('d-none');
                $subtotal.removeClass('d-none');
                $icon.text('expand_more');
            }
        });

        // Botones globales de Expandir / Colapsar
        $('.btn-tree-expand').on('click', function () {
            $('.table-matrix tbody tr').removeClass('d-none');
            $('.tree-toggle-icon').text('expand_more');
            $('.tr-market-header').each(function () {
                const tableId = $(this).closest('table').attr('id');
                const marketKey = $(this).data('market');
                collapsedMarkets[tableId + '_' + marketKey] = false;
            });
        });

        $('.btn-tree-collapse').on('click', function () {
            $('.table-matrix tbody tr.tree-level-2, .table-matrix tbody tr.subtotal-row').addClass('d-none');
            $('.tree-toggle-icon').text('chevron_right');
            // Marcar todos como colapsados
            $('.tr-market-header').each(function () {
                const tableId = $(this).closest('table').attr('id');
                const marketKey = $(this).data('market');
                collapsedMarkets[tableId + '_' + marketKey] = true;
            });
        });

        // 8. Doble clic en cualquier celda para descargar detalle CSV
        $(document).on('dblclick', '.cell-interactive', function () {
            const tm = $(this).data('tipo-mercado') || '';
            const sf = $(this).data('sub-familia') || '';
            const cal = $(this).data('calidad') || '';
            const mes = $(this).data('mes') || '';

            exportarDetalle(tm, sf, cal, mes);
        });

        // 9. Botón Exportar General
        $('#btn-export-pp').on('click', function () {
            exportarDetalle('', '', '', '');
        });

        // Carga inicial
        loadReport();
    }

    // 10. Actualización en Cascada de Filtros Dependientes (AJAX)
    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        loadReport();

        const params = {
            _token: $('#token').val(),
            anio: filters.anio
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-preciopromedio',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (response) {
                if (response && response.success) {
                    ['empresa', 'centro', 'tipo_cliente'].forEach(filtroKey => {
                        const propName = filtroKey === 'tipo_cliente' ? 'tipos_clientes' : (filtroKey + 's');
                        if (response[propName]) {
                            const disponibles = response[propName].map(v => v.toString());
                            const $container = $(`#filter-${filtroKey}`);

                            $container.find('.btn-filter').each(function () {
                                const val = $(this).data('value').toString();
                                if (disponibles.includes(val)) {
                                    $(this).removeClass('d-none');
                                } else {
                                    $(this).addClass('d-none').removeClass('active');
                                    filters[filtroKey] = filters[filtroKey].filter(v => v !== val);
                                }
                            });

                            // Fallback si quedó vacío
                            if ($container.find('.btn-filter.active:not(.d-none)').length === 0) {
                                const $primerVisible = $container.find('.btn-filter:not(.d-none)').first();
                                if ($primerVisible.length) {
                                    $primerVisible.addClass('active');
                                    filters[filtroKey] = [$primerVisible.data('value').toString()];
                                }
                            }
                        }
                    });
                }
            },
            complete: function () {
                cargandoCascada = false;
            }
        });
    }

    // 11. Carga de Datos Principal
    function loadReport() {
        $('.table-matrix tbody').html(`
            <tr>
                <td colspan="15" class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                    <span class="ms-2 text-muted">Calculando matrices de Precio Promedio...</span>
                </td>
            </tr>
        `);

        // Optimización: si se seleccionaron todos los botones visibles, se puede enviar array completo
        const params = {
            _token: $('#token').val(),
            anio: filters.anio,
            empresa: filters.empresa,
            centro: filters.centro,
            tipo_cliente: filters.tipo_cliente
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-listado-precio-promedio',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (data) {
                reportData = data || { porSubFamilia: [], porCalidad: [] };
                renderAllMatrices();
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar datos:', error);
                $('.table-matrix tbody').html(`
                    <tr>
                        <td colspan="15" class="text-center py-4 text-danger">
                            <i class="material-symbols-outlined fs-5 align-middle">error</i>
                            Error al cargar los datos del reporte.
                        </td>
                    </tr>
                `);
            }
        });
    }

    // 12. Renderizar Matrices
    function renderAllMatrices() {
        const subFamData = reportData.porSubFamilia || [];
        const calData = reportData.porCalidad || [];
        const months = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];

        // 1. Renderizar encabezados de meses en todas las matrices
        const headerSubFamHtml = `
            <tr>
                <th class="col-market text-start">TIPO MERCADO</th>
                <th class="col-dim text-start">SUB FAMILIA</th>
                ${months.map(m => `<th class="col-month text-center">${nombreMesCorto(m)}</th>`).join('')}
                <th class="col-total bg-primary text-white text-center">TOTAL</th>
            </tr>
        `;
        const headerCalHtml = `
            <tr>
                <th class="col-market text-start">TIPO MERCADO</th>
                <th class="col-dim text-start">CALIDAD</th>
                ${months.map(m => `<th class="col-month text-center">${nombreMesCorto(m)}</th>`).join('')}
                <th class="col-total bg-primary text-white text-center">TOTAL</th>
            </tr>
        `;

        $('#tbl-pp-bruto-subfamilia thead, #tbl-pp-neto-subfamilia thead').html(headerSubFamHtml);
        $('#tbl-pp-bruto-calidad thead, #tbl-pp-neto-calidad thead').html(headerCalHtml);

        // 2. Renderizar matrices de Bruto
        renderMatrixTable('#tbl-pp-bruto-subfamilia', subFamData, 'sub_familia', 'bruto', months);
        renderMatrixTable('#tbl-pp-bruto-calidad', calData, 'calidad', 'bruto', months);

        // 3. Renderizar matrices de Neto
        renderMatrixTable('#tbl-pp-neto-subfamilia', subFamData, 'sub_familia', 'neto', months);
        renderMatrixTable('#tbl-pp-neto-calidad', calData, 'calidad', 'neto', months);
    }

    /**
     * Función genérica para renderizar una matriz con jerarquía:
     * Nivel 1: TIPO MERCADO (MODERNO, TRADICIONAL) con botón toggle
     * Nivel 2: Ítem de dimensión (Sub Familia o Calidad)
     * Fila Total General
     */
    function renderMatrixTable(tableSelector, rawData, dimensionKey, mode, months) {
        if (!rawData || rawData.length === 0) {
            $(tableSelector + ' tbody').html('<tr><td colspan="15" class="text-center py-3 text-muted">Sin datos para los filtros seleccionados</td></tr>');
            return;
        }

        const tableId = tableSelector.replace('#', '');

        // Estructura de agregación
        const grouped = {};
        const mercadoTotals = {};
        const grandTotals = { months: {}, totalVol: 0, totalVal: 0 };
        months.forEach(m => { grandTotals.months[m] = { vol: 0, val: 0 }; });

        rawData.forEach(row => {
            const tm = (row.tipo_mercado || 'TRADICIONAL').trim().toUpperCase();
            const dim = (row[dimensionKey] || 'OTRO').trim().toUpperCase();
            const mes = parseInt(row.mes);
            const vol = parseFloat(row.total_50kg) || 0;
            const val = mode === 'neto' ? (parseFloat(row.total_venta_neta) || 0) : (parseFloat(row.total_venta) || 0);

            if (!grouped[tm]) grouped[tm] = {};
            if (!grouped[tm][dim]) grouped[tm][dim] = { months: {}, totalVol: 0, totalVal: 0 };
            if (!grouped[tm][dim].months[mes]) grouped[tm][dim].months[mes] = { vol: 0, val: 0 };

            grouped[tm][dim].months[mes].vol += vol;
            grouped[tm][dim].months[mes].val += val;
            grouped[tm][dim].totalVol += vol;
            grouped[tm][dim].totalVal += val;

            if (!mercadoTotals[tm]) {
                mercadoTotals[tm] = { months: {}, totalVol: 0, totalVal: 0 };
                months.forEach(m => { mercadoTotals[tm].months[m] = { vol: 0, val: 0 }; });
            }
            mercadoTotals[tm].months[mes].vol += vol;
            mercadoTotals[tm].months[mes].val += val;
            mercadoTotals[tm].totalVol += vol;
            mercadoTotals[tm].totalVal += val;

            grandTotals.months[mes].vol += vol;
            grandTotals.months[mes].val += val;
            grandTotals.totalVol += vol;
            grandTotals.totalVal += val;
        });

        // Ordenar tipo de mercado: MODERNO primero, luego TRADICIONAL
        const orderMarkets = ['MODERNO', 'TRADICIONAL'];
        const tmKeys = Object.keys(grouped).sort((a, b) => {
            const ia = orderMarkets.indexOf(a);
            const ib = orderMarkets.indexOf(b);
            if (ia !== -1 && ib !== -1) return ia - ib;
            return a.localeCompare(b);
        });

        let tbodyHtml = '';

        tmKeys.forEach(tm => {
            const items = grouped[tm];
            const itemKeys = Object.keys(items).sort();
            const marketKeySafe = tm.replace(/[^A-Z0-9]/g, '_');
            const collapseKey = tableId + '_' + marketKeySafe;
            const isCollapsed = collapsedMarkets[collapseKey] !== undefined ? collapsedMarkets[collapseKey] : true;

            const mTotal = mercadoTotals[tm];
            const mAvgTotal = mTotal.totalVol > 0 ? mTotal.totalVal / mTotal.totalVol : 0;

            // Fila Nivel 1: Encabezado de Mercado con Subtotales del Mercado
            tbodyHtml += `
                <tr class="tree-level-1 tr-market-header" data-market="${marketKeySafe}">
                    <td class="col-market text-start">
                        <i class="material-symbols-outlined tree-toggle-icon">${isCollapsed ? 'chevron_right' : 'expand_more'}</i>
                        <span>${tm}</span>
                    </td>
                    <td class="col-dim text-start">
                        <span class="badge bg-secondary-transparent text-secondary rounded-pill px-2 py-1">${itemKeys.length} sub-ítems</span>
                    </td>
                    ${months.map(m => {
                        const mData = mTotal.months[m];
                        const price = (mData && mData.vol > 0) ? mData.val / mData.vol : null;
                        return `
                            <td class="num col-month font-monospace fw-bold cell-interactive" 
                                data-tipo-mercado="${tm}" 
                                data-${dimensionKey}="" 
                                data-mes="${m}"
                                title="${tm} Mes ${m}: ${price !== null ? 'S/ ' + fmtNum(price, 2) : '-'}">
                                ${price !== null ? 'S/ ' + fmtNum(price, 2) : '-'}
                            </td>
                        `;
                    }).join('')}
                    <td class="num total-col col-total fw-bold cell-interactive" 
                        data-tipo-mercado="${tm}" 
                        data-${dimensionKey}="" 
                        data-mes=""
                        title="${tm} Total: ${mAvgTotal > 0 ? 'S/ ' + fmtNum(mAvgTotal, 2) : '-'}">
                        ${mAvgTotal > 0 ? 'S/ ' + fmtNum(mAvgTotal, 2) : '-'}
                    </td>
                </tr>
            `;

            // Filas Nivel 2: Ítems hijos
            itemKeys.forEach(dim => {
                const item = items[dim];
                const avgTotal = item.totalVol > 0 ? item.totalVal / item.totalVol : 0;

                tbodyHtml += `
                    <tr class="tree-level-2 tr-child-${marketKeySafe} ${isCollapsed ? 'd-none' : ''}">
                        <td class="col-market text-start text-muted ps-4 small">${tm}</td>
                        <td class="col-dim text-start fw-medium">${dim}</td>
                        ${months.map(m => {
                            const mData = item.months[m];
                            const price = (mData && mData.vol > 0) ? mData.val / mData.vol : null;
                            return `
                                <td class="num col-month cell-interactive" 
                                    data-tipo-mercado="${tm}" 
                                    data-${dimensionKey}="${dim}" 
                                    data-mes="${m}"
                                    title="${tm} - ${dim} - Mes ${m}">
                                    ${price !== null ? 'S/ ' + fmtNum(price, 2) : '-'}
                                </td>
                            `;
                        }).join('')}
                        <td class="num total-col col-total cell-interactive" 
                            data-tipo-mercado="${tm}" 
                            data-${dimensionKey}="${dim}" 
                            data-mes=""
                            title="${tm} - ${dim} - Total">
                            ${avgTotal > 0 ? 'S/ ' + fmtNum(avgTotal, 2) : '-'}
                        </td>
                    </tr>
                `;
            });

            // Fila Subtotal Mercado
            tbodyHtml += `
                <tr class="subtotal-row tr-subtotal-${marketKeySafe} ${isCollapsed ? 'd-none' : ''}">
                    <td class="col-market text-start text-primary fw-bold">Subtotal ${tm}</td>
                    <td class="col-dim text-start text-primary small">Promedio Ponderado</td>
                    ${months.map(m => {
                        const mData = mTotal.months[m];
                        const price = (mData && mData.vol > 0) ? mData.val / mData.vol : null;
                        return `
                            <td class="num col-month text-primary cell-interactive" 
                                data-tipo-mercado="${tm}" 
                                data-${dimensionKey}="" 
                                data-mes="${m}">
                                ${price !== null ? 'S/ ' + fmtNum(price, 2) : '-'}
                            </td>
                        `;
                    }).join('')}
                    <td class="num total-col col-total text-primary cell-interactive" 
                        data-tipo-mercado="${tm}" 
                        data-${dimensionKey}="" 
                        data-mes="">
                        ${mAvgTotal > 0 ? 'S/ ' + fmtNum(mAvgTotal, 2) : '-'}
                    </td>
                </tr>
            `;
        });

        // Fila Total General
        const gAvgTotal = grandTotals.totalVol > 0 ? grandTotals.totalVal / grandTotals.totalVol : 0;
        tbodyHtml += `
            <tr class="total-row">
                <td class="col-market text-start fw-bold">TOTAL GENERAL</td>
                <td class="col-dim text-start small text-muted">TODOS LOS MERCADOS</td>
                ${months.map(m => {
                    const mData = grandTotals.months[m];
                    const price = (mData && mData.vol > 0) ? mData.val / mData.vol : null;
                    return `
                        <td class="num col-month cell-interactive" 
                            data-tipo-mercado="" 
                            data-${dimensionKey}="" 
                            data-mes="${m}"
                            title="Total General Mes ${m}">
                            ${price !== null ? 'S/ ' + fmtNum(price, 2) : '-'}
                        </td>
                    `;
                }).join('')}
                <td class="num total-col col-total bg-primary text-white" 
                    data-tipo-mercado="" 
                    data-${dimensionKey}="" 
                    data-mes=""
                    title="Total General Anual">
                    ${gAvgTotal > 0 ? 'S/ ' + fmtNum(gAvgTotal, 2) : '-'}
                </td>
            </tr>
        `;

        $(tableSelector + ' tbody').html(tbodyHtml);
    }

    // 13. Exportación de Detalle CSV
    function exportarDetalle(tipoMercado, subFamilia, calidad, mes) {
        const queryParams = new URLSearchParams({
            _token: $('#token').val(),
            anio: filters.anio.join(','),
            empresa: filters.empresa.join(','),
            centro: filters.centro.join(','),
            tipo_cliente: filters.tipo_cliente.join(','),
            tipo_mercado_clic: tipoMercado || '',
            sub_familia_clic: subFamilia || '',
            calidad_clic: calidad || '',
            mes_clic: mes || ''
        });

        window.location.href = (window.baseUrl || '') + '/exportar-detalle-precio-promedio?' + queryParams.toString();
    }

    // Funciones Auxiliares
    function fmtNum(val, dec = 2) {
        if (val === null || val === undefined || isNaN(val)) return '0.00';
        return parseFloat(val).toLocaleString('en-US', {
            minimumFractionDigits: dec,
            maximumFractionDigits: dec
        });
    }

    function nombreMesCorto(m) {
        const mesNombres = ['', 'ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SET', 'OCT', 'NOV', 'DIC'];
        return mesNombres[m] || ('M' + m);
    }
});
