/**
 * Buscador Universal Inteligente para Tablas de Reportes QUIPU
 * - Se inyecta automáticamente encima de cada tabla de reporte (table[id^="tbl-"], table[id^="table-"]).
 * - Soporta búsqueda multi-palabra insensible a mayúsculas y tildes ("anejo" -> "AÑEJO").
 * - Respeta jerarquías expandibles (+/-, .toggle-row, .inv-level-1..3, .tree-level-1..4, .subfamilia-group):
 *   si un producto/hijo coincide, muestra automáticamente sus filas padre y al limpiar restaura el estado original.
 * - Reaplica el filtro automáticamente cuando la tabla se recarga por AJAX (MutationObserver).
 */
(function () {
    "use strict";

    const ICON_WORDS_REGEX = /\b(add_box|indeterminate_check_box|expand_more|expand_less|chevron_right|keyboard_arrow_down|keyboard_arrow_right|add|remove)\b/gi;

    function normalizeText(str) {
        return String(str || '')
            .replace(ICON_WORDS_REGEX, ' ')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/\s+/g, ' ')
            .trim();
    }

    function getRowLevel(tr) {
        const cl = tr.classList;
        if (cl.contains('inv-level-1') || cl.contains('tree-level-1') || cl.contains('subfamilia-group') ||
            cl.contains('centro-group') || cl.contains('zona-group') || cl.contains('year-group') ||
            cl.contains('group-header')) {
            return 1;
        }
        if (cl.contains('inv-level-2') || cl.contains('tree-level-2') || cl.contains('variedad-group')) {
            return 2;
        }
        if (cl.contains('inv-level-3') || cl.contains('tree-level-3')) {
            return 3;
        }
        if (cl.contains('toggle-row')) {
            return 1;
        }
        return 4; // Hoja / fila estándar
    }

    function isUtilityRow(tr) {
        if (tr.classList.contains('ts-no-results-row')) return true;
        if (tr.querySelector('.spinner-border')) return true;
        // Fila única con colspan grande (mensaje de cargando o sin datos)
        if (tr.cells.length === 1 && (parseInt(tr.cells[0].getAttribute('colspan'), 10) || 1) >= 3) {
            return true;
        }
        return false;
    }

    function attachTableSearch(table) {
        if (!table || table.dataset.tsAttached === '1') return;
        if (table.dataset.noSearch === 'true') return;
        if (table.classList.contains('dataTable') || table.id === 'myTable') return;
        if (table.closest('.modal')) return;

        const tbody = table.tBodies && table.tBodies[0];
        if (!tbody) return;

        table.dataset.tsAttached = '1';

        // Contenedor donde insertar la barra (justo encima de .table-responsive si existe)
        const wrapper = table.closest('.table-responsive') || table;

        const bar = document.createElement('div');
        bar.className = 'bi-table-search-bar';
        bar.innerHTML = `
            <div class="bi-ts-input-wrap">
                <svg class="bi-ts-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2.2"/>
                    <path d="M20 20L16.65 16.65" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
                <input type="text"
                    class="bi-ts-input"
                    placeholder="Buscar en la tabla..."
                    autocomplete="off"
                    aria-label="Buscar en la tabla">
                <button type="button" class="bi-ts-clear d-none" title="Limpiar búsqueda (Esc)" aria-label="Limpiar búsqueda">&times;</button>
            </div>
            <span class="bi-ts-badge d-none"></span>
        `;

        wrapper.parentNode.insertBefore(bar, wrapper);

        const input = bar.querySelector('.bi-ts-input');
        const clearBtn = bar.querySelector('.bi-ts-clear');
        const badge = bar.querySelector('.bi-ts-badge');

        let isFiltering = false;
        let applyingSelf = false;
        let debounceTimer = null;

        function snapshotRows(rows) {
            rows.forEach(tr => {
                if (tr.dataset.tsSnapshotted !== '1') {
                    tr.dataset.tsSnapshotted = '1';
                    tr.dataset.tsOrigDisplay = tr.style.display || '';
                    tr.dataset.tsOrigDNone = tr.classList.contains('d-none') ? '1' : '0';
                }
            });
        }

        function removeNoResultsRow() {
            const existing = tbody.querySelector('tr.ts-no-results-row');
            if (existing) existing.remove();
        }

        function restoreAllRows() {
            applyingSelf = true;
            try {
                removeNoResultsRow();
                const rows = Array.from(tbody.querySelectorAll('tr'));
                rows.forEach(tr => {
                    tr.classList.remove('ts-hidden-row', 'ts-row-match');
                    if (tr.dataset.tsSnapshotted === '1') {
                        tr.style.display = tr.dataset.tsOrigDisplay || '';
                        if (tr.dataset.tsOrigDNone === '1') {
                            tr.classList.add('d-none');
                        } else {
                            tr.classList.remove('d-none');
                        }
                        delete tr.dataset.tsSnapshotted;
                        delete tr.dataset.tsOrigDisplay;
                        delete tr.dataset.tsOrigDNone;
                    }
                });
                isFiltering = false;
                badge.classList.add('d-none');
                badge.textContent = '';
            } finally {
                applyingSelf = false;
            }
        }

        function applyFilter() {
            const rawQuery = input.value;
            const normQuery = normalizeText(rawQuery);
            clearBtn.classList.toggle('d-none', rawQuery.length === 0);

            if (!normQuery) {
                if (isFiltering) restoreAllRows();
                return;
            }

            const allRows = Array.from(tbody.querySelectorAll('tr')).filter(tr => !tr.classList.contains('ts-no-results-row'));
            if (!allRows.length || (allRows.length === 1 && isUtilityRow(allRows[0]))) {
                badge.classList.add('d-none');
                return;
            }

            const tokens = normQuery.split(' ').filter(Boolean);

            applyingSelf = true;
            try {
                removeNoResultsRow();
                snapshotRows(allRows);
                isFiltering = true;

                // Evaluar niveles y coincidencias
                const meta = allRows.map(tr => {
                    const level = getRowLevel(tr);
                    const text = normalizeText(tr.textContent);
                    const directMatch = tokens.every(tok => text.includes(tok));
                    return { tr, level, directMatch, visible: false };
                });

                const hasHierarchy = meta.some(m => m.level < 4);

                if (!hasHierarchy) {
                    meta.forEach(m => { m.visible = m.directMatch; });
                } else {
                    // Pila de ancestros activos por nivel (1, 2, 3)
                    const stack = { 1: null, 2: null, 3: null };
                    let matchedAncestorLevel = null;

                    meta.forEach(m => {
                        // Si entramos a un nivel <= al ancestro coincidente, cerrar herencia hacia abajo
                        if (matchedAncestorLevel !== null && m.level <= matchedAncestorLevel) {
                            matchedAncestorLevel = null;
                        }

                        if (m.level < 4) {
                            stack[m.level] = m;
                            for (let l = m.level + 1; l <= 3; l++) stack[l] = null;
                        }

                        if (m.directMatch) {
                            m.visible = true;
                            // Mostrar todos los ancestros padre para dar contexto
                            for (let l = 1; l < m.level; l++) {
                                if (stack[l]) stack[l].visible = true;
                            }
                            // Si coincide un grupo padre, mostrar sus hijos
                            if (m.level < 4 && (matchedAncestorLevel === null || m.level < matchedAncestorLevel)) {
                                matchedAncestorLevel = m.level;
                            }
                        } else if (matchedAncestorLevel !== null && m.level > matchedAncestorLevel) {
                            m.visible = true;
                        }
                    });
                }

                let directCount = 0;
                let visibleCount = 0;

                meta.forEach(m => {
                    if (m.directMatch) directCount++;
                    if (m.visible) {
                        visibleCount++;
                        m.tr.classList.remove('ts-hidden-row', 'd-none');
                        m.tr.style.display = '';
                        m.tr.classList.toggle('ts-row-match', m.directMatch);
                    } else {
                        m.tr.classList.add('ts-hidden-row');
                        m.tr.classList.remove('ts-row-match');
                    }
                });

                badge.classList.remove('d-none');
                if (visibleCount === 0) {
                    badge.textContent = 'Sin coincidencias';
                    badge.classList.add('is-empty');
                    const noRes = document.createElement('tr');
                    noRes.className = 'ts-no-results-row';
                    noRes.innerHTML = `<td colspan="100" class="text-center py-4 text-muted">No se encontraron coincidencias para <strong>"${rawQuery.replace(/</g, '&lt;')}"</strong></td>`;
                    tbody.appendChild(noRes);
                } else {
                    badge.classList.remove('is-empty');
                    badge.textContent = directCount === 1
                        ? '1 coincidencia'
                        : `${directCount} coincidencias`;
                }
            } finally {
                applyingSelf = false;
            }
        }

        input.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(applyFilter, 120);
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                input.value = '';
                clearBtn.classList.add('d-none');
                restoreAllRows();
                input.blur();
            }
        });

        clearBtn.addEventListener('click', function () {
            input.value = '';
            clearBtn.classList.add('d-none');
            restoreAllRows();
            input.focus();
        });

        // Reaplicar búsqueda automáticamente tras recargas AJAX de la tabla
        const observer = new MutationObserver(function () {
            if (applyingSelf) return;
            if (input.value.trim() !== '') {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(applyFilter, 80);
            } else {
                isFiltering = false;
                badge.classList.add('d-none');
            }
        });
        observer.observe(tbody, { childList: true });
    }

    function initAllReportTables() {
        const tables = document.querySelectorAll('table[id^="tbl-"], table[id^="table-"]');
        tables.forEach(attachTableSearch);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAllReportTables);
    } else {
        initAllReportTables();
    }
})();
