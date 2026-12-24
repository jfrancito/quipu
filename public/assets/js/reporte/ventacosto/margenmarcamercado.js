$(document).ready(function () {
    "use strict";

    // 1. Estado de Filtros Interactivos (excel-slicer-filters)
    let filters = {
        anio: [],
        empresa: [],
        mes: [],
        centro: [],
        canal: [],
        tipo_cliente: []
    };

    const multiselect = {
        anio: false,
        empresa: true,
        mes: false,
        centro: true,
        canal: true,
        tipo_cliente: true
    };

    let rawData = [];
    let cargandoCascada = false;

    init();

    function init() {
        // Inicializar filtros por defecto
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio.push($primerAnio.data('value').toString());
        }

        $('#filter-empresa .btn-filter').each(function () {
            $(this).addClass('active');
            filters.empresa.push($(this).data('value').toString());
        });

        const $mesesActivos = $('#filter-mes .btn-filter.active');
        if ($mesesActivos.length) {
            const $primerMes = $mesesActivos.first();
            $('#filter-mes .btn-filter').removeClass('active');
            $primerMes.addClass('active');
            filters.mes = [$primerMes.data('value').toString()];
        } else {
            const $ultimoMes = $('#filter-mes .btn-filter').last();
            if ($ultimoMes.length) {
                $ultimoMes.addClass('active');
                filters.mes = [$ultimoMes.data('value').toString()];
            }
        }

        $('#filter-centro .btn-filter').each(function () {
            $(this).addClass('active');
            filters.centro.push($(this).data('value').toString());
        });

        $('#filter-canal .btn-filter').each(function () {
            $(this).addClass('active');
            filters.canal.push($(this).data('value').toString());
        });

        $('#filter-tipo_cliente .btn-filter').each(function () {
            $(this).addClass('active');
            filters.tipo_cliente.push($(this).data('value').toString());
        });

        // Aplicar estados visuales iniciales
        Object.keys(multiselect).forEach(key => {
            const $btn = $(`.toggle-multiselect[data-filter="${key}"]`);
            if (multiselect[key]) {
                $btn.removeClass('text-muted').addClass('text-primary');
            } else {
                $btn.removeClass('text-primary').addClass('text-muted');
            }
        });

        // Eventos de botones de filtros
        $(document).on('click', '.btn-filter', function () {
            const $btn = $(this);
            const parentId = $btn.closest('.filter-buttons').attr('id');
            if (!parentId) return;
            const filterId = parentId.replace('filter-', '');
            const valor = $btn.data('value').toString();

            const $container = $(`#filter-${filterId}`);
            const actives = $container.find('.btn-filter.active').length;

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

        // Toggle Multiselección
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

        // Clear Filter / Select All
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

        // Controles de expansión del árbol
        $('#btn-expand-all').on('click', function () {
            $('#tbody-margen-marca tr').removeClass('d-none');
            $('#tbody-margen-marca .tree-toggle-icon').removeClass('collapsed').text('expand_more');
        });

        $('#btn-collapse-all').on('click', function () {
            $('#tbody-margen-marca tr[data-level="2"], #tbody-margen-marca tr[data-level="3"], #tbody-margen-marca tr[data-level="4"]').addClass('d-none');
            $('#tbody-margen-marca .tree-toggle-icon').addClass('collapsed').text('chevron_right');
        });

        // Búsqueda en el árbol
        $('#txt-search-tree').on('keyup', function () {
            const query = $(this).val().toLowerCase().trim();
            if (!query) {
                $('#tbody-margen-marca tr').each(function() {
                    const level = parseInt($(this).data('level'));
                    if (level === 1) $(this).removeClass('d-none');
                    else $(this).addClass('d-none');
                });
                $('#tbody-margen-marca .tree-toggle-icon').addClass('collapsed').text('chevron_right');
                return;
            }

            $('#tbody-margen-marca tr').each(function () {
                const text = $(this).text().toLowerCase();
                if (text.includes(query)) {
                    $(this).removeClass('d-none');
                    // Mostrar ancestros
                    let parentId = $(this).data('parent-id');
                    while (parentId) {
                        const $parent = $(`#tbody-margen-marca tr[data-node-id="${parentId}"]`);
                        $parent.removeClass('d-none');
                        $parent.find('.tree-toggle-icon').removeClass('collapsed').text('expand_more');
                        parentId = $parent.data('parent-id');
                    }
                } else {
                    $(this).addClass('d-none');
                }
            });
        });

        // Click en chevron o fila para expandir/colapsar
        $(document).on('click', '#tbody-margen-marca .tree-toggle-icon, #tbody-margen-marca .tree-cell-toggle', function (e) {
            e.stopPropagation();
            const $tr = $(this).closest('tr');
            const nodeId = $tr.data('node-id');
            const $icon = $tr.find('.tree-toggle-icon');
            const isCollapsed = $icon.hasClass('collapsed');

            if (isCollapsed) {
                $icon.removeClass('collapsed').text('expand_more');
                expandChildren(nodeId);
            } else {
                $icon.addClass('collapsed').text('chevron_right');
                collapseChildren(nodeId);
            }
        });

        // Doble clic para exportar detalle
        $(document).on('dblclick', '#tbody-margen-marca tr', function () {
            const tipoMercado = $(this).data('tipo-mercado') || '';
            const clase = $(this).data('clase') || '';
            const marca = $(this).data('marca') || '';
            const producto = $(this).data('producto') || '';

            exportarDetalle(tipoMercado, clase, marca, producto);
        });

        // Botón exportar general
        $('#btn-export-mmm').on('click', function () {
            exportarDetalle('', '', '', '');
        });

        // Carga inicial
        loadReport();
    }

    function expandChildren(parentId) {
        $(`#tbody-margen-marca tr[data-parent-id="${parentId}"]`).each(function () {
            $(this).removeClass('d-none');
            const isChildCollapsed = $(this).find('.tree-toggle-icon').hasClass('collapsed');
            const childId = $(this).data('node-id');
            if (!isChildCollapsed && childId) {
                expandChildren(childId);
            }
        });
    }

    function collapseChildren(parentId) {
        $(`#tbody-margen-marca tr[data-parent-id="${parentId}"]`).each(function () {
            $(this).addClass('d-none');
            const childId = $(this).data('node-id');
            if (childId) {
                collapseChildren(childId);
            }
        });
    }

    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        loadReport();

        const params = {
            _token: $('#token').val(),
            anio: filters.anio
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-margenmarcamercado',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (response) {
                if (response && response.success) {
                    ['empresa', 'centro', 'canal', 'tipo_cliente'].forEach(filtroKey => {
                        if (response[filtroKey === 'tipo_cliente' ? 'tipos_clientes' : (filtroKey + 's')]) {
                            const disponibles = response[filtroKey === 'tipo_cliente' ? 'tipos_clientes' : (filtroKey + 's')];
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

    function loadReport() {
        $('#tbody-margen-marca').html(`
            <tr>
                <td colspan="19" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                    <p class="mt-2 text-muted">Cargando datos de Margen Marca Mercado...</p>
                </td>
            </tr>
        `);

        const params = {
            _token: $('#token').val(),
            anio: filters.anio,
            empresa: filters.empresa,
            mes: filters.mes,
            centro: filters.centro,
            canal: filters.canal,
            tipo_cliente: filters.tipo_cliente
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-listado-margen-marca-mercado',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (data) {
                rawData = data || [];
                renderTreeTable(rawData);
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar datos:', error);
                $('#tbody-margen-marca').html(`
                    <tr>
                        <td colspan="19" class="text-center py-5 text-danger">
                            <i class="material-symbols-outlined fs-2">error</i>
                            <p class="mt-2">Ocurrió un error al cargar el reporte. Por favor reintente.</p>
                        </td>
                    </tr>
                `);
            }
        });
    }

    function renderTreeTable(data) {
        if (!data || data.length === 0) {
            $('#tbody-margen-marca').html(`
                <tr>
                    <td colspan="19" class="text-center py-5 text-muted">
                        <i class="material-symbols-outlined fs-2">search_off</i>
                        <p class="mt-2">No se encontraron registros con los filtros seleccionados.</p>
                    </td>
                </tr>
            `);
            actualizarKPIs(0, 0, 0, 0, 0, 0, 0);
            $('#tfoot-margen-marca').empty();
            return;
        }

        // 1. Construir Árbol de Jerarquía
        // Nivel 1: tipo_mercado
        // Nivel 2: clase
        // Nivel 3: marca
        // Nivel 4: nombre_producto (hojas)
        const tree = {};
        let grandTotal = {
            total_50kg: 0,
            total_prd: 0,
            total_venta: 0,
            total_venta_neta: 0,
            total_costo: 0,
            total_gast_venta: 0,
            total_comision: 0
        };

        data.forEach(item => {
            const tm = item.tipo_mercado || 'SIN MERCADO';
            const cl = item.clase || 'SIN CLASE';
            const ma = item.marca || 'SIN MARCA';
            const prod = item.nombre_producto;

            const c50 = parseFloat(item.total_50kg) || 0;
            const cprd = parseFloat(item.total_prd) || 0;
            const tventa = parseFloat(item.total_venta) || 0;
            const tneto = parseFloat(item.total_venta_neta) || 0;
            const tcosto = parseFloat(item.total_costo) || 0;
            const tgast = parseFloat(item.total_gast_venta) || 0;
            const tcom = parseFloat(item.total_comision) || 0;

            grandTotal.total_50kg += c50;
            grandTotal.total_prd += cprd;
            grandTotal.total_venta += tventa;
            grandTotal.total_venta_neta += tneto;
            grandTotal.total_costo += tcosto;
            grandTotal.total_gast_venta += tgast;
            grandTotal.total_comision += tcom;

            if (!tree[tm]) tree[tm] = { metrics: initMetrics(), clases: {} };
            accumulate(tree[tm].metrics, c50, cprd, tventa, tneto, tcosto, tgast, tcom);

            if (!tree[tm].clases[cl]) tree[tm].clases[cl] = { metrics: initMetrics(), marcas: {} };
            accumulate(tree[tm].clases[cl].metrics, c50, cprd, tventa, tneto, tcosto, tgast, tcom);

            if (!tree[tm].clases[cl].marcas[ma]) tree[tm].clases[cl].marcas[ma] = { metrics: initMetrics(), prods: [] };
            accumulate(tree[tm].clases[cl].marcas[ma].metrics, c50, cprd, tventa, tneto, tcosto, tgast, tcom);

            tree[tm].clases[cl].marcas[ma].prods.push({
                nombre: prod,
                c50, cprd, tventa, tneto, tcosto, tgast, tcom
            });
        });

        // 2. Renderizar filas HTML
        let html = '';
        let nodeIdx = 0;

        Object.keys(tree).sort().forEach(tmKey => {
            const tm = tree[tmKey];
            const tmNodeId = `node_${++nodeIdx}`;
            html += renderRow(1, tmNodeId, null, tmKey, tm.metrics, grandTotal.total_50kg, tmKey, '', '', '');

            Object.keys(tm.clases).sort().forEach(clKey => {
                const cl = tm.clases[clKey];
                const clNodeId = `node_${++nodeIdx}`;
                html += renderRow(2, clNodeId, tmNodeId, clKey, cl.metrics, grandTotal.total_50kg, tmKey, clKey, '', '');

                Object.keys(cl.marcas).sort().forEach(maKey => {
                    const ma = cl.marcas[maKey];
                    const maNodeId = `node_${++nodeIdx}`;
                    html += renderRow(3, maNodeId, clNodeId, maKey, ma.metrics, grandTotal.total_50kg, tmKey, clKey, maKey, '');

                    ma.prods.sort((a, b) => a.nombre.localeCompare(b.nombre)).forEach(p => {
                        const pNodeId = `node_${++nodeIdx}`;
                        const pMetrics = {
                            total_50kg: p.c50,
                            total_prd: p.cprd,
                            total_venta: p.tventa,
                            total_venta_neta: p.tneto,
                            total_costo: p.tcosto,
                            total_gast_venta: p.tgast,
                            total_comision: p.tcom
                        };
                        html += renderRow(4, pNodeId, maNodeId, p.nombre, pMetrics, grandTotal.total_50kg, tmKey, clKey, maKey, p.nombre);
                    });
                });
            });
        });

        $('#tbody-margen-marca').html(html);

        // 3. Renderizar Total General en TFoot
        const gt = grandTotal;
        const gtP50 = gt.total_50kg > 0 ? gt.total_venta / gt.total_50kg : 0;
        const gtPUnit = gt.total_prd > 0 ? gt.total_venta / gt.total_prd : 0;
        const gtCUnit = gt.total_prd > 0 ? gt.total_costo / gt.total_prd : 0;
        const gtMargenOp = gt.total_venta_neta - gt.total_costo;
        const gtPctMargenOp = gt.total_venta_neta > 0 ? (gtMargenOp / gt.total_venta_neta) * 100 : 0;
        const gtGastVenta = gt.total_gast_venta;
        const gtMargenDGasto = gtMargenOp - gtGastVenta - gt.total_comision;
        const gtPctMargenDGasto = gt.total_venta_neta > 0 ? (gtMargenDGasto / gt.total_venta_neta) * 100 : 0;

        $('#tfoot-margen-marca').html(`
            <tr class="table-dark text-white fw-bold">
                <td colspan="4" class="text-start">TOTAL GENERAL</td>
                <td class="text-end">${fmtNum(gt.total_50kg, 2)}</td>
                <td class="text-end">100.00%</td>
                <td class="text-end">${fmtNum(gt.total_prd, 0)}</td>
                <td class="text-end">S/ ${fmtNum(gt.total_venta, 0)}</td>
                <td class="text-end">S/ ${fmtNum(gtP50, 2)}</td>
                <td class="text-end">S/ ${fmtNum(gtPUnit, 2)}</td>
                <td class="text-end">S/ ${fmtNum(gt.total_venta_neta, 0)}</td>
                <td class="text-end">S/ ${fmtNum(gt.total_costo, 0)}</td>
                <td class="text-end">S/ ${fmtNum(gtCUnit, 2)}</td>
                <td class="text-end text-warning">S/ ${fmtNum(gtMargenOp, 0)}</td>
                <td class="text-end text-warning">${fmtNum(gtPctMargenOp, 2)}%</td>
                <td class="text-end">S/ ${fmtNum(gtGastVenta, 0)}</td>
                <td class="text-end">S/ ${fmtNum(gt.total_comision, 0)}</td>
                <td class="text-end text-success">S/ ${fmtNum(gtMargenDGasto, 0)}</td>
                <td class="text-end text-success">${fmtNum(gtPctMargenDGasto, 2)}%</td>
            </tr>
        `);

        actualizarKPIs(gt.total_50kg, gt.total_prd, gt.total_venta, gt.total_venta_neta, gt.total_costo, gtMargenOp, gtMargenDGasto);
    }

    function initMetrics() {
        return { total_50kg: 0, total_prd: 0, total_venta: 0, total_venta_neta: 0, total_costo: 0, total_gast_venta: 0, total_comision: 0 };
    }

    function accumulate(m, c50, cprd, tv, tn, tc, tgast, tcom) {
        m.total_50kg += c50;
        m.total_prd += cprd;
        m.total_venta += tv;
        m.total_venta_neta += tn;
        m.total_costo += tc;
        m.total_gast_venta += tgast;
        m.total_comision += tcom;
    }

    function renderRow(level, nodeId, parentId, label, m, grandTotal50kg, tm, cl, ma, prod) {
        const pctPart = grandTotal50kg > 0 ? (m.total_50kg / grandTotal50kg) * 100 : 0;
        const p50 = m.total_50kg > 0 ? m.total_venta / m.total_50kg : 0;
        const pUnit = m.total_prd > 0 ? m.total_venta / m.total_prd : 0;
        const cUnit = m.total_prd > 0 ? m.total_costo / m.total_prd : 0;
        const margenOp = m.total_venta_neta - m.total_costo;
        const pctMargenOp = m.total_venta_neta > 0 ? (margenOp / m.total_venta_neta) * 100 : 0;
        const gastVenta = m.total_gast_venta;
        const margenDGasto = margenOp - gastVenta - m.total_comision;
        const pctMargenDGasto = m.total_venta_neta > 0 ? (margenDGasto / m.total_venta_neta) * 100 : 0;

        const hasChildren = level < 4;
        const isHidden = level > 1 ? 'd-none' : '';
        const levelClass = `tree-level-${level}`;

        let iconHtml = '';
        if (hasChildren) {
            iconHtml = `<i class="material-symbols-outlined tree-toggle-icon collapsed">chevron_right</i>`;
        } else {
            iconHtml = `<span style="display:inline-block; width:18px;"></span>`;
        }

        const margenColorClass = margenOp >= 0 ? 'text-success' : 'text-danger';
        const margenDGastoColorClass = margenDGasto >= 0 ? 'text-primary' : 'text-danger';

        let colsDimensionHtml = '';
        if (level === 1) {
            colsDimensionHtml = `
                <td class="text-start tree-cell-toggle">
                    ${iconHtml}
                    <span class="tree-label fw-bold">${tm}</span>
                </td>
                <td></td>
                <td></td>
                <td></td>
            `;
        } else if (level === 2) {
            colsDimensionHtml = `
                <td></td>
                <td class="text-start tree-cell-toggle">
                    ${iconHtml}
                    <span class="tree-label fw-semibold">${cl}</span>
                </td>
                <td></td>
                <td></td>
            `;
        } else if (level === 3) {
            colsDimensionHtml = `
                <td></td>
                <td></td>
                <td class="text-start tree-cell-toggle">
                    ${iconHtml}
                    <span class="tree-label fw-medium">${ma}</span>
                </td>
                <td></td>
            `;
        } else {
            colsDimensionHtml = `
                <td></td>
                <td></td>
                <td></td>
                <td class="text-start">
                    <span class="tree-label">${prod}</span>
                </td>
            `;
        }

        return `
            <tr class="${levelClass} ${isHidden}" 
                data-level="${level}" 
                data-node-id="${nodeId}" 
                data-parent-id="${parentId || ''}" 
                data-has-children="${hasChildren}"
                data-tipo-mercado="${tm}"
                data-clase="${cl}"
                data-marca="${ma}"
                data-producto="${prod}"
                title="Doble clic para descargar detalle">
                ${colsDimensionHtml}
                <td class="text-end">${fmtNum(m.total_50kg, 2)}</td>
                <td class="text-end">${fmtNum(pctPart, 2)}%</td>
                <td class="text-end">${fmtNum(m.total_prd, 0)}</td>
                <td class="text-end">S/ ${fmtNum(m.total_venta, 0)}</td>
                <td class="text-end">S/ ${fmtNum(p50, 2)}</td>
                <td class="text-end">S/ ${fmtNum(pUnit, 2)}</td>
                <td class="text-end">S/ ${fmtNum(m.total_venta_neta, 0)}</td>
                <td class="text-end">S/ ${fmtNum(m.total_costo, 0)}</td>
                <td class="text-end">S/ ${fmtNum(cUnit, 2)}</td>
                <td class="text-end ${margenColorClass} fw-semibold">S/ ${fmtNum(margenOp, 0)}</td>
                <td class="text-end ${margenColorClass} fw-semibold">${fmtNum(pctMargenOp, 2)}%</td>
                <td class="text-end">S/ ${fmtNum(gastVenta, 0)}</td>
                <td class="text-end">S/ ${fmtNum(m.total_comision, 0)}</td>
                <td class="text-end ${margenDGastoColorClass} fw-bold">S/ ${fmtNum(margenDGasto, 0)}</td>
                <td class="text-end ${margenDGastoColorClass} fw-bold">${fmtNum(pctMargenDGasto, 2)}%</td>
            </tr>
        `;
    }

    function actualizarKPIs(sacos, unidades, vBruta, vNeta, costo, margenOp, margenGasto) {
        $('#kpi-sacos').text(fmtNum(sacos, 2));
        $('#kpi-unidades').text(fmtNum(unidades, 0) + ' und');
        $('#kpi-venta-bruta').text('S/ ' + fmtNum(vBruta, 0));
        $('#kpi-precio-bruto-50').text('S/ ' + fmtNum(sacos > 0 ? vBruta / sacos : 0, 2) + ' /saco');
        $('#kpi-venta-neta').text('S/ ' + fmtNum(vNeta, 0));
        $('#kpi-precio-neto-50').text('S/ ' + fmtNum(sacos > 0 ? vNeta / sacos : 0, 2) + ' /saco');
        $('#kpi-costo').text('S/ ' + fmtNum(costo, 0));
        $('#kpi-costo-unit').text('S/ ' + fmtNum(unidades > 0 ? costo / unidades : 0, 2) + ' /und');
        $('#kpi-margen-op').text('S/ ' + fmtNum(margenOp, 0));
        $('#kpi-pct-margen-op').text(fmtNum(vNeta > 0 ? (margenOp / vNeta) * 100 : 0, 2) + '%');
        $('#kpi-margen-gasto').text('S/ ' + fmtNum(margenGasto, 0));
        $('#kpi-pct-margen-gasto').text(fmtNum(vNeta > 0 ? (margenGasto / vNeta) * 100 : 0, 2) + '%');
    }

    function exportarDetalle(tm, cl, ma, prod) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = (window.baseUrl || '') + '/ajax-exportar-detalle-margen-marca-mercado';

        const addField = (name, val) => {
            if (val === undefined || val === null) return;
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = Array.isArray(val) ? val.join(',') : val;
            form.appendChild(input);
        };

        addField('_token', $('#token').val());
        addField('anio', filters.anio);
        addField('empresa', filters.empresa);
        addField('mes', filters.mes);
        addField('centro', filters.centro);
        addField('canal', filters.canal);
        addField('tipo_cliente', filters.tipo_cliente);

        if (tm) addField('tipo_mercado_clic', tm);
        if (cl) addField('clase_clic', cl);
        if (ma) addField('marca_clic', ma);
        if (prod) addField('producto_clic', prod);

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }

    function fmtNum(val, dec) {
        if (val === null || val === undefined || isNaN(val)) return Number(0).toFixed(dec);
        return Number(val).toLocaleString('en-US', {
            minimumFractionDigits: dec,
            maximumFractionDigits: dec
        });
    }
});
