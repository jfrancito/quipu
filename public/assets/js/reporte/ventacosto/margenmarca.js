$(document).ready(function () {
    "use strict";

    // Estado local de filtros seleccionados
    let filters = {
        anio: [],
        mes: [],
        empresa: [],
        sub_familia: [],
        centro: [],
        canal: [],
        tipo_cliente: []
    };

    // Configuración de modo multiselección por filtro (Regla 7 SKILL.md: anio y mes única por defecto)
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
    let previousYears = [];
    let resetMesToLast = false;
    let cargandoCascada = false;

    init();

    function init() {
        // 1. Inicializar botones activos por defecto
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio = [$primerAnio.data('value').toString()];
            previousYears = [...filters.anio];
        }

        const $mesActivo = $('#filter-mes .btn-filter.active');
        if ($mesActivo.length) {
            filters.mes = [$mesActivo.data('value').toString()];
        } else {
            const $lastMes = $('#filter-mes .btn-filter').last();
            if ($lastMes.length) {
                $lastMes.addClass('active');
                filters.mes = [$lastMes.data('value').toString()];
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

        $('#filter-tipo_cliente .btn-filter').each(function () {
            $(this).addClass('active');
            filters.tipo_cliente.push($(this).data('value').toString());
        });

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
            const actives = $container.find('.btn-filter.active').length;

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

        // Acciones de tabla
        $('#btn-expand-all').on('click', function () {
            $('.tree-level-2').removeClass('d-none');
            $('.tree-toggle-icon').text('expand_more');
        });

        $('#btn-collapse-all').on('click', function () {
            $('.tree-level-2').addClass('d-none');
            $('.tree-toggle-icon').text('chevron_right');
        });

        $(document).on('dblclick', '#tbody-margen-marca tr', function () {
            const marca = $(this).data('marca') || '';
            const prod = $(this).data('producto') || '';
            exportarDetalle(marca, prod);
        });

        $('#btn-export-excel').on('click', function () {
            exportarDetalle('', '');
        });

        // Cargar por primera vez con cascada
        actualizarFiltrosCascada();
    }

    // 6. Actualizar Filtros en Cascada (AJAX)
    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const currentYearsStr = filters.anio.join(',');
        const previousYearsStr = previousYears.join(',');
        if (currentYearsStr !== previousYearsStr) {
            resetMesToLast = true;
            previousYears = [...filters.anio];
        }

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubFamilias = $('#filter-sub_familia').length ? (filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length) : true;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-margenmarca',
            type: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                mes: isAllMeses ? '' : filters.mes.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                sub_familia: isAllSubFamilias ? '' : filters.sub_familia.join(','),
                centro: isAllCentros ? '' : filters.centro.join(','),
                canal: isAllCanales ? '' : filters.canal.join(','),
                tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(',')
            },
            dataType: 'json',
            success: function (resp) {
                cargandoCascada = false;
                if (resp && resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
                    actualizarContenedorFiltro('mes', resp.meses, false);
                    actualizarContenedorFiltro('empresa', resp.empresas, false);
                    if ($('#filter-sub_familia').length) actualizarContenedorFiltro('sub_familia', resp.subfamilias, false);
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

    // 7. Actualizar Visibilidad de Botones de Filtro según Cascada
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
        $('#tbody-margen-marca').html(`
            <tr>
                <td colspan="18" class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <span class="ms-2">Cargando datos de Margen por Marca...</span>
                </td>
            </tr>
        `);

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubFamilias = $('#filter-sub_familia').length ? (filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length) : true;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;

        const params = {
            _token: $('#token').val(),
            anio: filters.anio.join(','),
            mes: isAllMeses ? '' : filters.mes.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            sub_familia: isAllSubFamilias ? '' : filters.sub_familia.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(',')
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-listado-margen-marca',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (data) {
                reportData = data || [];
                renderTree();
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar datos:', error);
                $('#tbody-margen-marca').html(`
                    <tr>
                        <td colspan="19" class="text-center py-4 text-danger">
                            <i class="material-symbols-outlined fs-5 align-middle">error</i>
                            Error al cargar datos.
                        </td>
                    </tr>
                `);
            }
        });
    }

    function renderTree() {
        if (!reportData || reportData.length === 0) {
            $('#tbody-margen-marca').html(`
                <tr>
                    <td colspan="19" class="text-center py-4 text-muted">
                        No se encontraron registros con los filtros seleccionados.
                    </td>
                </tr>
            `);
            actualizarKPIs(0, 0, 0, 0, 0);
            return;
        }

        // Totales generales para calcular % Part.
        let grandVol50 = 0, grandPrd = 0, grandVenta = 0, grandVentaNeta = 0;
        let grandCosto = 0, grandGast = 0, grandCom = 0;

        // Agrupación por MARCA
        const marcas = {};

        reportData.forEach(row => {
            const marca = (row.marca || 'SIN MARCA').trim();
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

            if (!marcas[marca]) {
                marcas[marca] = {
                    vol50: 0, prd: 0, venta: 0, vneta: 0, costo: 0, gast: 0, com: 0,
                    productos: []
                };
            }

            marcas[marca].vol50 += vol50;
            marcas[marca].prd += prd;
            marcas[marca].venta += venta;
            marcas[marca].vneta += vneta;
            marcas[marca].costo += costo;
            marcas[marca].gast += gast;
            marcas[marca].com += com;

            marcas[marca].productos.push({
                nombre: row.nombre_producto,
                vol50, prd, venta, vneta, costo, gast, com
            });
        });

        // Actualizar KPIs
        const grandMargOp = grandVentaNeta - grandCosto;
        const grandMargGasto = grandMargOp - grandGast - grandCom;
        actualizarKPIs(grandVol50, grandPrd, grandVentaNeta, grandMargOp, grandMargGasto);

        let tbodyHtml = '';
        let rowIdx = 0;

        Object.keys(marcas).sort().forEach(marcaKey => {
            const m = marcas[marcaKey];
            const partPct = grandVol50 > 0 ? (m.vol50 / grandVol50) * 100 : 0;
            const pVen50 = m.vol50 > 0 ? m.venta / m.vol50 : 0;
            const pVenN50 = m.vol50 > 0 ? m.vneta / m.vol50 : 0;
            const descPct = m.venta > 0 ? ((m.venta - m.vneta) / m.venta) * 100 : 0;
            const cUnt50 = m.vol50 > 0 ? m.costo / m.vol50 : 0;
            const cUnt = m.prd > 0 ? m.costo / m.prd : 0;
            const margOp = m.vneta - m.costo;
            const margOpPct = m.vneta > 0 ? (margOp / m.vneta) * 100 : 0;
            const margGasto = margOp - m.gast - m.com;
            const margGastoPct = m.vneta > 0 ? (margGasto / m.vneta) * 100 : 0;

            const marcaId = 'm-' + (rowIdx++);

            tbodyHtml += `
                <tr class="tree-level-1" data-id="${marcaId}" data-marca="${marcaKey}" data-producto="">
                    <td class="table-sticky-col text-start tree-cell-toggle">
                        <i class="material-symbols-outlined tree-toggle-icon">chevron_right</i>
                        <span class="fw-bold">${marcaKey}</span>
                    </td>
                    <td class="text-start text-muted small"></td>
                    <td class="num">${fmt(m.vol50, 2)}</td>
                    <td class="num">${fmt(partPct, 2)}%</td>
                    <td class="num">${fmt(m.prd, 0)}</td>
                    <td class="num">S/ ${fmt(m.venta, 0)}</td>
                    <td class="num">S/ ${fmt(pVen50, 2)}</td>
                    <td class="num">S/ ${fmt(m.vneta, 0)}</td>
                    <td class="num">S/ ${fmt(pVenN50, 2)}</td>
                    <td class="num">${fmt(descPct, 2)}%</td>
                    <td class="num">S/ ${fmt(m.costo, 0)}</td>
                    <td class="num">S/ ${fmt(cUnt50, 2)}</td>
                    <td class="num">S/ ${fmt(cUnt, 2)}</td>
                    <td class="num ${margOp < 0 ? 'text-danger' : ''}">S/ ${fmt(margOp, 0)}</td>
                    <td class="num ${margOpPct < 0 ? 'text-danger' : ''}">${fmt(margOpPct, 2)}%</td>
                    <td class="num">S/ ${fmt(m.gast, 0)}</td>
                    <td class="num">S/ ${fmt(m.com, 0)}</td>
                    <td class="num fw-bold ${margGasto < 0 ? 'text-danger' : 'text-primary'}">S/ ${fmt(margGasto, 0)}</td>
                    <td class="num fw-bold ${margGastoPct < 0 ? 'text-danger' : 'text-primary'}">${fmt(margGastoPct, 2)}%</td>
                </tr>
            `;

            // Productos de la Marca
            m.productos.sort((a, b) => (b.vol50 - a.vol50)).forEach(p => {
                const pPartPct = grandVol50 > 0 ? (p.vol50 / grandVol50) * 100 : 0;
                const pPVen50 = p.vol50 > 0 ? p.venta / p.vol50 : 0;
                const pPVenN50 = p.vol50 > 0 ? p.vneta / p.vol50 : 0;
                const pDescPct = p.venta > 0 ? ((p.venta - p.vneta) / p.venta) * 100 : 0;
                const pCUnt50 = p.vol50 > 0 ? p.costo / p.vol50 : 0;
                const pCUnt = p.prd > 0 ? p.costo / p.prd : 0;
                const pMargOp = p.vneta - p.costo;
                const pMargOpPct = p.vneta > 0 ? (pMargOp / p.vneta) * 100 : 0;
                const pMargGasto = pMargOp - p.gast - p.com;
                const pMargGastoPct = p.vneta > 0 ? (pMargGasto / p.vneta) * 100 : 0;

                tbodyHtml += `
                    <tr class="tree-level-2 d-none child-of-${marcaId}" data-marca="${marcaKey}" data-producto="${p.nombre}">
                        <td class="table-sticky-col text-start text-muted ps-4" style="font-size: 0.78rem;">
                            <span class="text-secondary small me-1">↳</span>${marcaKey}
                        </td>
                        <td class="text-start fw-medium text-dark ps-2">
                            ${p.nombre}
                        </td>
                        <td class="num">${fmt(p.vol50, 2)}</td>
                        <td class="num text-muted">${fmt(pPartPct, 2)}%</td>
                        <td class="num">${fmt(p.prd, 0)}</td>
                        <td class="num">S/ ${fmt(p.venta, 0)}</td>
                        <td class="num">S/ ${fmt(pPVen50, 2)}</td>
                        <td class="num">S/ ${fmt(p.vneta, 0)}</td>
                        <td class="num">S/ ${fmt(pPVenN50, 2)}</td>
                        <td class="num">${fmt(pDescPct, 2)}%</td>
                        <td class="num">S/ ${fmt(p.costo, 0)}</td>
                        <td class="num">S/ ${fmt(pCUnt50, 2)}</td>
                        <td class="num">S/ ${fmt(pCUnt, 2)}</td>
                        <td class="num ${pMargOp < 0 ? 'text-danger' : ''}">S/ ${fmt(pMargOp, 0)}</td>
                        <td class="num ${pMargOpPct < 0 ? 'text-danger' : ''}">${fmt(pMargOpPct, 2)}%</td>
                        <td class="num">S/ ${fmt(p.gast, 0)}</td>
                        <td class="num">S/ ${fmt(p.com, 0)}</td>
                        <td class="num ${pMargGasto < 0 ? 'text-danger' : ''}">S/ ${fmt(pMargGasto, 0)}</td>
                        <td class="num ${pMargGastoPct < 0 ? 'text-danger' : ''}">${fmt(pMargGastoPct, 2)}%</td>
                    </tr>
                `;
            });
        });

        // Fila Total General
        const gPVen50 = grandVol50 > 0 ? grandVenta / grandVol50 : 0;
        const gPVenN50 = grandVol50 > 0 ? grandVentaNeta / grandVol50 : 0;
        const gDescPct = grandVenta > 0 ? ((grandVenta - grandVentaNeta) / grandVenta) * 100 : 0;
        const gCUnt50 = grandVol50 > 0 ? grandCosto / grandVol50 : 0;
        const gCUnt = grandPrd > 0 ? grandCosto / grandPrd : 0;
        const gMargOpPct = grandVentaNeta > 0 ? (grandMargOp / grandVentaNeta) * 100 : 0;
        const gMargGastoPct = grandVentaNeta > 0 ? (grandMargGasto / grandVentaNeta) * 100 : 0;

        tbodyHtml += `
            <tr class="total-row" data-marca="" data-producto="">
                <td class="table-sticky-col text-start fw-bold">TOTAL GENERAL</td>
                <td class="text-start"></td>
                <td class="num">${fmt(grandVol50, 2)}</td>
                <td class="num">100.00%</td>
                <td class="num">${fmt(grandPrd, 0)}</td>
                <td class="num">S/ ${fmt(grandVenta, 0)}</td>
                <td class="num">S/ ${fmt(gPVen50, 2)}</td>
                <td class="num">S/ ${fmt(grandVentaNeta, 0)}</td>
                <td class="num">S/ ${fmt(gPVenN50, 2)}</td>
                <td class="num">${fmt(gDescPct, 2)}%</td>
                <td class="num">S/ ${fmt(grandCosto, 0)}</td>
                <td class="num">S/ ${fmt(gCUnt50, 2)}</td>
                <td class="num">S/ ${fmt(gCUnt, 2)}</td>
                <td class="num">S/ ${fmt(grandMargOp, 0)}</td>
                <td class="num">${fmt(gMargOpPct, 2)}%</td>
                <td class="num">S/ ${fmt(grandGast, 0)}</td>
                <td class="num">S/ ${fmt(grandCom, 0)}</td>
                <td class="num text-primary">S/ ${fmt(grandMargGasto, 0)}</td>
                <td class="num text-primary">${fmt(gMargGastoPct, 2)}%</td>
            </tr>
        `;

        $('#tbody-margen-marca').html(tbodyHtml);

        // Click en fila de nivel 1 para expandir/contraer
        $('.tree-level-1').on('click', function () {
            const id = $(this).data('id');
            const $children = $(`.child-of-${id}`);
            const $icon = $(this).find('.tree-toggle-icon');

            if ($children.hasClass('d-none')) {
                $children.removeClass('d-none');
                $icon.text('expand_more');
            } else {
                $children.addClass('d-none');
                $icon.text('chevron_right');
            }
        });
    }

    function actualizarKPIs(vol50, prd, vneta, margOp, margGasto) {
        $('#kpi-volumen').text(fmt(vol50, 2) + ' sacos');
        $('#kpi-unidades').text(fmt(prd, 0) + ' unidades físicas');
        $('#kpi-venta-neta').text('S/ ' + fmt(vneta, 2));
        $('#kpi-precio-neto-50').text(vol50 > 0 ? ('S/ ' + fmt(vneta / vol50, 2) + ' por saco 50kg') : '-');
        $('#kpi-margen-op').text('S/ ' + fmt(margOp, 2));
        const opPct = vneta > 0 ? (margOp / vneta) * 100 : 0;
        $('#kpi-margen-op-pct').text(fmt(opPct, 2) + '% Margen Op.');
        $('#kpi-margen-gasto').text('S/ ' + fmt(margGasto, 2));
        const gastoPct = vneta > 0 ? (margGasto / vneta) * 100 : 0;
        $('#kpi-margen-gasto-pct').text(fmt(gastoPct, 2) + '% Margen D.Gasto');
    }

    function exportarDetalle(marca, producto) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = (window.baseUrl || '') + '/ajax-exportar-detalle-margen-marca';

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
        addField('mes', filters.mes);
        addField('empresa', filters.empresa);
        addField('sub_familia', filters.sub_familia);
        addField('centro', filters.centro);
        addField('canal', filters.canal);
        addField('tipo_cliente', filters.tipo_cliente);

        if (marca) addField('marca_clic', marca);
        if (producto) addField('producto_clic', producto);

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }

    function fmt(val, dec) {
        if (val === null || val === undefined || isNaN(val)) return '0.00';
        return Number(val).toLocaleString('en-US', {
            minimumFractionDigits: dec,
            maximumFractionDigits: dec
        });
    }
});
