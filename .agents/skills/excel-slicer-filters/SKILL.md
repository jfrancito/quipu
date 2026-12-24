---
name: excel-slicer-filters
description: >-
  Estándar oficial para crear o actualizar reportes BI con filtros interactivos tipo Slicer de Excel
  (selección única/múltiple tipo checklist, cascada inteligente desde Año, reset/seleccionar todos,
  valores por defecto como TERCERO), diseño Executive Soft Design System (reporte.css / margenacumulado.css),
  tablas matriz con cabeceras y columnas sticky, filas jerárquicas expandibles (+/-), exportación de matriz a CSV
  y exportación de detalle transaccional por doble clic. Úsese siempre que el usuario pida crear, replicar o
  mejorar un reporte con slicers o con el estilo de Margen Acumulado.
---

# Reportes BI con Filtros Interactivos Tipo Slicer de Excel

Esta habilidad define la arquitectura completa (Front-End + Back-End + Estilos) basada en el reporte de referencia **Margen Acumulado** (`gestion-de-margen-acumulado/{idopcion}`), garantizando consistencia visual, fluidez interactiva y alto rendimiento en PostgreSQL.

Para consultar el código completo de referencia de punta a punta (Rutas, Controlador, Blade, CSS y JS), ver [plantilla-completa-margen-acumulado.md](./references/plantilla-completa-margen-acumulado.md).

---

## 1. Checklist de Archivos al Crear un Reporte

Cada nuevo reporte bajo este estándar comprende **5 puntos**:

1. **Rutas** en `routes/web.php` (4 rutas estándar: vista principal, cascada de filtros, listado AJAX y exportación de detalle).
2. **Controlador** en `app/Http/Controllers/[Modulo]Controller.php` (con `UserTraits`, validación `$this->user_url($idopcion, 'ver')`, caché de filtros iniciales y cascada, y streaming CSV con BOM UTF-8).
3. **Vista Blade** en `resources/views/pages/[carpeta]/[reporte].blade.php`.
4. **Estilos CSS**: importar siempre `public/assets/css/reporte.css` + hoja específica `public/assets/css/reporte/[carpeta]/[reporte].css` (o reutilizar `assets/css/reporte/ventacosto/margenacumulado.css`).
5. **Script JS** en `public/assets/js/reporte/[carpeta]/[reporte].js` + **incrementar `+1` la versión global** `View::share('version', '...')` en `app/Providers/AppServiceProvider.php`.

---

## 2. Estructura Visual y Plantilla Blade HTML

La vista sigue el **Executive Soft Design System**:

* **Cabecera ejecutiva** dentro de `.card.bg-white.border-0.rounded-3.mb-4` con título en mayúsculas (`text-primary text-uppercase fw-bold`) e ícono Material Symbols a la izquierda, y **badge de fecha de corte** (`Actualizado al: {{ $ultima_actualizacion }}`) a la derecha.
* **Grilla de Slicers**: `.row.mb-4.align-items-stretch` → `.row.g-2`. Todas las cajas comparten altura uniforme (`h-100 d-flex flex-column`).
* **Orientación de Slicers**: Todos los slicers usan **scroll horizontal de chips** (`.filter-scroll`) por defecto. Solo agregar la clase modificadora `.filter-vertical` de forma explícita en un contenedor cuando se requiera lista vertical (nunca forzar `#filter-centro` por ID en CSS).
* **Cabecera de cada Slicer (`.filter-title`)**: Incluye dos botones flotantes a la derecha (`float-end`):
  1. `.clear-filter` (`filter_alt_off`, `title="Seleccionar todos"`).
  2. `.toggle-multiselect` (`checklist`, `title="Selección múltiple"`):
     * Si el filtro inicia en **selección única** (`multiselect[id] = false`, ej. `anio`, `mes`): usar clase **`text-muted`**.
     * Si el filtro inicia en **selección múltiple** (`multiselect[id] = true`, ej. `empresa`, `centro`, `canal`, `tipo_cliente`): usar clase **`text-primary`**.
* **Barra de acciones**: Leyenda informativa a la izquierda (clic para expandir jerarquía y **doble clic** para descargar detalle) y botón verde `EXPORTAR` (`btn-success btn-sm shadow-sm px-3`) a la derecha.
* **Tabla Matriz**: Contenedor `.table-responsive.table-container-horizontal.mt-2`, cabeceras `<thead>` de 1 o 2 niveles sticky, columnas izquierdas fijas (`.sticky-col-1`, `.sticky-col-2` con `.border-end-dark`), `<tbody>` con spinner inicial y `<tfoot id="footer-totals">`.
* **Elementos al cierre de `@section('content')`**: `<input type="hidden" id="token" value="{{ csrf_token() }}">` y botón flotante de **Asistente Inteligente** (`.floating-container` → `.btn-floating-ai`).

