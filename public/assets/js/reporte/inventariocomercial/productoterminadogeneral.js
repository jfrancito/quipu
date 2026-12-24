$(document).ready(function () {
    "use strict";

    const S = window.InventarioSlicers;

    const engine = S.create({
        keys: ['anio', 'mes', 'dia', 'familia', 'centro', 'empr_propietaria', 'int_ext', 'tipo'],
        multiselect: {
            anio: false,
            mes: false,
            dia: false,
            familia: true,
            centro: true,
            empr_propietaria: true,
            int_ext: true,
            tipo: true
        },
        defaults: {
            anio: 'first',
            mes: 'last',
            dia: 'last',
            familia: { value: 'ARROZ BLANCO' },
            centro: 'all',
            empr_propietaria: 'all',
            int_ext: 'all',
            tipo: { value: 'FISICO' }
        },
        listUrl: '/ajax-listado-ptgeneral-inventario',
        onLoading: function () {
            $('#tbl-pt-general tbody').html('<tr><td colspan="6" class="text-center py-5"><span class="spinner-border spinner-border-sm text-primary"></span> Cargando inventario de producto terminado...</td></tr>');
            $('#tbl-pt-empresatipo tbody').html('<tr><td colspan="5" class="text-center py-4"><span class="spinner-border spinner-border-sm text-primary"></span> Cargando resumen...</td></tr>');
        },
        onData: function (resp) {
            renderPrincipal(resp.principal || []);
            renderResumenTipo(resp.resumenTipo || []);
        },
        onError: function () {
            $('#tbl-pt-general tbody').html('<tr><td colspan="6" class="text-center text-danger py-4">Error al cargar datos del reporte</td></tr>');
            $('#tbl-pt-empresatipo tbody').html('<tr><td colspan="5" class="text-center text-danger py-4">Error al cargar resumen</td></tr>');
        }
    });

    S.setupExportButton('btn-export-pt-general', 'tbl-pt-general', 'inventario_pt_general');
    S.setupExportButton('btn-export-pt-empresatipo', 'tbl-pt-empresatipo', 'inventario_pt_general_resumen');
    engine.init();

    function renderPrincipal(rows) {
        const $tbody = $('#tbl-pt-general tbody');
        const $tfoot = $('#footer-pt-general');
        $tbody.empty();
        $tfoot.empty();

        if (!rows.length) {
            $('#kpi-stock-50kg, #kpi-stock, #kpi-costo-unt, #kpi-costo').text('0.00');
            $tbody.append('<tr><td colspan="6" class="text-center py-4 text-muted">No hay datos para los filtros seleccionados</td></tr>');
            return;
        }

        const tree = {};
        let g50 = 0, gStock = 0, gCosto = 0;

        rows.forEach(r => {
            const sf = (r.subfamilia || 'SIN SUBFAMILIA').toString().trim();
            const prod = (r.producto || 'SIN PRODUCTO').toString().trim();
            const s50 = parseFloat(r.t_stock_50kg) || 0;
            const st = parseFloat(r.t_stock) || 0;
            const co = parseFloat(r.t_costo) || 0;

            if (!tree[sf]) tree[sf] = { s50: 0, st: 0, co: 0, products: [] };
            tree[sf].s50 += s50;
            tree[sf].st += st;
            tree[sf].co += co;
            tree[sf].products.push({ prod, s50, st, co });

            g50 += s50;
            gStock += st;
            gCosto += co;
        });

        const gCostoUnt = gStock !== 0 ? (gCosto / gStock) : 0;
        $('#kpi-stock-50kg').text(S.formatDec2(g50));
        $('#kpi-stock').text(S.formatDec2(gStock));
        $('#kpi-costo-unt').text(S.formatDec2(gCostoUnt));
        $('#kpi-costo').text('S/ ' + S.formatDec2(gCosto));

        let idx = 0;
        Object.keys(tree).sort((a, b) => a.localeCompare(b)).forEach(sf => {
            idx++;
            const d = tree[sf];
            const cu = d.st !== 0 ? (d.co / d.st) : 0;
            const cls = `ptg-sf-${idx}`;

            $tbody.append(`<tr class="inv-level-1 toggle-row" data-target=".${cls}" title="Clic para expandir o contraer productos">
                <td class="sticky-col-1 border-end-dark" title="${S.escapeAttr(sf)}"><i class="material-symbols-outlined exp-icon">add_box</i> ${sf}</td>
                <td class="sticky-col-2 border-end-dark"></td>
                <td class="text-end dbl-click-export" data-subfamilia_clic="${S.escapeAttr(sf)}" title="Doble clic para exportar detalle">${S.formatDec2(d.s50)}</td>
                <td class="text-end dbl-click-export" data-subfamilia_clic="${S.escapeAttr(sf)}" title="Doble clic para exportar detalle">${S.formatDec2(d.st)}</td>
                <td class="text-end dbl-click-export" data-subfamilia_clic="${S.escapeAttr(sf)}" title="Doble clic para exportar detalle">${S.formatDec2(cu)}</td>
                <td class="text-end border-start dbl-click-export" data-subfamilia_clic="${S.escapeAttr(sf)}" title="Doble clic para exportar detalle">${S.formatDec2(d.co)}</td>
            </tr>`);

            d.products.forEach(p => {
                const pcu = p.st !== 0 ? (p.co / p.st) : 0;
                $tbody.append(`<tr class="inv-leaf ${cls}" style="display:none;">
                    <td class="sticky-col-1 border-end-dark"></td>
                    <td class="sticky-col-2 border-end-dark" title="${S.escapeAttr(p.prod)}">${p.prod}</td>
                    <td class="text-end dbl-click-export" data-subfamilia_clic="${S.escapeAttr(sf)}" data-producto_clic="${S.escapeAttr(p.prod)}" title="Doble clic para exportar detalle">${S.formatDec2(p.s50)}</td>
                    <td class="text-end dbl-click-export" data-subfamilia_clic="${S.escapeAttr(sf)}" data-producto_clic="${S.escapeAttr(p.prod)}" title="Doble clic para exportar detalle">${S.formatDec2(p.st)}</td>
                    <td class="text-end dbl-click-export" data-subfamilia_clic="${S.escapeAttr(sf)}" data-producto_clic="${S.escapeAttr(p.prod)}" title="Doble clic para exportar detalle">${S.formatDec2(pcu)}</td>
                    <td class="text-end border-start dbl-click-export" data-subfamilia_clic="${S.escapeAttr(sf)}" data-producto_clic="${S.escapeAttr(p.prod)}" title="Doble clic para exportar detalle">${S.formatDec2(p.co)}</td>
                </tr>`);
            });
        });

        $tfoot.append(`<tr>
            <td class="sticky-col-1 border-end-dark">Total general</td>
            <td class="sticky-col-2 border-end-dark"></td>
            <td class="text-end dbl-click-export" title="Doble clic para exportar detalle">${S.formatDec2(g50)}</td>
            <td class="text-end dbl-click-export" title="Doble clic para exportar detalle">${S.formatDec2(gStock)}</td>
            <td class="text-end dbl-click-export" title="Doble clic para exportar detalle">${S.formatDec2(gCostoUnt)}</td>
            <td class="text-end border-start dbl-click-export" title="Doble clic para exportar detalle">${S.formatDec2(gCosto)}</td>
        </tr>`);

        S.bindHierarchyToggles('#tbl-pt-general');
        $('#tbl-pt-general .dbl-click-export').off('dblclick').on('dblclick', function (e) {
            e.stopPropagation();
            const d = $(this).data();
            const params = $.param(Object.assign({}, engine.buildPayload(), {
                subfamilia_clic: d.subfamilia_clic || '',
                producto_clic: d.producto_clic || ''
            }));
            window.location.href = window.baseUrl + '/ajax-exportar-detalle-ptgeneral-inventario?' + params;
        });
    }

    function renderResumenTipo(rows) {
        const $tbody = $('#tbl-pt-empresatipo tbody');
        const $tfoot = $('#footer-pt-empresatipo');
        $tbody.empty();
        $tfoot.empty();

        if (!rows.length) {
            $tbody.append('<tr><td colspan="5" class="text-center py-4 text-muted">No hay datos de resumen</td></tr>');
            return;
        }

        const tree = {};
        let g50 = 0, gCosto = 0;

        rows.forEach(r => {
            const tp = (r.tipo || 'SIN TIPO').toString().trim();
            const sf = (r.subfamilia || 'SIN SUBFAMILIA').toString().trim();
            const cn = (r.centro || 'SIN CENTRO').toString().trim();
            const s50 = parseFloat(r.t_stock_50kg) || 0;
            const co = parseFloat(r.t_costo) || 0;

            if (!tree[tp]) tree[tp] = { s50: 0, co: 0, sfs: {} };
            tree[tp].s50 += s50;
            tree[tp].co += co;

            if (!tree[tp].sfs[sf]) tree[tp].sfs[sf] = { s50: 0, co: 0, centros: [] };
            tree[tp].sfs[sf].s50 += s50;
            tree[tp].sfs[sf].co += co;
            tree[tp].sfs[sf].centros.push({ cn, s50, co });

            g50 += s50;
            gCosto += co;
        });

        let tIdx = 0;
        Object.keys(tree).sort().forEach(tp => {
            tIdx++;
            const td = tree[tp];
            const tpCls = `et-tp-${tIdx}`;
            const tpDesc = `et-tp-desc-${tIdx}`;

            $tbody.append(`<tr class="inv-level-1 toggle-row" data-target=".${tpCls}" data-descendants=".${tpDesc}">
                <td class="sticky-col-1 border-end-dark"><i class="material-symbols-outlined exp-icon">indeterminate_check_box</i> ${tp}</td>
                <td class="sticky-col-2 border-end-dark"></td>
                <td class="sticky-col-3 border-end-dark"></td>
                <td class="text-end dbl-click-export" data-tipo_clic="${S.escapeAttr(tp)}">${S.formatDec2(td.s50)}</td>
                <td class="text-end border-start dbl-click-export" data-tipo_clic="${S.escapeAttr(tp)}">${S.formatDec2(td.co)}</td>
            </tr>`);

            let sIdx = 0;
            Object.keys(td.sfs).sort().forEach(sf => {
                sIdx++;
                const sd = td.sfs[sf];
                const sfCls = `et-sf-${tIdx}-${sIdx}`;

                $tbody.append(`<tr class="inv-level-2 toggle-row ${tpCls}" data-target=".${sfCls}">
                    <td class="sticky-col-1 border-end-dark"></td>
                    <td class="sticky-col-2 border-end-dark" title="${S.escapeAttr(sf)}"><i class="material-symbols-outlined exp-icon">indeterminate_check_box</i> ${sf}</td>
                    <td class="sticky-col-3 border-end-dark"></td>
                    <td class="text-end dbl-click-export" data-tipo_clic="${S.escapeAttr(tp)}" data-subfamilia_clic="${S.escapeAttr(sf)}">${S.formatDec2(sd.s50)}</td>
                    <td class="text-end border-start dbl-click-export" data-tipo_clic="${S.escapeAttr(tp)}" data-subfamilia_clic="${S.escapeAttr(sf)}">${S.formatDec2(sd.co)}</td>
                </tr>`);

                sd.centros.forEach(c => {
                    $tbody.append(`<tr class="inv-leaf ${sfCls} ${tpDesc}">
                        <td class="sticky-col-1 border-end-dark"></td>
                        <td class="sticky-col-2 border-end-dark"></td>
                        <td class="sticky-col-3 border-end-dark">${c.cn}</td>
                        <td class="text-end dbl-click-export" data-tipo_clic="${S.escapeAttr(tp)}" data-subfamilia_clic="${S.escapeAttr(sf)}" data-centro_clic="${S.escapeAttr(c.cn)}">${S.formatDec2(c.s50)}</td>
                        <td class="text-end border-start dbl-click-export" data-tipo_clic="${S.escapeAttr(tp)}" data-subfamilia_clic="${S.escapeAttr(sf)}" data-centro_clic="${S.escapeAttr(c.cn)}">${S.formatDec2(c.co)}</td>
                    </tr>`);
                });
            });
        });

        $tfoot.append(`<tr>
            <td class="sticky-col-1 border-end-dark">Total general</td>
            <td class="sticky-col-2 border-end-dark"></td>
            <td class="sticky-col-3 border-end-dark"></td>
            <td class="text-end dbl-click-export">${S.formatDec2(g50)}</td>
            <td class="text-end border-start dbl-click-export">${S.formatDec2(gCosto)}</td>
        </tr>`);

        S.bindHierarchyToggles('#tbl-pt-empresatipo');
        $('#tbl-pt-empresatipo .dbl-click-export').off('dblclick').on('dblclick', function (e) {
            e.stopPropagation();
            const d = $(this).data();
            const params = $.param(Object.assign({}, engine.buildPayload(), {
                origen_resumen: '1',
                tipo_clic: d.tipo_clic || '',
                subfamilia_clic: d.subfamilia_clic || '',
                centro_clic: d.centro_clic || ''
            }));
            window.location.href = window.baseUrl + '/ajax-exportar-detalle-ptgeneral-inventario?' + params;
        });
    }
});
