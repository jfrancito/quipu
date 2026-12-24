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

        data.forEach(item => {
            const totalH = parseFloat(item.total_peso_humedo) || 0;
            const totalS = parseFloat(item.total_peso_seco) || 0;
            const totalImp = parseFloat(item.total_importe) || 0;
            const totalCompPond = parseFloat(item.total_compra_ponderada) || 0;

            days.push(item.dia_numero_compra);
            pUnitH.push(totalH > 0 ? parseFloat((totalImp / totalH).toFixed(2)) : null);
            pUnitS.push(totalS > 0 ? parseFloat((totalImp / totalS).toFixed(2)) : null);
            pUnitM.push(totalH > 0 ? parseFloat((totalCompPond / totalH).toFixed(2)) : null);
        });

        const options = {
            series: [
                { name: 'P Unt H', data: pUnitH },
                { name: 'P Unt S', data: pUnitS },
                { name: 'P Unt M', data: data.some(i => i.total_compra_ponderada > 0) ? pUnitM : [] }
            ],
            chart: { type: 'line', height: 400, zoom: { enabled: false } },
            colors: ['#007bff', '#ff7d05', '#6c757d'],
            stroke: { curve: 'straight', width: 3 },
            markers: { size: 4 },
            xaxis: { type: 'category', categories: days, title: { text: 'Día' } },
            yaxis: {
                title: { text: 'Precio (S/.)' },
                labels: { formatter: val => val ? val.toFixed(2) : '' },
                min: min => Math.max(0, min - 0.2)
            },
            tooltip: { shared: true, y: { formatter: val => val ? "S/. " + val.toFixed(2) : "N/A" } },
            legend: { position: 'top' }
        };

        if (chartPrecios) chartPrecios.destroy();
        chartPrecios = new ApexCharts(document.querySelector("#chart-precios"), options);
        chartPrecios.render();
    }

    function renderMonthlyChart(data) {
        const months = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];
        const pUnitH = [];
        const pUnitS = [];
        const varHS = [];

        const dataMap = {};
        data.forEach(item => {
            dataMap[item.mes_numero_compra] = item;
        });

        months.forEach(m => {
            const item = dataMap[m];
            if (item) {
                const totalH = parseFloat(item.total_peso_humedo) || 0;
                const totalS = parseFloat(item.total_peso_seco) || 0;
                const totalImp = parseFloat(item.total_importe) || 0;

                const valH = totalH > 0 ? parseFloat((totalImp / totalH).toFixed(2)) : 0;
                const valS = totalS > 0 ? parseFloat((totalImp / totalS).toFixed(2)) : 0;
                const diff = parseFloat((valS - valH).toFixed(2));

                pUnitH.push(valH);
                pUnitS.push(valS);
                varHS.push(diff);
            } else {
                pUnitH.push(0);
                pUnitS.push(0);
                varHS.push(0);
            }
        });

        const options = {
            series: [
                { name: 'P Unt H', type: 'column', data: pUnitH },
                { name: 'P Unt S', type: 'column', data: pUnitS },
                { name: 'Var H/S', type: 'column', data: varHS }
            ],
            chart: { type: 'bar', height: 400, toolbar: { show: true } },
            colors: ['#70ad47', '#5b9bd5', '#ffc000'], // Green, Blue, Yellow as in Excel
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '55%',
                    endingShape: 'rounded',
                    dataLabels: { position: 'top' }
                }
            },
            dataLabels: {
                enabled: true,
                formatter: val => val > 0 ? val.toFixed(2) : '',
                style: { fontSize: '10px', colors: ['#304758'] },
                offsetY: -20
            },
            stroke: { show: true, width: 2, colors: ['transparent'] },
            xaxis: { categories: months, title: { text: 'Mes' } },
            yaxis: {
                title: { text: 'Precio / Variación (S/.)' },
                labels: { formatter: val => val.toFixed(2) }
            },
            fill: { opacity: 1 },
            tooltip: { y: { formatter: val => "S/. " + val.toFixed(2) } },
            legend: { position: 'right' }
        };

        if (chartVariacion) chartVariacion.destroy();
        chartVariacion = new ApexCharts(document.querySelector("#chart-variacion-mensual"), options);
        chartVariacion.render();
    }
});
