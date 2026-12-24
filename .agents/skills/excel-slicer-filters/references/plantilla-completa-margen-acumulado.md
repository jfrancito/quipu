# Plantilla Completa de Referencia: Margen Acumulado

Este documento contiene la implementación completa y probada de `gestion-de-margen-acumulado/{idopcion}` para usar como molde exacto al construir nuevos reportes BI con slicers interactivos, matriz jerárquica expandible y exportación por doble clic.

---

## 1. Rutas (`routes/web.php`)

```php
Route::any('/gestion-de-margen-acumulado/{idopcion}', [MargenAcumuladoController::class, 'actionListarMargenAcumulado']);
Route::any('/ajax-filtros-dependientes-margenacumulado', [MargenAcumuladoController::class, 'actionAjaxFiltrosDependientes']);
Route::any('/ajax-listado-margen-acumulado', [MargenAcumuladoController::class, 'actionAjaxListarMargenAcumulado']);
Route::any('/ajax-exportar-detalle-margen-acumulado', [MargenAcumuladoController::class, 'actionExportarDetalleMargenAcumulado']);
```

---

## 2. Controlador (`app/Http/Controllers/MargenAcumuladoController.php`)

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use App\Traits\UserTraits;
use App\Traits\VentaCostoTraits;

class MargenAcumuladoController extends Controller
{
    use UserTraits;
    use VentaCostoTraits;

