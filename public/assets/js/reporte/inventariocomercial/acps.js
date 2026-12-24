$(document).ready(function () {
    "use strict";

    const S = window.InventarioSlicers;

    const engine = S.create({
        keys: ['anio', 'mes', 'dia'],
        multiselect: {
            anio: false,
            mes: false,
            dia: false
        },
        defaults: {
            anio: 'first',
            mes: 'last',
            dia: 'last'
        },
        listUrl: '/ajax-listado-acps-inventario',
        onLoading: function () {
            $('#tbl-acps tbody').html('<tr><td colspan="100" class="text-center py-5"><span class="spinner-border spinner-border-sm text-primary"></span> Cargando inventario AC-PS...</td></tr>');
        },
        onData: function (rows) {
            renderMatrix(rows || []);
        },
        onError: function () {
            $('#tbl-acps tbody').html('<tr><td colspan="100" class="text-center text-danger py-4">Error al cargar datos del reporte</td></tr>');
        }
    });

    S.setupExportButton('btn-export-acps', 'tbl-acps', 'inventario_ac_ps');
    engine.init();

    function renderMatrix(rows) {
        const $hEmp = $('#acps-header-empresas');
        const $hCen = $('#acps-header-centros');
        const $tbody = $('#tbl-acps tbody');
        const $tfoot = $('#footer-acps');

        $hEmp.find('th:gt(1)').remove();
        $hCen.empty();
        $tbody.empty();
        $tfoot.empty();

        if (!rows.length) {
            $hEmp.append('<th class="text-center border-start">Empresa</th>');
            $tbody.append('<tr><td colspan="100" class="text-center py-4 text-muted">No hay datos para la fecha seleccionada</td></tr>');
            return;
        }

        // Construir jerarquía de columnas: Empresa -> Centros ordenados + Subtotal Empresa
        const empCentrosMap = {};
        rows.forEach(r => {
            const emp = (r.empresa || 'SIN EMPRESA').toString().trim();
            const cen = (r.centro || 'SIN CENTRO').toString().trim();
            if (!empCentrosMap[emp]) empCentrosMap[emp] = new Set();
            empCentrosMap[emp].add(cen);
        });

        const empresasOrdenadas = Object.keys(empCentrosMap).sort((a, b) => a.localeCompare(b));
        const colPlan = []; // { type: 'cell'|'empTotal', emp, cen }

        empresasOrdenadas.forEach(emp => {
            const centros = Array.from(empCentrosMap[emp]).sort((a, b) => a.localeCompare(b));
            $hEmp.append(`<th colspan="${centros.length + 1}" class="text-center border-start">${emp}</th>`);
            centros.forEach(cen => {
                $hCen.append(`<th class="text-center" style="min-width: 115px;">${cen}</th>`);
                colPlan.push({ type: 'cell', emp, cen });
            });
            $hCen.append(`<th class="text-center bg-light border-start fw-bold" style="min-width: 130px;">Total ${emp.split(' ')[1] || emp}</th>`);
            colPlan.push({ type: 'empTotal', emp, cen: '' });
        });

        $hEmp.append('<th rowspan="2" class="text-center bg-light border-start align-middle fw-bold" style="min-width: 135px;">Total general</th>');

        // Árbol de filas: Tipo -> Familia -> (emp|cen)
        const tree = {};
        const grandByKey = {};
        const grandByEmp = {};
        let grandTotal = 0;

        rows.forEach(r => {
            const tp  = (r.tipo || 'SIN TIPO').toString().trim();
            const fam = (r.familia || 'SIN FAMILIA').toString().trim();
            const emp = (r.empresa || 'SIN EMPRESA').toString().trim();
            const cen = (r.centro || 'SIN CENTRO').toString().trim();
            const co  = parseFloat(r.t_costo) || 0;
            const k   = `${emp}|||${cen}`;

            if (!tree[tp]) tree[tp] = { total: 0, byKey: {}, byEmp: {}, familias: {} };
            tree[tp].total += co;
            tree[tp].byKey[k] = (tree[tp].byKey[k] || 0) + co;
            tree[tp].byEmp[emp] = (tree[tp].byEmp[emp] || 0) + co;

            if (!tree[tp].familias[fam]) tree[tp].familias[fam] = { total: 0, byKey: {}, byEmp: {} };
            tree[tp].familias[fam].total += co;
            tree[tp].familias[fam].byKey[k] = (tree[tp].familias[fam].byKey[k] || 0) + co;
            tree[tp].familias[fam].byEmp[emp] = (tree[tp].familias[fam].byEmp[emp] || 0) + co;

            grandByKey[k] = (grandByKey[k] || 0) + co;
            grandByEmp[emp] = (grandByEmp[emp] || 0) + co;
            grandTotal += co;
        });

        function buildCols(byKey, byEmp, totalVal, rowAttrs) {
            let html = '';
            colPlan.forEach(col => {
                if (col.type === 'cell') {
                    const v = byKey[`${col.emp}|||${col.cen}`];
                    const has = v !== undefined && Math.abs(v) >= 0.005;
                    html += `<td class="text-end ${has ? 'dbl-click-export' : ''}" ${rowAttrs} data-empresa_clic="${S.escapeAttr(col.emp)}" data-centro_clic="${S.escapeAttr(col.cen)}" title="${has ? 'S/ ' + S.formatDec2(v) + ' — Doble clic para exportar' : ''}">${has ? S.formatInt(v) : ''}</td>`;
                } else {
                    const v = byEmp[col.emp] || 0;
                    const has = Math.abs(v) >= 0.005;
                    html += `<td class="text-end bg-subtotal-col border-start ${has ? 'dbl-click-export' : ''}" ${rowAttrs} data-empresa_clic="${S.escapeAttr(col.emp)}" title="S/ ${S.formatDec2(v)} — Doble clic para exportar">${has ? S.formatInt(v) : ''}</td>`;
                }
            });
            html += `<td class="text-end bg-subtotal-col border-start dbl-click-export" ${rowAttrs} title="S/ ${S.formatDec2(totalVal)} — Doble clic para exportar">${S.formatInt(totalVal)}</td>`;
            return html;
        }

        let tIdx = 0;
        Object.keys(tree).sort().forEach(tp => {
            tIdx++;
            const td = tree[tp];
            const cls = `acps-tp-${tIdx}`;
            const tpAttr = `data-tipo_clic="${S.escapeAttr(tp)}"`;

            // Expandido por defecto como en la pestaña AC-PS del Excel
            $tbody.append(`<tr class="inv-level-1 toggle-row" data-target=".${cls}" title="Clic para contraer o expandir">
                <td class="sticky-col-1 border-end-dark"><i class="material-symbols-outlined exp-icon">indeterminate_check_box</i> ${tp}</td>
                <td class="sticky-col-2 border-end-dark"></td>
                ${buildCols(td.byKey, td.byEmp, td.total, tpAttr)}
            </tr>`);

            Object.keys(td.familias).sort((a, b) => a.localeCompare(b)).forEach(fam => {
                const fd = td.familias[fam];
                const fAttr = `${tpAttr} data-familia_clic="${S.escapeAttr(fam)}"`;
                $tbody.append(`<tr class="inv-leaf ${cls}">
                    <td class="sticky-col-1 border-end-dark"></td>
                    <td class="sticky-col-2 border-end-dark" title="${S.escapeAttr(fam)}">${fam}</td>
                    ${buildCols(fd.byKey, fd.byEmp, fd.total, fAttr)}
                </tr>`);
            });
        });

        let foot = `<tr>
            <td class="sticky-col-1 border-end-dark">Total general</td>
            <td class="sticky-col-2 border-end-dark"></td>`;
        colPlan.forEach(col => {
            if (col.type === 'cell') {
                const v = grandByKey[`${col.emp}|||${col.cen}`] || 0;
                foot += `<td class="text-end dbl-click-export" data-empresa_clic="${S.escapeAttr(col.emp)}" data-centro_clic="${S.escapeAttr(col.cen)}" title="S/ ${S.formatDec2(v)} — Doble clic para exportar">${S.formatInt(v)}</td>`;
            } else {
                const v = grandByEmp[col.emp] || 0;
                foot += `<td class="text-end border-start dbl-click-export" data-empresa_clic="${S.escapeAttr(col.emp)}" title="S/ ${S.formatDec2(v)} — Doble clic para exportar">${S.formatInt(v)}</td>`;
            }
        });
        foot += `<td class="text-end border-start dbl-click-export" title="S/ ${S.formatDec2(grandTotal)} — Doble clic para exportar">${S.formatInt(grandTotal)}</td></tr>`;
        $tfoot.append(foot);

        S.bindHierarchyToggles('#tbl-acps');
        $('#tbl-acps .dbl-click-export').off('dblclick').on('dblclick', function (e) {
            e.stopPropagation();
            const d = $(this).data();
            const params = $.param(Object.assign({}, engine.buildPayload(), {
                tipo_clic: d.tipo_clic || '',
                familia_clic: d.familia_clic || '',
                empresa_clic: d.empresa_clic || '',
                centro_clic: d.centro_clic || ''
            }));
            window.location.href = window.baseUrl + '/ajax-exportar-detalle-acps-inventario?' + params;
        });
    }
});
