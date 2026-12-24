$(document).ready(function () {
    "use strict";

    // 1. Estado de Filtros Interactivos (excel-slicer-filters)
    let filters = {
        anio: [],
        mes: [],
        canal: [],
        empresa: [],
        estado_doc: []
    };

    // Configuración de multiselección por filtro
    const multiselect = {
        anio: false,         // Selección única por defecto
        mes: false,          // Selección única por defecto (último mes disponible)
        canal: true,         // Selección múltiple por defecto
        empresa: true,       // Selección múltiple por defecto
        estado_doc: true     // Selección múltiple por defecto
    };

    let reportData = {
        cantEmision: [],
        motivoEmision: [],
        canalEmision: [],
        clienteMotivo: []
    };

    let previousYears = [];
    let resetMesToLast = false;
    let cargandoCascada = false;
    let collapsedMotivos = {}; // Control de colapso por tipo de motivo
    let collapsedClientes = {}; // Control de colapso por cliente en Tabla 4

    init();

    function init() {
        // 1. Inicializar botones de filtro por defecto
        const $primerAnio = $('#filter-anio .btn-filter.active').length 
            ? $('#filter-anio .btn-filter.active').first() 
            : $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio = [$primerAnio.data('value').toString()];
            previousYears = [...filters.anio];
        }

        // Mes: selección única por defecto (el que viene marcado activo en Blade o el último)
        const $activeMes = $('#filter-mes .btn-filter.active').first();
        if ($activeMes.length) {
            filters.mes = [$activeMes.data('value').toString()];
        } else {
            const $lastMes = $('#filter-mes .btn-filter').last();
            if ($lastMes.length) {
                $lastMes.addClass('active');
                filters.mes = [$lastMes.data('value').toString()];
            }
        }

        $('#filter-canal .btn-filter.active').each(function () {
            filters.canal.push($(this).data('value').toString());
        });

        $('#filter-empresa .btn-filter.active').each(function () {
            filters.empresa.push($(this).data('value').toString());
        });

        $('#filter-estado_doc .btn-filter.active').each(function () {
            filters.estado_doc.push($(this).data('value').toString());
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

        // 3. Evento Click en Botones de Filtro (.btn-filter)
        $(document).on('click', '.btn-filter', function () {
            const $btn = $(this);
            const parentId = $btn.closest('.filter-buttons').attr('id');
            if (!parentId) return;
            const filterId = parentId.replace('filter-', '');
            const valor = $btn.data('value').toString();

            const $container = $(`#filter-${filterId}`);
            const actives = $container.find('.btn-filter.active:not(.d-none)').length;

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

            if (filterId === 'anio') {
                const currentYearsStr = filters.anio.join(',');
                const previousYearsStr = previousYears.join(',');
                if (currentYearsStr !== previousYearsStr) {
                    resetMesToLast = true;
                    previousYears = [...filters.anio];
                }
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
                    const $primerElemento = $activos.first();
                    $primerElemento.addClass('active');
                    filters[filterId] = [$primerElemento.data('value').toString()];

                    if (filterId === 'anio') {
                        actualizarFiltrosCascada();
                    } else {
                        loadReport();
                    }
                }
            }
        });

        // 5. Botón Seleccionar Todos / Limpiar Filtro (.clear-filter)
        $(document).on('click', '.clear-filter', function () {
            const filterId = $(this).data('filter');
            const $container = $(`#filter-${filterId}`);

            multiselect[filterId] = true;
            $(`.toggle-multiselect[data-filter="${filterId}"]`).removeClass('text-muted').addClass('text-primary');

            $container.find('.btn-filter:not(.d-none)').addClass('active');
            filters[filterId] = [];
            $container.find('.btn-filter.active:not(.d-none)').each(function () {
                filters[filterId].push($(this).data('value').toString());
            });

            if (filterId === 'anio') {
                actualizarFiltrosCascada();
            } else {
                loadReport();
            }
        });

        // 6. Expandir / Colapsar Grupos de Tipo de Motivo (Tabla 2)
        $(document).on('click', '.tr-tipo-motivo-header', function () {
            const motivoKey = $(this).data('motivo');
            const isCurrentCollapsed = collapsedMotivos[motivoKey] !== undefined ? collapsedMotivos[motivoKey] : true;
            collapsedMotivos[motivoKey] = !isCurrentCollapsed;

            const $table = $('#table-motivo-emision');
            const $children = $table.find(`tr.tr-child-${motivoKey}`);
            const $subtotal = $table.find(`tr.tr-subtotal-${motivoKey}`);
            const $icon = $(this).find('.tree-toggle-icon');

            if (collapsedMotivos[motivoKey]) {
                $children.addClass('d-none');
                $subtotal.addClass('d-none');
                $icon.text('chevron_right');
            } else {
                $children.removeClass('d-none');
                $subtotal.removeClass('d-none');
                $icon.text('expand_more');
            }
        });

        // Botones globales de Expandir Todo / Contraer Todo (afectan Tabla 2 y Tabla 4)
        $('#btn-expand-all').on('click', function () {
            $('#table-motivo-emision tbody tr').removeClass('d-none');
            $('#table-motivo-emision .tree-toggle-icon').text('expand_more');
            $('.tr-tipo-motivo-header').each(function () {
                const motivoKey = $(this).data('motivo');
                collapsedMotivos[motivoKey] = false;
            });

            $('#table-cliente-motivo tbody tr.tree-level-2').removeClass('d-none');
            $('#table-cliente-motivo .tr-cliente-header .tree-toggle-icon').text('expand_more');
            $('.tr-cliente-header').each(function () {
                const clienteKey = $(this).data('clientekey');
                collapsedClientes[clienteKey] = false;
            });
        });

        $('#btn-collapse-all').on('click', function () {
            $('#table-motivo-emision tbody tr.tree-level-2, #table-motivo-emision tbody tr.subtotal-row').addClass('d-none');
            $('#table-motivo-emision .tree-toggle-icon').text('chevron_right');
            $('.tr-tipo-motivo-header').each(function () {
                const motivoKey = $(this).data('motivo');
                collapsedMotivos[motivoKey] = true;
            });

            $('#table-cliente-motivo tbody tr.tree-level-2').addClass('d-none');
            $('#table-cliente-motivo .tr-cliente-header .tree-toggle-icon').text('chevron_right');
            $('.tr-cliente-header').each(function () {
                const clienteKey = $(this).data('clientekey');
                collapsedClientes[clienteKey] = true;
            });
        });

        $('#btn-export-nc').on('click', function () {
            exportarDetalle('', '', '', '', '', '');
        });

        // Botones específicos de Expandir / Colapsar Tabla 2
        $('.btn-tree-expand').on('click', function () {
            $('#table-motivo-emision tbody tr').removeClass('d-none');
            $('#table-motivo-emision .tree-toggle-icon').text('expand_more');
            $('.tr-tipo-motivo-header').each(function () {
                const motivoKey = $(this).data('motivo');
                collapsedMotivos[motivoKey] = false;
            });
        });

        $('.btn-tree-collapse').on('click', function () {
            $('#table-motivo-emision tbody tr.tree-level-2, #table-motivo-emision tbody tr.subtotal-row').addClass('d-none');
            $('#table-motivo-emision .tree-toggle-icon').text('chevron_right');
            $('.tr-tipo-motivo-header').each(function () {
                const motivoKey = $(this).data('motivo');
                collapsedMotivos[motivoKey] = true;
            });
        });

        // 7. Expandir / Colapsar Clientes (Tabla 4)
        $(document).on('click', '.tr-cliente-header', function () {
            const clienteKey = $(this).data('clientekey');
            const isCurrentCollapsed = collapsedClientes[clienteKey] !== undefined ? collapsedClientes[clienteKey] : true;
            collapsedClientes[clienteKey] = !isCurrentCollapsed;

            const $table = $('#table-cliente-motivo');
            const $children = $table.find(`tr.tr-child-cl-${clienteKey}`);
            const $icon = $(this).find('.tree-toggle-icon');

            if (collapsedClientes[clienteKey]) {
                $children.addClass('d-none');
                $icon.text('chevron_right');
            } else {
                $children.removeClass('d-none');
                $icon.text('expand_more');
            }
        });

        // Botones globales de Expandir / Contraer Clientes (Tabla 4)
        $(document).on('click', '.btn-tree-expand-t4', function () {
            $('#table-cliente-motivo tbody tr.tree-level-2').removeClass('d-none');
            $('#table-cliente-motivo .tr-cliente-header .tree-toggle-icon').text('expand_more');
            $('.tr-cliente-header').each(function () {
                const clienteKey = $(this).data('clientekey');
                collapsedClientes[clienteKey] = false;
            });
        });

        $(document).on('click', '.btn-tree-collapse-t4', function () {
            $('#table-cliente-motivo tbody tr.tree-level-2').addClass('d-none');
            $('#table-cliente-motivo .tr-cliente-header .tree-toggle-icon').text('chevron_right');
            $('.tr-cliente-header').each(function () {
                const clienteKey = $(this).data('clientekey');
                collapsedClientes[clienteKey] = true;
            });
        });

        // 8. Búsqueda en vivo en Tabla 4 (Clientes y Motivos)
        $('#search-cliente').on('input', function () {
            const query = $(this).val().toLowerCase().trim();
            if (!query) {
                // Restaurar visibilidad según estado guardado de colapso
                $('.tr-cliente-header').removeClass('d-none');
                $('.tr-cliente-header').each(function () {
                    const clienteKey = $(this).data('clientekey');
                    const isCollapsed = collapsedClientes[clienteKey] !== undefined ? collapsedClientes[clienteKey] : true;
                    if (isCollapsed) {
                        $(`.tr-child-cl-${clienteKey}`).addClass('d-none');
                        $(this).find('.tree-toggle-icon').text('chevron_right');
                    } else {
                        $(`.tr-child-cl-${clienteKey}`).removeClass('d-none');
                        $(this).find('.tree-toggle-icon').text('expand_more');
                    }
                });
                return;
            }

            $('.tr-cliente-header').each(function () {
                const clienteKey = $(this).data('clientekey');
                const clienteNombre = ($(this).data('cliente-nombre') || $(this).text()).toLowerCase();
                const $hijos = $(`.tr-child-cl-${clienteKey}`);
                let hijosCoinciden = false;

                $hijos.each(function () {
                    if ($(this).text().toLowerCase().includes(query)) {
                        hijosCoinciden = true;
                        $(this).removeClass('d-none');
                    } else {
                        $(this).addClass('d-none');
                    }
                });

                if (clienteNombre.includes(query) || hijosCoinciden) {
                    $(this).removeClass('d-none');
                    $hijos.removeClass('d-none');
                    $(this).find('.tree-toggle-icon').text('expand_more');
                } else {
                    $(this).addClass('d-none');
                    $hijos.addClass('d-none');
                }
            });
        });

        // 8. Doble clic en celda interactiva para descargar detalle
        $(document).on('dblclick', '.cell-interactive', function () {
            const tm = $(this).data('tipo-motivo') || '';
            const mi = $(this).data('motivo-interno') || '';
            const cn = $(this).data('canal') || '';
            const cl = $(this).data('cliente') || '';
            const ed = $(this).data('estado-doc') || '';
            const mes = $(this).data('mes') || '';

            exportarDetalle(tm, mi, cn, cl, ed, mes);
        });

        // 10. Desplazamiento horizontal fluido con la rueda del ratón sobre los slicers de filtros
        $(document).on('wheel', '.filter-scroll', function (e) {
            if (this.scrollWidth > this.clientWidth) {
                e.preventDefault();
                const delta = e.originalEvent.deltaY || e.originalEvent.deltaX;
                this.scrollLeft += delta;
            }
        });

        // Carga inicial
        loadReport();
    }

    // 10. Actualización en Cascada de Filtros Dependientes (AJAX)
    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const params = {
            _token: $('#token').val(),
            anio: filters.anio
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-filtros-dependientes-resumengeneralnc',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (response) {
                if (response && response.success) {
                    // Actualizar filtro Mes según año seleccionado
                    if (response.meses) {
                        const disponiblesMeses = response.meses.map(v => v.toString());
                        const $mesContainer = $('#filter-mes');

                        // Si cambió de año y mes está en modo único, seleccionar el último mes disponible
                        if (resetMesToLast && !multiselect.mes && disponiblesMeses.length > 0) {
                            const lastM = disponiblesMeses[disponiblesMeses.length - 1];
                            filters.mes = [lastM];
                            resetMesToLast = false;
                        }

                        $mesContainer.find('.btn-filter').each(function () {
                            const val = $(this).data('value').toString();
                            if (disponiblesMeses.includes(val)) {
                                $(this).removeClass('d-none');
                                if (filters.mes.includes(val)) {
                                    $(this).addClass('active');
                                } else {
                                    $(this).removeClass('active');
                                }
                            } else {
                                $(this).addClass('d-none').removeClass('active');
                                filters.mes = filters.mes.filter(v => v !== val);
                            }
                        });

                        // Fallback si quedó sin mes activo
                        if (filters.mes.length === 0 && disponiblesMeses.length > 0) {
                            const defVal = disponiblesMeses[disponiblesMeses.length - 1];
                            $mesContainer.find(`.btn-filter[data-value="${defVal}"]`).addClass('active');
                            filters.mes = [defVal];
                        }
                    }

                    ['canal', 'empresa', 'estado_doc'].forEach(filtroKey => {
                        const propName = filtroKey === 'estado_doc' ? 'estados_doc' : (filtroKey + 'es');
                        if (response[propName]) {
                            const disponibles = response[propName].map(v => v.toString());
                            const $container = $(`#filter-${filtroKey}`);

                            $container.find('.btn-filter').each(function () {
                                const val = $(this).data('value').toString();
                                if (disponibles.includes(val)) {
                                    $(this).removeClass('d-none');
                                } else {
                                    $(this).addClass('d-none').removeClass('active');
                                    filters[filtroKey] = filters[filtroKey].filter(v => v !== val);
                                }
                            });

                            // Fallback si quedó vacío
                            if ($container.find('.btn-filter.active:not(.d-none)').length === 0) {
                                const $primerVisible = $container.find('.btn-filter:not(.d-none)').first();
                                if ($primerVisible.length) {
                                    $primerVisible.addClass('active');
                                    filters[filtroKey] = [$primerVisible.data('value').toString()];
                                }
                            }
                        }
                    });
                }
                loadReport();
            },
            error: function () {
                loadReport();
            },
            complete: function () {
                cargandoCascada = false;
            }
        });
    }

    // 11. Carga Principal de Reporte vía AJAX
    function loadReport() {
        showLoadingState();

        const totalVisiblesMes = $('#filter-mes .btn-filter:not(.d-none)').length;
        const isAllMeses = filters.mes.length === totalVisiblesMes;

        const totalVisiblesCanal = $('#filter-canal .btn-filter:not(.d-none)').length;
        const isAllCanales = filters.canal.length === totalVisiblesCanal;

        const totalVisiblesEmpresa = $('#filter-empresa .btn-filter:not(.d-none)').length;
        const isAllEmpresas = filters.empresa.length === totalVisiblesEmpresa;

        const totalVisiblesEstado = $('#filter-estado_doc .btn-filter:not(.d-none)').length;
        const isAllEstados = filters.estado_doc.length === totalVisiblesEstado;

        const params = {
            _token: $('#token').val(),
            anio: filters.anio,
            mes: isAllMeses ? '' : filters.mes,
            canal: isAllCanales ? '' : filters.canal,
            empresa: isAllEmpresas ? '' : filters.empresa,
            estado_doc: isAllEstados ? '' : filters.estado_doc
        };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-listado-resumen-general-nc',
            type: 'POST',
            data: params,
            dataType: 'json',
            success: function (response) {
                if (response && response.success) {
                    reportData = response;

                    // Determinar meses a renderizar (los seleccionados en el filtro o todos los visibles si isAllMeses)
                    let activeMonths = [];
                    if (isAllMeses || filters.mes.length === 0) {
                        $('#filter-mes .btn-filter:not(.d-none)').each(function () {
                            activeMonths.push(parseInt($(this).data('value')));
                        });
                        activeMonths.sort((a, b) => a - b);
                    } else {
                        activeMonths = filters.mes.map(m => parseInt(m)).sort((a, b) => a - b);
                    }
                    if (activeMonths.length === 0) {
                        activeMonths = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];
                    }

                    // Meses para Tabla 1: siempre todos los meses del año seleccionado (no coge filtro de mes)
                    let mesesTabla1 = [];
                    if (response.mesesT1 && response.mesesT1.length > 0) {
                        mesesTabla1 = response.mesesT1.map(m => parseInt(m)).sort((a, b) => a - b);
                    } else {
                        $('#filter-mes .btn-filter:not(.d-none)').each(function () {
                            mesesTabla1.push(parseInt($(this).data('value')));
                        });
                        mesesTabla1.sort((a, b) => a - b);
                    }
                    if (mesesTabla1.length === 0) {
                        mesesTabla1 = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];
                    }

                    // Renderizar las 4 tablas
                    // Tabla 1, 2 y 3 no dependen del filtro de mes y muestran todos los meses del año seleccionado
                    renderCantEmisionTable(response.cantEmision, mesesTabla1);
                    renderMotivoEmisionTable(response.motivoEmision, mesesTabla1);
                    renderCanalEmisionTable(response.canalEmision, mesesTabla1);
                    renderClienteMotivoTable(response.clienteMotivo);
                } else {
                    showErrorState(response.message || 'Error al obtener datos');
                }
            },
            error: function (xhr, status, error) {
                console.error("Error AJAX Resumen General NC:", error);
                showErrorState("Ocurrió un error al cargar la información.");
            }
        });
    }

    // Renderizar Tabla 1: Cantidad de Emisiones por Estado Contable (Recuento de ESTADO_DOC_CTBLE)
    function renderCantEmisionTable(data, months) {
        // Cabecera dinámica de meses
        let headerHtml = `<th class="table-sticky-col text-start" style="min-width: 220px;">Estado Contable</th>`;
        months.forEach(m => {
            headerHtml += `<th class="text-center col-month" style="min-width: 80px;">${nombreMesCorto(m)}</th>`;
        });
        headerHtml += `<th class="text-end total-col" style="min-width: 100px;">Total General</th>`;
        $('#header-cant-emision').html(headerHtml);

        if (!data || data.length === 0) {
            $('#table-cant-emision tbody').html(`
                <tr><td colspan="${months.length + 2}" class="text-center py-4 text-muted">No se encontraron registros para los filtros seleccionados.</td></tr>
            `);
            $('#badge-count-t1').text('0 estados');
            return;
        }

        // Estructura: grouped[estado][mes] = cantidad
        const grouped = {};
        const monthTotals = {};
        let grandTotal = 0;

        months.forEach(m => { monthTotals[m] = 0; });

        data.forEach(item => {
            const est = item.estado_doc_ctble;
            const m = parseInt(item.mes);
            const cant = parseInt(item.cantidad) || 0;

            if (!grouped[est]) {
                grouped[est] = { months: {}, total: 0 };
            }
            grouped[est].months[m] = cant;
            grouped[est].total += cant;

            if (monthTotals[m] !== undefined) {
                monthTotals[m] += cant;
            }
            grandTotal += cant;
        });

        const estadosKeys = Object.keys(grouped).sort();
        $('#badge-count-t1').text(`${estadosKeys.length} estados`);

        let tbodyHtml = '';

        estadosKeys.forEach(est => {
            const item = grouped[est];
            tbodyHtml += `
                <tr>
                    <td class="text-start table-sticky-col fw-semibold">
                        <span class="badge ${badgeEstadoClass(est)} me-1">${est}</span>
                    </td>
                    ${months.map(m => {
                        const cant = item.months[m] || 0;
                        return `
                            <td class="num col-month cell-interactive" 
                                data-estado-doc="${est}" 
                                data-mes="${m}"
                                title="${est} Mes ${m}: ${cant > 0 ? fmtInt(cant) : '-'}">
                                ${cant > 0 ? fmtInt(cant) : '-'}
                            </td>
                        `;
                    }).join('')}
                    <td class="num total-col fw-bold cell-interactive" 
                        data-estado-doc="${est}" 
                        data-mes=""
                        title="${est} Total: ${fmtInt(item.total)}">
                        ${fmtInt(item.total)}
                    </td>
                </tr>
            `;
        });

        // Fila Total General
        tbodyHtml += `
            <tr class="total-row">
                <td class="text-start table-sticky-col fw-bold">TOTAL GENERAL</td>
                ${months.map(m => {
                    const t = monthTotals[m] || 0;
                    return `
                        <td class="num col-month fw-bold cell-interactive" 
                            data-estado-doc="" 
                            data-mes="${m}"
                            title="Total Mes ${m}: ${fmtInt(t)}">
                            ${fmtInt(t)}
                        </td>
                    `;
                }).join('')}
                <td class="num total-col text-primary fw-bold cell-interactive" 
                    data-estado-doc="" 
                    data-mes=""
                    title="Total General: ${fmtInt(grandTotal)}">
                    ${fmtInt(grandTotal)}
                </td>
            </tr>
        `;

        $('#table-cant-emision tbody').html(tbodyHtml);
    }

    // Renderizar Tabla 2: Importe Total por Tipo de Motivo y Motivo Interno (S/)
    function renderMotivoEmisionTable(data, months) {
        let headerHtml = `
            <th class="table-sticky-col text-start" style="min-width: 260px;">Tipo Motivo / Motivo Interno</th>
            <th class="text-start" style="min-width: 140px;">Clasificación</th>
        `;
        months.forEach(m => {
            headerHtml += `<th class="text-center col-month" style="min-width: 110px;">${nombreMesCorto(m)}</th>`;
        });
        headerHtml += `<th class="text-end total-col" style="min-width: 130px;">Total General</th>`;
        $('#header-motivo-emision').html(headerHtml);

        if (!data || data.length === 0) {
            $('#table-motivo-emision tbody').html(`
                <tr><td colspan="${months.length + 3}" class="text-center py-4 text-muted">No se encontraron registros para los filtros seleccionados.</td></tr>
            `);
            $('#badge-count-t2').text('0 motivos');
            return;
        }

        // Estructura: grouped[tipo_motivo][motivo_interno] = { months: {}, total: 0 }
        const grouped = {};
        const tipoTotals = {};
        const grandTotals = { months: {}, total: 0 };

        months.forEach(m => { grandTotals.months[m] = 0; });

        data.forEach(item => {
            const tm = item.tipo_motivo || 'OTROS';
            const mi = item.motivo_interno || 'SIN MOTIVO INTERNO';
            const m = parseInt(item.mes);
            const monto = parseFloat(item.total_monto) || 0;

            if (!grouped[tm]) {
                grouped[tm] = {};
                tipoTotals[tm] = { months: {}, total: 0 };
                months.forEach(mm => { tipoTotals[tm].months[mm] = 0; });
            }
            if (!grouped[tm][mi]) {
                grouped[tm][mi] = { months: {}, total: 0 };
            }

            grouped[tm][mi].months[m] = (grouped[tm][mi].months[m] || 0) + monto;
            grouped[tm][mi].total += monto;

            tipoTotals[tm].months[m] = (tipoTotals[tm].months[m] || 0) + monto;
            tipoTotals[tm].total += monto;

            grandTotals.months[m] = (grandTotals.months[m] || 0) + monto;
            grandTotals.total += monto;
        });

        const tmKeys = Object.keys(grouped).sort();
        $('#badge-count-t2').text(`${tmKeys.length} tipos de motivo`);

        let tbodyHtml = '';

        tmKeys.forEach(tm => {
            const items = grouped[tm];
            const miKeys = Object.keys(items).sort();
            const safeKey = tm.replace(/[^A-Z0-9]/g, '_');
            const isCollapsed = collapsedMotivos[safeKey] !== undefined ? collapsedMotivos[safeKey] : true;
            const tTotal = tipoTotals[tm];

            // Fila Nivel 1: Encabezado de Tipo Motivo
            tbodyHtml += `
                <tr class="tree-level-1 tr-tipo-motivo-header" data-motivo="${safeKey}">
                    <td class="text-start table-sticky-col">
                        <i class="material-symbols-outlined tree-toggle-icon">${isCollapsed ? 'chevron_right' : 'expand_more'}</i>
                        <span class="fw-bold">${tm}</span>
                    </td>
                    <td class="text-start">
                        <span class="badge bg-secondary-transparent text-secondary rounded-pill px-2 py-1">${miKeys.length} sub-motivos</span>
                    </td>
                    ${months.map(m => {
                        const val = tTotal.months[m] || 0;
                        return `
                            <td class="num col-month font-monospace fw-bold cell-interactive" 
                                data-tipo-motivo="${tm}" 
                                data-motivo-interno="" 
                                data-mes="${m}"
                                title="${tm} Mes ${m}: ${val > 0 ? 'S/ ' + fmtNum(val, 2) : '-'}">
                                ${val > 0 ? 'S/ ' + fmtNum(val, 2) : '-'}
                            </td>
                        `;
                    }).join('')}
                    <td class="num total-col fw-bold cell-interactive" 
                        data-tipo-motivo="${tm}" 
                        data-motivo-interno="" 
                        data-mes=""
                        title="${tm} Total: ${tTotal.total > 0 ? 'S/ ' + fmtNum(tTotal.total, 2) : '-'}">
                        ${tTotal.total > 0 ? 'S/ ' + fmtNum(tTotal.total, 2) : '-'}
                    </td>
                </tr>
            `;

            // Filas Nivel 2: Sub-motivos internos
            miKeys.forEach(mi => {
                const subItem = items[mi];
                tbodyHtml += `
                    <tr class="tree-level-2 tr-child-${safeKey} ${isCollapsed ? 'd-none' : ''}">
                        <td class="text-start table-sticky-col ps-4 small text-secondary">
                            <i class="material-symbols-outlined fs-6 align-middle text-muted me-1">subdirectory_arrow_right</i>
                            ${mi}
                        </td>
                        <td class="text-start text-muted small">${tm}</td>
                        ${months.map(m => {
                            const val = subItem.months[m] || 0;
                            return `
                                <td class="num col-month cell-interactive" 
                                    data-tipo-motivo="${tm}" 
                                    data-motivo-interno="${mi}" 
                                    data-mes="${m}"
                                    title="${mi} Mes ${m}: ${val > 0 ? 'S/ ' + fmtNum(val, 2) : '-'}">
                                    ${val > 0 ? 'S/ ' + fmtNum(val, 2) : '-'}
                                </td>
                            `;
                        }).join('')}
                        <td class="num total-col cell-interactive" 
                            data-tipo-motivo="${tm}" 
                            data-motivo-interno="${mi}" 
                            data-mes=""
                            title="${mi} Total: ${subItem.total > 0 ? 'S/ ' + fmtNum(subItem.total, 2) : '-'}">
                            ${subItem.total > 0 ? 'S/ ' + fmtNum(subItem.total, 2) : '-'}
                        </td>
                    </tr>
                `;
            });

            // Fila Subtotal de Tipo Motivo
            tbodyHtml += `
                <tr class="subtotal-row tr-subtotal-${safeKey} ${isCollapsed ? 'd-none' : ''}">
                    <td class="text-start table-sticky-col text-primary fw-bold ps-3">Subtotal ${tm}</td>
                    <td class="text-start text-primary small">Total Tipo</td>
                    ${months.map(m => {
                        const val = tTotal.months[m] || 0;
                        return `
                            <td class="num col-month text-primary fw-bold cell-interactive" 
                                data-tipo-motivo="${tm}" 
                                data-motivo-interno="" 
                                data-mes="${m}">
                                ${val > 0 ? 'S/ ' + fmtNum(val, 2) : '-'}
                            </td>
                        `;
                    }).join('')}
                    <td class="num total-col text-primary fw-bold cell-interactive" 
                        data-tipo-motivo="${tm}" 
                        data-motivo-interno="" 
                        data-mes="">
                        ${tTotal.total > 0 ? 'S/ ' + fmtNum(tTotal.total, 2) : '-'}
                    </td>
                </tr>
            `;
        });

        // Fila Total General
        tbodyHtml += `
            <tr class="total-row">
                <td class="text-start table-sticky-col fw-bold">TOTAL GENERAL</td>
                <td class="text-start small text-muted">TODOS LOS MOTIVOS</td>
                ${months.map(m => {
                    const val = grandTotals.months[m] || 0;
                    return `
                        <td class="num col-month fw-bold cell-interactive" 
                            data-tipo-motivo="" 
                            data-motivo-interno="" 
                            data-mes="${m}"
                            title="Total Mes ${m}: ${val > 0 ? 'S/ ' + fmtNum(val, 2) : '-'}">
                            ${val > 0 ? 'S/ ' + fmtNum(val, 2) : '-'}
                        </td>
                    `;
                }).join('')}
                <td class="num total-col text-primary fw-bold cell-interactive" 
                    data-tipo-motivo="" 
                    data-motivo-interno="" 
                    data-mes=""
                    title="Total General: ${grandTotals.total > 0 ? 'S/ ' + fmtNum(grandTotals.total, 2) : '-'}">
                    ${grandTotals.total > 0 ? 'S/ ' + fmtNum(grandTotals.total, 2) : '-'}
                </td>
            </tr>
        `;

        $('#table-motivo-emision tbody').html(tbodyHtml);
    }

    // Renderizar Tabla 3: Importe Total por Canal de Venta (S/)
    function renderCanalEmisionTable(data, months) {
        let headerHtml = `<th class="table-sticky-col text-start" style="min-width: 240px;">Canal de Venta</th>`;
        months.forEach(m => {
            headerHtml += `<th class="text-center col-month" style="min-width: 110px;">${nombreMesCorto(m)}</th>`;
        });
        headerHtml += `<th class="text-end total-col" style="min-width: 130px;">Total General</th>`;
        $('#header-canal-emision').html(headerHtml);

        if (!data || data.length === 0) {
            $('#table-canal-emision tbody').html(`
                <tr><td colspan="${months.length + 2}" class="text-center py-4 text-muted">No se encontraron registros para los filtros seleccionados.</td></tr>
            `);
            $('#badge-count-t3').text('0 canales');
            return;
        }

        const grouped = {};
        const monthTotals = {};
        let grandTotal = 0;

        months.forEach(m => { monthTotals[m] = 0; });

        data.forEach(item => {
            const canal = item.canal || 'SIN CANAL';
            const m = parseInt(item.mes);
            const monto = parseFloat(item.total_monto) || 0;

            if (!grouped[canal]) {
                grouped[canal] = { months: {}, total: 0 };
            }
            grouped[canal].months[m] = (grouped[canal].months[m] || 0) + monto;
            grouped[canal].total += monto;

            if (monthTotals[m] !== undefined) {
                monthTotals[m] += monto;
            }
            grandTotal += monto;
        });

        const canalesKeys = Object.keys(grouped).sort();
        $('#badge-count-t3').text(`${canalesKeys.length} canales`);

        let tbodyHtml = '';

        canalesKeys.forEach(canal => {
            const item = grouped[canal];
            tbodyHtml += `
                <tr>
                    <td class="text-start table-sticky-col fw-semibold">
                        <i class="material-symbols-outlined fs-6 align-middle text-info me-1">storefront</i>
                        ${canal}
                    </td>
                    ${months.map(m => {
                        const val = item.months[m] || 0;
                        return `
                            <td class="num col-month cell-interactive" 
                                data-canal="${canal}" 
                                data-mes="${m}"
                                title="${canal} Mes ${m}: ${val > 0 ? 'S/ ' + fmtNum(val, 2) : '-'}">
                                ${val > 0 ? 'S/ ' + fmtNum(val, 2) : '-'}
                            </td>
                        `;
                    }).join('')}
                    <td class="num total-col fw-bold cell-interactive" 
                        data-canal="${canal}" 
                        data-mes=""
                        title="${canal} Total: ${item.total > 0 ? 'S/ ' + fmtNum(item.total, 2) : '-'}">
                        ${item.total > 0 ? 'S/ ' + fmtNum(item.total, 2) : '-'}
                    </td>
                </tr>
            `;
        });

        // Fila Total General
        tbodyHtml += `
            <tr class="total-row">
                <td class="text-start table-sticky-col fw-bold">TOTAL GENERAL</td>
                ${months.map(m => {
                    const val = monthTotals[m] || 0;
                    return `
                        <td class="num col-month fw-bold cell-interactive" 
                            data-canal="" 
                            data-mes="${m}"
                            title="Total Mes ${m}: ${val > 0 ? 'S/ ' + fmtNum(val, 2) : '-'}">
                            ${val > 0 ? 'S/ ' + fmtNum(val, 2) : '-'}
                        </td>
                    `;
                }).join('')}
                <td class="num total-col text-primary fw-bold cell-interactive" 
                    data-canal="" 
                    data-mes=""
                    title="Total General: ${grandTotal > 0 ? 'S/ ' + fmtNum(grandTotal, 2) : '-'}">
                    ${grandTotal > 0 ? 'S/ ' + fmtNum(grandTotal, 2) : '-'}
                </td>
            </tr>
        `;

        $('#table-canal-emision tbody').html(tbodyHtml);
    }

    // Renderizar Tabla 4: Importe Total por Cliente y Motivo (S/)
    function renderClienteMotivoTable(data) {
        if (!data || data.length === 0) {
            $('#table-cliente-motivo tbody').html(`
                <tr><td colspan="4" class="text-center py-4 text-muted">No se encontraron registros para los filtros seleccionados.</td></tr>
            `);
            $('#badge-count-t4').text('0 clientes');
            return;
        }

        // Agrupar por Cliente -> Tipo Motivo
        const grouped = {};
        let grandTotalMonto = 0;
        let grandTotalNc = 0;

        data.forEach(item => {
            const cl = item.cliente || 'SIN CLIENTE';
            const tm = item.tipo_motivo || 'OTROS';
            const monto = parseFloat(item.total_monto) || 0;
            const cnt = parseInt(item.total_nc) || 0;

            if (!grouped[cl]) {
                grouped[cl] = {
                    totalMonto: 0,
                    totalNc: 0,
                    motivos: []
                };
            }

            grouped[cl].totalMonto += monto;
            grouped[cl].totalNc += cnt;
            grouped[cl].motivos.push({
                tipo_motivo: tm,
                monto: monto,
                nc: cnt
            });

            grandTotalMonto += monto;
            grandTotalNc += cnt;
        });

        // Ordenar clientes por Total S/ descendente
        const clientesKeys = Object.keys(grouped).sort((a, b) => grouped[b].totalMonto - grouped[a].totalMonto);
        $('#badge-count-t4').text(`${clientesKeys.length} clientes`);

        let tbodyHtml = '';

        clientesKeys.forEach((cl, idx) => {
            const item = grouped[cl];
            // Ordenar motivos del cliente por monto descendente
            item.motivos.sort((a, b) => b.monto - a.monto);

            const safeKey = 'cl_' + idx + '_' + cl.replace(/[^A-Za-z0-9]/g, '_').substring(0, 30);
            const isCollapsed = collapsedClientes[safeKey] !== undefined ? collapsedClientes[safeKey] : true;

            // Fila Nivel 1: Cliente (Cabecera expandible)
            tbodyHtml += `
                <tr class="tree-level-1 tr-cliente-header" data-clientekey="${safeKey}" data-cliente-nombre="${cl}">
                    <td class="text-start table-sticky-col">
                        <i class="material-symbols-outlined tree-toggle-icon">${isCollapsed ? 'chevron_right' : 'expand_more'}</i>
                        <span class="fw-bold">${cl}</span>
                        <span class="badge bg-secondary-transparent text-secondary rounded-pill ms-2 small">${item.motivos.length} motivo${item.motivos.length > 1 ? 's' : ''}</span>
                    </td>
                    <td class="text-start">
                        <span class="badge bg-light text-muted border">RESUMEN CLIENTE</span>
                    </td>
                    <td class="num font-monospace fw-bold cell-interactive" 
                        data-cliente="${cl}" 
                        data-tipo-motivo="" 
                        title="${fmtInt(item.totalNc)} NC emitidas para ${cl}">
                        ${fmtInt(item.totalNc)}
                    </td>
                    <td class="num total-col fw-bold text-dark cell-interactive" 
                        data-cliente="${cl}" 
                        data-tipo-motivo="" 
                        title="Total ${cl}: S/ ${fmtNum(item.totalMonto, 2)}">
                        S/ ${fmtNum(item.totalMonto, 2)}
                    </td>
                </tr>
            `;

            // Filas Nivel 2: Tipos de Motivo internos del cliente
            item.motivos.forEach(mItem => {
                tbodyHtml += `
                    <tr class="tree-level-2 tr-child-cl-${safeKey} ${isCollapsed ? 'd-none' : ''}" data-parent-cl="${safeKey}">
                        <td class="text-start table-sticky-col ps-4 small text-secondary">
                            <i class="material-symbols-outlined fs-6 align-middle text-muted me-1">subdirectory_arrow_right</i>
                            <span class="fw-semibold">${mItem.tipo_motivo}</span>
                        </td>
                        <td class="text-start">
                            <span class="badge bg-light text-dark border">${mItem.tipo_motivo}</span>
                        </td>
                        <td class="num cell-interactive text-secondary" 
                            data-cliente="${cl}" 
                            data-tipo-motivo="${mItem.tipo_motivo}" 
                            title="${fmtInt(mItem.nc)} NC de ${mItem.tipo_motivo}">
                            ${fmtInt(mItem.nc)}
                        </td>
                        <td class="num total-col cell-interactive" 
                            data-cliente="${cl}" 
                            data-tipo-motivo="${mItem.tipo_motivo}" 
                            title="${mItem.tipo_motivo}: S/ ${fmtNum(mItem.monto, 2)}">
                            S/ ${fmtNum(mItem.monto, 2)}
                        </td>
                    </tr>
                `;
            });
        });

        // Fila Total General
        tbodyHtml += `
            <tr class="total-row">
                <td class="text-start table-sticky-col fw-bold">TOTAL GENERAL</td>
                <td class="text-start small text-muted">${clientesKeys.length} CLIENTES</td>
                <td class="num fw-bold">${fmtInt(grandTotalNc)}</td>
                <td class="num total-col text-primary fw-bold">S/ ${fmtNum(grandTotalMonto, 2)}</td>
            </tr>
        `;

        $('#table-cliente-motivo tbody').html(tbodyHtml);
    }

    // 12. Exportación de Detalle CSV
    function exportarDetalle(tipoMotivo, motivoInterno, canal, cliente, estadoDoc, mes) {
        const queryParams = new URLSearchParams({
            _token: $('#token').val(),
            anio: filters.anio.join(','),
            mes: filters.mes.join(','),
            canal: filters.canal.join(','),
            empresa: filters.empresa.join(','),
            estado_doc: filters.estado_doc.join(','),
            tipo_motivo_clic: tipoMotivo || '',
            motivo_interno_clic: motivoInterno || '',
            canal_clic: canal || '',
            cliente_clic: cliente || '',
            estado_doc_clic: estadoDoc || '',
            mes_clic: mes || ''
        });

        window.location.href = (window.baseUrl || '') + '/exportar-detalle-resumen-general-nc?' + queryParams.toString();
    }

    // Estados de Carga y Error
    function showLoadingState() {
        const loadingRow = `<tr><td colspan="15" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>Cargando datos...</td></tr>`;
        $('#table-cant-emision tbody').html(loadingRow);
        $('#table-motivo-emision tbody').html(loadingRow);
        $('#table-canal-emision tbody').html(loadingRow);
        $('#table-cliente-motivo tbody').html(`<tr><td colspan="4" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>Cargando datos...</td></tr>`);
    }

    function showErrorState(msg) {
        const errorRow = `<tr><td colspan="15" class="text-center py-4 text-danger"><i class="material-symbols-outlined align-middle me-1">error</i> ${msg}</td></tr>`;
        $('#table-cant-emision tbody').html(errorRow);
        $('#table-motivo-emision tbody').html(errorRow);
        $('#table-canal-emision tbody').html(errorRow);
        $('#table-cliente-motivo tbody').html(`<tr><td colspan="4" class="text-center py-4 text-danger"><i class="material-symbols-outlined align-middle me-1">error</i> ${msg}</td></tr>`);
    }

    // Funciones Auxiliares de Formato
    function fmtNum(val, dec = 2) {
        if (val === null || val === undefined || isNaN(val)) return '0.00';
        return parseFloat(val).toLocaleString('en-US', {
            minimumFractionDigits: dec,
            maximumFractionDigits: dec
        });
    }

    function fmtInt(val) {
        if (val === null || val === undefined || isNaN(val)) return '0';
        return parseInt(val).toLocaleString('en-US');
    }

    function nombreMesCorto(m) {
        const mesNombres = ['', 'ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SET', 'OCT', 'NOV', 'DIC'];
        return mesNombres[m] || ('M' + m);
    }

    function badgeEstadoClass(est) {
        switch (est) {
            case 'EMITIDO': return 'bg-success text-white';
            case 'ANULADO': return 'bg-danger text-white';
            case 'EXTORNADO': return 'bg-warning text-dark';
            default: return 'bg-secondary text-white';
        }
    }
});
