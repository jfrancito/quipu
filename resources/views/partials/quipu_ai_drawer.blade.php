{{-- Botón Flotante y Panel Deslizable (Drawer PC / Bottom-Sheet Móvil) — QUIPU IA --}}
<div class="quipu-ai-fab-wrap">
    <button type="button" id="btn-open-quipu-drawer" class="quipu-fab-ai" title="Consultar a QUIPU IA sin salir del reporte" aria-label="Abrir Asistente Gerencial QUIPU IA">
        <span class="quipu-fab-emblem">
            <img src="{{ asset('assets/images/quipu/logo.png?v=' . ($version ?? '1.0')) }}" alt="QUIPU">
        </span>
        <span class="quipu-fab-label">QUIPU IA</span>
    </button>
</div>

<div class="quipu-drawer-backdrop" id="quipu-drawer-backdrop" aria-hidden="true"></div>

<aside class="quipu-ai-drawer" id="quipu-ai-drawer" aria-label="Asistente Gerencial QUIPU IA" aria-hidden="true">
    <div class="quipu-drawer-handle d-md-none" id="quipu-drawer-handle"><span></span></div>

    {{-- Cabecera del Drawer --}}
    <div class="quipu-drawer-header">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <span class="quipu-drawer-logo">
                <img src="{{ asset('assets/images/quipu/logo.png?v=' . ($version ?? '1.0')) }}" alt="QUIPU">
            </span>
            <div class="min-w-0">
                <div class="quipu-drawer-title">QUIPU IA &middot; Gerencia</div>
                <div class="quipu-drawer-sub" id="qd-sync-context">Sincronizado con filtros del reporte</div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-1 flex-shrink-0">
            <button type="button" class="qd-icon-btn" id="qd-btn-new" title="Nueva consulta">
                <i class="material-symbols-outlined">add_comment</i>
            </button>
            <button type="button" class="qd-icon-btn d-none d-lg-inline-flex" id="qd-btn-wide" title="Ampliar / reducir ancho del panel">
                <i class="material-symbols-outlined">open_in_full</i>
            </button>
            <a href="{{ url('/gestion-de-asistente-inteligente/' . ($idopcion ?? '0NLjo9Mv')) }}"
               class="qd-icon-btn" title="Abrir vista completa del Asistente">
                <i class="material-symbols-outlined">launch</i>
            </a>
            <button type="button" class="qd-icon-btn qd-close-btn" id="qd-btn-close" title="Cerrar panel (Esc)">
                <i class="material-symbols-outlined">close</i>
            </button>
        </div>
    </div>

    {{-- Cintilla de contexto sincronizado con los slicers de la pantalla actual --}}
    <div class="quipu-drawer-ctxbar">
        <label class="qd-ctx-toggle" title="Usar automáticamente el Año y Tipo de Cliente activos en este reporte">
            <input type="checkbox" id="qd-use-page-filters" checked>
            <span>Usar filtros del reporte:</span>
        </label>
        <span class="qd-ctx-badges" id="qd-active-slicers-badges">Detectando...</span>
    </div>

    {{-- Área de conversación y resultados integrados --}}
    <div class="quipu-drawer-body" id="qd-messages">
        <div class="qd-welcome" id="qd-welcome">
            <div class="qd-welcome-title">Consulta sin salir de tu reporte</div>
            <div class="qd-welcome-desc">
                Pregúntame cualquier cruce sobre <b>Ventas, Costos, Margen Op. y Margen D.Gasto</b>. Los números están conciliados al centavo con este reporte.
            </div>
            <div class="qd-quick-chips" id="qd-quick-chips">
                <button type="button" class="qd-chip" data-q="Resumen mensual de ventas y ambos márgenes">📅 Resumen mensual y márgenes</button>
                <button type="button" class="qd-chip" data-q="Top 8 marcas con mayor Margen D.Gasto y Venta Neta">🏷️ Top marcas por rentabilidad</button>
                <button type="button" class="qd-chip" data-q="Ranking de Jefes de Venta con Venta Neta y ambos márgenes">👔 Ranking Jefes de Venta</button>
                <button type="button" class="qd-chip" data-q="Comparar mercado MODERNO vs TRADICIONAL en ventas y ambos márgenes">⚖️ Moderno vs Tradicional</button>
                <button type="button" class="qd-chip" data-q="Top 10 clientes con mayor Margen D.Gasto">🏆 Top 10 clientes rentables</button>
            </div>
        </div>
    </div>

    {{-- Input inferior --}}
    <div class="quipu-drawer-footer">
        <div class="qd-input-row">
            <input type="text" id="qd-input" class="qd-input"
                placeholder="Pregunta sobre ventas, marcas, márgenes, clientes..." autocomplete="off">
            <button type="button" id="qd-send" class="qd-send-btn" title="Enviar">
                <i class="material-symbols-outlined">send</i>
            </button>
        </div>
    </div>
</aside>

@once
    @push('scripts')
        <script src="{{ asset('assets/js/chat/quipu_ai_drawer.js?v=' . ($version ?? '1.0')) }}" type="text/javascript"></script>
    @endpush
@endonce
