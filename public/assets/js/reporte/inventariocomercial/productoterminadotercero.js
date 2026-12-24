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
            int_ext: { value: 'EXT' },
            tipo: { value: 'FISICO' }
        },
        listUrl: '/ajax-listado-pttercero-inventario',
        onLoading: function () {
            $('#tbl-pt-tercero tbody').html('<tr><td colspan="5" class="text-center py-5"><span class="spinner-border spinner-border-sm text-primary"></span> Cargando inventario en terceros...</td></tr>');
        },
        onData: function (rows) {
            renderTable(rows || []);
        },
        onError: function () {
            $('#tbl-pt-tercero tbody').html('<tr><td colspan="5" class="text-center text-danger py-4">Error al cargar datos del reporte</td></tr>');
        }
    });

    S.setupExportButton('btn-export-pt-tercero', 'tbl-pt-tercero', 'inventario_pt_terceros');
    engine.init();

    function renderTable(rows) {
        const $tbody = $('#tbl-pt-tercero tbody');
        const $tfoot = $('#footer-pt-tercero');
        $tbody.empty();
        $tfoot.empty();

        if (!rows.length) {
            $('#kpi-ter-stock, #kpi-ter-costo-unt, #kpi-ter-costo').text('0.00');
            $tbody.append('<tr><td colspan="5" class="text-center py-4 text-muted">No hay datos de inventario en terceros para los filtros seleccionados</td></tr>');
            return;
        }

        const tree = {};
        let gStock = 0, gCosto = 0;

        rows.forEach(r => {
            const alm = (r.almacen || 'SIN ALMACEN').toString().trim();
            const prod = (r.producto || 'SIN PRODUCTO').toString().trim();
            const st = parseFloat(r.t_stock) || 0;
            const co = parseFloat(r.t_costo) || 0;

            if (!tree[alm]) tree[alm] = { st: 0, co: 0, products: [] };
            tree[alm].st += st;
            tree[alm].co += co;
            tree[alm].products.push({ prod, st, co });

            gStock += st;
            gCosto += co;
        });

        const gCu = gStock !== 0 ? (gCosto / gStock) : 0;
        $('#kpi-ter-stock').text(S.formatDec2(gStock));
        $('#kpi-ter-costo-unt').text(S.formatDec2(gCu));
        $('#kpi-ter-costo').text('S/ ' + S.formatDec2(gCosto));

        let idx = 0;
        Object.keys(tree).sort((a, b) => a.localeCompare(b)).forEach(alm => {
            idx++;
            const d = tree[alm];
            const cu = d.st !== 0 ? (d.co / d.st) : 0;
            const cls = `ptt-alm-${idx}`;

            $tbody.append(`<tr class="inv-level-1 toggle-row" data-target=".${cls}" title="Clic para expandir o contraer productos">
                <td class="sticky-col-1 border-end-dark" title="${S.escapeAttr(alm)}"><i class="material-symbols-outlined exp-icon">add_box</i> ${alm}</td>
                <td class="sticky-col-2 border-end-dark"></td>
                <td class="text-end dbl-click-export" data-almacen_clic="${S.escapeAttr(alm)}" title="Doble clic para exportar detalle">${S.formatDec2(d.st)}</td>
                <td class="text-end dbl-click-export" data-almacen_clic="${S.escapeAttr(alm)}" title="Doble clic para exportar detalle">${S.formatDec2(cu)}</td>
                <td class="text-end border-start dbl-click-export" data-almacen_clic="${S.escapeAttr(alm)}" title="Doble clic para exportar detalle">${S.formatDec2(d.co)}</td>
            </tr>`);

            d.products.forEach(p => {
                const pcu = p.st !== 0 ? (p.co / p.st) : 0;
                $tbody.append(`<tr class="inv-leaf ${cls}" style="display:none;">
                    <td class="sticky-col-1 border-end-dark"></td>
                    <td class="sticky-col-2 border-end-dark" title="${S.escapeAttr(p.prod)}">${p.prod}</td>
                    <td class="text-end dbl-click-export" data-almacen_clic="${S.escapeAttr(alm)}" data-producto_clic="${S.escapeAttr(p.prod)}" title="Doble clic para exportar detalle">${S.formatDec2(p.st)}</td>
                    <td class="text-end dbl-click-export" data-almacen_clic="${S.escapeAttr(alm)}" data-producto_clic="${S.escapeAttr(p.prod)}" title="Doble clic para exportar detalle">${S.formatDec2(pcu)}</td>
                    <td class="text-end border-start dbl-click-export" data-almacen_clic="${S.escapeAttr(alm)}" data-producto_clic="${S.escapeAttr(p.prod)}" title="Doble clic para exportar detalle">${S.formatDec2(p.co)}</td>
                </tr>`);
            });
        });

        $tfoot.append(`<tr>
            <td class="sticky-col-1 border-end-dark">Total general</td>
            <td class="sticky-col-2 border-end-dark"></td>
            <td class="text-end dbl-click-export" title="Doble clic para exportar detalle">${S.formatDec2(gStock)}</td>
            <td class="text-end dbl-click-export" title="Doble clic para exportar detalle">${S.formatDec2(gCu)}</td>
            <td class="text-end border-start dbl-click-export" title="Doble clic para exportar detalle">${S.formatDec2(gCosto)}</td>
        </tr>`);

        S.bindHierarchyToggles('#tbl-pt-tercero');
        $('#tbl-pt-tercero .dbl-click-export').off('dblclick').on('dblclick', function (e) {
            e.stopPropagation();
            const d = $(this).data();
            const params = $.param(Object.assign({}, engine.buildPayload(), {
                almacen_clic: d.almacen_clic || '',
                producto_clic: d.producto_clic || ''
            }));
            window.location.href = window.baseUrl + '/ajax-exportar-detalle-pttercero-inventario?' + params;
        });
    }
});