```html
@extends('layouts.app')
@section('title', 'Título del Reporte')
@section('page-title', 'Título del Reporte')
@section('breadcrumb')
    <div class="breadcrumb-card mb-25 d-md-flex align-items-center justify-content-between">
        <h5 class="mb-0">Título del Reporte</h5>
        <ol class="breadcrumb list-unstyled mt-0 mb-0 p-0">
            <li class="breadcrumb-item d-inline-block position-relative">
                <a href="{{ url('/') }}" class="d-inline-block position-relative">
                    <i class="material-symbols-outlined">home</i> Inicio
                </a>
            </li>
            <li class="breadcrumb-item d-inline-block position-relative">Título del Reporte</li>
        </ol>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reporte.css?v=' . $version) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/reporte/ventacosto/margenacumulado.css?v=' . $version) }}">
@endpush

@section('content')
    <div class="card bg-white border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <!-- Cabecera con fecha de actualización -->
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h4 class="text-primary text-uppercase fw-bold mb-0">
                    <i class="material-symbols-outlined align-middle me-1">show_chart</i>
                    Título Operativo del Reporte
                </h4>
                <span class="badge bg-primary-transparent text-primary fw-medium px-3 py-2 rounded-pill">
                    <i class="ri-checkbox-circle-line align-middle me-1"></i> Actualizado al: {{ $ultima_actualizacion }}
                </span>
            </div>

            <!-- Filtros Slicers Interactivos -->
            <div class="row mb-4 align-items-stretch">
                <div class="col-lg-12">
                    <div class="row g-2">
                        <!-- Ejemplo Selección Única (text-muted en toggle-multiselect) -->
                        <div class="col-md-2">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Año
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="anio" title="Seleccionar todos">
                                        <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                                    </button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-muted" data-filter="anio" title="Selección múltiple">
                                        <i class="material-symbols-outlined fs-6">checklist</i>
                                    </button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-anio">
                                    @foreach($anios as $a)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ (int) $a->anio }}">{{ (int) $a->anio }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Ejemplo Selección Múltiple (text-primary en toggle-multiselect) -->
                        <div class="col-md-3">
                            <div class="filter-box p-2 border rounded h-100 d-flex flex-column">
                                <h6 class="filter-title mb-2 flex-shrink-0">Empresa
                                    <button class="btn btn-sm btn-link p-0 float-end clear-filter ms-2" data-filter="empresa" title="Seleccionar todos">
                                        <i class="material-symbols-outlined fs-6">filter_alt_off</i>
                                    </button>
                                    <button class="btn btn-sm btn-link p-0 float-end toggle-multiselect text-primary" data-filter="empresa" title="Selección múltiple">
                                        <i class="material-symbols-outlined fs-6">checklist</i>
                                    </button>
                                </h6>
                                <div class="filter-scroll d-flex flex-wrap gap-1 filter-buttons" id="filter-empresa">
                                    @foreach($empresas as $e)
                                        <button class="btn btn-outline-primary btn-sm btn-filter" data-value="{{ $e->empresa }}" title="{{ $e->empresa }}">{{ $e->empresa }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <!-- Repetir estructura para Centro (col-md-2), Canal (col-md-2), Tipo Cliente (col-md-3), Mes, etc. -->
                    </div>
                </div>
            </div>

            <!-- Barra de Acciones / Exportar -->
            <div class="row mb-3 align-items-center">
                <div class="col-md-6 text-muted small">
                    <i class="material-symbols-outlined fs-6 align-middle text-primary">info</i>
                    <span>Haga clic en una fila agrupadora para expandir su detalle. <strong>Doble clic</strong> en cualquier celda para descargar el detalle.</span>
                </div>
                <div class="col-md-6 text-end">
                    <button id="btn-export-reporte" class="btn btn-success btn-sm shadow-sm px-3">
                        <i class="material-symbols-outlined align-middle fs-6 me-1">download</i> EXPORTAR
                    </button>
                </div>
            </div>

            <!-- Tabla Matriz -->
            <div class="table-responsive table-container-horizontal mt-2">
                <table id="tbl-reporte" class="table table-bordered align-middle">
                    <thead>
                        <tr id="header-months">
                            <th rowspan="2" class="sticky-col-1 border-end-dark align-middle">Grupo</th>
                            <th rowspan="2" class="sticky-col-2 border-end-dark align-middle">Detalle</th>
                            <th colspan="1" class="text-center border-start">Mes</th>
                        </tr>
                        <tr id="header-metrics"></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="100" class="text-center py-5">
                                <div class="spinner-border text-primary" role="status"></div>
                                <p class="mt-2 text-muted">Cargando datos del reporte...</p>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot id="footer-totals"></tfoot>
                </table>
            </div>
        </div>
    </div>

    <input type="hidden" id="token" value="{{ csrf_token() }}">

    <div class="floating-container">
        <a href="{{ url('/gestion-de-asistente-inteligente/' . $idopcion) }}" class="btn-floating-ai" title="Asistente Inteligente">
            <i class="bi bi-robot"></i>
            <span>Asistente Inteligente</span>
        </a>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/reporte/[carpeta]/[reporte].js?v=' . $version) }}" type="text/javascript"></script>
@endpush
```

