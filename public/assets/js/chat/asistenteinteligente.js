$(function () {
    "use strict";

    const $chatMessages = $('#chat-messages');
    const $resultsPanel = $('#results-panel');
    const $chatInput = $('#chat-input');
    const $btnSend = $('#btn-send');
    const $btnExport = $('#btn-export');
    const $btnExportPdf = $('#btn-export-pdf');
    const $acList = $('#autocomplete-list');

    let currentResponse = null;
    let currentSessionId = null;
    let activeChartInstance = null;
    let acTimer = null;

    const responseRegistry = {};
    let msgCounter = 0;

    const MESES = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    const QUIPU_PALETTE = ['#0f172a', '#d4af37', '#059669', '#334155', '#b45309', '#0284c7', '#475569', '#7c2d12'];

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

    // ─── Envío de consulta ────────────────────────────────────────────────────
    function sendMessage(text) {
        text = (typeof text === 'string' ? text : $chatInput.val()).trim();
        if (!text) return;

        $chatInput.val('');
        $acList.addClass('d-none').empty();
        appendChatMessage('user', escapeHtml(text));
        showTyping();
        showLoadingPanel();

        $.ajax({
            url: (window.baseUrl || '') + '/ajax-consultar-asistente-ventas',
            type: 'POST',
            data: {
                pregunta: text,
                session_id: currentSessionId,
                filtro_anio: $('#filtro-anio').val() || 'todos',
                filtro_empresa: $('#filtro-empresa').val() || 'todas',
                filtro_tipo_cliente: $('#filtro-tipo-cliente').val() || 'TERCERO',
                _token: csrfToken()
            },
            timeout: 120000,
            success: function (res) {
                hideTyping();
                if (res && res.success) {
                    currentSessionId = res.session_id;
                    currentResponse = res;
                    appendChatMessage('assistant', res.mensaje || 'Análisis completado.', res);

                    if (!res.es_conversacional) {
                        renderResults(res);
                        const hasRows = Array.isArray(res.data) && res.data.length > 0;
                        $btnExport.prop('disabled', !hasRows);
                        $btnExportPdf.prop('disabled', !hasRows);
                    } else {
                        renderConversationalState(res);
                    }
                } else {
                    const err = (res && res.error) ? res.error : 'No se pudo procesar la consulta.';
                    appendChatMessage('assistant', escapeHtml(err));
                    renderErrorPanel(err);
                }
            },
            error: function (xhr) {
                hideTyping();
                let msg = 'Error al procesar la consulta. Intenta nuevamente.';
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    msg = xhr.responseJSON.error;
                }
                appendChatMessage('assistant', escapeHtml(msg));
                renderErrorPanel(msg);
            }
        });
    }

    window.sendMessage = sendMessage;
    window.setQuery = function (q) {
        $chatInput.val(q);
        sendMessage(q);
    };

    $chatInput.on('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        } else if (e.key === 'Escape') {
            $acList.addClass('d-none');
        }
    });

    $btnSend.on('click', function () {
        sendMessage();
    });

    // ─── Autocompletado de Marcas / Clientes / Productos ──────────────────────
    $chatInput.on('input', function () {
        const val = $(this).val().trim();
        clearTimeout(acTimer);
        const lastWord = val.split(/\s+/).pop() || '';
        if (lastWord.length < 3) {
            $acList.addClass('d-none').empty();
            return;
        }
        acTimer = setTimeout(() => {
            $.post((window.baseUrl || '') + '/ajax-autocomplete-chat', {
                term: lastWord,
                _token: csrfToken()
            }, function (items) {
                if (!Array.isArray(items) || items.length === 0) {
                    $acList.addClass('d-none').empty();
                    return;
                }
                let html = '';
                items.slice(0, 8).forEach(it => {
                    html += `<div class="qai-ac-item" data-label="${escapeHtml(it.label)}">
                        <span>${escapeHtml(it.label)}</span>
                        <span class="qai-ac-type">${escapeHtml(it.type)}</span>
                    </div>`;
                });
                $acList.html(html).removeClass('d-none');
            });
        }, 260);
    });

    $(document).on('click', '.qai-ac-item', function () {
        const label = $(this).data('label');
        const words = $chatInput.val().trim().split(/\s+/);
        words.pop();
        words.push(`"${label}"`);
        $chatInput.val(words.join(' ') + ' ').focus();
        $acList.addClass('d-none').empty();
    });

    // ─── Burbujas del Chat ────────────────────────────────────────────────────
    function appendChatMessage(role, htmlText, responseData = null) {
        const isUser = role === 'user';
        const avatarCls = isUser ? 'user' : 'ai';
        const icon = isUser ? 'person' : 'auto_awesome';
        const bubbleCls = isUser ? 'user' : 'ai';

        let dataAttr = '';
        let cursor = '';
        let viewPill = '';

        if (!isUser && responseData && !responseData.es_conversacional && Array.isArray(responseData.data)) {
            const rid = 'res_' + (++msgCounter);
            responseRegistry[rid] = responseData;
            dataAttr = `data-rid="${rid}"`;
            cursor = 'cursor:pointer;';
            $('.qai-bubble.ai').removeClass('is-selected');
            viewPill = `<div class="qai-view-pill"><i class="material-symbols-outlined" style="font-size:14px">bar_chart</i> Ver tabla y gráfico (${responseData.data.length} filas)</div>`;
        }

        let feedbackHtml = '';
        if (!isUser && responseData && responseData.message_id) {
            const fb = responseData.feedback;
            const upCls = fb === 'up' ? 'active-up' : '';
            const dnCls = fb === 'down' ? 'active-down' : '';
            const lock = fb ? 'pointer-events:none;' : '';
            feedbackHtml = `
                <div class="qai-feedback" data-msg-id="${responseData.message_id}">
                    <button class="btn-feedback fb-up ${upCls}" style="${lock}" title="Cifra útil y exacta"><i class="material-symbols-outlined">thumb_up</i></button>
                    <button class="btn-feedback fb-down ${dnCls}" style="${lock}" title="Reportar observación"><i class="material-symbols-outlined">thumb_down</i></button>
                </div>`;
        }

        $chatMessages.append(`
            <div class="qai-msg ${isUser ? 'user' : ''}">
                <div class="qai-msg-avatar ${avatarCls}"><i class="material-symbols-outlined" style="font-size:16px">${icon}</i></div>
                <div class="qai-bubble-wrap">
                    <div class="qai-bubble ${bubbleCls} ${dataAttr ? 'is-selected' : ''}" ${dataAttr} style="${cursor}">
                        <div>${htmlText}</div>
                        ${viewPill}
                    </div>
                    ${feedbackHtml}
                </div>
            </div>
        `);
        $chatMessages.scrollTop($chatMessages[0].scrollHeight);
    }

    $(document).on('click', '.qai-bubble[data-rid]', function () {
        const rid = $(this).data('rid');
        const rd = responseRegistry[rid];
        if (!rd) return;
        $('.qai-bubble.ai').removeClass('is-selected');
        $(this).addClass('is-selected');
        currentResponse = rd;
        renderResults(rd);
        const hasRows = Array.isArray(rd.data) && rd.data.length > 0;
        $btnExport.prop('disabled', !hasRows);
        $btnExportPdf.prop('disabled', !hasRows);
    });

    $(document).on('click', '.btn-feedback', function (e) {
        e.stopPropagation();
        const $btn = $(this);
        const $wrap = $btn.closest('.qai-feedback');
        const msgId = $wrap.data('msg-id');
        const isUp = $btn.hasClass('fb-up');
        $wrap.find('.btn-feedback').css('pointer-events', 'none');
        $btn.addClass(isUp ? 'active-up' : 'active-down');

        $.post((window.baseUrl || '') + '/ajax-chat-feedback', {
            _token: csrfToken(),
            message_id: msgId,
            vote: isUp ? 'up' : 'down'
        });
    });

    function showTyping() {
        $chatMessages.append(`
            <div class="qai-msg" id="typing-indicator">
                <div class="qai-msg-avatar ai"><i class="material-symbols-outlined" style="font-size:16px">auto_awesome</i></div>
                <div class="qai-bubble-wrap">
                    <div class="qai-bubble ai"><div class="typing-dots"><span></span><span></span><span></span></div></div>
                </div>
            </div>
        `);
        $chatMessages.scrollTop($chatMessages[0].scrollHeight);
        $btnSend.prop('disabled', true);
    }

    function hideTyping() {
        $('#typing-indicator').remove();
        $btnSend.prop('disabled', false);
    }

    function showLoadingPanel() {
        $btnExport.prop('disabled', true);
        $btnExportPdf.prop('disabled', true);
        $resultsPanel.html(`
            <div class="d-flex flex-column align-items-center justify-content-center h-100 py-5">
                <div class="spinner-border mb-3" style="color:#d4af37;width:2.3rem;height:2.3rem;" role="status"></div>
                <div class="fw-bold" style="color:#0f172a;font-size:0.88rem;">Consultando modelo oficial en PostgreSQL...</div>
                <div class="text-muted" style="font-size:0.76rem;">Verificando Venta Neta, Margen Op. y Margen D.Gasto</div>
            </div>
        `);
    }

    function renderErrorPanel(msg) {
        $resultsPanel.html(`
            <div class="d-flex flex-column align-items-center justify-content-center h-100 py-5 text-center">
                <i class="material-symbols-outlined text-danger mb-2" style="font-size:40px">error_outline</i>
                <div class="fw-bold text-dark mb-1">No se pudo completar la consulta</div>
                <div class="text-muted small" style="max-width:420px">${escapeHtml(msg)}</div>
            </div>
        `);
    }

    function renderConversationalState(res) {
        const chips = (res.preguntas_sugeridas || []).map(q =>
            `<button class="qai-chip" onclick="setQuery('${escapeHtml(q).replace(/'/g, "\\'")}')">${escapeHtml(q)}</button>`
        ).join('');
        $resultsPanel.html(`
            <div class="qai-welcome">
                <h6 class="fw-bold text-dark mb-2">Consultas sugeridas para Gerencia</h6>
                <div class="d-flex flex-wrap justify-content-center gap-2 mt-2">${chips}</div>
            </div>
        `);
    }

    // ─── Formateo Determinístico de Celdas ────────────────────────────────────
    function formatCell(colKey, val, colMeta) {
        if (val === null || val === undefined || val === '') return '—';
        const k = String(colKey).toLowerCase();
        const type = colMeta ? colMeta.type : null;

        if (k === 'anio') return String(val).replace(/[,.]/g, '');
        if (k === 'mes') {
            const m = parseInt(val, 10);
            return MESES[m] ? `${m} - ${MESES[m]}` : String(val);
        }
        if (k === 'trimestre') return 'T' + val;

        const n = parseFloat(val);
        if (isNaN(n)) return escapeHtml(val);

        if (type === 'percent' || /(pct|porcentaje|variacion|crecimiento|participacion)/.test(k)) {
            return n.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
        }
        if (type === 'money' || /(venta|costo|margen|gasto|comision|precio|importe|soles)/.test(k)) {
            const dec = /precio_|_unit|_50kg/.test(k) ? 2 : 2;
            return 'S/ ' + n.toLocaleString('es-PE', { minimumFractionDigits: dec, maximumFractionDigits: dec });
        }
        if (type === 'decimal' || /(sacos|50kg|kilos|peso)/.test(k)) {
            return n.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        return Number.isInteger(n)
            ? n.toLocaleString('es-PE')
            : n.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function getColLabel(colKey, metaMap) {
        if (metaMap && metaMap[colKey] && metaMap[colKey].label) {
            return metaMap[colKey].label;
        }
        return colKey.replace(/_/g, ' ').toUpperCase();
    }

    // ─── Renderizado Ejecutivo del Panel Derecho ──────────────────────────────
    function renderResults(res) {
        $('#qai-report-title').text(res.titulo_reporte || 'Análisis Ejecutivo de Ventas y Márgenes');

        const rows = Array.isArray(res.data) ? res.data : [];
        const totals = res.totals || {};
        const metaMap = res.columns_meta || {};
        const filtros = Array.isArray(res.filtros_aplicados) ? res.filtros_aplicados : [];

        // 1. Cintilla de transparencia de filtros aplicados
        let filtrosHtml = '';
        if (filtros.length > 0) {
            filtrosHtml = `<div class="qai-applied-bar">
                <span class="text-muted fw-bold" style="font-size:0.7rem;text-transform:uppercase;letter-spacing:0.06em;">Criterios aplicados:</span>
                ${filtros.map(f => `<span class="qai-filter-pill">${escapeHtml(f)}</span>`).join('')}
            </div>`;
        }

        if (rows.length === 0) {
            const chipsEmpty = (res.preguntas_sugeridas || []).map(q =>
                `<button class="qai-chip" onclick="setQuery('${escapeHtml(q).replace(/'/g, "\\'")}')">${escapeHtml(q)}</button>`
            ).join('');
            $resultsPanel.html(`
                ${filtrosHtml}
                <div class="d-flex flex-column align-items-center justify-content-center py-5 text-center">
                    <i class="material-symbols-outlined text-muted mb-2" style="font-size:42px">search_off</i>
                    <h6 class="fw-bold text-dark">Sin registros para estos filtros</h6>
                    <p class="text-muted small mb-3">Prueba cambiando el año o revisando el criterio aplicado.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">${chipsEmpty}</div>
                </div>
            `);
            return;
        }

        // 2. KPI Cards Ejecutivas (desde totales verificados en PHP)
        const kpiCards = [];
        if (totals.venta_neta !== undefined) {
            kpiCards.push(`
                <div class="qai-kpi-box" style="--kpi-color:#0f172a">
                    <div class="qai-kpi-lbl"><span>Venta Neta</span></div>
                    <div class="qai-kpi-val">S/ ${Number(totals.venta_neta).toLocaleString('es-PE', { maximumFractionDigits: 0 })}</div>
                </div>`);
        } else if (totals.venta_bruta !== undefined) {
            kpiCards.push(`
                <div class="qai-kpi-box" style="--kpi-color:#0f172a">
                    <div class="qai-kpi-lbl"><span>Venta Bruta</span></div>
                    <div class="qai-kpi-val">S/ ${Number(totals.venta_bruta).toLocaleString('es-PE', { maximumFractionDigits: 0 })}</div>
                </div>`);
        }

        if (totals.margen_op !== undefined) {
            const pctOp = totals.pct_margen_op !== undefined ? `<span class="qai-kpi-pct">${Number(totals.pct_margen_op).toFixed(2)}%</span>` : '';
            kpiCards.push(`
                <div class="qai-kpi-box" style="--kpi-color:#d4af37">
                    <div class="qai-kpi-lbl"><span>Margen Op.</span>${pctOp}</div>
                    <div class="qai-kpi-val">S/ ${Number(totals.margen_op).toLocaleString('es-PE', { maximumFractionDigits: 0 })}</div>
                </div>`);
        }

        if (totals.margen_d_gasto !== undefined) {
            const pctDg = totals.pct_margen_d_gasto !== undefined ? `<span class="qai-kpi-pct">${Number(totals.pct_margen_d_gasto).toFixed(2)}%</span>` : '';
            kpiCards.push(`
                <div class="qai-kpi-box" style="--kpi-color:#059669">
                    <div class="qai-kpi-lbl"><span>Margen D.Gasto</span>${pctDg}</div>
                    <div class="qai-kpi-val">S/ ${Number(totals.margen_d_gasto).toLocaleString('es-PE', { maximumFractionDigits: 0 })}</div>
                </div>`);
        }

        if (totals.sacos_50kg !== undefined) {
            kpiCards.push(`
                <div class="qai-kpi-box" style="--kpi-color:#334155">
                    <div class="qai-kpi-lbl"><span>Volumen (50kg)</span></div>
                    <div class="qai-kpi-val">${Number(totals.sacos_50kg).toLocaleString('es-PE', { maximumFractionDigits: 0 })} <small class="fs-12 fw-normal text-muted">sacos</small></div>
                </div>`);
        }

        const kpiHtml = kpiCards.length ? `<div class="qai-kpi-grid">${kpiCards.join('')}</div>` : '';

        // 3. Insight Titular
        let insightHtml = '';
        if (res.insight_principal) {
            insightHtml = `
                <div class="qai-insight-card">
                    <i class="material-symbols-outlined">verified</i>
                    <div>
                        <div class="qai-insight-kicker">Hallazgo Ejecutivo Verificado</div>
                        <div class="qai-insight-headline">${escapeHtml(res.insight_principal)}</div>
                    </div>
                </div>`;
        }

        // 4. Gráfico (si hay > 1 fila y chart_type !== 'none')
        const showChart = rows.length > 1 && res.chart_type && res.chart_type !== 'none' && Array.isArray(res.labels) && res.labels.length > 1;
        const chartCanvasId = 'qai-chart-' + Date.now();
        const chartHtml = showChart ? `
            <div class="qai-chart-card">
                <div class="qai-chart-box">
                    <canvas id="${chartCanvasId}"></canvas>
                </div>
            </div>` : '';

        // 5. Tabla Ejecutiva + Fila TOTAL
        const cols = Object.keys(rows[0]);
        const theadHtml = cols.map((c, idx) => {
            const m = metaMap[c];
            const isRight = idx > 0 && m && m.type !== 'text' && m.type !== 'period';
            return `<th class="${isRight ? 'text-end' : 'text-start'}">${escapeHtml(getColLabel(c, metaMap))}</th>`;
        }).join('');

        const tbodyHtml = rows.map(r => {
            const tds = cols.map((c, idx) => {
                const m = metaMap[c];
                const isRight = idx > 0 && m && m.type !== 'text' && m.type !== 'period';
                const isBold = idx === 0 || c === 'margen_op' || c === 'margen_d_gasto';
                return `<td class="${isRight ? 'text-end' : 'text-start'} ${isBold ? 'fw-semibold' : ''}">${formatCell(c, r[c], m)}</td>`;
            }).join('');
            return `<tr>${tds}</tr>`;
        }).join('');

        let tfootHtml = '';
        if (rows.length > 1 && Object.keys(totals).length > 0) {
            const footTds = cols.map((c, idx) => {
                if (idx === 0) return `<td class="text-start">TOTAL (${rows.length})</td>`;
                if (totals[c] !== undefined) {
                    return `<td class="text-end">${formatCell(c, totals[c], metaMap[c])}</td>`;
                }
                return `<td class="text-end">—</td>`;
            }).join('');
            tfootHtml = `<tfoot><tr>${footTds}</tr></tfoot>`;
        }

        const tableHtml = `
            <div class="qai-table-card">
                <div class="qai-table-scroll">
                    <table class="qai-table">
                        <thead><tr>${theadHtml}</tr></thead>
                        <tbody>${tbodyHtml}</tbody>
                        ${tfootHtml}
                    </table>
                </div>
            </div>`;

        // 6. Sugerencias de seguimiento + SQL Auditado colapsable
        let sugHtml = '';
        if (Array.isArray(res.preguntas_sugeridas) && res.preguntas_sugeridas.length > 0) {
            const chips = res.preguntas_sugeridas.map(q =>
                `<button class="qai-chip" onclick="setQuery('${escapeHtml(q).replace(/'/g, "\\'")}')">${escapeHtml(q)}</button>`
            ).join('');
            sugHtml = `
                <div class="mt-2">
                    <div class="text-muted fw-bold mb-2" style="font-size:0.68rem;text-transform:uppercase;letter-spacing:0.08em;">Profundizar análisis:</div>
                    <div class="d-flex flex-wrap gap-2">${chips}</div>
                </div>`;
        }

        let sqlAuditHtml = '';
        if (res.sql_generado) {
            sqlAuditHtml = `
                <details class="qai-sql-details">
                    <summary><i class="material-symbols-outlined align-middle" style="font-size:14px">terminal</i> Ver consulta SQL auditada (${escapeHtml(res.provider || 'IA')})</summary>
                    <pre class="qai-sql-pre">${escapeHtml(res.sql_generado)}</pre>
                </details>`;
        }

        $resultsPanel.html(`
            ${filtrosHtml}
            ${kpiHtml}
            ${insightHtml}
            ${chartHtml}
            ${tableHtml}
            ${sugHtml}
            ${sqlAuditHtml}
        `);

        if (showChart) {
            renderQuipuChart(chartCanvasId, res);
        }
    }

    // ─── Renderizador Chart.js con Paleta Ejecutiva QUIPU ─────────────────────
    function renderQuipuChart(canvasId, res) {
        const el = document.getElementById(canvasId);
        if (!el) return;

        if (activeChartInstance) {
            activeChartInstance.destroy();
            activeChartInstance = null;
        }

        const rawType = res.chart_type || 'bar';
        const isHorizontal = rawType === 'bar_horizontal';
        const isDoughnut = rawType === 'doughnut' || rawType === 'pie';
        const chartJsType = isHorizontal ? 'bar' : (rawType === 'pie' ? 'doughnut' : rawType);

        const labels = (res.labels || []).slice(0, 20);
        const rawDatasets = Array.isArray(res.datasets) && res.datasets.length > 0
            ? res.datasets
            : [{ label: res.value_col || 'Valor', data: res.values || [], color: '#0f172a' }];

        const datasets = rawDatasets.map((ds, idx) => {
            const sliceData = (ds.data || []).slice(0, 20);
            const baseColor = ds.color || QUIPU_PALETTE[idx % QUIPU_PALETTE.length];

            if (isDoughnut) {
                return {
                    label: ds.label,
                    data: sliceData,
                    backgroundColor: QUIPU_PALETTE,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                };
            }

            if (chartJsType === 'line') {
                return {
                    label: ds.label,
                    data: sliceData,
                    borderColor: baseColor,
                    backgroundColor: baseColor + '1A',
                    borderWidth: 2.5,
                    pointRadius: 3.5,
                    pointBackgroundColor: baseColor,
                    tension: 0.32,
                    fill: idx === 0 && rawDatasets.length === 1
                };
            }

            return {
                label: ds.label,
                data: sliceData,
                backgroundColor: rawDatasets.length === 1 && !isHorizontal ? '#0f172a' : baseColor,
                borderRadius: 5,
                maxBarThickness: 34
            };
        });

        activeChartInstance = new Chart(el, {
            type: chartJsType,
            data: { labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: isHorizontal ? 'y' : 'x',
                plugins: {
                    legend: {
                        display: datasets.length > 1 || isDoughnut,
                        position: 'top',
                        labels: { font: { family: 'Inter', size: 11, weight: '600' }, boxWidth: 12 }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#f3d179',
                        bodyColor: '#f8fafc',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function (ctx) {
                                const v = Number(ctx.raw || 0);
                                const lbl = ctx.dataset.label || '';
                                const prefix = /S\/|Venta|Margen|Costo|Gasto/i.test(lbl) ? 'S/ ' : '';
                                return `${lbl}: ${prefix}${v.toLocaleString('es-PE', { maximumFractionDigits: 2 })}`;
                            }
                        }
                    }
                },
                scales: isDoughnut ? {} : {
                    x: {
                        grid: { display: isHorizontal, color: '#f1f5f9' },
                        ticks: { font: { family: 'Inter', size: 10.5 }, maxRotation: 35 }
                    },
                    y: {
                        grid: { display: !isHorizontal, color: '#f1f5f9' },
                        ticks: {
                            font: { family: 'Inter', size: 10.5 },
                            callback: function (val) {
                                if (isHorizontal) return this.getLabelForValue(val);
                                const num = Number(val);
                                if (Math.abs(num) >= 1000000) return (num / 1000000).toFixed(1) + 'M';
                                if (Math.abs(num) >= 1000) return (num / 1000).toFixed(0) + 'k';
                                return num;
                            }
                        }
                    }
                }
            }
        });
    }

    // ─── Exportar a Excel/CSV (incluye fila TOTAL verificada) ─────────────────
    $btnExport.on('click', function () {
        if (!currentResponse || !Array.isArray(currentResponse.data) || !currentResponse.data.length) return;
        const rows = currentResponse.data;
        const totals = currentResponse.totals || {};
        const metaMap = currentResponse.columns_meta || {};
        const cols = Object.keys(rows[0]);

        let csv = '\uFEFF' + cols.map(c => getColLabel(c, metaMap)).join(';') + '\n';
        rows.forEach(r => {
            csv += cols.map(c => {
                const v = r[c];
                if (c === 'mes' && MESES[parseInt(v, 10)]) return MESES[parseInt(v, 10)];
                return (v === null || v === undefined) ? '' : String(v).replace(/;/g, ',');
            }).join(';') + '\n';
        });

        if (rows.length > 1 && Object.keys(totals).length > 0) {
            csv += cols.map((c, idx) => {
                if (idx === 0) return 'TOTAL';
                return totals[c] !== undefined ? String(totals[c]) : '';
            }).join(';') + '\n';
        }

        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `quipu_gerencia_${Date.now()}.csv`;
        link.click();
    });

    $btnExportPdf.on('click', function () {
        if (!currentResponse) return;
        const element = document.getElementById('results-panel');
        const opt = {
            margin: 0.35,
            filename: `quipu_reporte_ia_${Date.now()}.pdf`,
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: { scale: 2, backgroundColor: '#f8fafc' },
            jsPDF: { unit: 'in', format: 'a4', orientation: 'landscape' }
        };
        $btnExportPdf.prop('disabled', true);
        html2pdf().set(opt).from(element).save().then(() => {
            $btnExportPdf.prop('disabled', false);
        });
    });

    // ─── Nueva Conversación / Historial / Sincronizar ─────────────────────────
    const $ncModal = $('#modal-confirmar-nueva');
    $(document).on('click', '#btn-nueva-conversacion', () => $ncModal.addClass('show'));
    $(document).on('click', '#btn-nc-cancelar', () => $ncModal.removeClass('show'));
    $ncModal.on('click', function (e) { if (e.target === this) $ncModal.removeClass('show'); });

    $(document).on('click', '#btn-nc-confirmar', function () {
        $ncModal.removeClass('show');
        currentSessionId = null;
        currentResponse = null;
        $chatMessages.empty();
        $btnExport.prop('disabled', true);
        $btnExportPdf.prop('disabled', true);
        appendChatMessage('assistant', 'Nueva sesión iniciada. ¿Qué indicador de ventas o márgenes revisamos?');
        loadAlertas();
    });

    $(document).on('click', '#btn-sync-ai-view', function () {
        const $btn = $(this);
        $btn.prop('disabled', true);
        $('#qai-sync-label').text('Sincronizando vista oficial...');
        $.post((window.baseUrl || '') + '/ajax-sincronizar-asistente-ventas', { _token: csrfToken() })
            .done(function (res) {
                if (res && res.success) {
                    $('#qai-sync-label').text('Datos al: ' + (res.max_fecha || 'Actualizado'));
                    appendChatMessage('assistant', '✅ Vista oficial <b>mv_quipu_ventas_gerencia</b> sincronizada con las últimas operaciones.');
                }
            })
            .fail(function () {
                $('#qai-sync-label').text('Error al sincronizar');
            })
            .always(function () {
                $btn.prop('disabled', false);
            });
    });

    $(document).on('click', '#btn-load-history', function () {
        $.post((window.baseUrl || '') + '/ajax-listar-sesiones-chat', { _token: csrfToken() }, function (res) {
            if (!res.sesiones || !res.sesiones.length) {
                appendChatMessage('assistant', 'Aún no tienes sesiones guardadas en tu historial.');
                return;
            }
            let html = '<div class="d-flex flex-column gap-1 mt-1">';
            res.sesiones.forEach(s => {
                html += `<div class="alert-card" onclick="window.loadSession(${s.id})">
                    <div class="alert-card-title">${escapeHtml(s.titulo)}</div>
                    <div class="alert-card-detail">${escapeHtml(s.created_at)} &middot; ${s.total_mensajes} mensajes</div>
                </div>`;
            });
            html += '</div>';
            appendChatMessage('assistant', '📂 Selecciona una conversación anterior para restaurarla:' + html);
        });
    });

    window.loadSession = function (sessionId) {
        $.post((window.baseUrl || '') + '/ajax-cargar-sesion-chat', {
            session_id: sessionId,
            _token: csrfToken()
        }, function (res) {
            $chatMessages.empty();
            currentSessionId = res.session_id;
            let lastValid = null;

            (res.mensajes || []).forEach(m => {
                if (m.role === 'assistant') {
                    const rd = m.response_data || {};
                    rd.message_id = m.id;
                    rd.feedback = m.feedback;
                    appendChatMessage('assistant', m.content, rd);
                    if (Array.isArray(rd.data) && rd.data.length > 0) lastValid = rd;
                } else {
                    appendChatMessage('user', escapeHtml(m.content));
                }
            });

            if (lastValid) {
                currentResponse = lastValid;
                renderResults(lastValid);
                $btnExport.prop('disabled', false);
                $btnExportPdf.prop('disabled', false);
            }
        });
    };

    // ─── Carga inicial de Filtros y Alertas Ejecutivas ────────────────────────
    function loadFiltros() {
        $.post((window.baseUrl || '') + '/ajax-filtros-chat', { _token: csrfToken() }, function (res) {
            const $anio = $('#filtro-anio');
            const $emp = $('#filtro-empresa');
            const $tc = $('#filtro-tipo-cliente');

            (res.anios || []).forEach(a => {
                $anio.append(`<option value="${a}">📅 Año: ${a}</option>`);
            });
            (res.empresas || []).forEach(e => {
                $emp.append(`<option value="${escapeHtml(e)}">🏢 ${escapeHtml(e)}</option>`);
            });
            (res.tipos_cliente || []).forEach(t => {
                if (t !== 'TERCERO') {
                    $tc.append(`<option value="${escapeHtml(t)}">🤝 Cliente: ${escapeHtml(t)}</option>`);
                }
            });

            if (res.max_fecha) {
                $('#qai-sync-label').text(`Datos al ${res.max_fecha} · Sync diario 06:45 AM`);
                $('#qai-data-freshness').text(`Corte BD: ${res.max_fecha}`);
            }
        });
    }

    function loadAlertas() {
        $.post((window.baseUrl || '') + '/ajax-alertas-chat', { _token: csrfToken() }, function (res) {
            if (!res.alertas || !res.alertas.length) return;
            let html = '<div class="d-flex flex-column gap-2 mt-2">';
            res.alertas.forEach(a => {
                const q = escapeHtml(a.query || '').replace(/'/g, "\\'");
                html += `<div class="alert-card ${a.tipo === 'positiva' ? 'positiva' : ''}" onclick="window.setQuery('${q}')">
                    <div class="alert-card-title">${escapeHtml(a.titulo)}</div>
                    <div class="alert-card-detail">${escapeHtml(a.detalle)}</div>
                </div>`;
            });
            html += '</div>';
            appendChatMessage('assistant', 'Resumen rápido verificado al corte de hoy (clic para desglosar):' + html);
        });
    }

    loadFiltros();
    loadAlertas();
});
