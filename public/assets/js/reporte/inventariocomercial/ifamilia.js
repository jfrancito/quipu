$(document).ready(function () {
    "use strict";

    // Familias excluidas en el cálculo resumen "Suministros y materiales" (fila 38 del Excel I Familia)
    const FAMILIAS_EXCLUIDAS_SUMINISTROS = [
        'ARROZ BLANCO',
        'EQUIPOS DE PRODUCCION',
        'EQUIPOS GENERALES',
        'MATERIAS PRIMAS'
    ];

    // 1. Estado de Filtros Interactivos
    let filters = {
        anio: [],
        mes: [],
        dia: [],
        empr_propietaria: [],
        tipo: []
    };

    // Configuración de modo multiselección por filtro
    const multiselect = {
        anio: false,             // Única por defecto (text-muted)
        mes: false,              // Única por defecto (text-muted)
        dia: false,              // Única por defecto (text-muted, corte diario de stock)
        empr_propietaria: true,  // Múltiple por defecto (text-primary)
        tipo: true               // Múltiple por defecto (text-primary, FISICO preseleccionado)
    };

    let previousYears = [];
    let previousMonths = [];
    let resetMesToLast = false;
    let resetDiaToLast = false;
    let cargandoCascada = false;
    let currentReportXhr = null;

    init();

    function init() {
        // 1. Inicializar botones activos por defecto (respetando :not(.d-none))
        // Año: el más reciente (primer botón)
        const $primerAnio = $('#filter-anio .btn-filter:not(.d-none)').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio.push($primerAnio.data('value').toString());
            previousYears = [...filters.anio];
        }

        // Mes: el último mes disponible del año actual
        const $ultimoMes = $('#filter-mes .btn-filter:not(.d-none)').last();
        if ($ultimoMes.length) {
            $ultimoMes.addClass('active');
            filters.mes.push($ultimoMes.data('value').toString());
            previousMonths = [...filters.mes];
        }

        // Día: el último día disponible del mes actual (fecha de corte más reciente)
        const $ultimoDia = $('#filter-dia .btn-filter:not(.d-none)').last();
        if ($ultimoDia.length) {
            $ultimoDia.addClass('active');
            filters.dia.push($ultimoDia.data('value').toString());
        }

        // Empresa Propietaria: todas activas por defecto
        $('#filter-empr_propietaria .btn-filter:not(.d-none)').each(function () {
            $(this).addClass('active');
            filters.empr_propietaria.push($(this).data('value').toString());
        });

        // Tipo de Almacén: FISICO por defecto (igual que el slicer del Excel I Familia)
        let fisicoEncontrado = false;
        $('#filter-tipo .btn-filter:not(.d-none)').each(function () {
            const val = $(this).data('value').toString().trim().toUpperCase();
            if (val === 'FISICO') {
                $(this).addClass('active');
                filters.tipo.push($(this).data('value').toString());
                fisicoEncontrado = true;
            }
        });
        if (!fisicoEncontrado) {
            const $primerTipo = $('#filter-tipo .btn-filter:not(.d-none)').first();
            if ($primerTipo.length) {
                $primerTipo.addClass('active');
                filters.tipo.push($primerTipo.data('value').toString());
            }
        }

        // 2. Sincronizar estado visual de iconos .toggle-multiselect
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
            const actives = $container.find('.btn-filter.active:not(.d-none)').length;

            // Regla de oro: impedir 0 seleccionados en clic directo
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

            if (filterId === 'anio' || filterId === 'mes') {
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
                    const $target = (filterId === 'mes' || filterId === 'dia') ? $activos.last() : $activos.first();
                    $target.addClass('active');
                    filters[filterId] = [$target.data('value').toString()];

                    if (filterId === 'anio' || filterId === 'mes') {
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

            if (filterId === 'anio' || filterId === 'mes') {
                actualizarFiltrosCascada();
            } else {
                loadReport();
            }
        });

        // Configurar botón de exportación general de la matriz
        setupExportButton('btn-export-ifamilia', 'tbl-ifamilia', 'reporte_inventario_familia');

        // Cargar reporte de inmediato en 1 sola llamada AJAX inicial
        loadReport();
    }

    // 6. Actualizar Filtros en Cascada (instantáneo en cliente usando IFAMILIA_FECHAS_ARBOL; fallback AJAX)
    function showLoading() {
        const loading = '<tr><td colspan="100" class="text-center py-5"><span class="spinner-border spinner-border-sm text-primary"></span> Cargando inventario comercial por familia...</td></tr>';
        $('#tbl-ifamilia tbody').html(loading);
    }

    function actualizarFiltrosCascada() {
        showLoading();

        const currentYearsStr = filters.anio.join(',');
        if (currentYearsStr !== previousYears.join(',')) {
            resetMesToLast = true;
            resetDiaToLast = true;
            previousYears = [...filters.anio];
        }

        const currentMonthsStr = filters.mes.join(',');
        if (currentMonthsStr !== previousMonths.join(',')) {
            resetDiaToLast = true;
            previousMonths = [...filters.mes];
        }

        // Resolución instantánea (0 ms) desde el árbol de fechas precargado en Blade
        const arbol = window.IFAMILIA_FECHAS_ARBOL;
        if (arbol && typeof arbol === 'object' && Object.keys(arbol).length > 0) {
            const aniosList = Object.keys(arbol).map(Number).sort((a, b) => b - a);
            const selectedAnios = filters.anio.length ? filters.anio : [aniosList[0].toString()];

            const mesesSet = new Set();
            selectedAnios.forEach(y => {
                if (arbol[y]) {
                    Object.keys(arbol[y]).forEach(m => mesesSet.add(Number(m)));
                }
            });
            const mesesList = Array.from(mesesSet).sort((a, b) => a - b);

            actualizarContenedorFiltro('anio', aniosList, false);
            actualizarContenedorFiltro('mes', mesesList, false);
            previousMonths = [...filters.mes];

            const selectedMeses = filters.mes.length ? filters.mes : (mesesList.length ? [mesesList[mesesList.length - 1].toString()] : []);
            const diasSet = new Set();
            selectedAnios.forEach(y => {
                if (!arbol[y]) return;
                selectedMeses.forEach(m => {
                    const diasArr = arbol[y][m];
                    if (Array.isArray(diasArr)) {
                        diasArr.forEach(d => diasSet.add(Number(d)));
                    }
                });
            });
            const diasList = Array.from(diasSet).sort((a, b) => a - b);

            actualizarContenedorFiltro('dia', diasList, false);
            loadReport();
            return;
        }

        // Fallback AJAX si no existe el árbol precargado
        if (cargandoCascada) return;
        cargandoCascada = true;

        $.ajax({
            url: window.baseUrl + '/ajax-filtros-dependientes-ifamilia-inventario',
            method: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                mes: filters.mes.join(',')
            },
            success: function (resp) {
                cargandoCascada = false;
                if (resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
                    actualizarContenedorFiltro('mes', resp.meses, false);
                    previousMonths = [...filters.mes];
                    actualizarContenedorFiltro('dia', resp.dias, false);
                    actualizarContenedorFiltro('empr_propietaria', resp.empresas, false);
                    actualizarContenedorFiltro('tipo', resp.tipos, false);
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

        if (filterId === 'dia' && resetDiaToLast && !multiselect['dia'] && stringValores.length > 0) {
            filters[filterId] = [stringValores[stringValores.length - 1]];
            resetDiaToLast = false;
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

        // Fallback automático si quedó sin opciones activas
        if (filters[filterId].length === 0 && stringValores.length > 0) {
            let defaultVal = stringValores[0];
            if (filterId === 'mes' || filterId === 'dia') {
                defaultVal = stringValores[stringValores.length - 1];
            } else if (filterId === 'tipo' && stringValores.includes('FISICO')) {
                defaultVal = 'FISICO';
            }
            $container.find(`.btn-filter[data-value="${defaultVal}"]`).addClass('active');
            filters[filterId] = [defaultVal];
        }
    }

    function buildFilterPayload() {
        const visEmpresas = $('#filter-empr_propietaria .btn-filter:not(.d-none)').length;
        const visTipos = $('#filter-tipo .btn-filter:not(.d-none)').length;

        const isAllEmpresas = visEmpresas > 0 && filters.empr_propietaria.length === visEmpresas;
        // En Tipo existen 3 categorías posibles (FISICO, VIRTUAL, SIN TIPO); solo omitir filtro si las 3 están activas
        const isAllTipos = visTipos >= 3 && filters.tipo.length === visTipos;

        return {
            anio: filters.anio.join(','),
            mes: filters.mes.join(','),
            dia: filters.dia.join(','),
            empr_propietaria: isAllEmpresas ? '' : filters.empr_propietaria.join(','),
            tipo: isAllTipos ? '' : filters.tipo.join(','),
            _token: $('#token').val()
        };
    }

    // 7. Carga de Datos del Reporte
    function loadReport() {
        const url = window.baseUrl + '/ajax-listado-ifamilia-inventario';
        const data = buildFilterPayload();

        showLoading();

        if (currentReportXhr && currentReportXhr.readyState !== 4) {
            currentReportXhr.abort();
        }

        currentReportXhr = $.ajax({
            url: url,
            type: 'POST',
            data: data,
            success: function (response) {
                renderReport(response);
            },
            error: function (xhr, status) {
                if (status === 'abort') return;
                $('#tbl-ifamilia tbody').html('<tr><td colspan="100" class="text-center text-danger py-4">Error al cargar datos del reporte</td></tr>');
            }
        });
    }

    // 8. Renderizado de la Matriz (Familia -> SubFamilia x Centro)
    function renderReport(data) {
        const $headerCentros = $('#header-centros');
        const $headerMetrics = $('#header-metrics');
        const $tbody = $('#tbl-ifamilia tbody');
        const $tfoot = $('#footer-totals');

        $headerCentros.find('th:gt(1)').remove();
        $headerMetrics.empty();
        $tbody.empty();
        $tfoot.empty();

        if (!data || data.length === 0) {
            $headerCentros.append('<th class="text-center border-start">Centro</th>');
            $tbody.append('<tr><td colspan="100" class="text-center py-4 text-muted">No hay datos de inventario para los filtros seleccionados</td></tr>');
            return;
        }

        // Centros presentes ordenados alfabéticamente (BELLAVISTA, CHICLAYO, LIMA, RIOJA)
        const centrosPresent = [...new Set(data.map(item => (item.centro || '').toString().trim()))]
            .filter(c => c !== '')
            .sort((a, b) => a.localeCompare(b));

        if (centrosPresent.length === 0) {
            $headerCentros.append('<th class="text-center border-start">Centro</th>');
            $tbody.append('<tr><td colspan="100" class="text-center py-4 text-muted">No hay centros para mostrar</td></tr>');
            return;
        }

        // Cabecera superior abarcando todos los Centros + Total general
        $headerCentros.append(`<th colspan="${centrosPresent.length + 1}" class="text-center border-start">T Costo (S/) por Centro</th>`);

        centrosPresent.forEach(c => {
            $headerMetrics.append(`<th class="text-center" style="min-width: 120px;">${c}</th>`);
        });
        $headerMetrics.append(`<th class="text-center bg-light border-start fw-bold" style="min-width: 135px;">Total general</th>`);

        // Árbol Familia -> SubFamilia -> Centro
        const tree = {};
        const grandTotalsByCentro = {};
        const suministrosByCentro = {};
        let grandTotal = 0;
        let suministrosTotal = 0;

        centrosPresent.forEach(c => {
            grandTotalsByCentro[c] = 0;
            suministrosByCentro[c] = 0;
        });

        data.forEach(row => {
            const fam = (row.familia || 'SIN FAMILIA').toString().trim();
            const sub = (row.subfamilia || 'SIN SUBFAMILIA').toString().trim();
            const cen = (row.centro || '').toString().trim();
            const costo = parseFloat(row.total_costo) || 0;

            if (!cen) return;

            if (!tree[fam]) {
                tree[fam] = {
                    total: 0,
                    centros: {},
                    subfamilias: {}
                };
            }
            tree[fam].total += costo;
            tree[fam].centros[cen] = (tree[fam].centros[cen] || 0) + costo;

            if (!tree[fam].subfamilias[sub]) {
                tree[fam].subfamilias[sub] = {
                    total: 0,
                    centros: {}
                };
            }
            tree[fam].subfamilias[sub].total += costo;
            tree[fam].subfamilias[sub].centros[cen] = (tree[fam].subfamilias[sub].centros[cen] || 0) + costo;

            grandTotalsByCentro[cen] = (grandTotalsByCentro[cen] || 0) + costo;
            grandTotal += costo;

            if (!FAMILIAS_EXCLUIDAS_SUMINISTROS.includes(fam.toUpperCase())) {
                suministrosByCentro[cen] = (suministrosByCentro[cen] || 0) + costo;
                suministrosTotal += costo;
            }
        });

        // 9. Construcción de filas Padre (Familia) e Hijas (SubFamilia)
        let fIdx = 0;
        const familiasOrdenadas = Object.keys(tree).sort((a, b) => a.localeCompare(b));

        familiasOrdenadas.forEach(fam => {
            fIdx++;
            const famData = tree[fam];
            const childClass = `fam-child-${fIdx}`;

            let parentRow = `<tr class="subfamilia-group toggle-row" data-target=".${childClass}" title="Haga clic para expandir o contraer SubFamilias">
                <td class="sticky-col-1 border-end-dark" title="${fam}">
                    <i class="material-symbols-outlined exp-icon">add_box</i> ${fam}
                </td>
                <td class="sticky-col-2 border-end-dark"></td>`;

            centrosPresent.forEach(c => {
                const val = famData.centros[c];
                const hasVal = val !== undefined && Math.abs(val) >= 0.005;
                const formatted = hasVal ? formatIntSoles(val) : '';
                const exactTip = hasVal ? `S/ ${formatExactSoles(val)} — Doble clic para exportar detalle` : 'Sin stock';
                const isNeg = hasVal && val < 0;

                parentRow += `<td class="text-end fw-bold ${hasVal ? 'dbl-click-export' : ''} ${isNeg ? 'val-negativo' : ''}"
                    data-familia_clic="${escapeAttr(fam)}"
                    data-centro_clic="${escapeAttr(c)}"
                    title="${exactTip}">${formatted}</td>`;
            });

            const isNegFamTot = famData.total < 0;
            parentRow += `<td class="text-end fw-bold bg-light border-start dbl-click-export ${isNegFamTot ? 'val-negativo' : ''}"
                data-familia_clic="${escapeAttr(fam)}"
                title="S/ ${formatExactSoles(famData.total)} — Doble clic para exportar detalle">${formatIntSoles(famData.total)}</td>`;
            parentRow += `</tr>`;

            $tbody.append(parentRow);

            // Filas hijas (SubFamilias) contraídas por defecto
            const subfamiliasOrdenadas = Object.keys(famData.subfamilias).sort((a, b) => a.localeCompare(b));
            subfamiliasOrdenadas.forEach(sub => {
                const subData = famData.subfamilias[sub];

                let childRow = `<tr class="child-row ${childClass}" style="display: none;">
                    <td class="sticky-col-1 border-end-dark"></td>
                    <td class="sticky-col-2 border-end-dark" title="${sub}">${sub}</td>`;

                centrosPresent.forEach(c => {
                    const val = subData.centros[c];
                    const hasVal = val !== undefined && Math.abs(val) >= 0.005;
                    const formatted = hasVal ? formatIntSoles(val) : '';
                    const exactTip = hasVal ? `S/ ${formatExactSoles(val)} — Doble clic para exportar detalle` : 'Sin stock';
                    const isNeg = hasVal && val < 0;

                    childRow += `<td class="text-end ${hasVal ? 'dbl-click-export' : ''} ${isNeg ? 'val-negativo' : ''}"
                        data-familia_clic="${escapeAttr(fam)}"
                        data-subfamilia_clic="${escapeAttr(sub)}"
                        data-centro_clic="${escapeAttr(c)}"
                        title="${exactTip}">${formatted}</td>`;
                });

                const isNegSubTot = subData.total < 0;
                childRow += `<td class="text-end bg-light border-start dbl-click-export ${isNegSubTot ? 'val-negativo' : ''}"
                    data-familia_clic="${escapeAttr(fam)}"
                    data-subfamilia_clic="${escapeAttr(sub)}"
                    title="S/ ${formatExactSoles(subData.total)} — Doble clic para exportar detalle">${formatIntSoles(subData.total)}</td>`;
                childRow += `</tr>`;

                $tbody.append(childRow);
            });
        });

        // 10. Pie de Tabla: Fila 1 = Total general | Fila 2 = Suministros y materiales (como fila 38 del Excel)
        let footerTotal = `<tr class="row-total-general fw-bold">
            <td class="sticky-col-1 border-end-dark">Total general</td>
            <td class="sticky-col-2 border-end-dark"></td>`;

        centrosPresent.forEach(c => {
            const val = grandTotalsByCentro[c] || 0;
            footerTotal += `<td class="text-end dbl-click-export ${val < 0 ? 'val-negativo' : ''}"
                data-centro_clic="${escapeAttr(c)}"
                title="S/ ${formatExactSoles(val)} — Doble clic para exportar detalle">${formatIntSoles(val)}</td>`;
        });

        footerTotal += `<td class="text-end border-start dbl-click-export ${grandTotal < 0 ? 'val-negativo' : ''}"
            title="S/ ${formatExactSoles(grandTotal)} — Doble clic para exportar detalle">${formatIntSoles(grandTotal)}</td>`;
        footerTotal += `</tr>`;

        let footerSuministros = `<tr class="row-suministros fw-bold" title="Total general excluyendo Arroz Blanco, Materias Primas, Equipos de Producción y Equipos Generales">
            <td class="sticky-col-1 border-end-dark">Suministros y materiales</td>
            <td class="sticky-col-2 border-end-dark small fw-normal">Excl. Arroz, MP y Equipos</td>`;

        centrosPresent.forEach(c => {
            const val = suministrosByCentro[c] || 0;
            footerSuministros += `<td class="text-end dbl-click-export ${val < 0 ? 'val-negativo' : ''}"
                data-centro_clic="${escapeAttr(c)}"
                data-modo_suministro="1"
                title="S/ ${formatExactSoles(val)} — Doble clic para exportar detalle de Suministros y materiales">${formatIntSoles(val)}</td>`;
        });

        footerSuministros += `<td class="text-end border-start dbl-click-export ${suministrosTotal < 0 ? 'val-negativo' : ''}"
            data-modo_suministro="1"
            title="S/ ${formatExactSoles(suministrosTotal)} — Doble clic para exportar detalle de Suministros y materiales">${formatIntSoles(suministrosTotal)}</td>`;
        footerSuministros += `</tr>`;

        $tfoot.append(footerTotal);
        $tfoot.append(footerSuministros);

        attachTableEvents();
    }

    // 11. Eventos de Expansión y Doble Clic
    function attachTableEvents() {
        $('.toggle-row').off('click').on('click', function (e) {
            // Evitar colapsar/expandir accidentalmente durante un doble clic sobre celda numérica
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

        $('.dbl-click-export').off('dblclick').on('dblclick', function (e) {
            e.stopPropagation();
            const d = $(this).data();
            const url = window.baseUrl + '/ajax-exportar-detalle-ifamilia-inventario';
            const basePayload = buildFilterPayload();

            const params = $.param(Object.assign({}, basePayload, {
                familia_clic: d.familia_clic || '',
                subfamilia_clic: d.subfamilia_clic || '',
                centro_clic: d.centro_clic || '',
                modo_suministro: d.modo_suministro || ''
            }));

            window.location.href = url + '?' + params;
        });
    }

    // 12. Formateo Numérico (formato entero #,##0 idéntico al Excel I Familia + exacto 2 decimales en tooltip)
    function formatIntSoles(val) {
        if (val === null || val === undefined || isNaN(val)) return '';
        return Math.round(val).toLocaleString('en-US');
    }

    function formatExactSoles(val) {
        if (val === null || val === undefined || isNaN(val)) return '0.00';
        return val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function escapeAttr(str) {
        return String(str ?? '').replace(/"/g, '&quot;');
    }

    // 13. Exportación de la Matriz a CSV compatible con Excel
    function setupExportButton(btnId, tableId, filename) {
        $(`#${btnId}`).off('click').on('click', function () {
            let csv = ['\uFEFF'];

            $(`#${tableId} thead tr`).each(function () {
                let r = [];
                $(this).find('th').each(function () {
                    r.push('"' + $(this).text().trim().replace(/"/g, '""') + '"');
                });
                if (r.length > 0) csv.push(r.join(';'));
            });

            $(`#${tableId} tbody tr`).each(function () {
                let r = [];
                $(this).find('td').each(function () {
                    let t = $(this).text().trim().replace(/add_box|indeterminate_check_box/g, '').trim();
                    r.push('"' + t.replace(/"/g, '""') + '"');
                });
                if (r.length > 0) csv.push(r.join(';'));
            });

            $(`#${tableId} tfoot tr`).each(function () {
                let r = [];
                $(this).find('td').each(function () {
                    r.push('"' + $(this).text().trim().replace(/"/g, '""') + '"');
                });
                if (r.length > 0) csv.push(r.join(';'));
            });

            const blob = new Blob([csv.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.setAttribute('href', URL.createObjectURL(blob));
            link.setAttribute('download', `${filename}_${new Date().toISOString().slice(0, 10)}.csv`);
            link.click();
        });
    }
});