---

## 3. Estándar de Estilos CSS

`public/assets/css/reporte.css` ya provee la paleta global (`--executive-primary: #334155`, `--executive-accent: #3b82f6`, `--executive-header-bg: #f1f5f9`, `--executive-footer-bg: #1e293b`, `--executive-border: #e2e8f0`) y los estilos de `.btn-filter` / `.btn-filter.active` (azul `#3b82f6` con sombra suave).

Para el contenedor matriz, sticky columns, filas padre/hijo expandibles, valores negativos y hover de doble clic, reutilizar `assets/css/reporte/ventacosto/margenacumulado.css` o definir en el CSS propio del reporte:

```css
/* Slicer horizontal (por defecto en todos los filtros) */
.filter-scroll {
    min-height: 56px;
    max-height: 90px;
    overflow-x: auto;
    overflow-y: hidden;
    flex-wrap: nowrap !important;
    align-items: flex-start;
    padding-bottom: 4px;
    scrollbar-width: thin;
    scrollbar-color: #c8d8f0 transparent;
}
.filter-scroll .btn-filter {
    flex-shrink: 0;
    width: auto !important;
    cursor: pointer;
    font-size: 11px;
    font-weight: 500;
}
.filter-scroll::-webkit-scrollbar { height: 4px; }
.filter-scroll::-webkit-scrollbar-thumb { background: #c8d8f0; border-radius: 4px; }

/* Modificador opcional SOLO para slicers que requieran lista vertical */
.filter-vertical {
    flex-direction: column !important;
    overflow-x: hidden !important;
    overflow-y: auto !important;
    max-height: 120px;
}
.filter-vertical .btn-filter { width: 100% !important; text-align: left; }

.filter-box { min-height: 92px; background: #ffffff; }
.filter-title { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #475569; letter-spacing: 0.04em; }

/* Contenedor de tabla matriz con scroll horizontal y vertical */
.table-container-horizontal {
    overflow-x: auto;
    position: relative;
    max-height: 750px;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
}

/* Cabecera sticky de 2 niveles y columnas fijas a la izquierda */
#tbl-reporte { font-family: 'Inter', system-ui, -apple-system, sans-serif !important; font-size: 12px; border-collapse: separate !important; border-spacing: 0 !important; margin-bottom: 0 !important; }
#tbl-reporte thead th { position: sticky; top: 0; z-index: 10; background-color: #f1f5f9 !important; color: #1e293b !important; font-weight: 600 !important; font-size: 11px !important; padding: 10px 8px !important; border-bottom: 2px solid #334155 !important; border-top: 1px solid #e2e8f0 !important; }
#tbl-reporte thead tr:nth-child(2) th { top: 38px; z-index: 9; }

.sticky-col-1 { position: sticky !important; left: 0; background-color: #ffffff; z-index: 5; min-width: 220px; max-width: 260px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sticky-col-2 { position: sticky !important; left: 220px; background-color: #ffffff; z-index: 5; min-width: 320px; max-width: 420px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
#tbl-reporte thead .sticky-col-1, #tbl-reporte thead .sticky-col-2 { z-index: 15 !important; background-color: #f1f5f9 !important; }
#tbl-reporte tfoot .sticky-col-1, #tbl-reporte tfoot .sticky-col-2 { z-index: 15 !important; background-color: #1e293b !important; color: #ffffff !important; }
.border-end-dark { border-right: 2px solid #cbd5e1 !important; }

/* Filas jerárquicas Padre / Hijo */
.subfamilia-group { background-color: #f8fafc !important; font-weight: 700; cursor: pointer; transition: background-color 0.15s ease-in-out; }
.subfamilia-group td { background-color: #f8fafc !important; border-top: 1px solid #cbd5e1 !important; border-bottom: 1px solid #cbd5e1 !important; color: #1e293b !important; font-weight: 700 !important; }
.subfamilia-group:hover td { background-color: #f1f5f9 !important; }
.exp-icon { font-size: 18px; vertical-align: middle; color: #0284c7; margin-right: 4px; user-select: none; }

.child-row td { background-color: #ffffff !important; border-bottom: 1px solid #f1f5f9 !important; font-size: 11.5px !important; color: #475569 !important; }
.child-row:hover td { background-color: #f8fafc !important; }
.child-row td.sticky-col-2 { color: #1e293b !important; font-weight: 500; padding-left: 12px; }

/* Interacción doble clic, negativos y pie de tabla */
.dbl-click-export { cursor: pointer; user-select: none; transition: background-color 0.12s ease; }
.dbl-click-export:hover { background-color: #e0f2fe !important; color: #0369a1 !important; outline: 1px dashed #38bdf8; }
.val-negativo { color: #dc2626 !important; font-weight: 600; }

#footer-totals td { background-color: #1e293b !important; color: #ffffff !important; font-weight: 700 !important; font-size: 11.5px !important; border: none !important; }
#footer-totals .dbl-click-export:hover { background-color: #334155 !important; color: #38bdf8 !important; }
```

