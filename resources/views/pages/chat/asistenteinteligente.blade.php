@extends('layouts.app')
@section('title', 'Asistente Analítico de Ventas')
@section('breadcrumb')

@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <style>
        /* ═══════════════════════════════════════════════════════════════
                                           PALETA PROFESIONAL — Slate Dark + Indigo Accent
                                           ═══════════════════════════════════════════════════════════════ */
        :root {
            --chat-bg: #0f1117;
            --chat-surface: #1a1d2e;
            --chat-border: rgba(255, 255, 255, 0.07);
            --chat-accent: #6366f1;
            --chat-accent2: #818cf8;
            --chat-text: #e2e8f0;
            --chat-muted: #64748b;
            --chat-bubble-ai: #1e2235;
            --chat-bubble-u: #4f46e5;
            --res-bg: #f8fafc;
            --res-surface: #ffffff;
            --res-border: #e2e8f0;
            --res-text: #1e293b;
            --res-muted: #64748b;
            --accent: #6366f1;
        }

        /* ── Layout principal ─────────────────────────────────────────── */
        .chat-shell {
            display: flex;
            height: calc(100vh - 140px);
            min-height: 560px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .18);
        }

        /* ── Panel izquierdo (chat) ───────────────────────────────────── */
        .chat-panel {
            width: 42%;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            background: var(--chat-bg);
            border-right: 1px solid var(--chat-border);
        }

        /* Header del chat */
        .chat-header {
            padding: 1rem 1.25rem;
            background: linear-gradient(135deg, #1a1d2e 0%, #0f1117 100%);
            border-bottom: 1px solid var(--chat-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }

        .chat-avatar {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--chat-accent), #a78bfa);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 20px rgba(99, 102, 241, .4);
            flex-shrink: 0;
        }

        .chat-avatar i {
            color: #fff;
            font-size: 1.3rem;
        }

        .chat-title {
            font-weight: 700;
            font-size: .95rem;
            color: var(--chat-text);
            line-height: 1.2;
        }

        .chat-subtitle {
            font-size: .72rem;
            color: var(--chat-muted);
            display: flex;
            align-items: center;
            gap: .3rem;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 8px rgba(16, 185, 129, .8);
            animation: pulse-dot 2s infinite;
        }

        @keyframes pulse-dot {

            0%,
            100% {
                opacity: 1
            }

            50% {
                opacity: .4
            }
        }

        .btn-header {
            background: rgba(255, 255, 255, .06);
            border: 1px solid var(--chat-border);
            color: var(--chat-muted);
            border-radius: 8px;
            padding: .35rem .75rem;
            font-size: .75rem;
            cursor: pointer;
            transition: all .2s;
            display: flex;
            align-items: center;
            gap: .3rem;
        }

        .btn-header:hover {
            background: rgba(99, 102, 241, .2);
            border-color: var(--chat-accent);
            color: var(--chat-accent2);
        }

        .btn-header i {
            font-size: .9rem;
        }

        /* Área de mensajes */
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: .75rem;
            scroll-behavior: smooth;
        }

        .chat-messages::-webkit-scrollbar {
            width: 4px;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: rgba(99, 102, 241, .3);
            border-radius: 4px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: transparent;
        }

        /* Burbujas */
        .chat-message {
            display: flex;
            align-items: flex-end;
            gap: .5rem;
        }

        .chat-message.user {
            flex-direction: row-reverse;
        }

        .msg-avatar {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .msg-avatar.ai {
            background: linear-gradient(135deg, var(--chat-accent), #a78bfa);
        }

        .msg-avatar.user {
            background: #374151;
        }

        .msg-avatar i {
            color: #fff;
            font-size: .85rem;
        }

        .msg-bubble {
            max-width: 78%;
            padding: .65rem 1rem;
            border-radius: 14px;
            font-size: .84rem;
            line-height: 1.55;
            word-break: break-word;
        }

        .msg-bubble.ai {
            background: var(--chat-bubble-ai);
            color: var(--chat-text);
            border-bottom-left-radius: 4px;
            border: 1px solid var(--chat-border);
        }

        .msg-bubble.user {
            background: var(--chat-bubble-u);
            color: #fff;
            border-bottom-right-radius: 4px;
        }

        /* Burbuja clickeable del historial */
        .msg-bubble[data-rid]:hover {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 2px rgba(99, 102, 241, .15);
            transition: box-shadow .15s, border-color .15s;
        }

        .msg-view-hint {
            display: inline-flex;
            align-items: center;
            margin-left: .4rem;
            color: #6366f1;
            opacity: .7;
            transition: opacity .15s;
        }

        .msg-bubble[data-rid]:hover .msg-view-hint {
            opacity: 1;
        }

        /* Feedback Buttons */
        .feedback-actions {
            display: flex;
            gap: 4px;
            padding-bottom: 2px;
            opacity: 0.4;
            transition: opacity .2s;
            flex-shrink: 0;
            align-self: flex-end;
        }

        .chat-message:hover .feedback-actions {
            opacity: 1;
        }

        .btn-feedback {
            background: none;
            border: none;
            padding: 2px;
            cursor: pointer;
            color: #94a3b8;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            transition: all .15s;
        }

        .btn-feedback:hover {
            color: #f8fafc;
            background: rgba(255, 255, 255, 0.05);
        }

        .btn-feedback.active-up {
            color: #10b981;
            opacity: 1;
        }

        .btn-feedback.active-down {
            color: #ef4444;
            opacity: 1;
        }

        .btn-feedback i {
            font-size: 1rem;
        }

        /* Typing dots */
        .typing-dots {
            display: flex;
            gap: 5px;
            align-items: center;
            padding: .5rem .25rem;
        }

        .typing-dots span {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--chat-accent2);
            animation: tdot 1.3s infinite;
        }

        .typing-dots span:nth-child(2) {
            animation-delay: .2s;
        }

        .typing-dots span:nth-child(3) {
            animation-delay: .4s;
        }

        @keyframes tdot {

            0%,
            60%,
            100% {
                transform: translateY(0);
                opacity: .4
            }

            30% {
                transform: translateY(-6px);
                opacity: 1
            }
        }

        /* Input area */
        .chat-input-area {
            padding: 1rem 1.25rem;
            background: var(--chat-surface);
            border-top: 1px solid var(--chat-border);
            flex-shrink: 0;
        }

        /* Quick chips */
        .quick-chips {
            display: flex;
            gap: .4rem;
            overflow-x: auto;
            padding-bottom: .6rem;
            scrollbar-width: none;
        }

        .quick-chips::-webkit-scrollbar {
            display: none;
        }

        .quick-chip {
            background: rgba(99, 102, 241, .1);
            border: 1px solid rgba(99, 102, 241, .25);
            color: var(--chat-accent2);
            border-radius: 999px;
            padding: .25rem .75rem;
            font-size: .72rem;
            white-space: nowrap;
            cursor: pointer;
            transition: all .15s;
            flex-shrink: 0;
        }

        .quick-chip:hover {
            background: var(--chat-accent);
            border-color: var(--chat-accent);
            color: #fff;
        }

        /* Input box */
        .input-row {
            display: flex;
            gap: .5rem;
        }

        .chat-input-field {
            flex: 1;
            background: rgba(255, 255, 255, .05);
            border: 1.5px solid rgba(99, 102, 241, .3);
            border-radius: 10px;
            color: var(--chat-text);
            padding: .6rem 1rem;
            font-size: .875rem;
            outline: none;
            transition: all .2s;
        }

        .chat-input-field::placeholder {
            color: var(--chat-muted);
        }

        .chat-input-field:focus {
            border-color: var(--chat-accent);
            background: rgba(99, 102, 241, .08);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, .15);
        }

        .btn-send {
            background: linear-gradient(135deg, var(--chat-accent), #4f46e5);
            border: none;
            border-radius: 10px;
            color: #fff;
            padding: .6rem 1.1rem;
            cursor: pointer;
            transition: all .2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-send:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 16px rgba(99, 102, 241, .4);
        }

        .btn-send:disabled {
            opacity: .5;
            transform: none;
        }

        .btn-send i {
            font-size: 1.1rem;
        }

        .input-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: .5rem;
        }

        .input-footer-text {
            font-size: .68rem;
            color: var(--chat-muted);
        }

        .input-footer-link {
            font-size: .68rem;
            color: var(--chat-accent2);
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: .2rem;
        }

        .input-footer-link:hover {
            color: #fff;
        }

        .input-footer-link i {
            font-size: .8rem;
        }

        /* ── Panel derecho (resultados) ───────────────────────────────── */
        .results-panel-wrap {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: var(--res-bg);
            overflow: hidden;
        }

        .results-header {
            padding: .875rem 1.25rem;
            background: var(--res-surface);
            border-bottom: 1px solid var(--res-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }

        .results-title {
            font-weight: 700;
            font-size: .9rem;
            color: var(--res-text);
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        .results-title i {
            color: var(--accent);
            font-size: 1.1rem;
        }

        .btn-export {
            background: transparent;
            border: 1.5px solid #10b981;
            color: #10b981;
            border-radius: 8px;
            padding: .35rem .9rem;
            font-size: .75rem;
            cursor: pointer;
            transition: all .2s;
            display: flex;
            align-items: center;
            gap: .3rem;
        }

        .btn-export:hover {
            background: #10b981;
            color: #fff;
        }

        .btn-export:disabled {
            opacity: .4;
            cursor: not-allowed;
        }

        .btn-export i {
            font-size: .9rem;
        }

        #results-panel {
            flex: 1;
            overflow-y: auto;
            padding: 1.25rem;
            scroll-behavior: smooth;
        }

        #results-panel::-webkit-scrollbar {
            width: 5px;
        }

        #results-panel::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        .results-footer {
            padding: .5rem 1.25rem;
            background: var(--res-surface);
            border-top: 1px solid var(--res-border);
            font-size: .72rem;
            color: var(--res-muted);
            display: flex;
            align-items: center;
            gap: .4rem;
            flex-shrink: 0;
        }

        .results-footer i {
            font-size: .9rem;
            color: var(--accent);
        }

        /* ── Welcome state (compacto) ─────────────────────────────────── */
        .welcome-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            text-align: center;
            padding: 2rem;
        }

        .welcome-icon {
            width: 72px;
            height: 72px;
            border-radius: 20px;
            background: linear-gradient(135deg, rgba(99, 102, 241, .12), rgba(99, 102, 241, .06));
            border: 1.5px solid rgba(99, 102, 241, .2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
        }

        .welcome-icon i {
            font-size: 2.2rem;
            color: var(--accent);
        }

        .welcome-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--res-text);
            margin-bottom: .4rem;
        }

        .welcome-sub {
            font-size: .83rem;
            color: var(--res-muted);
            margin-bottom: 1.5rem;
            max-width: 340px;
        }

        .welcome-examples {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .6rem;
            width: 100%;
            max-width: 440px;
        }

        .welcome-ex {
            background: var(--res-surface);
            border: 1.5px solid var(--res-border);
            border-radius: 10px;
            padding: .65rem .9rem;
            text-align: left;
            cursor: pointer;
            transition: all .2s;
        }

        .welcome-ex:hover {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, .08);
            transform: translateY(-2px);
        }

        .welcome-ex-cat {
            font-size: .65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--accent);
            margin-bottom: .2rem;
        }

        .welcome-ex-text {
            font-size: .78rem;
            color: var(--res-text);
            font-weight: 500;
            line-height: 1.35;
        }

        /* ── Results components ───────────────────────────────────────── */
        .results-wrapper {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: .5rem;
            font-weight: 700;
            font-size: .82rem;
            color: #334155;
            margin-bottom: .5rem;
        }

        .section-header i {
            font-size: 1rem;
        }

        /* Insight */
        .insight-card {
            display: flex;
            align-items: flex-start;
            gap: .875rem;
            background: linear-gradient(135deg, #f0fdf4, #dcfce7);
            border-left: 3px solid #22c55e;
            border-radius: 10px;
            padding: .875rem 1.1rem;
        }

        .insight-icon {
            color: #16a34a;
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .insight-label {
            font-weight: 700;
            font-size: .68rem;
            text-transform: uppercase;
            color: #15803d;
            margin-bottom: .15rem;
        }

        .insight-text {
            font-size: .82rem;
            color: #1e293b;
            line-height: 1.5;
        }

        /* KPI hero */
        .kpi-hero {
            background: #fff;
            border-radius: 12px;
            padding: 1.1rem 1.4rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .05);
        }

        .kpi-label {
            font-size: .68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: .2rem;
        }

        .kpi-value {
            font-size: 1.9rem;
            font-weight: 800;
            line-height: 1;
        }

        /* Temporal badge */
        .temporal-badge {
            display: inline-flex;
            align-items: center;
            gap: .2rem;
            font-size: .72rem;
            font-weight: 700;
            padding: .2rem .65rem;
            border-radius: 999px;
        }

        .temporal-badge.up {
            background: #dcfce7;
            color: #15803d;
        }

        .temporal-badge.down {
            background: #fee2e2;
            color: #b91c1c;
        }

        .temporal-badge i {
            font-size: .85rem;
        }

        /* Medal */
        .medal-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: .65rem;
        }

        @media(max-width:768px) {
            .medal-grid {
                grid-template-columns: 1fr;
            }
        }

        .medal-card {
            border: 2px solid;
            border-radius: 12px;
            padding: .875rem;
            text-align: center;
            transition: transform .2s;
        }

        .medal-card:hover {
            transform: translateY(-3px);
        }

        .medal-emoji {
            font-size: 1.8rem;
            margin-bottom: .3rem;
        }

        .medal-name {
            font-weight: 700;
            font-size: .78rem;
            color: #1e293b;
            margin-bottom: .3rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .medal-value {
            font-weight: 800;
            font-size: .95rem;
            color: #0f172a;
            margin-bottom: .4rem;
        }

        .medal-extra {
            display: flex;
            justify-content: space-between;
            font-size: .68rem;
            color: #64748b;
            padding: .12rem 0;
            border-top: 1px solid rgba(0, 0, 0, .06);
            margin-top: .2rem;
        }

        /* Comparison */
        .comp-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: .65rem;
        }

        .comp-card {
            background: #fff;
            border-radius: 10px;
            padding: .875rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .05);
        }

        .comp-label {
            font-size: .76rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: .3rem;
        }

        .comp-value {
            font-size: 1.15rem;
            font-weight: 800;
            margin-bottom: .4rem;
        }

        .comp-extra {
            display: flex;
            justify-content: space-between;
            font-size: .68rem;
            color: #64748b;
            padding: .12rem 0;
            border-top: 1px solid #f1f5f9;
            margin-top: .15rem;
        }

        /* Chart */
        .chart-section {
            background: #fff;
            border-radius: 12px;
            padding: 1.1rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .05);
        }

        .chart-box {
            height: 270px;
        }

        /* Table */
        .table-wrapper {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .05);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: .79rem;
        }

        .table-header-row th {
            background: #f8fafc;
            border-bottom: 2px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        .data-row td {
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .data-row:last-child td {
            border-bottom: none;
        }

        .data-row:hover td {
            background: #f8fafc;
        }

        .row-alt td {
            background: #fafafa;
        }

        .row-danger td {
            background: #fff1f2 !important;
        }

        .row-warning td {
            background: #fffbeb !important;
        }

        /* Suggestions */
        .suggestions-section {
            margin-top: .25rem;
            padding-top: .875rem;
            border-top: 1px solid #e2e8f0;
        }

        .suggestions-label {
            display: flex;
            align-items: center;
            gap: .3rem;
            font-size: .68rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #94a3b8;
            margin-bottom: .5rem;
        }

        .suggestions-chips {
            display: flex;
            flex-wrap: wrap;
            gap: .4rem;
        }

        .suggestion-chip {
            background: #fff;
            border: 1.5px solid #e2e8f0;
            border-radius: 999px;
            padding: .25rem .8rem;
            font-size: .75rem;
            color: #334155;
            cursor: pointer;
            transition: all .15s;
        }

        .suggestion-chip:hover {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 2.5rem 1rem;
            color: #94a3b8;
        }

        .empty-state i {
            font-size: 2.5rem;
            display: block;
            margin-bottom: .6rem;
        }

        .empty-state p {
            font-size: .85rem;
            margin: 0;
        }

        /* Btn surprise */
        .btn-surprise {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            border: none;
            border-radius: 8px;
            color: #fff;
            padding: .35rem .85rem;
            font-size: .75rem;
            cursor: pointer;
            transition: all .2s;
            display: flex;
            align-items: center;
            gap: .3rem;
        }

        .btn-surprise:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(245, 158, 11, .4);
        }

        .btn-surprise i {
            font-size: .9rem;
        }

        /* ── Barra de Filtros Fijos ───────────────────────────────────────── */
        .filter-bar {
            background: var(--chat-bg);
            border-bottom: 1px solid var(--chat-border);
            padding: .45rem .9rem;
        }

        .filter-bar-inner {
            display: flex;
            align-items: center;
            gap: .6rem;
            flex-wrap: wrap;
        }

        .filter-bar-icon {
            font-size: 1rem;
            color: #6366f1;
        }

        .filter-bar-label {
            font-size: .72rem;
            font-weight: 600;
            color: var(--chat-text-muted);
            white-space: nowrap;
        }

        .filter-select {
            background: var(--chat-bubble-ai);
            border: 1px solid var(--chat-border);
            border-radius: 8px;
            color: var(--chat-text);
            font-size: .73rem;
            padding: .25rem .5rem;
            cursor: pointer;
            outline: none;
            transition: border-color .15s;
            max-width: 200px;
        }

        .filter-select:focus {
            border-color: #6366f1;
        }

        .filter-badge {
            background: #6366f1;
            color: #fff;
            font-size: .63rem;
            font-weight: 700;
            border-radius: 999px;
            padding: .12rem .5rem;
            align-self: center;
            flex-shrink: 0;
            white-space: nowrap;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: .6;
            }
        }

        /* ── Alertas Proactivas ───────────────────────────────────────────── */
        .alert-card {
            display: flex;
            align-items: flex-start;
            gap: .7rem;
            background: var(--chat-bubble-ai);
            border: 1px solid var(--chat-border);
            border-left: 3px solid #6366f1;
            border-radius: 10px;
            padding: .6rem .9rem;
            cursor: pointer;
            transition: border-color .15s, box-shadow .15s;
            margin-bottom: .4rem;
        }

        .alert-card:hover {
            border-color: #818cf8;
            box-shadow: 0 2px 10px rgba(99, 102, 241, .15);
        }

        .alert-card.alerta {
            border-left-color: #f59e0b;
        }

        .alert-card.positiva {
            border-left-color: #10b981;
        }

        .alert-card-title {
            font-size: .78rem;
            font-weight: 600;
            color: var(--chat-text);
        }

        .alert-card-detail {
            font-size: .7rem;
            color: var(--chat-text-muted);
            margin-top: .1rem;
        }


        /* ── Modal Nueva Conversación ─────────────────────────────────────── */
        .nc-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .55);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 99999;
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s ease;
        }

        .nc-backdrop.show {
            opacity: 1;
            pointer-events: all;
        }

        .nc-card {
            background: #1a1d2e;
            border: 1px solid rgba(99, 102, 241, .4);
            border-radius: 20px;
            padding: 2rem 2rem 1.6rem;
            max-width: 360px;
            width: 90%;
            box-shadow: 0 30px 70px rgba(0, 0, 0, .55);
            transform: scale(.9) translateY(16px);
            transition: transform .25s cubic-bezier(.34, 1.56, .64, 1);
            text-align: center;
        }

        .nc-backdrop.show .nc-card {
            transform: scale(1) translateY(0);
        }

        .nc-icon {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: rgba(99, 102, 241, .15);
            border: 1px solid rgba(99, 102, 241, .3);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.6rem;
        }

        .nc-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #f1f5f9;
            margin-bottom: .4rem;
        }

        .nc-sub {
            font-size: .78rem;
            color: #94a3b8;
            line-height: 1.55;
            margin-bottom: 1.6rem;
        }

        .nc-btns {
            display: flex;
            gap: .75rem;
        }

        .nc-btn-cancel {
            flex: 1;
            padding: .65rem 0;
            background: rgba(255, 255, 255, .06);
            border: 1px solid rgba(255, 255, 255, .1);
            border-radius: 12px;
            color: #94a3b8;
            font-size: .82rem;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s, color .15s;
        }

        .nc-btn-cancel:hover {
            background: rgba(255, 255, 255, .11);
            color: #e2e8f0;
        }

        .nc-btn-confirm {
            flex: 1;
            padding: .65rem 0;
            background: linear-gradient(135deg, #6366f1, #818cf8);
            border: none;
            border-radius: 12px;
            color: #fff;
            font-size: .82rem;
            font-weight: 700;
            cursor: pointer;
            transition: opacity .15s, transform .1s;
        }

        .nc-btn-confirm:hover {
            opacity: .88;
        }

        .nc-btn-confirm:active {
            transform: scale(.97);
        }
    </style>
@endpush

@section('content')
    <div class="chat-shell">

        {{-- ══════════════ PANEL IZQUIERDO: CHAT ══════════════ --}}
        <div class="chat-panel">

            {{-- Header --}}
            <div class="chat-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="chat-avatar">
                        <i class="material-symbols-outlined">smart_toy</i>
                    </div>
                    <div>
                        <div class="chat-title">Asistente Analítico</div>
                        <div class="chat-subtitle">
                            <span class="status-dot"></span> En línea · Induamerica
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <button class="btn-header" id="btn-nueva-conversacion" title="Nueva conversación">
                        <i class="material-symbols-outlined">add_comment</i> Nueva
                    </button>
                    <button class="btn-header" id="btn-load-history">
                        <i class="material-symbols-outlined">history</i> Historial
                    </button>
                    <button class="btn-header" data-bs-toggle="modal" data-bs-target="#modalDataGuide">
                        <i class="material-symbols-outlined">database</i> Datos
                    </button>
                </div>
            </div>

            {{-- Mensajes --}}
            <div class="chat-messages" id="chat-messages">
                <div class="chat-message">
                    <div class="msg-avatar ai"><i class="material-symbols-outlined">smart_toy</i></div>
                    <div class="msg-bubble ai">
                        ¡Hola! Soy tu asistente analítico de ventas de <strong>Induamerica</strong>.<br>
                        <span style="color:#818cf8;font-size:.8rem;">Puedo analizar rankings, tendencias, comparativas y
                            más. ¿Qué deseas explorar?</span>
                    </div>
                </div>
            </div>

            {{-- Barra de Filtros Fijos --}}
            <div class="filter-bar" id="filter-bar">
                <div class="filter-bar-inner">
                    <i class="material-symbols-outlined filter-bar-icon">tune</i>
                    <span class="filter-bar-label">Filtros:</span>
                    <select id="filtro-anio" class="filter-select">
                        <option value="todos">📅 Todos los años</option>
                    </select>
                    <select id="filtro-empresa" class="filter-select">
                        <option value="todas">🏢 Todas las empresas</option>
                    </select>
                    <span id="filter-active-badge" class="filter-badge d-none">Activos</span>
                </div>
            </div>

            {{-- Input --}}
            <div class="chat-input-area">
                <div class="input-row">
                    <input type="text" id="chat-input" class="chat-input-field"
                        placeholder="Hazme una pregunta sobre ventas..." autocomplete="off">
                    <button class="btn-send" id="btn-send">
                        <i class="material-symbols-outlined">send</i>
                    </button>
                </div>
                <div class="input-footer">
                    <span class="input-footer-text">Claude 3.5 Sonnet · Hybrid SQL Engine</span>
                    <a class="input-footer-link" data-bs-toggle="modal" data-bs-target="#modalDataGuide">
                        <i class="material-symbols-outlined">help_outline</i> Ver campos disponibles
                    </a>
                </div>
            </div>
        </div>

        {{-- ══════════════ PANEL DERECHO: RESULTADOS ══════════════ --}}
        <div class="results-panel-wrap">

            {{-- Header resultados --}}
            <div class="results-header">
                <div class="results-title">
                    <i class="material-symbols-outlined">bar_chart</i>
                    Panel de Resultados
                </div>
                <div class="d-flex gap-2">
                    <button class="btn-export" id="btn-export-pdf" disabled style="background:#ef4444;border-color:#ef4444">
                        <i class="material-symbols-outlined">picture_as_pdf</i> PDF
                    </button>
                    <button class="btn-export" id="btn-export" disabled>
                        <i class="material-symbols-outlined">download</i> CSV
                    </button>
                </div>
            </div>

            {{-- Área de resultados --}}
            <div id="results-panel">
                <div class="welcome-state">
                    <div class="welcome-icon">
                        <i class="material-symbols-outlined">analytics</i>
                    </div>
                    <div class="welcome-title">Bienvenido al Asistente de Ventas</div>
                    <div class="welcome-sub">Escribe una pregunta en el chat o selecciona un ejemplo para comenzar.</div>

                    <div class="welcome-examples">
                        <div class="welcome-ex" onclick="setQuery('Top 10 clientes por importe este año')">
                            <div class="welcome-ex-cat">🏆 Rankings</div>
                            <div class="welcome-ex-text">Top 10 clientes por importe este año</div>
                        </div>
                        <div class="welcome-ex" onclick="setQuery('Evolución de ventas mensuales los últimos 12 meses')">
                            <div class="welcome-ex-cat">📈 Tendencias</div>
                            <div class="welcome-ex-text">Evolución mensual últimos 12 meses</div>
                        </div>
                        <div class="welcome-ex"
                            onclick="setQuery('¿Cómo se distribuyen las ventas por área de venta este año?')">
                            <div class="welcome-ex-cat">🍩 Distribución</div>
                            <div class="welcome-ex-text">Distribución por área de venta</div>
                        </div>
                        <div class="welcome-ex"
                            onclick="setQuery('Comparar ventas de DISTRIBUIDORAS vs MERCADOS MAYORISTAS en 2025')">
                            <div class="welcome-ex-cat">⚖️ Comparativas</div>
                            <div class="welcome-ex-text">Distribuidoras vs Mayoristas 2025</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="results-footer">
                <i class="material-symbols-outlined">verified_user</i>
                Resultados filtrados: <strong>Productos Terminados</strong> · excluye órdenes <strong>Anuladas</strong>
            </div>
        </div>
    </div>

    <input type="hidden" id="token" value="{{ csrf_token() }}">

    {{-- ══════════════ MODAL GUÍA DE DATOS ══════════════ --}}
    <div class="modal fade" id="modalDataGuide" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0" style="background:linear-gradient(135deg,#4f46e5,#6366f1)">
                    <h5 class="modal-title fw-bold text-white">
                        <i class="material-symbols-outlined align-middle me-2">database</i> Diccionario de Datos
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-muted mb-4 fs-13">Puedes hacer preguntas usando cualquiera de estos campos. El asistente
                        los entiende automáticamente.</p>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="fw-bold border-bottom pb-2 mb-3">
                                <i class="material-symbols-outlined align-middle fs-5 me-1 text-primary">person</i>
                                Dimensiones (Filtros)
                            </h6>
                            <ul class="list-unstyled" style="font-size:.85rem">
                                <li class="mb-2"><strong>cliente_nombre:</strong> Nombre completo del cliente.</li>
                                <li class="mb-2"><strong>producto_nombre:</strong> Nombre del producto de arroz.</li>
                                <li class="mb-2"><strong>tipo_cliente:</strong> Clasificación (Terceros, Directos, etc).
                                </li>
                                <li class="mb-2"><strong>empresa_nombre:</strong> Empresa vendedora.</li>
                                <li class="mb-2"><strong>jefe_venta_nombre:</strong> Responsable de ventas.</li>
                                <li class="mb-2"><strong>area_venta / canal_venta:</strong> Zona y canal comercial.</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold border-bottom pb-2 mb-3">
                                <i class="material-symbols-outlined align-middle fs-5 me-1 text-success">analytics</i>
                                Métricas (Valores)
                            </h6>
                            <ul class="list-unstyled" style="font-size:.85rem">
                                <li class="mb-2"><strong>Importe:</strong> importe_total_con_igv (S/.)</li>
                                <li class="mb-2"><strong>Peso:</strong> peso_kilogramos (kg vendidos)</li>
                                <li class="mb-2"><strong>Cantidad:</strong> cantidad_unidades (sacos)</li>
                            </ul>
                            <h6 class="fw-bold border-bottom pb-2 mt-3 mb-3">
                                <i class="material-symbols-outlined align-middle fs-5 me-1 text-warning">calendar_month</i>
                                Tiempo
                            </h6>
                            <ul class="list-unstyled" style="font-size:.85rem">
                                <li>Filtra por <strong>año</strong>, <strong>mes</strong>, <strong>trimestre</strong> o
                                    rangos como <strong>"últimos 6 meses"</strong>.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="alert border-0 rounded-3 mt-3"
                        style="background:rgba(99,102,241,.08);border-left:3px solid #6366f1 !important;border-left-width:3px !important">
                        <i class="material-symbols-outlined align-middle me-2" style="color:#6366f1">lightbulb</i>
                        <strong>Tip:</strong> Intenta: <em>"Ranking de los 5 clientes que más peso compraron este mes"</em>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Personalizado de Confirmación: Nueva Conversación --}}
    <div class="nc-backdrop" id="modal-confirmar-nueva">
        <div class="nc-card">
            <div class="nc-icon">
                <i class="material-symbols-outlined">restart_alt</i>
            </div>
            <div class="nc-title">¿Nueva conversación?</div>
            <div class="nc-sub">
                Se limpiará el chat actual y podrás iniciar un nuevo análisis desde cero.
                Los resultados actuales se perderán si no los has exportado.
            </div>
            <div class="nc-btns">
                <button class="nc-btn-cancel" id="btn-nc-cancelar">Cancelar</button>
                <button class="nc-btn-confirm" id="btn-nc-confirmar">Sí, empezar</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="{{ asset('assets/js/chat/asistenteinteligente.js?v=' . $version) }}" type="text/javascript"></script>
@endpush