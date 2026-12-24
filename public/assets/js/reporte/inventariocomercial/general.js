$(document).ready(function () {
    "use strict";

    const S = window.InventarioSlicers;

    const engine = S.create({
        keys: ['anio', 'mes', 'familia', 'centro', 'empr_propietaria'],
        multiselect: {
            anio: false,
            mes: false,
            familia: true,
            centro: true,
            empr_propietaria: true
        },
        defaults: {
            anio: 'first',
            mes: 'last',
            familia: { value: 'ENVASES' },
            centro: 'all',
            empr_propietaria: 'all'
        },
        listUrl: '/ajax-listado-general-inventario',
        onLoading: function () {
            $('#tbl-inv-general tbody').html('<tr><td colspan="100" class="text-center py-5"><span class="spinner-border spinner-border-sm text-primary"></span> Cargando inventario general diario...</td></tr>');
        },
        onData: function (rows) {
            renderMatrix(rows || []);
        },
        onError: function () {
            $('#tbl-inv-general tbody').html('<tr><td colspan="100" class="text-center text-danger py-4">Error al cargar datos del reporte</td></tr>');
        }
    });

    S.setupExportButton('btn-export-inv-general', 'tbl-inv-general', 'inventario_general_diario');
    engine.init();

    function renderMatrix(rows) {
        const $hTop = $('#gen-header-top');
        const $hDays = $('#gen-header-days');
        const $tbody = $('#tbl-inv-general tbody');
        const $tfoot = $('#footer-inv-general');

        $hTop.find('th:gt(3)').remove();
        $hDays.empty();
        $tbody.empty();
        $tfoot.empty();

        if (!rows.length) {
            $hTop.append('<th class="text-center border-start">Día</th>');
            $tbody.append('<tr><td colspan="100" class="text-center py-4 text-muted">No hay datos para los filtros seleccionados</td></tr>');
            return;
        }

        const daysPresent = [...new Set(rows.map(r => parseInt(r.dia)))].filter(d => !isNaN(d)).sort((a, b) => a - b);
        $hTop.append(`<th colspan="${daysPresent.length + 1}" class="text-center border-start">T Stock por Día</th>`);
        daysPresent.forEach(d => {
            $hDays.append(`<th class="text-center" style="min-width: 78px;">${d}</th>`);
        });
        $hDays.append('<th class="text-center bg-light border-start fw-bold" style="min-width: 96px;">Total general</th>');

        // Árbol 4 niveles: Tipo -> Int/Ext -> SubFamilia -> Almacen -> Día
        const tree = {};
        const grandDays = {};
        let grandTotal = 0;

        rows.forEach(r => {
            const tp = (r.tipo || 'SIN TIPO').toString().trim();
            const ie = (r.int_ext || 'SIN CLASIFICAR').toString().trim();
            const sf = (r.subfamilia || 'SIN SUBFAMILIA').toString().trim();
            const al = (r.almacen || 'SIN ALMACEN').toString().trim();
            const d  = parseInt(r.dia);
            const st = parseFloat(r.t_stock) || 0;

            if (!tree[tp]) tree[tp] = { total: 0, days: {}, ies: {} };
            tree[tp].total += st;
            tree[tp].days[d] = (tree[tp].days[d] || 0) + st;

            if (!tree[tp].ies[ie]) tree[tp].ies[ie] = { total: 0, days: {}, sfs: {} };
            tree[tp].ies[ie].total += st;
            tree[tp].ies[ie].days[d] = (tree[tp].ies[ie].days[d] || 0) + st;

            if (!tree[tp].ies[ie].sfs[sf]) tree[tp].ies[ie].sfs[sf] = { total: 0, days: {}, alms: {} };
            tree[tp].ies[ie].sfs[sf].total += st;
            tree[tp].ies[ie].sfs[sf].days[d] = (tree[tp].ies[ie].sfs[sf].days[d] || 0) + st;

            if (!tree[tp].ies[ie].sfs[sf].alms[al]) tree[tp].ies[ie].sfs[sf].alms[al] = { total: 0, days: {} };
            tree[tp].ies[ie].sfs[sf].alms[al].total += st;
            tree[tp].ies[ie].sfs[sf].alms[al].days[d] = (tree[tp].ies[ie].sfs[sf].alms[al].days[d] || 0) + st;

            grandDays[d] = (grandDays[d] || 0) + st;
            grandTotal += st;
        });

        function buildDayCells(daysObj, totalVal, attrs) {
            let html = '';
            daysPresent.forEach(d => {
                const v = daysObj[d];
                const has = v !== undefined && Math.abs(v) >= 0.005;
                html += `<td class="text-end ${has ? 'dbl-click-export' : ''}" ${attrs} data-dia_clic="${d}" title="${has ? S.formatDec2(v) + ' — Doble clic para exportar' : ''}">${has ? S.formatInt(v) : ''}</td>`;
            });
            html += `<td class="text-end bg-subtotal-col border-start dbl-click-export" ${attrs} title="${S.formatDec2(totalVal)} — Doble clic para exportar">${S.formatInt(totalVal)}</td>`;
            return html;
        }

        let tIdx = 0;
        Object.keys(tree).sort().forEach(tp => {
            tIdx++;
            const td = tree[tp];
            const tpCls = `g-tp-${tIdx}`;
            const tpDesc = `g-tp-d-${tIdx}`;
            const tpAttr = `data-tipo_clic="${S.escapeAttr(tp)}"`;

            $tbody.append(`<tr class="inv-level-1 toggle-row" data-target=".${tpCls}" data-descendants=".${tpDesc}">
                <td class="sticky-col-1 border-end-dark"><i class="material-symbols-outlined exp-icon">indeterminate_check_box</i> ${tp}</td>
                <td class="sticky-col-2 border-end-dark"></td>
                <td class="sticky-col-3 border-end-dark"></td>
                <td class="sticky-col-4 border-end-dark"></td>
                ${buildDayCells(td.days, td.total, tpAttr)}
            </tr>`);

            let ieIdx = 0;
            Object.keys(td.ies).sort().forEach(ie => {
                ieIdx++;
                const ied = td.ies[ie];
                const ieCls = `g-ie-${tIdx}-${ieIdx}`;
                const ieDesc = `g-ie-d-${tIdx}-${ieIdx}`;
                const ieAttr = `${tpAttr} data-int_ext_clic="${S.escapeAttr(ie)}"`;

                $tbody.append(`<tr class="inv-level-2 toggle-row ${tpCls}" data-target=".${ieCls}" data-descendants=".${ieDesc}">
                    <td class="sticky-col-1 border-end-dark"></td>
                    <td class="sticky-col-2 border-end-dark"><i class="material-symbols-outlined exp-icon">indeterminate_check_box</i> ${ie}</td>
                    <td class="sticky-col-3 border-end-dark"></td>
                    <td class="sticky-col-4 border-end-dark"></td>
                    ${buildDayCells(ied.days, ied.total, ieAttr)}
                </tr>`);

                let sfIdx = 0;
                Object.keys(ied.sfs).sort().forEach(sf => {
                    sfIdx++;
                    const sfd = ied.sfs[sf];
                    const sfCls = `g-sf-${tIdx}-${ieIdx}-${sfIdx}`;
                    const sfAttr = `${ieAttr} data-subfamilia_clic="${S.escapeAttr(sf)}"`;

                    $tbody.append(`<tr class="inv-level-3 toggle-row ${ieCls} ${tpDesc}" data-target=".${sfCls}">
                        <td class="sticky-col-1 border-end-dark"></td>
                        <td class="sticky-col-2 border-end-dark"></td>
                        <td class="sticky-col-3 border-end-dark" title="${S.escapeAttr(sf)}"><i class="material-symbols-outlined exp-icon">add_box</i> ${sf}</td>
                        <td class="sticky-col-4 border-end-dark"></td>
                        ${buildDayCells(sfd.days, sfd.total, sfAttr)}
                    </tr>`);

                    Object.keys(sfd.alms).sort().forEach(al => {
                        const ald = sfd.alms[al];
                        const alAttr = `${sfAttr} data-almacen_clic="${S.escapeAttr(al)}"`;
                        $tbody.append(`<tr class="inv-leaf ${sfCls} ${ieDesc} ${tpDesc}" style="display:none;">
                            <td class="sticky-col-1 border-end-dark"></td>
                            <td class="sticky-col-2 border-end-dark"></td>
                            <td class="sticky-col-3 border-end-dark"></td>
                            <td class="sticky-col-4 border-end-dark" title="${S.escapeAttr(al)}">${al}</td>
                            ${buildDayCells(ald.days, ald.total, alAttr)}
                        </tr>`);
                    });
                });
            });
        });

        let foot = `<tr>
            <td class="sticky-col-1 border-end-dark">Total general</td>
            <td class="sticky-col-2 border-end-dark"></td>
            <td class="sticky-col-3 border-end-dark"></td>
            <td class="sticky-col-4 border-end-dark"></td>`;
        daysPresent.forEach(d => {
            const v = grandDays[d] || 0;
            foot += `<td class="text-end dbl-click-export" data-dia_clic="${d}" title="${S.formatDec2(v)} — Doble clic para exportar">${S.formatInt(v)}</td>`;
        });
        foot += `<td class="text-end border-start dbl-click-export" title="${S.formatDec2(grandTotal)} — Doble clic para exportar">${S.formatInt(grandTotal)}</td></tr>`;
        $tfoot.append(foot);

        S.bindHierarchyToggles('#tbl-inv-general');
        $('#tbl-inv-general .dbl-click-export').off('dblclick').on('dblclick', function (e) {
            e.stopPropagation();
            const d = $(this).data();
            const params = $.param(Object.assign({}, engine.buildPayload(), {
                tipo_clic: d.tipo_clic || '',
                int_ext_clic: d.int_ext_clic || '',
                subfamilia_clic: d.subfamilia_clic || '',
                almacen_clic: d.almacen_clic || '',
                dia_clic: d.dia_clic || ''
            }));
            window.location.href = window.baseUrl + '/ajax-exportar-detalle-general-inventario?' + params;
        });
    }
});