---

## 4. Lógica JavaScript Interactiva (`public/assets/js/reporte/...`)

### Patrones clave de inicialización y eventos

1. **4 Modos de Estado Inicial en `init()`**:
   * **Año (`multiselect.anio = false`)**: Activa solo el primero (`.first()`, año más reciente).
   * **Mes opcional (`multiselect.mes = false`)**: Si el reporte tiene slicer de Mes, activa el último disponible (`.last()`). Si cambia `anio` en modo único de mes, activar `resetMesToLast = true` para saltar al último mes disponible del nuevo año.
   * **Múltiples generales (`empresa`, `centro`, `canal` con `multiselect[k] = true`)**: Activa todos los botones por defecto.
   * **Múltiple con preselección de negocio (`tipo_cliente` con `multiselect.tipo_cliente = true`)**: Busca el botón cuyo `data-value` sea `'TERCERO'` (case-insensitive) y activa solo ese inicialmente (con fallback a `.first()` si no existe), manteniendo habilitado el modo multiselección para agregar `RELACIONADA` con un clic.

2. **Cascada Inteligente (1 sola petición AJAX al cargar)**:
   * Como el controlador ya entrega en Blade las listas filtradas para `$defaultYear`, al final de `init()` se llama directamente a **`loadReport()`** (sin disparar una cascada redundante al abrir la página).
   * Al hacer clic en un chip (`.btn-filter`), alternar `.toggle-multiselect` o pulsar `.clear-filter`:
     * **Si `filterId === 'anio'`** (filtro padre): llamar a `actualizarFiltrosCascada()` (que actualiza la visibilidad `.d-none` de los slicers hijos y al finalizar invoca `loadReport()`).
     * **Si es cualquier otro filtro hijo** (`empresa`, `centro`, `canal`, `tipo_cliente`, `mes`): llamar directamente a `loadReport()`.

3. **Optimización SQL (`isAll*` sobre botones visibles)**:
   * Para filtros hijos donde están marcados todos los botones visibles (`filters[k].length === $('#filter-' + k + ' .btn-filter:not(.d-none)').length`), enviar `''` al backend para omitir el `WHERE IN`.
   * Para `anio`, enviar siempre `filters.anio.join(',')` (salvo que haya >1 años visibles y todos estén seleccionados).

4. **Expansión Jerárquica + Doble Clic + Exportación CSV**:
   * **Expandir/Contraer (`.toggle-row`)**: Alterna el texto del ícono `.exp-icon` entre `'add_box'` (+) e `'indeterminate_check_box'` (-) y ejecuta `$(target).fadeIn('fast')` / `fadeOut('fast')`.
   * **Doble Clic (`.dbl-click-export`)**: Captura `$(this).data()` (`subfamilia_clic`, `producto_clic`, `mes_clic`, etc.), arma query string con `$.param(...)` incluyendo los filtros activos y descarga vía `window.location.href = url + '?' + params`.
   * **Botón `EXPORTAR` (`setupExportButton`)**: Recorre `thead`, `tbody` (incluyendo filas hijas ocultas, limpiando los textos de íconos `add_box|indeterminate_check_box`) y `tfoot`, antepone BOM UTF-8 (`\uFEFF`) y une celdas con `;` para apertura directa en Excel en español.

