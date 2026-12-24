/**
 * Motor reutilizable de Slicers tipo Excel (excel-slicer-filters) con cascada instantánea (0 ms)
 * sobre el árbol de fechas window.INV_FECHAS_ARBOL, cancelación de XHR previas y utilidades CSV.
 */
window.InventarioSlicers = (function ($) {
    "use strict";

    function create(config) {
        const filterKeys = config.keys || [];
        const multiselect = Object.assign({}, config.multiselect || {});
        const defaults = Object.assign({}, config.defaults || {});
        const hasDia = filterKeys.includes('dia');
        const hasMes = filterKeys.includes('mes');

        const filters = {};
        filterKeys.forEach(k => { filters[k] = []; });

        let previousYears = [];
        let previousMonths = [];
        let resetMesToLast = false;
        let resetDiaToLast = false;
        let currentXhr = null;

        function init() {
            // 1. Estado inicial por filtro
            filterKeys.forEach(key => {
                const $visible = $(`#filter-${key} .btn-filter:not(.d-none)`);
                if (!$visible.length) return;

                const mode = defaults[key] || (multiselect[key] ? 'all' : 'first');
                if (mode === 'first') {
                    const $el = $visible.first();
                    $el.addClass('active');
                    filters[key] = [$el.data('value').toString()];
                } else if (mode === 'last') {
                    const $el = $visible.last();
                    $el.addClass('active');
                    filters[key] = [$el.data('value').toString()];
                } else if (mode === 'all') {
                    $visible.each(function () {
                        $(this).addClass('active');
                        filters[key].push($(this).data('value').toString());
                    });
                } else if (typeof mode === 'object' && mode.value) {
                    const targetUpper = mode.value.toString().trim().toUpperCase();
                    let found = false;
                    $visible.each(function () {
                        if ($(this).data('value').toString().trim().toUpperCase() === targetUpper) {
                            $(this).addClass('active');
                            filters[key].push($(this).data('value').toString());
                            found = true;
                        }
                    });
                    if (!found) {
                        const $first = $visible.first();
                        $first.addClass('active');
                        filters[key] = [$first.data('value').toString()];
                    }
                }
            });

            if (filters.anio) previousYears = [...filters.anio];
            if (filters.mes) previousMonths = [...filters.mes];

            // 2. Sincronizar iconos .toggle-multiselect
            Object.keys(multiselect).forEach(key => {
                const $btn = $(`.toggle-multiselect[data-filter="${key}"]`);
                if (multiselect[key]) {
                    $btn.removeClass('text-muted').addClass('text-primary');
                } else {
                    $btn.removeClass('text-primary').addClass('text-muted');
                }
            });

            // 3. Click en chip .btn-filter
            $(document).on('click', '.btn-filter', function () {
                const $btn = $(this);
                const parentId = $btn.closest('.filter-buttons').attr('id');
                if (!parentId) return;
                const filterId = parentId.replace('filter-', '');
                if (!filters[filterId]) return;

                const valor = $btn.data('value').toString();
                const $container = $(`#filter-${filterId}`);
                const actives = $container.find('.btn-filter.active:not(.d-none)').length;

                if ($btn.hasClass('active') && actives === 1) return;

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

                triggerAfterChange(filterId);
            });

            // 4. Toggle multiselección
            $(document).on('click', '.toggle-multiselect', function (e) {
                e.stopPropagation();
                const $toggleBtn = $(this);
                const filterId = $toggleBtn.data('filter');
                if (multiselect[filterId] === undefined) return;

                multiselect[filterId] = !multiselect[filterId];

                if (multiselect[filterId]) {
                    $toggleBtn.removeClass('text-muted').addClass('text-primary');
                } else {
                    $toggleBtn.removeClass('text-primary').addClass('text-muted');
                    const $container = $(`#filter-${filterId}`);
                    const $activos = $container.find('.btn-filter.active:not(.d-none)');
                    if ($activos.length > 1) {
                        $container.find('.btn-filter').removeClass('active');
                        const $pick = (filterId === 'mes' || filterId === 'dia') ? $activos.last() : $activos.first();
                        $pick.addClass('active');
                        filters[filterId] = [$pick.data('value').toString()];
                        triggerAfterChange(filterId);
                    }
                }
            });

            // 5. Seleccionar todos (.clear-filter)
            $(document).on('click', '.clear-filter', function (e) {
                e.stopPropagation();
                const filterId = $(this).data('filter');
                if (!filters[filterId]) return;

                const $container = $(`#filter-${filterId}`);
                $container.find('.btn-filter:not(.d-none)').addClass('active');
                filters[filterId] = [];
                $container.find('.btn-filter.active:not(.d-none)').each(function () {
                    filters[filterId].push($(this).data('value').toString());
                });

                multiselect[filterId] = true;
                $(`.toggle-multiselect[data-filter="${filterId}"]`).removeClass('text-muted').addClass('text-primary');

                triggerAfterChange(filterId);
            });

            loadReport();
        }

        function triggerAfterChange(filterId) {
            if (filterId === 'anio' || (filterId === 'mes' && hasDia)) {
                actualizarCascadaLocal();
            } else {
                loadReport();
            }
        }

        function actualizarCascadaLocal() {
            if (typeof config.onLoading === 'function') config.onLoading();

            if (filters.anio && filters.anio.join(',') !== previousYears.join(',')) {
                resetMesToLast = true;
                resetDiaToLast = true;
                previousYears = [...filters.anio];
            }
            if (filters.mes && filters.mes.join(',') !== previousMonths.join(',')) {
                resetDiaToLast = true;
                previousMonths = [...filters.mes];
            }

            const arbol = window.INV_FECHAS_ARBOL;
            if (arbol && typeof arbol === 'object' && Object.keys(arbol).length > 0) {
                const aniosList = Object.keys(arbol).map(Number).sort((a, b) => b - a);
                const selectedAnios = (filters.anio && filters.anio.length) ? filters.anio : [aniosList[0].toString()];

                if (hasMes) {
                    const mesesSet = new Set();
                    selectedAnios.forEach(y => {
                        if (arbol[y]) Object.keys(arbol[y]).forEach(m => mesesSet.add(Number(m)));
                    });
                    const mesesList = Array.from(mesesSet).sort((a, b) => a - b);
                    actualizarContenedor('mes', mesesList);
                    previousMonths = [...filters.mes];

                    if (hasDia) {
                        const selectedMeses = filters.mes.length ? filters.mes : (mesesList.length ? [mesesList[mesesList.length - 1].toString()] : []);
                        const diasSet = new Set();
                        selectedAnios.forEach(y => {
                            if (!arbol[y]) return;
                            selectedMeses.forEach(m => {
                                const arr = arbol[y][m];
                                if (Array.isArray(arr)) arr.forEach(d => diasSet.add(Number(d)));
                            });
                        });
                        const diasList = Array.from(diasSet).sort((a, b) => a - b);
                        actualizarContenedor('dia', diasList);
                    }
                }
            }

            loadReport();
        }

        function actualizarContenedor(filterId, arrayValores) {
            const $container = $(`#filter-${filterId}`);
            if (!$container.length) return;
            const stringValores = (arrayValores || []).map(v => v.toString());

            if (filterId === 'mes' && resetMesToLast && !multiselect['mes'] && stringValores.length > 0) {
                filters[filterId] = [stringValores[stringValores.length - 1]];
                resetMesToLast = false;
            }
            if (filterId === 'dia' && resetDiaToLast && !multiselect['dia'] && stringValores.length > 0) {
                filters[filterId] = [stringValores[stringValores.length - 1]];
                resetDiaToLast = false;
            }

            $container.find('.btn-filter').each(function () {
                const $btn = $(this);
                const val = $btn.data('value').toString();
                if (stringValores.includes(val)) {
                    $btn.removeClass('d-none');
                    $btn.toggleClass('active', filters[filterId].includes(val));
                } else {
                    $btn.addClass('d-none').removeClass('active');
                    filters[filterId] = filters[filterId].filter(v => v !== val);
                }
            });

            if (filters[filterId].length === 0 && stringValores.length > 0) {
                const defVal = (filterId === 'mes' || filterId === 'dia')
                    ? stringValores[stringValores.length - 1]
                    : stringValores[0];
                $container.find(`.btn-filter[data-value="${defVal}"]`).addClass('active');
                filters[filterId] = [defVal];
            }
        }

        function buildPayload() {
            const payload = { _token: $('#token').val() };
            filterKeys.forEach(key => {
                if (key === 'anio' || key === 'mes' || key === 'dia') {
                    payload[key] = filters[key].join(',');
                } else {
                    const visCount = $(`#filter-${key} .btn-filter:not(.d-none)`).length;
                    const isAll = visCount > 0 && filters[key].length === visCount;
                    payload[key] = isAll ? '' : filters[key].join(',');
                }
            });
            return payload;
        }

        function loadReport() {
            if (typeof config.onLoading === 'function') config.onLoading();

            if (currentXhr && currentXhr.readyState !== 4) {
                currentXhr.abort();
            }

            currentXhr = $.ajax({
                url: window.baseUrl + config.listUrl,
                type: 'POST',
                data: buildPayload(),
                success: function (response) {
                    if (typeof config.onData === 'function') config.onData(response);
                },
                error: function (xhr, status) {
                    if (status === 'abort') return;
                    if (typeof config.onError === 'function') config.onError(xhr);
                }
            });
        }

        return { init, buildPayload, loadReport, filters };
    }

    function setupExportButton(btnId, tableId, filename) {
        $(`#${btnId}`).off('click').on('click', function () {
            let csv = ['\uFEFF'];
            $(`#${tableId} thead tr`).each(function () {
                let r = [];
                $(this).find('th').each(function () {
                    const cs = parseInt($(this).attr('colspan')) || 1;
                    const txt = '"' + $(this).text().trim().replace(/"/g, '""') + '"';
                    r.push(txt);
                    for (let i = 1; i < cs; i++) r.push('""');
                });
                if (r.length) csv.push(r.join(';'));
            });
            $(`#${tableId} tbody tr`).each(function () {
                let r = [];
                $(this).find('td').each(function () {
                    let t = $(this).text().trim().replace(/add_box|indeterminate_check_box/g, '').trim();
                    r.push('"' + t.replace(/"/g, '""') + '"');
                });
                if (r.length) csv.push(r.join(';'));
            });
            $(`#${tableId} tfoot tr`).each(function () {
                let r = [];
                $(this).find('td').each(function () {
                    r.push('"' + $(this).text().trim().replace(/"/g, '""') + '"');
                });
                if (r.length) csv.push(r.join(';'));
            });

            const blob = new Blob([csv.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.setAttribute('href', URL.createObjectURL(blob));
            link.setAttribute('download', `${filename}_${new Date().toISOString().slice(0, 10)}.csv`);
            link.click();
        });
    }

    function formatInt(val) {
        if (val === null || val === undefined || isNaN(val)) return '';
        return Math.round(val).toLocaleString('en-US');
    }

    function formatDec2(val) {
        if (val === null || val === undefined || isNaN(val)) return '';
        return Number(val).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function escapeAttr(str) {
        return String(str ?? '').replace(/"/g, '&quot;');
    }

    function bindHierarchyToggles(scopeSelector) {
        $(`${scopeSelector} .toggle-row`).off('click').on('click', function () {
            const $row = $(this);
            const target = $row.data('target');
            const $icon = $row.find('.exp-icon').first();
            const isExpanded = $icon.text().trim() === 'indeterminate_check_box';

            if (isExpanded) {
                $icon.text('add_box');
                // Contraer también descendientes anidados si existieran
                const $children = $(target);
                $children.hide();
                $children.find('.exp-icon').text('add_box');
                const desc = $row.data('descendants');
                if (desc) {
                    $(desc).hide().find('.exp-icon').text('add_box');
                }
            } else {
                $icon.text('indeterminate_check_box');
                $(target).fadeIn('fast');
            }
        });
    }

    return {
        create,
        setupExportButton,
        formatInt,
        formatDec2,
        escapeAttr,
        bindHierarchyToggles
    };
})(jQuery);
