$(document).ready(function () {
    "use strict";

    let filters = {
        anio: [],
        mes: [],
        centro: []
    };

    const multiselect = {
        anio: false,
        mes: false,
        centro: true
    };

    let currentDetalle = [];
    let currentResumenCalidad = [];
    let allExpanded = true;
    let cargandoCascada = false;

    const centroAbbr = {
        'BELLAVISTA': 'BE',
        'CHICLAYO': 'CH',
        'RIOJA': 'RJ'
    };

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function fmtNum(val, dec = 0) {
        return Number(val || 0).toLocaleString('es-PE', {
            minimumFractionDigits: dec,
            maximumFractionDigits: dec
        });
    }

    function calcMetrics(ph, ps, imp) {
        const pUntH = ph > 0 ? (imp / ph) : 0;
        const pUntS = ps > 0 ? (imp / ps) : 0;
        const varHS = pUntH > 0 ? ((pUntS / pUntH) - 1) * 100 : 0;
        const varPeso = ph > 0 ? (ps / ph) * 100 : 0;
        return { pUntH, pUntS, varHS, varPeso };
    }

    init();

    function init() {
        const defAnio = String($('#default-anio').val() || '');
        const defMes = String($('#default-mes').val() || '');

        // Año por defecto: más reciente
        const $anioBtn = defAnio
            ? $(`#filter-anio .btn-filter[data-value="${defAnio}"]`)
            : $('#filter-anio .btn-filter').first();
        if ($anioBtn.length) {
            $anioBtn.addClass('active');
            filters.anio = [String($anioBtn.data('value'))];
        }

        // Mes por defecto: último mes con datos del año vigente (igual al Excel)
        const $mesBtn = defMes
            ? $(`#filter-mes .btn-filter[data-value="${defMes}"]`)
            : $('#filter-mes .btn-filter').last();
        if ($mesBtn.length) {
            $mesBtn.addClass('active');
            filters.mes = [String($mesBtn.data('value'))];
        }

        // Centros: todos seleccionados por defecto
        $('#filter-centro .btn-filter').each(function () {
            $(this).addClass('active');
            filters.centro.push(String($(this).data('value')));
        });

        // Clic en chip de filtro
        $(document).on('click', '.btn-filter', function () {
            const $btn = $(this);
            const parentId = $btn.closest('.filter-buttons').attr('id');
            if (!parentId) return;
            const filterId = parentId.replace('filter-', '');
            const val = String($btn.data('value'));
            const $container = $(`#filter-${filterId}`);
            const activeCount = $container.find('.btn-filter.active:not(.d-none)').length;

            if ($btn.hasClass('active') && activeCount === 1) {
                return;
            }

            if (!multiselect[filterId]) {
                $container.find('.btn-filter').removeClass('active');
                $btn.addClass('active');
                filters[filterId] = [val];
            } else {
                $btn.toggleClass('active');
                if ($btn.hasClass('active')) {
                    if (!filters[filterId].includes(val)) filters[filterId].push(val);
                } else {
                    filters[filterId] = filters[filterId].filter(v => v !== val);
                }
            }

            if (filterId === 'anio') {
                actualizarCascada();
            } else {
                loadReport();
            }
        });

        // Toggle multiselección
        $(document).on('click', '.toggle-multiselect', function (e) {
            e.stopPropagation();
            const filterId = $(this).data('filter');
            multiselect[filterId] = !multiselect[filterId];
            $(this).toggleClass('text-primary', multiselect[filterId])
                   .toggleClass('text-muted', !multiselect[filterId]);
        });

        // Seleccionar todos (.clear-filter)
        $(document).on('click', '.clear-filter', function (e) {
            e.stopPropagation();
            const filterId = $(this).data('filter');
            const $container = $(`#filter-${filterId}`);
            multiselect[filterId] = true;
            $(`.toggle-multiselect[data-filter="${filterId}"]`)
                .removeClass('text-muted').addClass('text-primary');

            filters[filterId] = [];
            $container.find('.btn-filter:not(.d-none)').each(function () {
                $(this).addClass('active');
                filters[filterId].push(String($(this).data('value')));
            });

            if (filterId === 'anio') {
                actualizarCascada();
            } else {
                loadReport();
            }
        });

        // Expandir / contraer filas jerárquicas
        $(document).on('click', '.msf-row-centro', function () {
            const cKey = $(this).data('ckey');
            const collapsed = $(this).attr('data-collapsed') === '1';
            if (collapsed) {
                $(this).attr('data-collapsed', '0').find('.msf-toggle-icon').text('−');
                $(`tr.msf-row-variedad[data-ckey="${cKey}"]`).removeClass('d-none').each(function () {
                    const vCollapsed = $(this).attr('data-collapsed') === '1';
                    const vKey = $(this).data('vkey');
                    if (!vCollapsed) {
                        $(`tr.msf-row-calidad[data-vkey="${vKey}"]`).removeClass('d-none');
                    }
                });
            } else {
                $(this).attr('data-collapsed', '1').find('.msf-toggle-icon').text('+');
                $(`tr.msf-row-variedad[data-ckey="${cKey}"]`).addClass('d-none');
                $(`tr.msf-row-calidad[data-ckey="${cKey}"]`).addClass('d-none');
            }
        });

        $(document).on('click', '.msf-row-variedad', function () {
            const vKey = $(this).data('vkey');
            const collapsed = $(this).attr('data-collapsed') === '1';
            if (collapsed) {
                $(this).attr('data-collapsed', '0').find('.msf-toggle-icon').text('−');
                $(`tr.msf-row-calidad[data-vkey="${vKey}"]`).removeClass('d-none');
            } else {
                $(this).attr('data-collapsed', '1').find('.msf-toggle-icon').text('+');
                $(`tr.msf-row-calidad[data-vkey="${vKey}"]`).addClass('d-none');
            }
        });

        $('#btn-toggle-all').on('click', function () {
            allExpanded = !allExpanded;
            const $tbl1 = $('#tbl-resumen-msf');
            if (allExpanded) {
                $tbl1.find('.msf-row-centro, .msf-row-variedad').attr('data-collapsed', '0').find('.msf-toggle-icon').text('−');
                $tbl1.find('.msf-row-variedad, .msf-row-calidad').removeClass('d-none');
                $(this).html('<i class="material-symbols-outlined align-middle fs-6 me-1">unfold_less</i> Contraer Todos');
            } else {
                $tbl1.find('.msf-row-centro, .msf-row-variedad').attr('data-collapsed', '1').find('.msf-toggle-icon').text('+');
                $tbl1.find('.msf-row-variedad, .msf-row-calidad').addClass('d-none');
                $(this).html('<i class="material-symbols-outlined align-middle fs-6 me-1">unfold_more</i> Expandir Todos');
            }
        });

        // Doble clic para descargar detalle CSV
        $(document).on('dblclick', '.msf-drill', function () {
            const centro = $(this).data('centro') || '';
            const variedad = $(this).data('variedad') || '';
            const calidad = $(this).data('calidad') || '';

            const params = new URLSearchParams({
                anio: filters.anio.join(','),
                mes: filters.mes.join(','),
                centro_filtro: filters.centro.join(','),
                centro,
                variedad,
                calidad
            });
            window.location.href = (window.baseUrl || '') + '/ajax-exportar-detalle-resumen-msf?' + params.toString();
        });

        // Exportar matrices actuales a CSV
        $('#btn-export-matriz').on('click', exportMatrizCsv);
        $('#btn-export-calidad').on('click', exportCalidadCsv);

        loadReport();
    }

    function actualizarCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        $.post((window.baseUrl || '') + '/ajax-filtros-dependientes-resumen-msf', {
            _token: $('#token').val(),
            anio: filters.anio.join(',')
        }).done(function (resp) {
            if (resp && resp.success) {
                syncFilterButtons('mes', resp.meses, false);
                syncFilterButtons('centro', resp.centros, true);
            }
        }).always(function () {
            cargandoCascada = false;
            loadReport();
        });
    }

    function syncFilterButtons(filterId, allowedValues, selectAllIfEmpty) {
        const allowed = (allowedValues || []).map(String);
        const $container = $(`#filter-${filterId}`);
        $container.find('.btn-filter').each(function () {
            const val = String($(this).data('value'));
            if (allowed.includes(val)) {
                $(this).removeClass('d-none');
            } else {
                $(this).addClass('d-none').removeClass('active');
                filters[filterId] = filters[filterId].filter(v => v !== val);
            }
        });

        if (filters[filterId].length === 0 && allowed.length > 0) {
            if (selectAllIfEmpty) {
                $container.find('.btn-filter:not(.d-none)').each(function () {
                    $(this).addClass('active');
                    filters[filterId].push(String($(this).data('value')));
                });
            } else {
                const lastVal = allowed[allowed.length - 1];
                $container.find(`.btn-filter[data-value="${lastVal}"]`).addClass('active');
                filters[filterId] = [lastVal];
            }
        }
    }

    function loadReport() {
        $('#tbody-msf-detalle').html(`
            <tr><td colspan="7" class="text-center py-4 text-muted">
                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                <span class="ms-2">Cargando Resumen MSF...</span>
            </td></tr>
        `);
        $('#tbody-msf-calidad').html('<tr><td colspan="6" class="text-center py-4 text-muted">Cargando...</td></tr>');

        $.post((window.baseUrl || '') + '/ajax-listado-resumen-msf', {
            _token: $('#token').val(),
            anio: filters.anio.join(','),
            mes: filters.mes.join(','),
            centro: filters.centro.join(',')
        }).done(function (resp) {
            currentDetalle = (resp && resp.detalle) ? resp.detalle : [];
            currentResumenCalidad = (resp && resp.resumen_calidad) ? resp.resumen_calidad : [];
            renderDetalle();
            renderResumenCalidad();
        }).fail(function () {
            $('#tbody-msf-detalle').html('<tr><td colspan="7" class="text-center py-4 text-danger">Error al cargar datos.</td></tr>');
            $('#tbody-msf-calidad').html('<tr><td colspan="6" class="text-center py-4 text-danger">Error al cargar.</td></tr>');
        });
    }

    function renderDetalle() {
        if (!currentDetalle.length) {
            $('#tbody-msf-detalle').html('<tr><td colspan="7" class="text-center py-4 text-muted">No se encontraron datos para los filtros seleccionados.</td></tr>');
            $('#tfoot-msf-detalle').empty();
            return;
        }

        // Agrupar Centro -> Variedad -> Calidad
        const tree = {};
        let gPh = 0, gPs = 0, gImp = 0;

        currentDetalle.forEach(r => {
            const c = r.centro_acopio_nombre;
            const v = r.variedad_arroz;
            const q = r.calidad;
            const ph = parseFloat(r.total_peso_humedo) || 0;
            const ps = parseFloat(r.total_peso_seco) || 0;
            const imp = parseFloat(r.total_importe) || 0;

            gPh += ph; gPs += ps; gImp += imp;

            if (!tree[c]) tree[c] = { ph: 0, ps: 0, imp: 0, variedades: {} };
            tree[c].ph += ph; tree[c].ps += ps; tree[c].imp += imp;

            if (!tree[c].variedades[v]) tree[c].variedades[v] = { ph: 0, ps: 0, imp: 0, calidades: [] };
            tree[c].variedades[v].ph += ph;
            tree[c].variedades[v].ps += ps;
            tree[c].variedades[v].imp += imp;
            tree[c].variedades[v].calidades.push({ q, ph, ps, imp });
        });

        let html = '';
        let cIdx = 0;

        Object.keys(tree).sort().forEach(centro => {
            const cObj = tree[centro];
            const cKey = 'c' + (++cIdx);
            const cm = calcMetrics(cObj.ph, cObj.ps, cObj.imp);
            const abbr = centroAbbr[centro.toUpperCase()] || centro.substring(0, 2).toUpperCase();

            html += `
                <tr class="msf-row-centro msf-drill" data-ckey="${cKey}" data-collapsed="0"
                    data-centro="${escapeHtml(centro)}" title="Clic para contraer/expandir · Doble clic para descargar detalle">
                    <td class="text-start">
                        <span class="msf-toggle-icon">−</span>
                        <span class="msf-badge-centro">${escapeHtml(abbr)}</span>
                        ${escapeHtml(centro)}
                    </td>
                    <td class="text-end">${fmtNum(cObj.ph, 0)}</td>
                    <td class="text-end">${fmtNum(cm.pUntH, 2)}</td>
                    <td class="text-end">${fmtNum(cObj.ps, 2)}</td>
                    <td class="text-end">${fmtNum(cm.pUntS, 2)}</td>
                    <td class="text-end">${fmtNum(cm.varHS, 0)} %</td>
                    <td class="text-end">${fmtNum(cm.varPeso, 1)} %</td>
                </tr>
            `;

            let vIdx = 0;
            Object.keys(cObj.variedades).sort().forEach(variedad => {
                const vObj = cObj.variedades[variedad];
                const vKey = cKey + '_v' + (++vIdx);
                const vm = calcMetrics(vObj.ph, vObj.ps, vObj.imp);

                html += `
                    <tr class="msf-row-variedad msf-drill" data-ckey="${cKey}" data-vkey="${vKey}" data-collapsed="0"
                        data-centro="${escapeHtml(centro)}" data-variedad="${escapeHtml(variedad)}"
                        title="Clic para contraer/expandir · Doble clic para descargar detalle">
                        <td class="text-start" style="padding-left:24px;">
                            <span class="msf-toggle-icon">−</span>
                            ${escapeHtml(variedad)}
                        </td>
                        <td class="text-end">${fmtNum(vObj.ph, 0)}</td>
                        <td class="text-end">${fmtNum(vm.pUntH, 2)}</td>
                        <td class="text-end">${fmtNum(vObj.ps, 2)}</td>
                        <td class="text-end">${fmtNum(vm.pUntS, 2)}</td>
                        <td class="text-end">${fmtNum(vm.varHS, 0)} %</td>
                        <td class="text-end">${fmtNum(vm.varPeso, 1)} %</td>
                    </tr>
                `;

                vObj.calidades.forEach(item => {
                    const qm = calcMetrics(item.ph, item.ps, item.imp);
                    html += `
                        <tr class="msf-row-calidad msf-drill" data-ckey="${cKey}" data-vkey="${vKey}"
                            data-centro="${escapeHtml(centro)}" data-variedad="${escapeHtml(variedad)}" data-calidad="${escapeHtml(item.q)}"
                            title="Doble clic para descargar detalle">
                            <td class="text-start" style="padding-left:50px;">${escapeHtml(item.q)}</td>
                            <td class="text-end">${fmtNum(item.ph, 0)}</td>
                            <td class="text-end">${fmtNum(qm.pUntH, 2)}</td>
                            <td class="text-end">${fmtNum(item.ps, 2)}</td>
                            <td class="text-end">${fmtNum(qm.pUntS, 2)}</td>
                            <td class="text-end">${fmtNum(qm.varHS, 0)} %</td>
                            <td class="text-end">${fmtNum(qm.varPeso, 1)} %</td>
                        </tr>
                    `;
                });
            });
        });

        $('#tbody-msf-detalle').html(html);
        allExpanded = true;
        $('#btn-toggle-all').html('<i class="material-symbols-outlined align-middle fs-6 me-1">unfold_less</i> Contraer Todos');

        const gm = calcMetrics(gPh, gPs, gImp);
        $('#tfoot-msf-detalle').html(`
            <tr class="msf-total-row">
                <td class="text-start">Total general</td>
                <td class="text-end">${fmtNum(gPh, 0)}</td>
                <td class="text-end">${fmtNum(gm.pUntH, 2)}</td>
                <td class="text-end">${fmtNum(gPs, 2)}</td>
                <td class="text-end">${fmtNum(gm.pUntS, 2)}</td>
                <td class="text-end">${fmtNum(gm.varHS, 0)} %</td>
                <td class="text-end">${fmtNum(gm.varPeso, 1)} %</td>
            </tr>
        `);
    }

    function renderResumenCalidad() {
        if (!currentResumenCalidad.length) {
            $('#tbody-msf-calidad').html('<tr><td colspan="6" class="text-center py-4 text-muted">Sin datos.</td></tr>');
            $('#tfoot-msf-calidad').empty();
            return;
        }

        let gPh = 0, gPs = 0, gImp = 0;
        let html = '';

        currentResumenCalidad.forEach(r => {
            const ph = parseFloat(r.total_peso_humedo) || 0;
            const ps = parseFloat(r.total_peso_seco) || 0;
            const imp = parseFloat(r.total_importe) || 0;
            gPh += ph; gPs += ps; gImp += imp;
            const m = calcMetrics(ph, ps, imp);

            html += `
                <tr class="msf-row-calidad msf-drill" data-calidad="${escapeHtml(r.calidad)}" title="Doble clic para descargar detalle">
                    <td class="text-start fw-semibold">${escapeHtml(r.calidad)}</td>
                    <td class="text-end">${fmtNum(ph, 0)}</td>
                    <td class="text-end">${fmtNum(m.pUntH, 2)}</td>
                    <td class="text-end">${fmtNum(ps, 2)}</td>
                    <td class="text-end">${fmtNum(m.pUntS, 2)}</td>
                    <td class="text-end">${fmtNum(m.varHS, 0)} %</td>
                </tr>
            `;
        });

        $('#tbody-msf-calidad').html(html);

        const gm = calcMetrics(gPh, gPs, gImp);
        $('#tfoot-msf-calidad').html(`
            <tr class="msf-total-row">
                <td class="text-start">Total general</td>
                <td class="text-end">${fmtNum(gPh, 0)}</td>
                <td class="text-end">${fmtNum(gm.pUntH, 2)}</td>
                <td class="text-end">${fmtNum(gPs, 2)}</td>
                <td class="text-end">${fmtNum(gm.pUntS, 2)}</td>
                <td class="text-end">${fmtNum(gm.varHS, 0)} %</td>
            </tr>
        `);
    }

    function exportMatrizCsv() {
        if (!currentDetalle.length) return;
        let csv = '\uFEFFCentro;Variedad;Calidad;T Peso H;P Unt H;T Peso Seco;P Unt S;Var H/S %;Var Peso %\n';
        let gPh = 0, gPs = 0, gImp = 0;

        currentDetalle.forEach(r => {
            const ph = parseFloat(r.total_peso_humedo) || 0;
            const ps = parseFloat(r.total_peso_seco) || 0;
            const imp = parseFloat(r.total_importe) || 0;
            gPh += ph; gPs += ps; gImp += imp;
            const m = calcMetrics(ph, ps, imp);

            csv += [
                r.centro_acopio_nombre,
                r.variedad_arroz,
                r.calidad,
                ph.toFixed(0),
                m.pUntH.toFixed(2),
                ps.toFixed(2),
                m.pUntS.toFixed(2),
                m.varHS.toFixed(0) + '%',
                m.varPeso.toFixed(1) + '%'
            ].join(';') + '\n';
        });

        const gm = calcMetrics(gPh, gPs, gImp);
        csv += ['Total general', '', '', gPh.toFixed(0), gm.pUntH.toFixed(2), gPs.toFixed(2), gm.pUntS.toFixed(2), gm.varHS.toFixed(0) + '%', gm.varPeso.toFixed(1) + '%'].join(';') + '\n';

        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `resumen_msf_${Date.now()}.csv`;
        link.click();
    }

    function exportCalidadCsv() {
        if (!currentResumenCalidad.length) return;
        let csv = '\uFEFFCalidad;T Peso H;P Unt H;T Peso Seco;P Unt S;Var H/S %\n';
        let gPh = 0, gPs = 0, gImp = 0;

        currentResumenCalidad.forEach(r => {
            const ph = parseFloat(r.total_peso_humedo) || 0;
            const ps = parseFloat(r.total_peso_seco) || 0;
            const imp = parseFloat(r.total_importe) || 0;
            gPh += ph; gPs += ps; gImp += imp;
            const m = calcMetrics(ph, ps, imp);

            csv += [
                r.calidad,
                ph.toFixed(0),
                m.pUntH.toFixed(2),
                ps.toFixed(2),
                m.pUntS.toFixed(2),
                m.varHS.toFixed(0) + '%'
            ].join(';') + '\n';
        });

        const gm = calcMetrics(gPh, gPs, gImp);
        csv += ['Total general', gPh.toFixed(0), gm.pUntH.toFixed(2), gPs.toFixed(2), gm.pUntS.toFixed(2), gm.varHS.toFixed(0) + '%'].join(';') + '\n';

        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `resumen_msf_calidad_${Date.now()}.csv`;
        link.click();
    }
});
