@extends('layouts.app')
@section('title', 'QUIPU - Asistente Gerencial IA')
@section('breadcrumb')
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <style>
        :root {
            --qai-navy-950: #09101f;
            --qai-navy-900: #0f172a;
            --qai-navy-800: #162238;
            --qai-gold: #d4af37;
            --qai-gold-light: #f3d179;
            --qai-emerald: #059669;
            --qai-border-dark: rgba(212, 175, 55, 0.18);
            --qai-surface: #f8fafc;
            --qai-card: #ffffff;
            --qai-border: #e2e8f0;
            --qai-text: #0f172a;
            --qai-muted: #64748b;
        }

        .qai-shell {
            display: flex;
            height: calc(100vh - 128px);
            min-height: 600px;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid var(--qai-border);
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.12);
            background: var(--qai-card);
        }

        /* ═══ PANEL IZQUIERDO: CONVERSACIÓN ═══ */
        .qai-chat-panel {
            width: 39%;
            min-width: 350px;
            max-width: 500px;
            display: flex;
            flex-direction: column;
            background: linear-gradient(180deg, #0b1222 0%, #0f172a 100%);
            border-right: 1px solid var(--qai-border-dark);
            color: #e2e8f0;
        }

        .qai-chat-header {
            padding: 14px 18px;
            background: rgba(9, 16, 31, 0.72);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .qai-logo-badge {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #ffffff;
            border: 1.5px solid var(--qai-gold);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.22);
        }

        .qai-logo-badge img {
            width: 26px;
            height: 26px;
            object-fit: contain;
        }

        .qai-title {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 0.96rem;
            color: #ffffff;
            letter-spacing: 0.04em;
            line-height: 1.15;
        }

        .qai-subtitle {
            font-size: 0.71rem;
            color: #94a3b8;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 2px;
        }

        .qai-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 8px rgba(16, 185, 129, 0.8);
        }

        .qai-hdr-btn {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #cbd5e1;
            border-radius: 8px;
            padding: 5px 9px;
            font-size: 0.73rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .qai-hdr-btn:hover {
            background: rgba(212, 175, 55, 0.18);
            border-color: var(--qai-gold);
            color: var(--qai-gold-light);
        }

        .qai-hdr-btn i {
            font-size: 15px;
        }

        /* Mensajes */
        .qai-messages {
            flex: 1;
            overflow-y: auto;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 13px;
            scrollbar-width: thin;
            scrollbar-color: rgba(148, 163, 184, 0.3) transparent;
        }

        .qai-msg {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            position: relative;
        }

        .qai-msg.user {
            flex-direction: row-reverse;
        }

        .qai-msg-avatar {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 15px;
        }

        .qai-msg-avatar.ai {
            background: rgba(212, 175, 55, 0.16);
            border: 1px solid rgba(212, 175, 55, 0.4);
            color: var(--qai-gold-light);
        }

        .qai-msg-avatar.user {
            background: rgba(255, 255, 255, 0.12);
            color: #f8fafc;
        }

        .qai-bubble-wrap {
            max-width: 84%;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .qai-bubble {
            padding: 10px 13px;
            border-radius: 12px;
            font-size: 0.82rem;
            line-height: 1.5;
            word-break: break-word;
        }

        .qai-bubble.ai {
            background: #162238;
            border: 1px solid rgba(148, 163, 184, 0.16);
            color: #e2e8f0;
            border-top-left-radius: 3px;
        }

        .qai-bubble.ai[data-rid]:hover {
            border-color: var(--qai-gold);
        }

        .qai-bubble.ai.is-selected {
            border-color: var(--qai-gold);
            box-shadow: 0 0 0 1px rgba(212, 175, 55, 0.35);
        }

        .qai-bubble.user {
            background: linear-gradient(135deg, #c99e2c 0%, #b5891c 100%);
            color: #09101f;
            font-weight: 600;
            border-top-right-radius: 3px;
        }

        .qai-bubble ul {
            padding-left: 1.1rem;
            margin: 0.35rem 0 0;
        }

        .qai-view-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-top: 6px;
            font-size: 0.69rem;
            font-weight: 600;
            color: var(--qai-gold-light);
            opacity: 0.9;
        }

        .qai-feedback {
            display: flex;
            gap: 6px;
            padding-left: 2px;
        }

        .btn-feedback {
            background: transparent;
            border: none;
            color: #64748b;
            padding: 2px 4px;
            cursor: pointer;
            border-radius: 4px;
            transition: color 0.15s;
        }

        .btn-feedback i { font-size: 14px; }
        .btn-feedback:hover { color: #cbd5e1; }
        .btn-feedback.active-up { color: #10b981; }
        .btn-feedback.active-down { color: #ef4444; }

        /* Alertas proactivas */
        .alert-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-left: 3px solid var(--qai-gold);
            border-radius: 10px;
            padding: 9px 12px;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .alert-card:hover {
            background: rgba(212, 175, 55, 0.1);
            border-color: var(--qai-gold);
        }

        .alert-card.positiva { border-left-color: #10b981; }
        .alert-card-title { font-size: 0.78rem; font-weight: 700; color: #f8fafc; }
        .alert-card-detail { font-size: 0.71rem; color: #94a3b8; margin-top: 2px; }

        /* Barra de filtros fijos */
        .qai-filter-bar {
            padding: 8px 14px;
            background: rgba(9, 16, 31, 0.65);
            border-top: 1px solid rgba(255, 255, 255, 0.07);
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .qai-filter-select {
            background: #162238;
            border: 1px solid rgba(148, 163, 184, 0.24);
            border-radius: 7px;
            color: #e2e8f0;
            font-size: 0.72rem;
            padding: 4px 8px;
            outline: none;
            max-width: 155px;
        }

        .qai-filter-select:focus {
            border-color: var(--qai-gold);
        }

        /* Input */
        .qai-input-wrap {
            padding: 12px 14px;
            background: #09101f;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            position: relative;
        }

        .qai-input-row {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .qai-input {
            flex: 1;
            background: #162238;
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 10px;
            padding: 10px 13px;
            color: #ffffff;
            font-size: 0.83rem;
            outline: none;
            transition: border-color 0.2s;
        }

        .qai-input::placeholder { color: #64748b; }
        .qai-input:focus { border-color: var(--qai-gold); }

        .qai-send-btn {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, #d4af37 0%, #b58d24 100%);
            color: #09101f;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.15s, opacity 0.15s;
            flex-shrink: 0;
        }

        .qai-send-btn:hover { transform: translateY(-1px); opacity: 0.95; }
        .qai-send-btn:disabled { opacity: 0.45; cursor: not-allowed; }

        .qai-input-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 7px;
            font-size: 0.69rem;
            color: #64748b;
        }

        .qai-input-meta a {
            color: var(--qai-gold-light);
            text-decoration: none;
            cursor: pointer;
        }

        /* Autocomplete */
        .qai-autocomplete {
            position: absolute;
            bottom: 100%;
            left: 14px;
            right: 14px;
            background: #162238;
            border: 1px solid rgba(212, 175, 55, 0.4);
            border-radius: 10px;
            margin-bottom: 4px;
            max-height: 190px;
            overflow-y: auto;
            z-index: 50;
            box-shadow: 0 -10px 25px rgba(0, 0, 0, 0.4);
        }

        .qai-ac-item {
            padding: 7px 12px;
            font-size: 0.76rem;
            color: #e2e8f0;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .qai-ac-item:hover { background: rgba(212, 175, 55, 0.16); }
        .qai-ac-type { font-size: 0.65rem; text-transform: uppercase; color: var(--qai-gold-light); font-weight: 700; }

        /* Typing dots */
        .typing-dots { display: inline-flex; gap: 4px; padding: 3px 2px; }
        .typing-dots span {
            width: 6px; height: 6px; border-radius: 50%;
            background: var(--qai-gold-light);
            animation: qaiBounce 1.2s infinite ease-in-out;
        }
        .typing-dots span:nth-child(2) { animation-delay: 0.15s; }
        .typing-dots span:nth-child(3) { animation-delay: 0.3s; }
        @keyframes qaiBounce {
            0%, 80%, 100% { transform: scale(0.6); opacity: 0.4; }
            40% { transform: scale(1); opacity: 1; }
        }

        /* ═══ PANEL DERECHO: RESULTADOS AUDITADOS ═══ */
        .qai-results-wrap {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: var(--qai-surface);
            overflow: hidden;
        }

        .qai-results-header {
            padding: 12px 20px;
            background: #ffffff;
            border-bottom: 1px solid var(--qai-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .qai-results-title {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 0.96rem;
            color: var(--qai-text);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .qai-btn-export {
            border-radius: 8px;
            padding: 5px 12px;
            font-size: 0.74rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: all 0.18s;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
        }

        .qai-btn-export.excel {
            border-color: #059669;
            color: #059669;
        }
        .qai-btn-export.excel:hover:not(:disabled) {
            background: #059669;
            color: #ffffff;
        }

        .qai-btn-export.pdf {
            border-color: #0f172a;
            color: #0f172a;
        }
        .qai-btn-export.pdf:hover:not(:disabled) {
            background: #0f172a;
            color: var(--qai-gold-light);
        }

        .qai-btn-export:disabled {
            opacity: 0.38;
            cursor: not-allowed;
        }

        #results-panel {
            flex: 1;
            overflow-y: auto;
            padding: 18px 22px;
        }

        /* Cintilla de filtros aplicados */
        .qai-applied-bar {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 14px;
        }

        .qai-filter-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 999px;
            background: #0f172a;
            color: var(--qai-gold-light);
            font-size: 0.71rem;
            font-weight: 600;
            letter-spacing: 0.02em;
        }

        /* KPI Strip Ejecutivo (Ambos Márgenes + Venta Neta + Sacos) */
        .qai-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 12px;
            margin-bottom: 14px;
        }

        .qai-kpi-box {
            background: #ffffff;
            border: 1px solid var(--qai-border);
            border-top: 3px solid var(--kpi-color, #0f172a);
            border-radius: 12px;
            padding: 12px 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }

        .qai-kpi-lbl {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .qai-kpi-val {
            font-family: 'Outfit', sans-serif;
            font-size: 1.25rem;
            font-weight: 700;
            color: #0f172a;
            margin-top: 4px;
            font-variant-numeric: tabular-nums;
        }

        .qai-kpi-pct {
            font-size: 0.71rem;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 999px;
            background: rgba(5, 150, 105, 0.12);
            color: #047857;
        }

        /* Insight Card */
        .qai-insight-card {
            background: linear-gradient(135deg, #0f172a 0%, #172542 100%);
            border: 1px solid rgba(212, 175, 55, 0.35);
            border-radius: 12px;
            padding: 13px 16px;
            color: #f8fafc;
            margin-bottom: 14px;
            display: flex;
            align-items: flex-start;
            gap: 11px;
        }

        .qai-insight-card i {
            color: var(--qai-gold-light);
            font-size: 20px;
            margin-top: 1px;
        }

        .qai-insight-kicker {
            font-size: 0.66rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            color: var(--qai-gold-light);
        }

        .qai-insight-headline {
            font-size: 0.86rem;
            font-weight: 600;
            color: #ffffff;
            margin-top: 2px;
        }

        /* Gráfico */
        .qai-chart-card {
            background: #ffffff;
            border: 1px solid var(--qai-border);
            border-radius: 12px;
            padding: 15px 18px;
            margin-bottom: 14px;
        }

        .qai-chart-box {
            height: 280px;
            position: relative;
        }

        /* Tabla Ejecutiva con Total Verificado */
        .qai-table-card {
            background: #ffffff;
            border: 1px solid var(--qai-border);
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 14px;
        }

        .qai-table-scroll {
            max-height: 410px;
            overflow: auto;
        }

        .qai-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.78rem;
        }

        .qai-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: #0f172a !important;
            color: #f8fafc !important;
            font-weight: 700;
            font-size: 0.69rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 10px 12px;
            border-bottom: 2px solid var(--qai-gold) !important;
            white-space: nowrap;
        }

        .qai-table tbody td {
            padding: 8px 12px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .qai-table tbody tr:hover td {
            background: #f8fafc;
        }

        .qai-table tfoot td {
            position: sticky;
            bottom: 0;
            z-index: 2;
            background: #0f172a !important;
            color: var(--qai-gold-light) !important;
            font-weight: 700;
            padding: 10px 12px;
            border-top: 2px solid var(--qai-gold) !important;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        /* Sugerencias y Auditoría SQL */
        .qai-chip {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 999px;
            padding: 5px 13px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #0f172a;
            cursor: pointer;
            transition: all 0.16s;
        }

        .qai-chip:hover {
            background: #0f172a;
            border-color: #0f172a;
            color: var(--qai-gold-light);
        }

        .qai-sql-details {
            margin-top: 12px;
            font-size: 0.73rem;
            color: #64748b;
        }

        .qai-sql-details summary {
            cursor: pointer;
            font-weight: 600;
            user-select: none;
        }

        .qai-sql-pre {
            margin-top: 6px;
            padding: 10px 12px;
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 8px;
            font-size: 0.72rem;
            overflow-x: auto;
            white-space: pre-wrap;
        }

        /* Welcome */
        .qai-welcome {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100%;
            text-align: center;
            padding: 24px;
        }

        .qai-welcome-emblem {
            width: 68px;
            height: 68px;
            border-radius: 18px;
            background: #ffffff;
            border: 2px solid var(--qai-gold);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
        }

        .qai-welcome-emblem img {
            width: 46px;
            height: 46px;
            object-fit: contain;
        }

        .qai-examples-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            max-width: 540px;
            width: 100%;
            margin-top: 18px;
        }

        .qai-ex-card {
            background: #ffffff;
            border: 1px solid var(--qai-border);
            border-radius: 11px;
            padding: 11px 14px;
            text-align: left;
            cursor: pointer;
            transition: all 0.18s;
        }

        .qai-ex-card:hover {
            border-color: var(--qai-gold);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
        }

        .qai-ex-cat {
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #b58d24;
            margin-bottom: 3px;
        }

        .qai-ex-txt {
            font-size: 0.79rem;
            font-weight: 600;
            color: #0f172a;
            line-height: 1.35;
        }

        .qai-results-footer {
            padding: 8px 20px;
            background: #ffffff;
            border-top: 1px solid var(--qai-border);
            font-size: 0.72rem;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }

        /* Modal confirmación nueva conversación */
        .nc-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(9, 16, 31, 0.6);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 99999;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease;
        }
        .nc-backdrop.show { opacity: 1; pointer-events: all; }
        .nc-card {
            background: #0f172a;
            border: 1px solid rgba(212, 175, 55, 0.45);
            border-radius: 18px;
            padding: 26px;
            max-width: 360px;
            width: 90%;
            text-align: center;
            color: #f8fafc;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.5);
        }

        @media (max-width: 992px) {
            .qai-shell { flex-direction: column; height: auto; }
            .qai-chat-panel { width: 100%; max-width: 100%; height: 520px; }
            .qai-examples-grid { grid-template-columns: 1fr; }
        }
    </style>
@endpush

@section('content')
    <div class="qai-shell">
        {{-- ══════════════ PANEL IZQUIERDO: CHAT GERENCIAL ══════════════ --}}
        <div class="qai-chat-panel">
            <div class="qai-chat-header">
                <div class="d-flex align-items-center gap-2">
                    <div class="qai-logo-badge">
                        <img src="{{ asset('assets/images/quipu/logo.png?v=' . $version) }}" alt="QUIPU">
                    </div>
                    <div>
                        <div class="qai-title">QUIPU IA &middot; Ventas y Márgenes</div>
                        <div class="qai-subtitle">
                            <span class="qai-dot"></span>
                            <span id="qai-sync-label">Fuente oficial conciliada (Sync 06:45 AM)</span>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-1 align-items-center">
                    <button class="qai-hdr-btn" id="btn-nueva-conversacion" title="Nueva conversación">
                        <i class="material-symbols-outlined">add_comment</i> Nueva
                    </button>
                    <button class="qai-hdr-btn" id="btn-load-history" title="Historial de consultas">
                        <i class="material-symbols-outlined">history</i>
                    </button>
                    <button class="qai-hdr-btn" id="btn-sync-ai-view" title="Sincronizar datos ahora">
                        <i class="material-symbols-outlined">sync</i>
                    </button>
                    <button class="qai-hdr-btn" data-bs-toggle="modal" data-bs-target="#modalDataGuide" title="Diccionario Gerencial">
                        <i class="material-symbols-outlined">database</i>
                    </button>
                </div>
            </div>

            <div class="qai-messages" id="chat-messages">
                <div class="qai-msg">
                    <div class="qai-msg-avatar ai"><i class="material-symbols-outlined" style="font-size:16px">auto_awesome</i></div>
                    <div class="qai-bubble-wrap">
                        <div class="qai-bubble ai">
                            Bienvenido al <b>Asistente Gerencial QUIPU</b>.<br>
                            Consulto directamente el modelo oficial de tus <b>16 reportes de Ventas, Costos y Márgenes</b>, mostrando siempre <b>Margen Op.</b> y <b>Margen D.Gasto</b> verificados.
                        </div>
                    </div>
                </div>
            </div>

            {{-- Barra de Filtros Fijos --}}
            <div class="qai-filter-bar" id="filter-bar">
                <i class="material-symbols-outlined" style="font-size:16px;color:#d4af37">tune</i>
                <select id="filtro-anio" class="qai-filter-select" title="Filtrar año fijo">
                    <option value="todos">📅 Año: Automático</option>
                </select>
                <select id="filtro-tipo-cliente" class="qai-filter-select" title="Tipo de cliente">
                    <option value="TERCERO" selected>🤝 Cliente: TERCERO</option>
                    <option value="todos">🌐 Todos los clientes</option>
                </select>
                <select id="filtro-empresa" class="qai-filter-select" title="Empresa">
                    <option value="todas">🏢 Todas las empresas</option>
                </select>
            </div>

            {{-- Input --}}
            <div class="qai-input-wrap">
                <div id="autocomplete-list" class="qai-autocomplete d-none"></div>
                <div class="qai-input-row">
                    <input type="text" id="chat-input" class="qai-input"
                        placeholder="Pregunta por ventas, marcas, márgenes, jefes de venta, clientes..." autocomplete="off">
                    <button class="qai-send-btn" id="btn-send" title="Enviar consulta">
                        <i class="material-symbols-outlined">send</i>
                    </button>
                </div>
                <div class="qai-input-meta">
                    <span>Motor en 2 Etapas (Cero Alucinaciones) &middot; 16 Reportes Conciliados</span>
                    <a data-bs-toggle="modal" data-bs-target="#modalDataGuide">Ver métricas disponibles</a>
                </div>
            </div>
        </div>

        {{-- ══════════════ PANEL DERECHO: ANÁLISIS EJECUTIVO ══════════════ --}}
        <div class="qai-results-wrap">
            <div class="qai-results-header">
                <div class="qai-results-title">
                    <i class="material-symbols-outlined" style="color:#b58d24">monitoring</i>
                    <span id="qai-report-title">Panel de Análisis Gerencial</span>
                </div>
                <div class="d-flex gap-2">
                    <button class="qai-btn-export pdf" id="btn-export-pdf" disabled>
                        <i class="material-symbols-outlined" style="font-size:16px">picture_as_pdf</i> PDF
                    </button>
                    <button class="qai-btn-export excel" id="btn-export" disabled>
                        <i class="material-symbols-outlined" style="font-size:16px">download</i> EXCEL / CSV
                    </button>
                </div>
            </div>

            <div id="results-panel">
                <div class="qai-welcome">
                    <div class="qai-welcome-emblem">
                        <img src="{{ asset('assets/images/quipu/logo.png?v=' . $version) }}" alt="QUIPU">
                    </div>
                    <h5 class="fw-bold mb-1" style="color:#0f172a;font-family:'Outfit',sans-serif;">Inteligencia Comercial y Rentabilidad</h5>
                    <p class="text-muted mb-0" style="font-size:0.84rem;max-width:440px;">
                        Cifras conciliadas con tus reportes oficiales de Margen Acumulado, Resumen Margen, Marcas, Clientes, Jefes de Venta y Pacas.
                    </p>

                    <div class="qai-examples-grid">
                        <div class="qai-ex-card" onclick="setQuery('Resumen mensual de ventas y ambos márgenes este año')">
                            <div class="qai-ex-cat">📅 Resumen Margen</div>
                            <div class="qai-ex-txt">Resumen mensual de ventas, Margen Op. y Margen D.Gasto este año</div>
                        </div>
                        <div class="qai-ex-card" onclick="setQuery('Top 10 marcas por Venta Neta y ambos márgenes este año')">
                            <div class="qai-ex-cat">🏷️ Margen por Marca</div>
                            <div class="qai-ex-txt">Top 10 marcas por Venta Neta, Margen Op. y Margen D.Gasto</div>
                        </div>
                        <div class="qai-ex-card" onclick="setQuery('Ranking de Jefes de Venta por Venta Neta y ambos márgenes este año')">
                            <div class="qai-ex-cat">👔 Jefes de Venta</div>
                            <div class="qai-ex-txt">Ranking de Jefes de Venta con ambos márgenes y volumen 50kg</div>
                        </div>
                        <div class="qai-ex-card" onclick="setQuery('Comparar mercado MODERNO vs TRADICIONAL en ventas y márgenes este año')">
                            <div class="qai-ex-cat">⚖️ Marca Mercado</div>
                            <div class="qai-ex-txt">Comparativa Mercado Moderno vs Tradicional con márgenes</div>
                        </div>
                        <div class="qai-ex-card" onclick="setQuery('Top 10 clientes con mayor Margen D.Gasto este año')">
                            <div class="qai-ex-cat">🏆 Clientes Rentables</div>
                            <div class="qai-ex-txt">Top 10 clientes con mayor Margen Después de Gastos</div>
                        </div>
                        <div class="qai-ex-card" onclick="setQuery('Ventas y márgenes de Pacas y Cáscaras por producto este año')">
                            <div class="qai-ex-cat">🌾 Pacas y Cascarilla</div>
                            <div class="qai-ex-txt">Rentabilidad de Pacas y Cáscaras desglosada por producto</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="qai-results-footer">
                <div>
                    <i class="material-symbols-outlined align-middle" style="font-size:15px;color:#059669">verified</i>
                    Regla por defecto: <strong>Cliente TERCERO</strong> &middot; <strong>Producto Terminado</strong> (incluye ambos márgenes: <strong>Margen Op.</strong> y <strong>Margen D.Gasto</strong>).
                </div>
                <div id="qai-data-freshness" class="fw-semibold"></div>
            </div>
        </div>
    </div>

    <input type="hidden" id="token" value="{{ csrf_token() }}">

    {{-- MODAL MANUAL DE USO Y DICCIONARIO OFICIAL DE LA VISTA --}}
    <div class="modal fade" id="modalDataGuide" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0" style="background:linear-gradient(135deg,#09101f,#0f172a)">
                    <h5 class="modal-title fw-bold text-white" style="font-family:'Outfit',sans-serif;">
                        <i class="material-symbols-outlined align-middle me-2" style="color:#d4af37">menu_book</i>
                        Manual de Uso y Diccionario de <code>mv_quipu_ventas_gerencia</code>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" style="font-size:0.83rem;">
                    <ul class="nav nav-pills mb-3 gap-2" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-manual-uso" type="button"
                                style="font-size:0.8rem;">
                                <i class="material-symbols-outlined align-middle me-1" style="font-size:16px">touch_app</i>
                                Manual de Uso y Botones
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-campos-vista" type="button"
                                style="font-size:0.8rem;">
                                <i class="material-symbols-outlined align-middle me-1" style="font-size:16px">database</i>
                                Campos de la Vista (mv_quipu_ventas_gerencia)
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{-- TAB 1: MANUAL DE USO Y BOTONES --}}
                        <div class="tab-pane fade show active" id="tab-manual-uso">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="p-3 rounded-3 border bg-light h-100">
                                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-2">Botones de la Cabecera (Panel Izquierdo)</h6>
                                        <ul class="list-unstyled mb-0">
                                            <li class="mb-2"><strong>+ Nueva:</strong> Limpia el chat y abre una sesión nueva desde cero (tus conversaciones previas siguen guardadas en Historial).</li>
                                            <li class="mb-2"><strong>Historial (<i class="material-symbols-outlined align-middle" style="font-size:15px">history</i>):</strong> Muestra tus últimas 25 conversaciones guardadas. Al hacer clic en una, restaura mensajes, gráficos y tablas.</li>
                                            <li class="mb-2"><strong>Sincronizar (<i class="material-symbols-outlined align-middle" style="font-size:15px">sync</i>):</strong> Refresca manualmente la vista oficial en PostgreSQL si hubo una carga extraordinaria fuera de las 06:30 AM.</li>
                                            <li class="mb-0"><strong>Diccionario (<i class="material-symbols-outlined align-middle" style="font-size:15px">database</i>):</strong> Abre este manual y la guía completa de columnas y fórmulas.</li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 rounded-3 border bg-light h-100">
                                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-2">Filtros Fijos y Controles de Resultados</h6>
                                        <ul class="list-unstyled mb-0">
                                            <li class="mb-2"><strong>Año / Cliente / Empresa:</strong> Fijan el alcance de todas tus preguntas. Por defecto aplica <code>TERCERO</code> y el año vigente (igual que tus 16 reportes).</li>
                                            <li class="mb-2"><strong>Autocompletado:</strong> Escribe 3+ letras de una marca, cliente o producto y selecciónalo para insertarlo exacto entre comillas.</li>
                                            <li class="mb-2"><strong>Clic en burbujas pasadas:</strong> Permite volver a ver en el panel derecho el gráfico y tabla de cualquier respuesta anterior.</li>
                                            <li class="mb-2"><strong>PDF / EXCEL (CSV):</strong> Exporta el panel ejecutivo a PDF o descarga la tabla completa en CSV con la fila <code>TOTAL</code> verificada.</li>
                                            <li class="mb-0"><strong>Ver consulta SQL auditada / 👍👎:</strong> Muestra el SQL exacto ejecutado en PostgreSQL para auditoría y permite calificar la respuesta.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- TAB 2: CAMPOS DE LA VISTA MATERIALIZADA (EXPLICACIÓN SENCILLA) --}}
                        <div class="tab-pane fade" id="tab-campos-vista">
                            <div class="alert alert-light border mb-3 py-2">
                                <strong>¿Qué es <code>mv_quipu_ventas_gerencia</code>?</strong> Es un <strong>cuaderno gigante ya sumado y ordenado</strong> que junta todas tus ventas, precios, descuentos, fletes y comisiones en un solo lugar. Se actualiza solito todos los días a las <strong>06:45 AM</strong> para que tus números siempre cuadren con los 16 reportes.
                            </div>
                            <div class="table-responsive" style="max-height:400px;">
                                <table class="table table-sm table-bordered align-middle mb-0" style="font-size:0.79rem;">
                                    <thead class="table-dark">
                                        <tr>
                                            <th style="min-width:155px;">Campo</th>
                                            <th style="min-width:95px;">Grupo</th>
                                            <th>¿Qué significa? (Explicado fácil)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr><td><code>row_id</code></td><td>Orden interno</td><td>Es solo el número de fila del cuaderno (1, 2, 3...) para que la computadora pueda actualizar los datos en la mañana sin trabar a nadie.</td></tr>
                                        <tr><td><code>fecha_orden</code></td><td>Tiempo</td><td>El día exacto en que se hizo el pedido de venta (día/mes/año).</td></tr>
                                        <tr><td><code>anio</code> / <code>mes</code> / <code>trimestre</code></td><td>Tiempo</td><td>El año (ej. 2026), el mes (1=Enero hasta 12=Diciembre) y el trimestre (1 al 4) en que se vendió.</td></tr>
                                        <tr><td><code>tiene_fecha_salida</code></td><td>Control</td><td>Dice "Sí" cuando el arroz ya tiene fecha de salida del almacén. Los reportes de margen usan solo los que dicen "Sí".</td></tr>
                                        <tr><td><code>empresa</code></td><td>Empresa</td><td>Cuál de las empresas del grupo Induamerica hizo la venta (si una empresa tenía dos nombres parecidos, ya los juntamos en uno solo).</td></tr>
                                        <tr><td><code>centro</code></td><td>Lugar / Zona</td><td>La ciudad o sede desde donde se vendió (por ejemplo: Chiclayo, Lima, Trujillo).</td></tr>
                                        <tr><td><code>tipo_mercado</code></td><td>Comercial</td><td>Divide las ventas en 2 grandes grupos: <strong>MODERNO</strong> (supermercados) o <strong>TRADICIONAL</strong> (mayoristas, distribuidores, bodegas).</td></tr>
                                        <tr><td><code>canal</code> / <code>sub_canal</code></td><td>Comercial</td><td>El tipo de tienda o camino por donde vendemos (Autoservicios, Mayoristas, Distribuidores, Exportación, etc.).</td></tr>
                                        <tr><td><code>tipo_cliente</code></td><td>Comercial</td><td>Dice si le vendimos a un cliente real de afuera (<strong>TERCERO</strong>, lo que siempre miramos por defecto) o a otra empresa del mismo grupo (<strong>RELACIONADA</strong>).</td></tr>
                                        <tr><td><code>jefe_venta</code></td><td>Comercial</td><td>El nombre de la persona encargada o responsable de esa venta.</td></tr>
                                        <tr><td><code>cliente</code></td><td>Comercial</td><td>El nombre de la empresa o persona que nos compró el arroz.</td></tr>
                                        <tr><td><code>tipo_producto</code></td><td>Producto</td><td>Dice si es un producto listo para vender al cliente (<strong>PRODUCTO TERMINADO</strong>) u otro tipo de material.</td></tr>
                                        <tr><td><code>familia</code> / <code>sub_familia</code></td><td>Producto</td><td>La familia grande del producto: <strong>Arroz Blanco</strong>, <strong>Pacas</strong>, <strong>Cáscaras</strong> o <strong>Materias Primas</strong>, y su grupo más específico.</td></tr>
                                        <tr><td><code>sub_familia_catalogo</code></td><td>Producto</td><td>El grupo del producto según el catálogo oficial (el que usa el reporte de Precio Promedio).</td></tr>
                                        <tr><td><code>clase</code> / <code>marca</code> / <code>calidad</code></td><td>Producto</td><td>El nombre de la marca (ej. Gran Chalán, Tottus), su clase y la calidad del grano (Extra, Superior, etc.).</td></tr>
                                        <tr><td><code>presentacion</code> / <code>peso_presentacion</code></td><td>Producto</td><td>Cómo viene empacado (bolsa, saco, fardo) y cuánto pesa cada paquete (ej. 50 kg, 25 kg, 5 kg, 1 kg, 750 g).</td></tr>
                                        <tr><td><code>nombre_producto</code></td><td>Producto</td><td>El nombre completo y exacto del producto que se vendió.</td></tr>
                                        <tr><td><code>num_ordenes</code></td><td>Cantidad</td><td>Cuántos pedidos (órdenes de venta) distintos se hicieron.</td></tr>
                                        <tr><td><code>sacos_50kg</code></td><td>Cantidad</td><td>Todo lo vendido convertido a sacos grandes de 50 kilos, para poder comparar bolsas chicas y sacos grandes con la misma regla (en los reportes sale como <code>T Prd 50kg</code>).</td></tr>
                                        <tr><td><code>unidades</code> / <code>kilos</code></td><td>Cantidad</td><td>Cuántas bolsas o sacos individuales se vendieron y cuántos kilos pesaron en total.</td></tr>
                                        <tr><td><code>venta_bruta</code></td><td>Dinero (S/)</td><td>Todo el dinero vendido antes de restar descuentos especiales.</td></tr>
                                        <tr><td><code>venta_neta</code></td><td>Dinero (S/)</td><td>El dinero real que queda de la venta después de descontar promociones/descuentos vigentes y el impuesto del arroz (3.85% IVAP).</td></tr>
                                        <tr><td><code>costo_total</code></td><td>Dinero (S/)</td><td>Cuánto nos costó producir o comprar ese arroz que vendimos.</td></tr>
                                        <tr><td><code>gasto_venta</code></td><td>Dinero (S/)</td><td>Cuánto gastamos en camiones, fletes y servicios de transporte para llevar el arroz al cliente.</td></tr>
                                        <tr><td><code>comision_venta</code></td><td>Dinero (S/)</td><td>El dinero que se paga de comisión por haber logrado esa venta.</td></tr>
                                        <tr class="table-warning"><td><code>margen_operativo</code></td><td><strong>Ganancia #1</strong></td><td><strong>Margen Op.</strong>: Es la ganancia que queda al restar lo que costó el arroz (<code>Venta Neta - Costo Total</code>). Todavía no descuenta fletes ni comisiones.</td></tr>
                                        <tr class="table-success"><td><code>margen_despues_gasto</code></td><td><strong>Ganancia #2</strong></td><td><strong>Margen D.Gasto</strong>: Es la ganancia final limpia que nos queda en el bolsillo después de pagar el arroz, los camiones/fletes y las comisiones (<code>Venta Neta - Costo - Fletes - Comisiones</code>).</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Nueva Conversación --}}
    <div class="nc-backdrop" id="modal-confirmar-nueva">
        <div class="nc-card">
            <i class="material-symbols-outlined mb-2" style="font-size:36px;color:#d4af37">restart_alt</i>
            <h6 class="fw-bold mb-2">¿Iniciar nueva conversación?</h6>
            <p class="small text-secondary mb-3">Se limpiará el contexto actual para comenzar un nuevo análisis desde cero. Tus sesiones anteriores siguen en Historial.</p>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-light flex-fill" id="btn-nc-cancelar">Cancelar</button>
                <button class="btn btn-sm flex-fill fw-bold" style="background:#d4af37;color:#09101f" id="btn-nc-confirmar">Sí, nueva</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="{{ asset('assets/js/chat/asistenteinteligente.js?v=' . $version) }}" type="text/javascript"></script>
@endpush
