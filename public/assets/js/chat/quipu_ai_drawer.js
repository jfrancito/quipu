$(function () {
    "use strict";

    const $drawer = $('#quipu-ai-drawer');
    if (!$drawer.length) return;

    const $backdrop = $('#quipu-drawer-backdrop');
    const $messages = $('#qd-messages');
    const $input = $('#qd-input');
    const $btnSend = $('#qd-send');
    const $usePageFilters = $('#qd-use-page-filters');
    const $badgesWrap = $('#qd-active-slicers-badges');

    let drawerSessionId = null;
    let chartJsLoaded = typeof window.Chart !== 'undefined';
    let chartJsLoading = false;
    const drawerCharts = {};
    const drawerDataStore = {};
    let cardSeq = 0;

    const MESES = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

    function csrfToken() {
        return $('meta[name="csrf-token"]').attr('content') || $('#token').val();
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // ─── Leer automáticamente los slicers activos del reporte actual ──────────
    function readPageSlicers() {
        const anios = [];
        $('#filter-anio .btn-filter.active:not(.d-none)').each(function () {
            const v = $(this).data('value');
            if (v !== undefined && v !== null && v !== '') anios.push(String(v));
        });

        const tiposCliente = [];
        const $allTc = $('#filter-tipo_cliente .btn-filter:not(.d-none)');
        const $actTc = $('#filter-tipo_cliente .btn-filter.active:not(.d-none)');
        $actTc.each(function () {
            const v = $(this).data('value');
            if (v !== undefined && v !== null && v !== '') tiposCliente.push(String(v));
        });

        const empresas = [];
        const $allEmp = $('#filter-empresa .btn-filter:not(.d-none)');
        const $actEmp = $('#filter-empresa .btn-filter.active:not(.d-none)');
        if ($allEmp.length > 0 && $actEmp.length === 1) {
            empresas.push(String($actEmp.first().data('value')));
        }

        return {
            anio: anios.length === 1 ? anios[0] : 'todos',
            aniosList: anios,
            tipo_cliente: ($allTc.length > 0 && $actTc.length === $allTc.length)
                ? 'todos'
                : (tiposCliente.length === 1 ? tiposCliente[0] : 'TERCERO'),
            empresa: empresas.length === 1 ? empresas[0] : 'todas'
        };
    }

    function refreshContextBadges() {
        if (!$usePageFilters.is(':checked')) {
            $badgesWrap.html('<span class="qd-ctx-pill">Libre (Año vigente · TERCERO)</span>');
            return;
        }
        const s = readPageSlicers();
        const pills = [];
        if (s.aniosList.length === 1) pills.push('Año ' + s.aniosList[0]);
        else if (s.aniosList.length > 1) pills.push('Años: ' + s.aniosList.join(','));
        pills.push('Cliente: ' + (s.tipo_cliente === 'todos' ? 'Todos' : s.tipo_cliente));
        if (s.empresa !== 'todas') pills.push(s.empresa);

        $badgesWrap.html(pills.map(p => `<span class="qd-ctx-pill">${escapeHtml(p)}</span>`).join(''));
    }

    // ─── Abrir / Cerrar Drawer ────────────────────────────────────────────────
    function openDrawer() {
        refreshContextBadges();
        $drawer.addClass('is-open').attr('aria-hidden', 'false');
        $backdrop.addClass('is-open');
        $('body').addClass('quipu-drawer-lock-mobile');
        setTimeout(() => $input.trigger('focus'), 220);

        // Adaptar sugerencias si estamos en Margen Pacas
        if (window.location.pathname.indexOf('pacas') !== -1 && !drawerSessionId) {
            const $firstChip = $('#qd-quick-chips .qd-chip').first();
            if ($firstChip.length && !$firstChip.data('pacas-adapted')) {
                $firstChip.data('pacas-adapted', true)
                    .attr('data-q', 'Ventas y ambos márgenes de pacas y cáscaras por producto')
                    .text('🌾 Ventas y márgenes de Pacas y Cáscaras');
            }
        }
    }

    function closeDrawer() {
        $drawer.removeClass('is-open').attr('aria-hidden', 'true');
        $backdrop.removeClass('is-open');
        $('body').removeClass('quipu-drawer-lock-mobile');
    }

    $(document).on('click', '#btn-open-quipu-drawer', openDrawer);
    $(document).on('click', '#qd-btn-close, #quipu-drawer-backdrop', closeDrawer);
    $(document).on('click', '#qd-btn-wide', function () {
        $drawer.toggleClass('is-wide');
    });
    $usePageFilters.on('change', refreshContextBadges);

    // Actualizar badges si el usuario cambia un slicer mientras el drawer está abierto
    $(document).on('click', '.btn-filter, .clear-filter', function () {
        if ($drawer.hasClass('is-open')) {
            setTimeout(refreshContextBadges, 120);
        }
    });

    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $drawer.hasClass('is-open')) {
            closeDrawer();
        }
    });

    $(document).on('click', '#qd-btn-new', function () {
        drawerSessionId = null;
        $messages.find('.qd-turn').remove();
        $('#qd-welcome').removeClass('d-none');
        $input.val('').trigger('focus');
    });

    $(document).on('click', '.qd-chip', function () {
        const q = $(this).attr('data-q');
        if (q) sendDrawerQuestion(q);
    });

    $input.on('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendDrawerQuestion($input.val());
        }
    });

    $btnSend.on('click', function () {
        sendDrawerQuestion($input.val());
    });

    // ─── Carga diferida de Chart.js solo cuando se necesita ───────────────────
    function ensureChartJs(cb) {
        if (typeof window.Chart !== 'undefined') {
            chartJsLoaded = true;
            cb();
            return;
        }
        if (chartJsLoading) {
            const wait = setInterval(() => {
                if (typeof window.Chart !== 'undefined') {
                    clearInterval(wait);
                    cb();
                }
            }, 100);
            return;
        }
        chartJsLoading = true;
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/chart.js';
        s.onload = function () {
            chartJsLoaded = true;
            chartJsLoading = false;
            cb();
        };
        s.onerror = function () {
            chartJsLoading = false;
        };
        document.head.appendChild(s);
    }

    // ─── Formateador de celdas ────────────────────────────────────────────────
    function fmtVal(col, val, meta) {
        if (val === null || val === undefined || val === '') return '—';
        const k = String(col).toLowerCase();
        const t = meta ? meta.type : '';
        if (k === 'anio') return String(val).replace(/[,.]/g, '');
        if (k === 'mes') return MESES[parseInt(val, 10)] || String(val);
        if (k === 'trimestre') return 'T' + val;

        const n = parseFloat(val);
        if (isNaN(n)) return escapeHtml(val);

        if (t === 'percent' || /(pct|porcentaje|variacion|crecimiento)/.test(k)) {
            return n.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
        }
        if (t === 'money' || /(venta|costo|margen|gasto|comision|precio|importe)/.test(k)) {
            const d = /precio_|_unit|_50kg/.test(k) ? 2 : 0;
            return 'S/ ' + n.toLocaleString('es-PE', { minimumFractionDigits: d, maximumFractionDigits: d });
        }
        if (t === 'decimal' || /(sacos|50kg|kilos)/.test(k)) {
            return n.toLocaleString('es-PE', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
        }
        return n.toLocaleString('es-PE', { maximumFractionDigits: 2 });
    }

    // ─── Enviar consulta al motor QuipuAiVentasService ────────────────────────
    function sendDrawerQuestion(rawText) {
        const text = String(rawText || '').trim();
        if (!text) return;

        $('#qd-welcome').addClass('d-none');
        $input.val('');

        $messages.append(`
            <div class="qd-turn qd-turn-user">
                <div class="qd-bubble-user">${escapeHtml(text)}</div>
            </div>
        `);

        const loadingId = 'qd-load-' + Date.now();
        $messages.append(`
            <div class="qd-turn qd-turn-ai" id="${loadingId}">
                <div class="qd-card-ai qd-loading-card">
                    <div class="spinner-border spinner-border-sm" style="color:#d4af37" role="status"></div>
                    <span>Consultando vista oficial conciliada...</span>
                </div>
            </div>
        `);
        scrollBottom();
        $btnSend.prop('disabled', true);

        const slicers = $usePageFilters.is(':checked')
            ? readPageSlicers()
            : { anio: 'todos', empresa: 'todas', tipo_cliente: 'TERCERO' };

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-consultar-asistente-ventas',
            type: 'POST',
            data: {
                pregunta: text,
                session_id: drawerSessionId,
                filtro_anio: slicers.anio,
                filtro_empresa: slicers.empresa,
                filtro_tipo_cliente: slicers.tipo_cliente,
                _token: csrfToken()
            },
            timeout: 120000,
            success: function (res) {
                $('#' + loadingId).remove();
                $btnSend.prop('disabled', false);

                if (!res || !res.success) {
                    appendAiError((res && res.error) ? res.error : 'No se pudo procesar la consulta.');
                    return;
                }

                drawerSessionId = res.session_id;
                renderAiResponseCard(res);
            },
            error: function (xhr) {
                $('#' + loadingId).remove();
                $btnSend.prop('disabled', false);
                const msg = (xhr.responseJSON && xhr.responseJSON.error)
                    ? xhr.responseJSON.error
                    : 'Error de conexión con el asistente.';
                appendAiError(msg);
            }
        });
    }

    function appendAiError(msg) {
        $messages.append(`
            <div class="qd-turn qd-turn-ai">
                <div class="qd-card-ai border-danger">
                    <div class="text-danger fw-semibold small">${escapeHtml(msg)}</div>
                </div>
            </div>
        `);
        scrollBottom();
    }

    function renderAiResponseCard(res) {
        const cid = 'qdc_' + (++cardSeq);
        drawerDataStore[cid] = res;

        const rows = Array.isArray(res.data) ? res.data : [];
        const totals = res.totals || {};
        const meta = res.columns_meta || {};
        const filtros = Array.isArray(res.filtros_aplicados) ? res.filtros_aplicados : [];

        const filtrosHtml = filtros.length
            ? `<div class="qd-applied-pills">${filtros.map(f => `<span>${escapeHtml(f)}</span>`).join('')}</div>`
            : '';

        // Mini KPIs (Venta Neta, Margen Op., Margen D.Gasto, Sacos 50kg)
        const kpis = [];
        if (totals.venta_neta !== undefined) {
            kpis.push(`<div class="qd-kpi"><small>Venta Neta</small><strong>S/ ${Number(totals.venta_neta).toLocaleString('es-PE', { maximumFractionDigits: 0 })}</strong></div>`);
        }
        if (totals.margen_op !== undefined) {
            const p = totals.pct_margen_op !== undefined ? ` <em>(${Number(totals.pct_margen_op).toFixed(2)}%)</em>` : '';
            kpis.push(`<div class="qd-kpi qd-kpi-gold"><small>Margen Op.${p}</small><strong>S/ ${Number(totals.margen_op).toLocaleString('es-PE', { maximumFractionDigits: 0 })}</strong></div>`);
        }
        if (totals.margen_d_gasto !== undefined) {
            const p = totals.pct_margen_d_gasto !== undefined ? ` <em>(${Number(totals.pct_margen_d_gasto).toFixed(2)}%)</em>` : '';
            kpis.push(`<div class="qd-kpi qd-kpi-green"><small>Margen D.Gasto${p}</small><strong>S/ ${Number(totals.margen_d_gasto).toLocaleString('es-PE', { maximumFractionDigits: 0 })}</strong></div>`);
        }
        if (totals.sacos_50kg !== undefined) {
            kpis.push(`<div class="qd-kpi"><small>T Prd 50kg</small><strong>${Number(totals.sacos_50kg).toLocaleString('es-PE', { maximumFractionDigits: 0 })} sacos</strong></div>`);
        }
        const kpiGridHtml = kpis.length ? `<div class="qd-kpi-grid">${kpis.join('')}</div>` : '';

        // Gráfico compacto si hay > 1 fila
        const showChart = rows.length > 1 && res.chart_type && res.chart_type !== 'none' && Array.isArray(res.labels) && res.labels.length > 1;
        const canvasId = 'qd_canvas_' + cid;
        const chartHtml = showChart ? `<div class="qd-chart-wrap"><canvas id="${canvasId}"></canvas></div>` : '';

        // Tabla compacta con sticky header + TOTAL
        let tableHtml = '';
        if (rows.length > 0) {
            const cols = Object.keys(rows[0]);
            const ths = cols.map((c, i) => {
                const lbl = (meta[c] && meta[c].label) ? meta[c].label : c;
                const align = (i > 0 && meta[c] && meta[c].type !== 'text' && meta[c].type !== 'period') ? 'text-end' : 'text-start';
                return `<th class="${align}">${escapeHtml(lbl)}</th>`;
            }).join('');

            const trs = rows.map(r => {
                const tds = cols.map((c, i) => {
                    const align = (i > 0 && meta[c] && meta[c].type !== 'text' && meta[c].type !== 'period') ? 'text-end' : 'text-start';
                    return `<td class="${align}">${fmtVal(c, r[c], meta[c])}</td>`;
                }).join('');
                return `<tr>${tds}</tr>`;
            }).join('');

            let tfoot = '';
            if (rows.length > 1 && Object.keys(totals).length > 0) {
                const ftds = cols.map((c, i) => {
                    if (i === 0) return `<td class="text-start">TOTAL</td>`;
                    return `<td class="text-end">${totals[c] !== undefined ? fmtVal(c, totals[c], meta[c]) : '—'}</td>`;
                }).join('');
                tfoot = `<tfoot><tr>${ftds}</tr></tfoot>`;
            }

            tableHtml = `
                <div class="qd-table-toolbar">
                    <span>${rows.length} registros verificados</span>
                    <button type="button" class="qd-export-csv" data-cid="${cid}">
                        <i class="material-symbols-outlined" style="font-size:14px">download</i> Excel / CSV
                    </button>
                </div>
                <div class="qd-table-scroll">
                    <table class="qd-table">
                        <thead><tr>${ths}</tr></thead>
                        <tbody>${trs}</tbody>
                        ${tfoot}
                    </table>
                </div>`;
        }

        // Repreguntas sugeridas
        let sugHtml = '';
        if (Array.isArray(res.preguntas_sugeridas) && res.preguntas_sugeridas.length) {
            sugHtml = `<div class="qd-QuickFollow">
                ${res.preguntas_sugeridas.map(q => `<button type="button" class="qd-chip" data-q="${escapeHtml(q)}">${escapeHtml(q)}</button>`).join('')}
            </div>`;
        }

        $messages.append(`
            <div class="qd-turn qd-turn-ai">
                <div class="qd-card-ai">
                    ${filtrosHtml}
                    ${kpiGridHtml}
                    <div class="qd-prose">${res.mensaje || ''}</div>
                    ${chartHtml}
                    ${tableHtml}
                    ${sugHtml}
                </div>
            </div>
        `);
        scrollBottom();

        if (showChart) {
            ensureChartJs(() => renderMiniChart(canvasId, res));
        }
    }

    function renderMiniChart(canvasId, res) {
        const el = document.getElementById(canvasId);
        if (!el || typeof window.Chart === 'undefined') return;

        const rawType = res.chart_type || 'bar';
        const isHoriz = rawType === 'bar_horizontal';
        const isDoughnut = rawType === 'doughnut' || rawType === 'pie';
        const type = isHoriz ? 'bar' : (isDoughnut ? 'doughnut' : rawType);

        const labels = (res.labels || []).slice(0, 12);
        const rawDs = Array.isArray(res.datasets) && res.datasets.length
            ? res.datasets
            : [{ label: res.value_col || 'Total', data: res.values || [], color: '#0f172a' }];

        const palette = ['#0f172a', '#d4af37', '#059669', '#334155', '#b45309', '#0284c7'];
        const datasets = rawDs.map((d, idx) => ({
            label: d.label,
            data: (d.data || []).slice(0, 12),
            backgroundColor: isDoughnut ? palette : (d.color || palette[idx % palette.length]),
            borderColor: d.color || palette[idx % palette.length],
            borderWidth: type === 'line' ? 2 : 1,
            borderRadius: type === 'bar' ? 4 : 0,
            tension: 0.3,
            maxBarThickness: 24
        }));

        drawerCharts[canvasId] = new window.Chart(el, {
            type,
            data: { labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: isHoriz ? 'y' : 'x',
                plugins: {
                    legend: { display: datasets.length > 1 || isDoughnut, labels: { boxWidth: 10, font: { size: 10 } } }
                },
                scales: isDoughnut ? {} : {
                    x: { ticks: { font: { size: 9.5 }, maxRotation: 35 }, grid: { display: false } },
                    y: {
                        ticks: {
                            font: { size: 9.5 },
                            callback: function (v) {
                                if (isHoriz) return this.getLabelForValue(v);
                                const n = Number(v);
                                if (Math.abs(n) >= 1e6) return (n / 1e6).toFixed(1) + 'M';
                                if (Math.abs(n) >= 1e3) return (n / 1e3).toFixed(0) + 'k';
                                return n;
                            }
                        }
                    }
                }
            }
        });
    }

    // Exportar tabla del Drawer a CSV
    $(document).on('click', '.qd-export-csv', function () {
        const cid = $(this).data('cid');
        const res = drawerDataStore[cid];
        if (!res || !Array.isArray(res.data) || !res.data.length) return;

        const rows = res.data;
        const totals = res.totals || {};
        const meta = res.columns_meta || {};
        const cols = Object.keys(rows[0]);

        let csv = '\uFEFF' + cols.map(c => (meta[c] && meta[c].label) ? meta[c].label : c).join(';') + '\n';
        rows.forEach(r => {
            csv += cols.map(c => {
                const v = r[c];
                return (v === null || v === undefined) ? '' : String(v).replace(/;/g, ',');
            }).join(';') + '\n';
        });
        if (rows.length > 1 && Object.keys(totals).length > 0) {
            csv += cols.map((c, i) => i === 0 ? 'TOTAL' : (totals[c] !== undefined ? totals[c] : '')).join(';') + '\n';
        }

        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `quipu_ia_${Date.now()}.csv`;
        a.click();
    });

    function scrollBottom() {
        $messages.stop().animate({ scrollTop: $messages[0].scrollHeight }, 180);
    }
});