    public function actionListarMargenAcumulado($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        View::share('titulo', 'Margen Acumulado');

        $filtrosIniciales = Cache::remember('margen_acumulado_filtros_base_v4', 1800, function () {
            $anios = DB::table('venta_arroz_costeada as v')
                ->whereNotNull('v.fecha_orden')
                ->where('v.fecha_orden', '<>', '1900-01-01')
                ->whereNotNull('v.cantidad_producto2')
                ->where('v.cantidad_producto2', '<>', 0)
                ->whereRaw("TRIM(UPPER(v.familia)) IN ('ARROZ BLANCO', 'CASCARAS', 'MATERIAS PRIMAS', 'PACAS')")
                ->join('productos as prod', 'prod.nombre', '=', 'v.nombre_producto')
                ->where('prod.tipo', 'PRODUCTO TERMINADO')
                ->select(DB::raw('EXTRACT(YEAR FROM v.fecha_orden)::integer as anio'))
                ->distinct()
                ->orderBy('anio', 'desc')
                ->get();

            $maxFecha = DB::table('venta_arroz_costeada as v')
                ->whereNotNull('v.fecha_orden')
                ->where('v.fecha_orden', '<>', '1900-01-01')
                ->whereNotNull('v.cantidad_producto2')
                ->where('v.cantidad_producto2', '<>', 0)
                ->whereRaw("TRIM(UPPER(v.familia)) IN ('ARROZ BLANCO', 'CASCARAS', 'MATERIAS PRIMAS', 'PACAS')")
                ->max('v.fecha_orden');

            $defaultYear = $anios->isNotEmpty() ? $anios->first()->anio : 2026;

            $baseQuery = DB::table('venta_arroz_costeada as v')
                ->whereBetween('v.fecha_orden', ["{$defaultYear}-01-01", "{$defaultYear}-12-31"])
                ->whereNotNull('v.cantidad_producto2')
                ->where('v.cantidad_producto2', '<>', 0)
                ->whereRaw("TRIM(UPPER(v.familia)) IN ('ARROZ BLANCO', 'CASCARAS', 'MATERIAS PRIMAS', 'PACAS')")
                ->whereIn('v.empresa', [
                    'INDUAMERICA COMERCIAL SAC',
                    'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA',
                    'INDUAMERICA INTERNACIONAL S.A.C.',
                    'INDUSTRIA ARROCERA DE AMERICA SAC'
                ]);

            $empresas = (clone $baseQuery)
                ->whereNotNull('v.empresa')
                ->selectRaw("DISTINCT CASE WHEN v.empresa = 'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA' THEN 'INDUAMERICA COMERCIAL SAC' ELSE v.empresa END as empresa")
                ->orderBy('empresa', 'asc')
                ->get();

            $centros = (clone $baseQuery)->whereNotNull('v.centro')->select('v.centro')->distinct()->orderBy('v.centro', 'asc')->get();
            $canales = (clone $baseQuery)->whereNotNull('v.canal')->select('v.canal')->distinct()->orderBy('v.canal', 'asc')->get();
            $tipos_clientes = (clone $baseQuery)->whereNotNull('v.tipo_cliente')->select('v.tipo_cliente')->distinct()->orderBy('v.tipo_cliente', 'asc')->get();

            return compact('anios', 'empresas', 'centros', 'canales', 'tipos_clientes', 'maxFecha');
        });

        return View::make('pages/ventacosto/margenacumulado', [
            'idopcion' => $idopcion,
            'anios' => $filtrosIniciales['anios'],
            'empresas' => $filtrosIniciales['empresas'],
            'centros' => $filtrosIniciales['centros'],
            'canales' => $filtrosIniciales['canales'],
            'tipos_clientes' => $filtrosIniciales['tipos_clientes'],
            'ultima_actualizacion' => $filtrosIniciales['maxFecha'] ? date('d/m/Y', strtotime($filtrosIniciales['maxFecha'])) : 'N/A'
        ]);
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $anio = $request->input('anio') ? (is_array($request->input('anio')) ? $request->input('anio') : array_filter(explode(',', $request->input('anio')))) : [];
            $cacheKey = 'margen_acumulado_dep_v4_' . implode('_', (array)$anio);

            $result = Cache::remember($cacheKey, 600, function () use ($anio) {
                $anios = DB::table('venta_arroz_costeada as v')
                    ->whereNotNull('v.fecha_orden')
                    ->where('v.fecha_orden', '<>', '1900-01-01')
                    ->whereNotNull('v.cantidad_producto2')
                    ->where('v.cantidad_producto2', '<>', 0)
                    ->whereRaw("TRIM(UPPER(v.familia)) IN ('ARROZ BLANCO', 'CASCARAS', 'MATERIAS PRIMAS', 'PACAS')")
                    ->join('productos as prod', 'prod.nombre', '=', 'v.nombre_producto')
                    ->where('prod.tipo', 'PRODUCTO TERMINADO')
                    ->select(DB::raw('EXTRACT(YEAR FROM v.fecha_orden)::integer as anio'))
                    ->distinct()
                    ->orderBy('anio', 'desc')
                    ->pluck('anio')
                    ->map(fn($v) => (int)$v)
                    ->toArray();

                $baseQuery = DB::table('venta_arroz_costeada as v')
                    ->whereNotNull('v.cantidad_producto2')
                    ->where('v.cantidad_producto2', '<>', 0)
                    ->whereRaw("TRIM(UPPER(v.familia)) IN ('ARROZ BLANCO', 'CASCARAS', 'MATERIAS PRIMAS', 'PACAS')")
                    ->whereIn('v.empresa', [
                        'INDUAMERICA COMERCIAL SAC',
                        'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA',
                        'INDUAMERICA INTERNACIONAL S.A.C.',
                        'INDUSTRIA ARROCERA DE AMERICA SAC'
                    ]);

                if (!empty($anio)) {
                    $baseQuery->where(function ($q) use ($anio) {
                        foreach ((array)$anio as $yr) {
                            $y = intval($yr);
                            if ($y > 0) {
                                $q->orWhereBetween('v.fecha_orden', ["{$y}-01-01", "{$y}-12-31"]);
                            }
                        }
                    });
                }

                $empresas = (clone $baseQuery)->whereNotNull('v.empresa')
                    ->selectRaw("DISTINCT CASE WHEN v.empresa = 'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA' THEN 'INDUAMERICA COMERCIAL SAC' ELSE v.empresa END as empresa")
                    ->orderBy('empresa', 'asc')->pluck('empresa')->toArray();
                $centros = (clone $baseQuery)->whereNotNull('v.centro')->select('v.centro')->distinct()->orderBy('v.centro', 'asc')->pluck('v.centro')->toArray();
                $canales = (clone $baseQuery)->whereNotNull('v.canal')->select('v.canal')->distinct()->orderBy('v.canal', 'asc')->pluck('v.canal')->toArray();
                $tipos_clientes = (clone $baseQuery)->whereNotNull('v.tipo_cliente')->select('v.tipo_cliente')->distinct()->orderBy('v.tipo_cliente', 'asc')->pluck('v.tipo_cliente')->toArray();

                return [
                    'anios' => array_values(array_filter($anios)),
                    'empresas' => array_values(array_filter($empresas)),
                    'centros' => array_values(array_filter($centros)),
                    'canales' => array_values(array_filter($canales)),
                    'tipos_clientes' => array_values(array_filter($tipos_clientes))
                ];
            });

            return response()->json(array_merge(['success' => true], $result));
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionExportarDetalleMargenAcumulado(Request $request)
    {
        // Ejemplo de streaming CSV con UTF-8 BOM y separador ';' para Excel
        $data = collect([]); // Resultado de la consulta filtrada por celda clickeada
        if ($data->isEmpty()) {
            return "No hay registros detallados para exportar con los filtros seleccionados";
        }

        $filename = "detalle_reporte_" . date('Ymd_His') . ".csv";
        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM
            fputcsv($file, array_keys((array)$data[0]), ';');
            foreach ($data as $row) {
                fputcsv($file, (array)$row, ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
```

---

## 3. JavaScript Completo (`public/assets/js/reporte/ventacosto/margenacumulado.js`)

```javascript
$(document).ready(function () {
    "use strict";

    let filters = {
        anio: [],
        empresa: [],
        centro: [],
        canal: [],
        tipo_cliente: []
    };

    const multiselect = {
        anio: false,         // Única por defecto (text-muted en HTML)
        empresa: true,       // Múltiple por defecto (text-primary en HTML)
        centro: true,        // Múltiple por defecto (text-primary en HTML)
        canal: true,         // Múltiple por defecto (text-primary en HTML)
        tipo_cliente: true   // Múltiple por defecto, preseleccionando TERCERO
    };

    let previousYears = [];
    let resetMesToLast = false;
    let cargandoCascada = false;

    init();

    function init() {
        // 1. Año: más reciente (primer botón)
        const $primerAnio = $('#filter-anio .btn-filter').first();
        if ($primerAnio.length) {
            $primerAnio.addClass('active');
            filters.anio.push($primerAnio.data('value').toString());
            previousYears = [...filters.anio];
        }

        // (Opcional si existe #filter-mes en modo único): último mes disponible
        if ($('#filter-mes').length && filters.mes !== undefined) {
            const $lastMes = $('#filter-mes .btn-filter').last();
            if ($lastMes.length) {
                $lastMes.addClass('active');
                filters.mes.push($lastMes.data('value').toString());
            }
        }

        // Empresa, Centro, Canal: todos activos por defecto
        ['empresa', 'centro', 'canal'].forEach(key => {
            $(`#filter-${key} .btn-filter`).each(function () {
                $(this).addClass('active');
                filters[key].push($(this).data('value').toString());
            });
        });

        // Tipo Cliente: TERCERO por defecto, o primero si no existe
        let terceroEncontrado = false;
        $('#filter-tipo_cliente .btn-filter').each(function () {
            const val = $(this).data('value').toString().trim().toUpperCase();
            if (val === 'TERCERO') {
                $(this).addClass('active');
                filters.tipo_cliente.push($(this).data('value').toString());
                terceroEncontrado = true;
            }
        });
        if (!terceroEncontrado) {
            const $primerTipo = $('#filter-tipo_cliente .btn-filter').first();
            if ($primerTipo.length) {
                $primerTipo.addClass('active');
                filters.tipo_cliente.push($primerTipo.data('value').toString());
            }
        }

        // 2. Sincronizar estado visual de iconos .toggle-multiselect
        Object.keys(multiselect).forEach(key => {
            const $btn = $(`.toggle-multiselect[data-filter="${key}"]`);
            if (multiselect[key]) {
                $btn.removeClass('text-muted').addClass('text-primary');
            } else {
                $btn.removeClass('text-primary').addClass('text-muted');
            }
        });

        // 3. Click en chip de filtro (.btn-filter)
        $(document).on('click', '.btn-filter', function () {
            const $btn = $(this);
            const parentId = $btn.closest('.filter-buttons').attr('id');
            if (!parentId) return;
            const filterId = parentId.replace('filter-', '');
            const valor = $btn.data('value').toString();

            const $container = $(`#filter-${filterId}`);
            const actives = $container.find('.btn-filter.active:not(.d-none)').length;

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

        // 4. Toggle Multiselección (.toggle-multiselect)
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

        // 5. Limpiar / Seleccionar Todos (.clear-filter)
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

            if (filterId === 'anio') {
                actualizarFiltrosCascada();
            } else {
                loadReport();
            }
        });

        setupExportButton('btn-export-margen', 'tbl-margen-acumulado', 'reporte_margen_acumulado');
        loadReport();
    }

    function actualizarFiltrosCascada() {
        if (cargandoCascada) return;
        cargandoCascada = true;

        const currentYearsStr = filters.anio.join(',');
        if (currentYearsStr !== previousYears.join(',')) {
            resetMesToLast = true;
            previousYears = [...filters.anio];
        }

        const isAll = key => filters[key] && filters[key].length === $(`#filter-${key} .btn-filter:not(.d-none)`).length;

        $.ajax({
            url: window.baseUrl + '/ajax-filtros-dependientes-margenacumulado',
            method: 'POST',
            data: {
                _token: $('#token').val(),
                anio: filters.anio.join(','),
                empresa: isAll('empresa') ? '' : filters.empresa.join(','),
                centro: isAll('centro') ? '' : filters.centro.join(','),
                canal: isAll('canal') ? '' : filters.canal.join(','),
                tipo_cliente: isAll('tipo_cliente') ? '' : filters.tipo_cliente.join(',')
            },
            success: function (resp) {
                cargandoCascada = false;
                if (resp.success) {
                    actualizarContenedorFiltro('anio', resp.anios, false);
                    if (resp.meses) actualizarContenedorFiltro('mes', resp.meses, false);
                    actualizarContenedorFiltro('empresa', resp.empresas, false);
                    actualizarContenedorFiltro('centro', resp.centros, false);
                    actualizarContenedorFiltro('canal', resp.canales, false);
                    actualizarContenedorFiltro('tipo_cliente', resp.tipos_clientes, false);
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

        if (seleccionarTodos) filters[filterId] = [];

        $container.find('.btn-filter').each(function () {
            const $btn = $(this);
            const val = $btn.data('value').toString();

            if (stringValores.includes(val)) {
                $btn.removeClass('d-none');
                if (seleccionarTodos) {
                    $btn.addClass('active');
                    filters[filterId].push(val);
                } else {
                    $btn.toggleClass('active', filters[filterId].includes(val));
                }
            } else {
                $btn.addClass('d-none').removeClass('active');
                filters[filterId] = filters[filterId].filter(v => v !== val);
            }
        });

        if (filters[filterId].length === 0 && stringValores.length > 0) {
            const defaultVal = filterId === 'mes' ? stringValores[stringValores.length - 1] : stringValores[0];
            $container.find(`.btn-filter[data-value="${defaultVal}"]`).addClass('active');
            filters[filterId] = [defaultVal];
        }
    }

    function attachTableEvents() {
        $('.toggle-row').off('click').on('click', function () {
            const $row = $(this);
            const target = $row.data('target');
            const $icon = $row.find('.exp-icon');
            const isExpanded = $icon.text() === 'indeterminate_check_box';

            if (isExpanded) {
                $icon.text('add_box');
                $(target).fadeOut('fast');
            } else {
                $icon.text('indeterminate_check_box');
                $(target).fadeIn('fast');
            }
        });

        $('.dbl-click-export').off('dblclick').on('dblclick', function () {
            const d = $(this).data();
            const url = window.baseUrl + '/ajax-exportar-detalle-margen-acumulado';
            const isAll = key => filters[key] && filters[key].length === $(`#filter-${key} .btn-filter:not(.d-none)`).length;
            const totalAnios = $('#filter-anio .btn-filter:not(.d-none)').length;

            const params = $.param({
                anio: (totalAnios > 1 && filters.anio.length === totalAnios) ? '' : filters.anio.join(','),
                empresa: isAll('empresa') ? '' : filters.empresa.join(','),
                centro: isAll('centro') ? '' : filters.centro.join(','),
                canal: isAll('canal') ? '' : filters.canal.join(','),
                tipo_cliente: isAll('tipo_cliente') ? '' : filters.tipo_cliente.join(','),
                sub_familia_clic: d.subfamilia_clic || '',
                producto_clic: d.producto_clic || '',
                mes_clic: d.mes_clic || '',
                _token: $('#token').val()
            });

            window.location.href = url + '?' + params;
        });
    }

    function setupExportButton(btnId, tableId, filename) {
        $(`#${btnId}`).off('click').on('click', function () {
            let csv = ['\uFEFF'];

            $(`#${tableId} thead tr`).each(function () {
                let r = [];
                $(this).find('th').each(function () {
                    r.push('"' + $(this).text().trim().replace(/"/g, '""') + '"');
                });
                if (r.length > 0) csv.push(r.join(';'));
            });

            $(`#${tableId} tbody tr`).each(function () {
                let r = [];
                $(this).find('td').each(function () {
                    let t = $(this).text().trim().replace(/add_box|indeterminate_check_box/g, '').trim();
                    r.push('"' + t.replace(/"/g, '""') + '"');
                });
                if (r.length > 0) csv.push(r.join(';'));
            });

            $(`#${tableId} tfoot tr`).each(function () {
                let r = [];
                $(this).find('td').each(function () {
                    r.push('"' + $(this).text().trim().replace(/"/g, '""') + '"');
                });
                if (r.length > 0) csv.push(r.join(';'));
            });

            const blob = new Blob([csv.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement("a");
            link.setAttribute("href", URL.createObjectURL(blob));
            link.setAttribute("download", `${filename}_${new Date().toISOString().slice(0, 10)}.csv`);
            link.click();
        });
    }
});
```
