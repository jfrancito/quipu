$(function () {
    "use strict";

    let filters = {
        anio: [],
        mes: [],
        centro: []
    };

    let multiselect = {
        anio: false,
        mes: false,
        centro: true
    };

    let cargandoCascada = false;
    let previousYears = [];
    let resetMesToLast = false;
    let chartPrecios = null;
    let chartVariacion = null;

    init();

    function init() {
        // Año: el más reciente
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio.push($primerAnio.data('value').toString());
        }

        // Mes: el último mes de la lista
        const $lastMes = $('#filter-mes .btn-filter').last();
        if ($lastMes.length) {
            $lastMes.addClass('active');
            filters.mes.push($lastMes.data('value').toString());
        }

        // Centro: todos
        $('#filter-centro .btn-filter').each(function () {
            $(this).addClass('active');
            filters.centro.push($(this).data('value').toString());
        });

        // Inicializar estados visuales de multiselect
        Object.keys(multiselect).forEach(key => {
            const $btn = $(`.toggle-multiselect[data-filter="${key}"]`);
            if (multiselect[key]) {
                $btn.removeClass('text-muted').addClass('text-primary');
            } else {
                $btn.removeClass('text-primary').addClass('text-muted');
            }
        });

        // EVENTOS DE CLICK EN CHIPS DE FILTRO
        $(document).on('click', '.btn-filter', function () {
            const $btn = $(this);
            const parentId = $btn.closest('.filter-buttons').attr('id');
            if (!parentId) return;
            const filterId = parentId.replace('filter-', '');
            const valor = $btn.data('value').toString();

            const $container = $(`#filter-${filterId}`);
            const actives = $container.find('.btn-filter.active').length;
            if ($btn.hasClass('active') && actives === 1) {
                return; // Impedir que quede vacío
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

        // Alternar selección múltiple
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

        // Limpiar filtro (seleccionar todos)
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

        // Cargar datos por primera vez resolviendo la cascada
        actualizarFiltrosCascada();
    }

    // ACTUALIZACIÓN DE FILTROS EN CASCADA
    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const currentYearsStr = filters.anio.join(',');
        const previousYearsStr = previousYears.join(',');
        if (currentYearsStr !== previousYearsStr) {
            resetMesToLast = true;
            previousYears = [...filters.anio];
        }

        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter').length;

        $.ajax({
            url: window.baseUrl + '/ajax-filtros-dependientes-tendencia',
            method: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                mes: isAllMeses ? '' : filters.mes.join(','),
                centro: isAllCentros ? '' : filters.centro.join(',')
            },
            success: function (resp) {
                cargandoCascada = false;
                if (resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
                    actualizarContenedorFiltro('mes', resp.meses, false);
                    actualizarContenedorFiltro('centro', resp.centros, false);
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
        if (filters.anio.length === 0) {
            $('.loading-spinner').hide();
            return;
        }

        $('.loading-spinner').show();

        const isAllCentros = filters.centro.length === $('#filter-centro .btn-filter').length;
        const isAllMeses = filters.mes.length === $('#filter-mes .btn-filter').length;
        const isAllAnios = filters.anio.length === $('#filter-anio .btn-filter').length;

        $.ajax({
            url: window.baseUrl + '/ajax-listado-tendencia',
            type: 'POST',
            data: {
                anio: isAllAnios ? '' : filters.anio.join(','),
                mes: isAllMeses ? '' : filters.mes.join(','),
                centro: isAllCentros ? '' : filters.centro.join(','),
                _token: $('#token').val()
            },
            success: function (response) {
                renderDailyChart(response.daily);
                renderMonthlyChart(response.monthly);
                $('.loading-spinner').hide();
            },
            error: function (xhr) {
                console.error("Error al cargar tendencia:", xhr);
                $('.chart-card div[id^="chart"]').html('<div class="text-center py-5 text-danger">Error al cargar datos</div>');
            }
        });
    }

    function renderDailyChart(data) {
        const days = [];
        const pUnitH = [];
        const pUnitS = [];
        const pUnitM = [];

        const sorted = [...(data || [])].sort((a, b) => Number(a.dia_numero_compra) - Number(b.dia_numero_compra));

        sorted.forEach(item => {
            const dia = parseInt(item.dia_numero_compra, 10);
            if (!dia) return;

            const totalH = parseFloat(item.total_peso_humedo) || 0;
            const totalS = parseFloat(item.total_peso_seco) || 0;
            const totalImp = parseFloat(item.total_importe) || 0;
            const totalCompPond = parseFloat(item.total_compra_ponderada) || 0;

            days.push(String(dia));
            pUnitH.push(totalH > 0 ? parseFloat((totalImp / totalH).toFixed(2)) : null);
            pUnitS.push(totalS > 0 ? parseFloat((totalImp / totalS).toFixed(2)) : null);
            pUnitM.push(totalH > 0 && totalCompPond > 0 ? parseFloat((totalCompPond / totalH).toFixed(2)) : null);
        });

        const hasM = pUnitM.some(v => v !== null && v > 0);
        const series = [
            { name: 'P Unt H', data: pUnitH },
            { name: 'P Unt S', data: pUnitS }
        ];
        if (hasM) {
            series.push({ name: 'P Unt M', data: pUnitM });
        }

        const options = {
            series: series,
            chart: {
                type: 'line',
                height: 400,
                zoom: { enabled: false },
                toolbar: { show: true }
            },
            colors: ['#2563eb', '#f97316', '#94a3b8'],
            stroke: { curve: 'straight', width: 2.8 },
            markers: {
                size: 5,
                strokeWidth: 1.5,
                strokeColors: '#ffffff',
                hover: { size: 7 }
            },
            grid: {
                borderColor: '#e2e8f0',
                xaxis: { lines: { show: true } },
                yaxis: { lines: { show: false } }
            },
            xaxis: {
                type: 'category',
                categories: days,
                tickPlacement: 'on',
                labels: {
                    show: true,
                    rotate: 0,
                    hideOverlappingLabels: false,
                    style: { fontSize: '11px', colors: '#475569' }
                },
                title: { text: 'Día del Mes', style: { fontWeight: 600, color: '#475569' } }
            },
            yaxis: {
                title: { text: 'Precio (S/.)' },
                decimalsInFloat: 2,
                labels: { formatter: val => (val !== null && val !== undefined) ? Number(val).toFixed(2) : '' },
                min: min => Math.max(0, Math.floor((min - 0.15) * 10) / 10),
                max: max => Math.ceil((max + 0.15) * 10) / 10
            },
            tooltip: {
                shared: true,
                intersect: false,
                x: { formatter: val => 'Día ' + val },
                y: { formatter: val => (val !== null && val !== undefined) ? 'S/. ' + Number(val).toFixed(2) : 'N/A' }
            },
            legend: { position: 'right', verticalAlign: 'middle' }
        };

        if (chartPrecios) chartPrecios.destroy();
        chartPrecios = new ApexCharts(document.querySelector("#chart-precios"), options);
        chartPrecios.render();
    }

    function renderMonthlyChart(data) {
        const months = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'];
        const pUnitH = [];
        const pUnitS = [];
        const varHS = [];

        const dataMap = {};
        (data || []).forEach(item => {
            dataMap[parseInt(item.mes_numero_compra, 10)] = item;
        });

        months.forEach(mStr => {
            const m = parseInt(mStr, 10);
            const item = dataMap[m];
            if (item) {
                const totalH = parseFloat(item.total_peso_humedo) || 0;
                const totalS = parseFloat(item.total_peso_seco) || 0;
                const totalImp = parseFloat(item.total_importe) || 0;

                const valH = totalH > 0 ? (totalImp / totalH) : 0;
                const valS = totalS > 0 ? (totalImp / totalS) : 0;
                // Fórmula exacta del Excel (chart2.xml): Var H/S = (P Unt S / P Unt H - 1) * 100 (%)
                const pctVar = valH > 0 ? parseFloat((((valS / valH) - 1) * 100).toFixed(1)) : null;

                pUnitH.push(parseFloat(valH.toFixed(2)));
                pUnitS.push(parseFloat(valS.toFixed(2)));
                varHS.push(pctVar);
            } else {
                pUnitH.push(0);
                pUnitS.push(0);
                varHS.push(null);
            }
        });

        const options = {
            series: [
                { name: 'P Unt H', type: 'column', data: pUnitH },
                { name: 'P Unt S', type: 'column', data: pUnitS },
                { name: 'Var H/S', type: 'line', data: varHS }
            ],
            chart: {
                type: 'line',
                height: 410,
                toolbar: { show: true },
                zoom: { enabled: false }
            },
            colors: ['#70ad47', '#5b9bd5', '#eab308'], // Verde, Azul, Dorado/Amarillo (línea) como en Excel
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '52%',
                    borderRadius: 4,
                    dataLabels: { position: 'top' }
                }
            },
            stroke: {
                width: [0, 0, 3.2],
                curve: 'smooth'
            },
            markers: {
                size: [0, 0, 5],
                colors: ['#eab308'],
                strokeColors: '#ffffff',
                strokeWidth: 2,
                hover: { size: 7 }
            },
            dataLabels: {
                enabled: true,
                enabledOnSeries: [0, 1, 2],
                formatter: function (val, opts) {
                    if (val === null || val === undefined || val === 0) return '';
                    if (opts.seriesIndex === 2) return Number(val).toFixed(1) + '%';
                    return Number(val).toFixed(2);
                },
                style: { fontSize: '10px', fontWeight: 600 },
                background: {
                    enabled: true,
                    foreColor: '#1e293b',
                    padding: 3,
                    borderRadius: 4,
                    borderWidth: 0,
                    opacity: 0.85
                },
                offsetY: -8
            },
            xaxis: {
                type: 'category',
                categories: months,
                labels: { hideOverlappingLabels: false },
                title: { text: 'Mes', style: { fontWeight: 600, color: '#475569' } }
            },
            yaxis: [
                {
                    seriesName: 'P Unt H',
                    title: { text: 'Precio Unitario (S/.)' },
                    labels: { formatter: val => (val !== null && val !== undefined) ? Number(val).toFixed(2) : '' },
                    min: 0
                },
                {
                    seriesName: 'P Unt H',
                    show: false,
                    min: 0
                },
                {
                    seriesName: 'Var H/S',
                    opposite: true,
                    title: { text: 'Var H/S (%)' },
                    labels: { formatter: val => (val !== null && val !== undefined) ? Number(val).toFixed(1) + '%' : '' },
                    min: 0
                }
            ],
            fill: { opacity: [0.95, 0.95, 1] },
            tooltip: {
                shared: true,
                intersect: false,
                y: {
                    formatter: function (val, opts) {
                        if (val === null || val === undefined) return 'N/A';
                        if (opts.seriesIndex === 2) return Number(val).toFixed(1) + '%';
                        return 'S/. ' + Number(val).toFixed(2);
                    }
                }
            },
            legend: { position: 'top' }
        };

        if (chartVariacion) chartVariacion.destroy();
        chartVariacion = new ApexCharts(document.querySelector("#chart-variacion-mensual"), options);
        chartVariacion.render();
    }
});
