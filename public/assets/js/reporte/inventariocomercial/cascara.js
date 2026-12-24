$(document).ready(function () {
    "use strict";

    const S = window.InventarioSlicers;

    const engine = S.create({
        keys: ['anio', 'mes', 'dia', 'familia', 'centro', 'empr_propietaria', 'tipo'],
        multiselect: {
            anio: false,
            mes: false,
            dia: false,
            familia: true,
            centro: true,
            empr_propietaria: true,
            tipo: true
        },
        defaults: {
            anio: 'first',
            mes: 'last',
            dia: 'last',
            familia: { value: 'MATERIAS PRIMAS' },
            centro: 'all',
            empr_propietaria: 'all',
            tipo: { value: 'FISICO' }
        },
        listUrl: '/ajax-listado-cascara-inventario',
        onLoading: function () {
            $('#tbl-cascara tbody').html('<tr><td colspan="5" class="text-center py-5"><span class="spinner-border spinner-border-sm text-primary"></span> Cargando inventario de arroz cáscara...</td></tr>');
        },
        onData: function (rows) {
            renderTable(rows || []);
        },
        onError: function () {
            $('#tbl-cascara tbody').html('<tr><td colspan="5" class="text-center text-danger py-4">Error al cargar datos del reporte</td></tr>');
        }
    });

    S.setupExportButton('btn-export-cascara', 'tbl-cascara', 'inventario_arroz_cascara');
    engine.init();

    function renderTable(rows) {
        const $tbody = $('#tbl-cascara tbody');
        const $tfoot = $('#footer-cascara');
        $tbody.empty();
        $tfoot.empty();

        if (!rows.length) {
            $tbody.append('<tr><td colspan="5" class="text-center py-4 text-muted">No hay datos de arroz cáscara para los filtros seleccionados</td></tr>');
            return;
        }

        const tree = {};
        let gStock = 0, gCosto = 0;

        rows.forEach(r => {
            const emp = (r.empr_propietaria || 'SIN EMPRESA').toString().trim();
            const prod = (r.producto || 'SIN PRODUCTO').toString().trim();
            const st = parseFloat(r.t_stock) || 0;
            const co = parseFloat(r.t_costo) || 0;

            if (!tree[emp]) tree[emp] = { st: 0, co: 0, products: [] };
            tree[emp].st += st;
            tree[emp].co += co;
            tree[emp].products.push({ prod, st, co });

            gStock += st;
            gCosto += co;
        });

        let idx = 0;
        Object.keys(tree).sort((a, b) => a.localeCompare(b)).forEach(emp => {
            idx++;
            const d = tree[emp];
            const cu = d.st !== 0 ? (d.co / d.st) : 0;
            const cls = `casc-emp-${idx}`;

            // Expandido por defecto como en la pestaña Cascara del Excel
            $tbody.append(`<tr class="inv-level-1 toggle-row" data-target=".${cls}" title="Clic para contraer o expandir">
                <td class="sticky-col-1 border-end-dark" title="${S.escapeAttr(emp)}"><i class="material-symbols-outlined exp-icon">indeterminate_check_box</i> ${emp}</td>
                <td class="sticky-col-2 border-end-dark"></td>
                <td class="text-end dbl-click-export" data-empresa_clic="${S.escapeAttr(emp)}" title="Doble clic para exportar detalle">${S.formatDec2(d.st)}</td>
                <td class="text-end dbl-click-export" data-empresa_clic="${S.escapeAttr(emp)}" title="Doble clic para exportar detalle">${S.formatDec2(cu)}</td>
                <td class="text-end border-start dbl-click-export" data-empresa_clic="${S.escapeAttr(emp)}" title="Doble clic para exportar detalle">${S.formatDec2(d.co)}</td>
            </tr>`);

            d.products.forEach(p => {
                const pcu = p.st !== 0 ? (p.co / p.st) : 0;
                $tbody.append(`<tr class="inv-leaf ${cls}">
                    <td class="sticky-col-1 border-end-dark"></td>
                    <td class="sticky-col-2 border-end-dark" title="${S.escapeAttr(p.prod)}">${p.prod}</td>
                    <td class="text-end dbl-click-export" data-empresa_clic="${S.escapeAttr(emp)}" data-producto_clic="${S.escapeAttr(p.prod)}" title="Doble clic para exportar detalle">${S.formatDec2(p.st)}</td>
                    <td class="text-end dbl-click-export" data-empresa_clic="${S.escapeAttr(emp)}" data-producto_clic="${S.escapeAttr(p.prod)}" title="Doble clic para exportar detalle">${S.formatDec2(pcu)}</td>
                    <td class="text-end border-start dbl-click-export" data-empresa_clic="${S.escapeAttr(emp)}" data-producto_clic="${S.escapeAttr(p.prod)}" title="Doble clic para exportar detalle">${S.formatDec2(p.co)}</td>
                </tr>`);
            });
        });

        const gCu = gStock !== 0 ? (gCosto / gStock) : 0;
        $tfoot.append(`<tr>
            <td class="sticky-col-1 border-end-dark">Total general</td>
            <td class="sticky-col-2 border-end-dark"></td>
            <td class="text-end dbl-click-export" title="Doble clic para exportar detalle">${S.formatDec2(gStock)}</td>
            <td class="text-end dbl-click-export" title="Doble clic para exportar detalle">${S.formatDec2(gCu)}</td>
            <td class="text-end border-start dbl-click-export" title="Doble clic para exportar detalle">${S.formatDec2(gCosto)}</td>
        </tr>`);

        S.bindHierarchyToggles('#tbl-cascara');
        $('#tbl-cascara .dbl-click-export').off('dblclick').on('dblclick', function (e) {
            e.stopPropagation();
            const d = $(this).data();
            const params = $.param(Object.assign({}, engine.buildPayload(), {
                empresa_clic: d.empresa_clic || '',
                producto_clic: d.producto_clic || ''
            }));
            window.location.href = window.baseUrl + '/ajax-exportar-detalle-cascara-inventario?' + params;
        });
    }
});