```javascript
// Resumen del núcleo de eventos Slicer (ver archivo completo en references/)
$(document).on('click', '.btn-filter', function () {
    const $btn = $(this);
    const parentId = $btn.closest('.filter-buttons').attr('id');
    if (!parentId) return;
    const filterId = parentId.replace('filter-', '');
    const valor = $btn.data('value').toString();
    const $container = $(`#filter-${filterId}`);
    const actives = $container.find('.btn-filter.active:not(.d-none)').length;

    // Regla de oro: nunca permitir 0 seleccionados en clic directo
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

    if (filterId === 'anio') {
        actualizarFiltrosCascada();
    } else {
        loadReport();
    }
});
```

---

## 5. Arquitectura Back-End (Laravel + PostgreSQL)

### 1. Las 4 Rutas Estándar (`routes/web.php`)

```php
Route::any('/gestion-de-[slug]/{idopcion}', [ReporteController::class, 'actionListarReporte']);
Route::any('/ajax-filtros-dependientes-[slug]', [ReporteController::class, 'actionAjaxFiltrosDependientes']);
Route::any('/ajax-listado-[slug]', [ReporteController::class, 'actionAjaxListarReporte']);
Route::any('/ajax-exportar-detalle-[slug]', [ReporteController::class, 'actionExportarDetalleReporte']);
```

### 2. Reglas del Controlador

* **Seguridad de Opción**: Iniciar `actionListarReporte($idopcion)` validando `$validarurl = $this->user_url($idopcion, 'ver'); if ($validarurl != 'true') return $validarurl;`.
* **Caché de Carga Inicial (`Cache::remember(..., 1800, ...)`)**:
  * Obtener `$anios` ordenados `desc`, `$maxFecha` para `ultima_actualizacion` (`date('d/m/Y', strtotime($maxFecha))`) y `$defaultYear = $anios->first()->anio ?? date('Y')`.
  * Cargar los catálogos de los slicers (`empresas`, `centros`, `canales`, `tipos_clientes`) acotados a `$defaultYear` usando **`whereBetween('v.fecha_orden', ["{$defaultYear}-01-01", "{$defaultYear}-12-31"])`** (permite a PostgreSQL usar índices B-Tree en vez de escaneos secuenciales por `EXTRACT(YEAR ...)`).
* **Cascada Cacheada (`actionAjaxFiltrosDependientes`)**:
  * Cachear por combinación de años (`Cache::remember('reporte_dep_v1_' . implode('_', $anio), 600, ...)`).
  * Retornar `response()->json(['success' => true, 'anios' => ..., 'empresas' => ..., ...])` usando `array_values(array_filter(...))`.
* **Exportación de Detalle CSV por Streaming (`actionExportarDetalleReporte`)**:
  * Retornar `response()->stream($callback, 200, $headers)` con `Content-type: text/csv; charset=UTF-8`, escribir **BOM UTF-8** (`fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF))`) y exportar filas con `fputcsv($file, (array)$row, ';')`.

---

## 6. Reglas de Oro y Verificación

1. **Nunca 0 Seleccionados**: Bloquear la deselección del último chip activo (`if ($btn.hasClass('active') && actives === 1) return;`).
2. **Sincronía HTML ↔ JS en `.toggle-multiselect`**: Selección única inicial = `text-muted` en Blade y `multiselect[id] = false` en JS. Selección múltiple inicial = `text-primary` en Blade y `multiselect[id] = true` en JS.
3. **Respetar `:not(.d-none)`**: Al contar activos, limpiar filtros (`.clear-filter`), colapsar a selección única o evaluar `isAll*`, operar siempre sobre `.btn-filter:not(.d-none)`.
4. **Fallback Automático tras Cascada**: Si al ocultar opciones no disponibles un filtro queda con `filters[id].length === 0`, activar automáticamente el último valor para `mes` o el primero (`stringValores[0]`) para cualquier otro filtro.
5. **No Forzar `#filter-centro` Vertical por ID**: Mantener todos los slicers con `.filter-scroll` horizontal por defecto; usar `.filter-vertical` únicamente como clase explícita en HTML cuando el diseño lo pida.
6. **Fechas Index-Friendly en PostgreSQL**: Filtrar años/meses en SQL mediante rangos `whereBetween` (`YYYY-MM-01` a `YYYY-MM-DD`) en lugar de `WHERE EXTRACT(YEAR FROM fecha) = ...`.
7. **Cache Busting Obligatorio (+1)**: Al crear o editar cualquier `.blade.php`, `.css` o `.js`, incrementar en `+1` `View::share('version', '...')` en [`app/Providers/AppServiceProvider.php`](file:///c:/laragon/www/quipu/app/Providers/AppServiceProvider.php#L58) y ejecutar `php artisan cache:clear` si se modificaron consultas cacheadas.
