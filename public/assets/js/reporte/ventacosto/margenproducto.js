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

        // Expandir / Contraer Todo
        $('#btn-expand-all').on('click', function () {
            $('.tree-level-2, .tree-level-3, .tree-level-4').removeClass('d-none');
            $('.tree-toggle-icon').text('expand_more');
        });

        $('#btn-collapse-all').on('click', function () {
            $('.tree-level-2, .tree-level-3, .tree-level-4').addClass('d-none');
            $('.tree-toggle-icon').text('chevron_right');
        });

        // Doble clic en celda para exportar detalle
        $(document).on('dblclick', '#tbody-margen-producto tr', function () {
            const clase = $(this).data('clase') || '';
            const sub = $(this).data('subfamilia') || '';
            const peso = $(this).data('peso') !== undefined ? $(this).data('peso').toString() : '';
            const prod = $(this).data('producto') || '';
            exportarDetalle(clase, sub, peso, prod);
        });

        // Botón exportar general
        $('#btn-export-excel').on('click', function () {
            exportarDetalle('', '', '', '');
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
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-margenproducto',
            type: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                mes: isAllMeses ? '' : filters.mes.join(','),
                empresa: isAllEmpresas ? '' : filters.empresa.join(','),
                sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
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
        $('#tbody-margen-producto').html(`
            <tr>
                <td colspan="19" class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <span class="ms-2">Cargando datos de Margen por Producto...</span>
                </td>
            </tr>
        `);

        const isAllEmpresas = filters.empresa.length === $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllSubfamilias = filters.sub_familia.length === $('#filter-sub_familia .btn-filter:not(.d-none)').length;
        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllTipos = filters.tipo_cliente.length === $('#filter-tipo_cliente .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter:not(.d-none)').length;

        const params = {
            _token: $('#token').val(),
            anio: filters.anio.join(','),
            mes: isAllMeses ? '' : filters.mes.join(','),
            empresa: isAllEmpresas ? '' : filters.empresa.join(','),
            sub_familia: isAllSubfamilias ? '' : filters.sub_familia.join(','),
            centro: isAllCentros ? '' : filters.centro.join(','),
            canal: isAllCanales ? '' : filters.canal.join(','),
            tipo_cliente: isAllTipos ? '' : filters.tipo_cliente.join(',')
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-listado-margen-producto',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (data) {
                reportData = data || [];
                renderTree();
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar datos:', error);
                $('#tbody-margen-producto').html(`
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
            $('#tbody-margen-producto').html(`
                <tr>
                    <td colspan="19" class="text-center py-4 text-muted">
                        No se encontraron registros con los filtros seleccionados.
                    </td>
                </tr>
            `);
            return;
        }

        let grandVol50 = 0, grandPrd = 0, grandVenta = 0, grandVentaNeta = 0;
        let grandCosto = 0, grandGast = 0, grandCom = 0;

        // Agrupación multi-nivel: CLASE -> SUBFAMILIA -> PESO -> PRODUCTOS
        const clases = {};

        reportData.forEach(row => {
            const claseKey = (row.clase || 'SIN CLASE').trim();
            const subKey = (row.sub_familia || 'SIN SUBFAMILIA').trim();
            const pesoKey = (row.peso !== null && row.peso !== undefined && row.peso !== '') ? row.peso.toString().trim() : '0';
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

            if (!clases[claseKey]) {
                clases[claseKey] = {
                    vol50: 0, prd: 0, venta: 0, vneta: 0, costo: 0, gast: 0, com: 0,
                    subfamilias: {}
                };
            }
            clases[claseKey].vol50 += vol50;
            clases[claseKey].prd += prd;
            clases[claseKey].venta += venta;
            clases[claseKey].vneta += vneta;
            clases[claseKey].costo += costo;
            clases[claseKey].gast += gast;
            clases[claseKey].com += com;

            const cSub = clases[claseKey].subfamilias;
            if (!cSub[subKey]) {
                cSub[subKey] = {
                    vol50: 0, prd: 0, venta: 0, vneta: 0, costo: 0, gast: 0, com: 0,
                    pesos: {}
                };
            }
            cSub[subKey].vol50 += vol50;
            cSub[subKey].prd += prd;
            cSub[subKey].venta += venta;
            cSub[subKey].vneta += vneta;
            cSub[subKey].costo += costo;
            cSub[subKey].gast += gast;
            cSub[subKey].com += com;

            const sPesos = cSub[subKey].pesos;
            if (!sPesos[pesoKey]) {
                sPesos[pesoKey] = {
                    vol50: 0, prd: 0, venta: 0, vneta: 0, costo: 0, gast: 0, com: 0,
                    productos: []
                };
            }
            sPesos[pesoKey].vol50 += vol50;
            sPesos[pesoKey].prd += prd;
            sPesos[pesoKey].venta += venta;
            sPesos[pesoKey].vneta += vneta;
            sPesos[pesoKey].costo += costo;
            sPesos[pesoKey].gast += gast;
            sPesos[pesoKey].com += com;

            sPesos[pesoKey].productos.push({
                nombre: row.nombre_producto,
                vol50, prd, venta, vneta, costo, gast, com
            });
        });

        const grandMargOp = grandVentaNeta - grandCosto;
        const grandMargGasto = grandMargOp - grandGast - grandCom;

        let tbodyHtml = '';
        let rowIdx = 0;

        Object.keys(clases).sort().forEach(claseKey => {
            const c = clases[claseKey];
            const claseId = 'c-' + (rowIdx++);

            const cPVen50 = c.vol50 > 0 ? c.venta / c.vol50 : 0;
            const cPVenUnt = c.prd > 0 ? c.venta / c.prd : 0;
            const cDescPct = c.venta > 0 ? ((c.venta - c.vneta) / c.venta) * 100 : 0;
            const cCUnt = c.prd > 0 ? c.costo / c.prd : 0;
            const cMargOp = c.vneta - c.costo;
            const cMargOpPct = c.vneta > 0 ? (cMargOp / c.vneta) * 100 : 0;
            const cMargGasto = cMargOp - c.gast - c.com;
            const cMargGastoPct = c.vneta > 0 ? (cMargGasto / c.vneta) * 100 : 0;

            // Nivel 1: Clase (contraído por defecto con chevron_right)
            tbodyHtml += `
                <tr class="tree-level-1" data-id="${claseId}" data-clase="${claseKey}" title="Doble clic para detalle de ${claseKey}">
                    <td class="table-sticky-col text-start tree-cell-toggle">
                        <i class="material-symbols-outlined tree-toggle-icon" data-target="${claseId}">chevron_right</i>
                        <span class="fw-bold">${claseKey}</span>
                    </td>
                    <td class="text-start"></td>
                    <td class="text-start"></td>
                    <td class="text-start"></td>
                    <td class="num">${formatNumber(c.vol50, 2)}</td>
                    <td class="num">${formatNumber(c.prd, 0)}</td>
                    <td class="num">${formatCurrency(c.venta)}</td>
                    <td class="num">${formatCurrency(cPVen50)}</td>
                    <td class="num">${formatCurrency(cPVenUnt)}</td>
                    <td class="num">${formatCurrency(c.vneta)}</td>
                    <td class="num">${formatPercent(cDescPct)}</td>
                    <td class="num">${formatCurrency(c.costo)}</td>
                    <td class="num">${formatCurrency(cCUnt)}</td>
                    <td class="num">${formatCurrency(cMargOp)}</td>
                    <td class="num ${cMargOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(cMargOpPct)}</td>
                    <td class="num">${formatCurrency(c.gast)}</td>
                    <td class="num">${formatCurrency(c.com)}</td>
                    <td class="num">${formatCurrency(cMargGasto)}</td>
                    <td class="num ${cMargGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(cMargGastoPct)}</td>
                </tr>
            `;

            // Nivel 2: SubFamilias (contraído por defecto con d-none)
            Object.keys(c.subfamilias).sort().forEach(subKey => {
                const s = c.subfamilias[subKey];
                const subId = claseId + '-s-' + (rowIdx++);

                const sPVen50 = s.vol50 > 0 ? s.venta / s.vol50 : 0;
                const sPVenUnt = s.prd > 0 ? s.venta / s.prd : 0;
                const sDescPct = s.venta > 0 ? ((s.venta - s.vneta) / s.venta) * 100 : 0;
                const sCUnt = s.prd > 0 ? s.costo / s.prd : 0;
                const sMargOp = s.vneta - s.costo;
                const sMargOpPct = s.vneta > 0 ? (sMargOp / s.vneta) * 100 : 0;
                const sMargGasto = sMargOp - s.gast - s.com;
                const sMargGastoPct = s.vneta > 0 ? (sMargGasto / s.vneta) * 100 : 0;

                tbodyHtml += `
                    <tr class="tree-level-2 parent-${claseId} d-none" data-id="${subId}" data-parent="${claseId}" data-clase="${claseKey}" data-subfamilia="${subKey}" title="Doble clic para detalle de ${subKey}">
                        <td class="table-sticky-col text-start"></td>
                        <td class="text-start tree-cell-toggle">
                            <i class="material-symbols-outlined tree-toggle-icon" data-target="${subId}">chevron_right</i>
                            <span class="fw-bold">${subKey}</span>
                        </td>
                        <td class="text-start"></td>
                        <td class="text-start"></td>
                        <td class="num">${formatNumber(s.vol50, 2)}</td>
                        <td class="num">${formatNumber(s.prd, 0)}</td>
                        <td class="num">${formatCurrency(s.venta)}</td>
                        <td class="num">${formatCurrency(sPVen50)}</td>
                        <td class="num">${formatCurrency(sPVenUnt)}</td>
                        <td class="num">${formatCurrency(s.vneta)}</td>
                        <td class="num">${formatPercent(sDescPct)}</td>
                        <td class="num">${formatCurrency(s.costo)}</td>
                        <td class="num">${formatCurrency(sCUnt)}</td>
                        <td class="num">${formatCurrency(sMargOp)}</td>
                        <td class="num ${sMargOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(sMargOpPct)}</td>
                        <td class="num">${formatCurrency(s.gast)}</td>
                        <td class="num">${formatCurrency(s.com)}</td>
                        <td class="num">${formatCurrency(sMargGasto)}</td>
                        <td class="num ${sMargGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(sMargGastoPct)}</td>
                    </tr>
                `;

                // Nivel 3: Presentación / Pesos (contraído por defecto con d-none)
                const sortedPesos = Object.keys(s.pesos).sort((a, b) => parseFloat(a) - parseFloat(b));
                sortedPesos.forEach(pesoKey => {
                    const p = s.pesos[pesoKey];
                    const pesoId = subId + '-p-' + (rowIdx++);
                    const labelPeso = (parseFloat(pesoKey) > 0 ? parseFloat(pesoKey) + ' KG' : 'SIN PESO');

                    const pPVen50 = p.vol50 > 0 ? p.venta / p.vol50 : 0;
                    const pPVenUnt = p.prd > 0 ? p.venta / p.prd : 0;
                    const pDescPct = p.venta > 0 ? ((p.venta - p.vneta) / p.venta) * 100 : 0;
                    const pCUnt = p.prd > 0 ? p.costo / p.prd : 0;
                    const pMargOp = p.vneta - p.costo;
                    const pMargOpPct = p.vneta > 0 ? (pMargOp / p.vneta) * 100 : 0;
                    const pMargGasto = pMargOp - p.gast - p.com;
                    const pMargGastoPct = p.vneta > 0 ? (pMargGasto / p.vneta) * 100 : 0;

                    tbodyHtml += `
                        <tr class="tree-level-3 parent-${subId} parent-${claseId} d-none" data-id="${pesoId}" data-parent="${subId}" data-clase="${claseKey}" data-subfamilia="${subKey}" data-peso="${pesoKey}" title="Doble clic para detalle de ${labelPeso}">
                            <td class="table-sticky-col text-start"></td>
                            <td class="text-start"></td>
                            <td class="text-start tree-cell-toggle">
                                <i class="material-symbols-outlined tree-toggle-icon" data-target="${pesoId}">chevron_right</i>
                                <span class="fw-bold">${labelPeso}</span>
                            </td>
                            <td class="text-start"></td>
                            <td class="num">${formatNumber(p.vol50, 2)}</td>
                            <td class="num">${formatNumber(p.prd, 0)}</td>
                            <td class="num">${formatCurrency(p.venta)}</td>
                            <td class="num">${formatCurrency(pPVen50)}</td>
                            <td class="num">${formatCurrency(pPVenUnt)}</td>
                            <td class="num">${formatCurrency(p.vneta)}</td>
                            <td class="num">${formatPercent(pDescPct)}</td>
                            <td class="num">${formatCurrency(p.costo)}</td>
                            <td class="num">${formatCurrency(pCUnt)}</td>
                            <td class="num">${formatCurrency(pMargOp)}</td>
                            <td class="num ${pMargOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(pMargOpPct)}</td>
                            <td class="num">${formatCurrency(p.gast)}</td>
                            <td class="num">${formatCurrency(p.com)}</td>
                            <td class="num">${formatCurrency(pMargGasto)}</td>
                            <td class="num ${pMargGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(pMargGastoPct)}</td>
                        </tr>
                    `;

                    // Nivel 4: Productos (contraído por defecto con d-none)
                    p.productos.sort((a, b) => a.nombre.localeCompare(b.nombre)).forEach(prod => {
                        const prdPVen50 = prod.vol50 > 0 ? prod.venta / prod.vol50 : 0;
                        const prdPVenUnt = prod.prd > 0 ? prod.venta / prod.prd : 0;
                        const prdDescPct = prod.venta > 0 ? ((prod.venta - prod.vneta) / prod.venta) * 100 : 0;
                        const prdCUnt = prod.prd > 0 ? prod.costo / prod.prd : 0;
                        const prdMargOp = prod.vneta - prod.costo;
                        const prdMargOpPct = prod.vneta > 0 ? (prdMargOp / prod.vneta) * 100 : 0;
                        const prdMargGasto = prdMargOp - prod.gast - prod.com;
                        const prdMargGastoPct = prod.vneta > 0 ? (prdMargGasto / prod.vneta) * 100 : 0;

                        tbodyHtml += `
                            <tr class="tree-level-4 parent-${pesoId} parent-${subId} parent-${claseId} d-none" data-clase="${claseKey}" data-subfamilia="${subKey}" data-peso="${pesoKey}" data-producto="${prod.nombre}" title="Doble clic para descargar detalle de ${prod.nombre}">
                                <td class="table-sticky-col text-start"></td>
                                <td class="text-start"></td>
                                <td class="text-start"></td>
                                <td class="text-start text-muted">
                                    <i class="material-symbols-outlined fs-6 align-middle text-muted me-1">inventory_2</i>
                                    <span>${prod.nombre}</span>
                                </td>
                                <td class="num">${formatNumber(prod.vol50, 2)}</td>
                                <td class="num">${formatNumber(prod.prd, 0)}</td>
                                <td class="num">${formatCurrency(prod.venta)}</td>
                                <td class="num">${formatCurrency(prdPVen50)}</td>
                                <td class="num">${formatCurrency(prdPVenUnt)}</td>
                                <td class="num">${formatCurrency(prod.vneta)}</td>
                                <td class="num">${formatPercent(prdDescPct)}</td>
                                <td class="num">${formatCurrency(prod.costo)}</td>
                                <td class="num">${formatCurrency(prdCUnt)}</td>
                                <td class="num">${formatCurrency(prdMargOp)}</td>
                                <td class="num ${prdMargOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(prdMargOpPct)}</td>
                                <td class="num">${formatCurrency(prod.gast)}</td>
                                <td class="num">${formatCurrency(prod.com)}</td>
                                <td class="num">${formatCurrency(prdMargGasto)}</td>
                                <td class="num ${prdMargGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(prdMargGastoPct)}</td>
                            </tr>
                        `;
                    });
                });
            });
        });

        // Fila Total General
        const gPVen50 = grandVol50 > 0 ? grandVenta / grandVol50 : 0;
        const gPVenUnt = grandPrd > 0 ? grandVenta / grandPrd : 0;
        const gDescPct = grandVenta > 0 ? ((grandVenta - grandVentaNeta) / grandVenta) * 100 : 0;
        const gCUnt = grandPrd > 0 ? grandCosto / grandPrd : 0;
        const gMargOpPct = grandVentaNeta > 0 ? (grandMargOp / grandVentaNeta) * 100 : 0;
        const gMargGastoPct = grandVentaNeta > 0 ? (grandMargGasto / grandVentaNeta) * 100 : 0;

        tbodyHtml += `
            <tr class="total-row">
                <td class="table-sticky-col text-uppercase fw-bold">TOTAL GENERAL</td>
                <td></td>
                <td></td>
                <td></td>
                <td class="num">${formatNumber(grandVol50, 2)}</td>
                <td class="num">${formatNumber(grandPrd, 0)}</td>
                <td class="num">${formatCurrency(grandVenta)}</td>
                <td class="num">${formatCurrency(gPVen50)}</td>
                <td class="num">${formatCurrency(gPVenUnt)}</td>
                <td class="num">${formatCurrency(grandVentaNeta)}</td>
                <td class="num">${formatPercent(gDescPct)}</td>
                <td class="num">${formatCurrency(grandCosto)}</td>
                <td class="num">${formatCurrency(gCUnt)}</td>
                <td class="num">${formatCurrency(grandMargOp)}</td>
                <td class="num ${gMargOpPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(gMargOpPct)}</td>
                <td class="num">${formatCurrency(grandGast)}</td>
                <td class="num">${formatCurrency(grandCom)}</td>
                <td class="num">${formatCurrency(grandMargGasto)}</td>
                <td class="num ${gMargGastoPct >= 0 ? 'text-success' : 'text-danger'}">${formatPercent(gMargGastoPct)}</td>
            </tr>
        `;

        $('#tbody-margen-producto').html(tbodyHtml);

        // Click en toggle icon
        $('.tree-toggle-icon').off('click').on('click', function (e) {
            e.stopPropagation();
            const targetId = $(this).data('target');
            const $tr = $(this).closest('tr');
            const isExpanded = $(this).text() === 'expand_more';

            if (isExpanded) {
                $(this).text('chevron_right');
                const $descendants = $(`.parent-${targetId}`);
                $descendants.addClass('d-none');
                $descendants.find('.tree-toggle-icon').text('chevron_right');
            } else {
                $(this).text('expand_more');
                if ($tr.hasClass('tree-level-1')) {
                    $(`.tree-level-2.parent-${targetId}`).removeClass('d-none');
                } else if ($tr.hasClass('tree-level-2')) {
                    $(`.tree-level-3.parent-${targetId}`).removeClass('d-none');
                } else if ($tr.hasClass('tree-level-3')) {
                    $(`.tree-level-4.parent-${targetId}`).removeClass('d-none');
                }
            }
        });

        // Botones expandir y contraer todo
        $('#btn-expand-all').off('click').on('click', function () {
            $('#tbody-margen-producto tr').removeClass('d-none');
            $('#tbody-margen-producto .tree-toggle-icon').text('expand_more');
        });

        $('#btn-collapse-all').off('click').on('click', function () {
            $('#tbody-margen-producto .tree-level-2, #tbody-margen-producto .tree-level-3, #tbody-margen-producto .tree-level-4').addClass('d-none');
            $('#tbody-margen-producto .tree-toggle-icon').text('chevron_right');
        });
    }

    function actualizarKPIs(vol50, prd, ventaNeta, margOp, margGasto) {
        // Cuadros KPI eliminados por requerimiento
    }

    function exportarDetalle(clase, sub, peso, prod) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = (window.baseUrl || '') + '/descargar-margen-producto-detalle';
        form.target = '_blank';

        const params = {
            _token: $('#token').val(),
            clase_clic: clase,
            sub_familia_clic: sub,
            peso_clic: peso,
            producto_clic: prod,
            anio: filters.anio,
            mes: filters.mes,
            empresa: filters.empresa,
            sub_familia: filters.sub_familia,
            centro: filters.centro,
            canal: filters.canal,
            tipo_cliente: filters.tipo_cliente
        };

        for (const key in params) {
            if (Array.isArray(params[key])) {
                params[key].forEach(val => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `${key}[]`;
                    input.value = val;
                    form.appendChild(input);
                });
            } else {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = params[key];
                form.appendChild(input);
            }
        }

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }

    function formatNumber(val, decimals = 2) {
        if (isNaN(val) || val === null) return '0.00';
        return Number(val).toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    function formatCurrency(val) {
        if (isNaN(val) || val === null) return 'S/ 0.00';
        return 'S/ ' + Number(val).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function formatPercent(val) {
        if (isNaN(val) || val === null) return '0.00%';
        return Number(val).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + '%';
    }
});
