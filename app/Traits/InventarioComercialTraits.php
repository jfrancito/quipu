<?php

namespace App\Traits;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

trait InventarioComercialTraits
{
    /**
     * Obtiene todas las fechas distintas (YYYY-MM-DD) presentes en reporte_inventario en <500 ms
     * mediante Index Skip-Scan recursivo sobre idx_reporte_inventario_fecha_ejecucion,
     * evitando escaneos secuenciales sobre millones de filas.
     */
    protected function obtenerFechasInventarioDisponibles(): array
    {
        $rows = DB::select("
            WITH RECURSIVE fechas AS (
                SELECT MIN(fecha_ejecucion) AS fecha
                FROM reporte_inventario
                WHERE fecha_ejecucion IS NOT NULL
                UNION ALL
                SELECT (
                    SELECT MIN(r.fecha_ejecucion)
                    FROM reporte_inventario r
                    WHERE r.fecha_ejecucion > f.fecha
                )
                FROM fechas f
                WHERE f.fecha IS NOT NULL
            )
            SELECT fecha::text AS fecha
            FROM fechas
            WHERE fecha IS NOT NULL
            ORDER BY fecha ASC
        ");

        return array_map(fn($r) => $r->fecha, $rows);
    }

    /**
     * Catálogo base cacheado compartido por todos los reportes de Inventario Comercial
     * (invalida automáticamente al detectar una nueva fecha_ejecucion).
     */
    protected function obtenerFiltrosBaseInventario(): array
    {
        $maxFecha = DB::table('reporte_inventario')->max('fecha_ejecucion');
        $cacheKey = 'inv_comercial_filtros_base_v3_' . ($maxFecha ?: 'empty');

        return Cache::remember($cacheKey, 1800, function () use ($maxFecha) {
            $fechas = $this->obtenerFechasInventarioDisponibles();

            $aniosMap = [];
            $fechasArbol = [];

            foreach ($fechas as $f) {
                $y = (int)substr($f, 0, 4);
                $m = (int)substr($f, 5, 2);
                $d = (int)substr($f, 8, 2);
                $aniosMap[$y] = true;
                $fechasArbol[$y][$m][$d] = true;
            }

            foreach ($fechasArbol as $y => $mesesArr) {
                ksort($mesesArr);
                foreach ($mesesArr as $m => $diasArr) {
                    $dKeys = array_keys($diasArr);
                    sort($dKeys);
                    $mesesArr[$m] = $dKeys;
                }
                $fechasArbol[$y] = $mesesArr;
            }

            $aniosNums = array_keys($aniosMap);
            rsort($aniosNums);
            $anios = collect(array_map(fn($y) => (object)['anio' => $y], $aniosNums));

            $defaultYear = !empty($aniosNums) ? $aniosNums[0] : (int)date('Y');
            $mesesActivos = !empty($fechasArbol[$defaultYear]) ? array_keys($fechasArbol[$defaultYear]) : [];
            sort($mesesActivos);

            $defaultMonth = !empty($mesesActivos) ? end($mesesActivos) : 1;
            $diasActivos = !empty($fechasArbol[$defaultYear][$defaultMonth])
                ? $fechasArbol[$defaultYear][$defaultMonth]
                : [];

            $emprSql = $this->sqlEmprPropietaria('r');

            // Consultar catálogos rápidos sobre el índice de maxFecha (~5,500 filas en <350ms)
            $baseMax = DB::table('reporte_inventario as r')
                ->whereNotNull('r.nom_centro')
                ->whereRaw("TRIM(r.nom_centro) <> ''");
            if ($maxFecha) {
                $baseMax->where('r.fecha_ejecucion', $maxFecha);
            }

            $empresas = (clone $baseMax)
                ->whereNotNull('r.empr_propietaria')
                ->whereRaw("TRIM(r.empr_propietaria) <> ''")
                ->selectRaw("DISTINCT {$emprSql} as empr_propietaria")
                ->orderBy('empr_propietaria', 'asc')
                ->get();

            if ($empresas->isEmpty()) {
                $empresas = collect([
                    (object)['empr_propietaria' => 'INDUAMERICA COMERCIAL SAC'],
                    (object)['empr_propietaria' => 'INDUAMERICA INTERNACIONAL S.A.C.'],
                ]);
            }

            $centros = DB::table('tipo_almacen')
                ->whereNotNull('centro')
                ->whereRaw("TRIM(centro) <> ''")
                ->selectRaw("DISTINCT TRIM(centro) as centro")
                ->orderBy('centro', 'asc')
                ->get();

            $familiasMax = (clone $baseMax)
                ->whereNotNull('r.familia')
                ->whereRaw("TRIM(r.familia) <> ''")
                ->selectRaw("DISTINCT TRIM(r.familia) as familia")
                ->pluck('familia');
            $familiasIgv = DB::table('igv_familia')
                ->selectRaw("DISTINCT TRIM(familia) as familia")
                ->pluck('familia');
            $familias = $familiasMax->merge($familiasIgv)->unique()->sort()->values()
                ->map(fn($f) => (object)['familia' => $f]);

            $tipos = DB::table('tipo_almacen')
                ->whereNotNull('tipo')
                ->whereRaw("TRIM(tipo) <> ''")
                ->selectRaw("DISTINCT TRIM(tipo) as tipo")
                ->orderBy('tipo', 'asc')
                ->pluck('tipo')
                ->values();
            if ($tipos->isEmpty()) {
                $tipos = collect(['FISICO', 'VIRTUAL']);
            }

            $intExts = DB::table('tipo_almacen')
                ->whereNotNull('int_ext')
                ->whereRaw("TRIM(int_ext) <> ''")
                ->selectRaw("DISTINCT TRIM(int_ext) as int_ext")
                ->orderBy('int_ext', 'asc')
                ->pluck('int_ext')
                ->values();
            if ($intExts->isEmpty()) {
                $intExts = collect(['EXT', 'INTERNO']);
            }

            return [
                'anios'                => $anios,
                'defaultYear'          => $defaultYear,
                'defaultMonth'         => $defaultMonth,
                'mesesActivos'         => $mesesActivos,
                'diasActivos'          => $diasActivos,
                'fechasArbol'          => $fechasArbol,
                'empresas'             => $empresas,
                'centros'              => $centros,
                'familias'             => $familias,
                'tipos'                => $tipos,
                'intExts'              => $intExts,
                'maxFecha'             => $maxFecha,
                'ultima_actualizacion' => $maxFecha ? date('d/m/Y', strtotime($maxFecha)) : 'N/A',
                'nombresMeses'         => [
                    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
                ],
            ];
        });
    }

    /**
     * Respuesta JSON estándar para fallback de cascada de filtros dependientes.
     */
    protected function respuestaFiltrosDependientesInventario(array $input)
    {
        $parse = function ($key) use ($input): array {
            $v = $input[$key] ?? null;
            if (empty($v)) return [];
            return is_array($v) ? $v : array_filter(explode(',', (string)$v));
        };

        $anio = array_values(array_filter(array_map('intval', $parse('anio')), fn($y) => $y > 0));
        $mes  = array_values(array_filter(array_map('intval', $parse('mes')), fn($m) => $m >= 1 && $m <= 12));

        $base = $this->obtenerFiltrosBaseInventario();
        $arbol = $base['fechasArbol'];

        $aniosList = array_map('intval', array_keys($arbol));
        rsort($aniosList);

        $aniosTarget = !empty($anio) ? $anio : (!empty($aniosList) ? [$aniosList[0]] : []);
        $mesesMap = [];
        $diasPorMes = [];

        foreach ($aniosTarget as $y) {
            if (!empty($arbol[$y])) {
                foreach ($arbol[$y] as $m => $dArr) {
                    $mesesMap[(int)$m] = true;
                    foreach ($dArr as $d) {
                        $diasPorMes[(int)$m][(int)$d] = true;
                    }
                }
            }
        }

        $mesesList = array_keys($mesesMap);
        sort($mesesList);

        $mesesValidos = array_values(array_intersect($mes, $mesesList));
        $mesesParaDias = !empty($mesesValidos) ? $mesesValidos : (!empty($mesesList) ? [end($mesesList)] : []);

        $diasMap = [];
        foreach ($mesesParaDias as $mTarget) {
            if (!empty($diasPorMes[$mTarget])) {
                foreach (array_keys($diasPorMes[$mTarget]) as $dVal) {
                    $diasMap[$dVal] = true;
                }
            }
        }
        $diasList = array_keys($diasMap);
        sort($diasList);

        return response()->json([
            'success'  => true,
            'anios'    => $aniosList,
            'meses'    => $mesesList,
            'dias'     => $diasList,
            'empresas' => $base['empresas']->pluck('empr_propietaria')->values()->toArray(),
            'centros'  => $base['centros']->pluck('centro')->values()->toArray(),
            'familias' => $base['familias']->pluck('familia')->values()->toArray(),
            'tipos'    => $base['tipos']->values()->toArray(),
            'int_exts' => $base['intExts']->values()->toArray(),
        ]);
    }

    /**
     * Expresión SQL normalizada para EMPR PROPIETARIA (homologa razón social como en Power Query).
     */
    protected function sqlEmprPropietaria(string $alias = 'r'): string
    {
        return "CASE WHEN TRIM({$alias}.empr_propietaria) = 'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA' THEN 'INDUAMERICA COMERCIAL SAC' ELSE COALESCE(TRIM({$alias}.empr_propietaria), '') END";
    }

    /**
     * Expresión SQL normalizada para la llave compuesta C/E/A (CENTRO/EMPR PROPIETARIA/ALMACEN) en mayúsculas y sin espacios laterales.
     */
    protected function sqlCeaNorm(string $alias = 'r'): string
    {
        $empr = $this->sqlEmprPropietaria($alias);
        return "UPPER(TRIM({$alias}.nom_centro) || '/' || ({$empr}) || '/' || COALESCE(TRIM({$alias}.nom_almacen), ''))";
    }

    /**
     * Expresión SQL de la columna calculada DAX T COSTO2:
     * IF([FECHA.1] < '2025-01-01', (1 + RELATED(IGV[%])) * [COSTO TOTAL], [COSTO TOTAL])
     */
    protected function sqlTCosto2(string $rAlias = 'r', string $igvAlias = 'igv'): string
    {
        return "CASE WHEN {$rAlias}.fecha_ejecucion < '2025-01-01' THEN (1 + COALESCE({$igvAlias}.porcentaje, 0)) * COALESCE({$rAlias}.costo_total, 0) ELSE COALESCE({$rAlias}.costo_total, 0) END";
    }

    /**
     * Expresión SQL de la columna calculada DAX Peso (T Stock 50 kg):
     * (IF(RELATED(PRODUCTO1[peso]) * [STOCK] = BLANK(), [STOCK], RELATED(PRODUCTO1[peso]) * [STOCK])) / 50
     */
    protected function sqlPeso50kg(string $rAlias = 'r', string $prodAlias = 'prod'): string
    {
        return "(CASE WHEN {$prodAlias}.peso IS NULL THEN COALESCE({$rAlias}.stock, 0) ELSE {$prodAlias}.peso * COALESCE({$rAlias}.stock, 0) END) / 50.0";
    }

    /**
     * Aplica filtros de fecha (anio, mes, dia) sobre fecha_ejecucion aprovechando el índice B-Tree
     * idx_reporte_inventario_fecha_ejecucion (evitando escaneos secuenciales con EXTRACT).
     */
    protected function aplicarFiltrosFechaInventario($query, array $filtros = [], string $col = 'r.fecha_ejecucion')
    {
        $parseList = function ($val): array {
            if (empty($val)) return [];
            $arr = is_array($val) ? $val : explode(',', (string)$val);
            return array_values(array_filter(array_map('intval', $arr), fn($v) => $v > 0));
        };

        $anios = $parseList($filtros['anio'] ?? null);
        $meses = array_values(array_filter($parseList($filtros['mes'] ?? null), fn($m) => $m >= 1 && $m <= 12));
        $dias  = array_values(array_filter($parseList($filtros['dia'] ?? null), fn($d) => $d >= 1 && $d <= 31));

        if (empty($anios) && empty($meses) && empty($dias)) {
            return $query;
        }

        if (empty($anios)) {
            $maxFecha = DB::table('reporte_inventario')->max('fecha_ejecucion');
            $anios = [$maxFecha ? (int)date('Y', strtotime($maxFecha)) : (int)date('Y')];
        }

        if (!empty($dias)) {
            $mesesIter = !empty($meses) ? $meses : range(1, 12);
            $fechasExactas = [];
            foreach ($anios as $y) {
                foreach ($mesesIter as $m) {
                    foreach ($dias as $d) {
                        if (checkdate($m, $d, $y)) {
                            $fechasExactas[] = sprintf('%04d-%02d-%02d', $y, $m, $d);
                        }
                    }
                }
            }
            if (!empty($fechasExactas)) {
                $query->whereIn($col, $fechasExactas);
            } else {
                $query->whereRaw('1 = 0');
            }
            return $query;
        }

        $rangos = [];
        foreach ($anios as $y) {
            if (empty($meses)) {
                $rangos[] = ["{$y}-01-01", "{$y}-12-31"];
            } else {
                foreach ($meses as $m) {
                    $start = sprintf('%04d-%02d-01', $y, $m);
                    $lastDay = date('t', strtotime($start));
                    $rangos[] = [$start, sprintf('%04d-%02d-%02d', $y, $m, $lastDay)];
                }
            }
        }

        $query->where(function ($q) use ($col, $rangos) {
            foreach ($rangos as $r) {
                $q->orWhereBetween($col, [$r[0], $r[1]]);
            }
        });

        return $query;
    }

    /**
     * Consulta base STOCK COMERCIAL unida con ALMACEN (tipo_almacen), IGV (igv_familia) y opcionalmente PRODUCTO1 (productos),
     * replicando exactamente el modelo Power Pivot de 05 Inventario Comercial.xlsx.
     */
    protected function stockComercialBase(array $filtros = [], bool $joinProductos = false)
    {
        $ceaExpr = $this->sqlCeaNorm('r');

        $query = DB::table('reporte_inventario as r')
            ->leftJoin('tipo_almacen as alm', 'alm.cea_norm', '=', DB::raw($ceaExpr))
            ->leftJoin('igv_familia as igv', function ($join) {
                $join->on(DB::raw('UPPER(TRIM(r.familia))'), '=', DB::raw('UPPER(TRIM(igv.familia))'));
            })
            ->whereNotNull('r.nom_centro')
            ->whereRaw("TRIM(r.nom_centro) <> ''");

        if ($joinProductos) {
            $query->leftJoin('productos as prod', 'prod.nombre', '=', DB::raw('TRIM(r.nom_producto)'));
        }

        // 1. Filtros de Fecha (Año / Mes / Día) usando índice B-Tree
        $this->aplicarFiltrosFechaInventario($query, $filtros, 'r.fecha_ejecucion');

        // 2. Filtro Empresa Propietaria (homologación de razón social)
        if (!empty($filtros['empr_propietaria'])) {
            $values = is_array($filtros['empr_propietaria'])
                ? $filtros['empr_propietaria']
                : array_filter(array_map('trim', explode(',', (string)$filtros['empr_propietaria'])));

            if (!empty($values)) {
                if (in_array('INDUAMERICA COMERCIAL SAC', $values, true) && !in_array('INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA', $values, true)) {
                    $values[] = 'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA';
                }
                $query->whereIn(DB::raw('TRIM(r.empr_propietaria)'), $values);
            }
        }

        // 3. Filtro Tipo de Almacén (FISICO / VIRTUAL / SIN TIPO)
        if (!empty($filtros['tipo'])) {
            $values = is_array($filtros['tipo'])
                ? $filtros['tipo']
                : array_filter(array_map('trim', explode(',', (string)$filtros['tipo'])));

            if (!empty($values)) {
                $query->whereIn(DB::raw("COALESCE(NULLIF(TRIM(alm.tipo), ''), 'SIN TIPO')"), $values);
            }
        }

        // 4. Filtro INT/EXT (INTERNO / EXT / SIN CLASIFICAR)
        if (!empty($filtros['int_ext'])) {
            $values = is_array($filtros['int_ext'])
                ? $filtros['int_ext']
                : array_filter(array_map('trim', explode(',', (string)$filtros['int_ext'])));

            if (!empty($values)) {
                $query->whereIn(DB::raw("COALESCE(NULLIF(TRIM(alm.int_ext), ''), 'SIN CLASIFICAR')"), $values);
            }
        }

        // 5. Filtro Familia
        if (!empty($filtros['familia'])) {
            $values = is_array($filtros['familia'])
                ? $filtros['familia']
                : array_filter(array_map('trim', explode(',', (string)$filtros['familia'])));

            if (!empty($values)) {
                $query->whereIn(DB::raw("COALESCE(NULLIF(TRIM(r.familia), ''), 'SIN FAMILIA')"), $values);
            }
        }

        // 6. Filtro Centro
        if (!empty($filtros['centro'])) {
            $values = is_array($filtros['centro'])
                ? $filtros['centro']
                : array_filter(array_map('trim', explode(',', (string)$filtros['centro'])));

            if (!empty($values)) {
                $query->whereIn(DB::raw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro))"), $values);
            }
        }

        return $query;
    }

    /**
     * Streaming estándar de detalle transaccional CSV con UTF-8 BOM y separador ';' para Excel.
     */
    protected function streamDetalleInventarioCsv($query, string $filenamePrefix)
    {
        $emprSql    = $this->sqlEmprPropietaria('r');
        $tCostoExpr = $this->sqlTCosto2('r', 'igv');
        $peso50Expr = $this->sqlPeso50kg('r', 'prod');

        $query->select([
            'r.fecha_ejecucion as Fecha',
            DB::raw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro)) as \"Centro\""),
            DB::raw("{$emprSql} as \"Empr.Propietaria\""),
            DB::raw("TRIM(r.empr_servicio) as \"Empr.Prov.Servicio\""),
            DB::raw("COALESCE(NULLIF(TRIM(alm.tipo), ''), 'SIN TIPO') as \"TipoAlmacen\""),
            DB::raw("COALESCE(NULLIF(TRIM(alm.int_ext), ''), 'SIN CLASIFICAR') as \"IntExt\""),
            DB::raw("COALESCE(NULLIF(TRIM(alm.almacen), ''), TRIM(r.nom_almacen)) as \"Almacen\""),
            DB::raw("TRIM(r.tipo_inv) as \"TipoInventario\""),
            DB::raw("COALESCE(NULLIF(TRIM(r.familia), ''), 'SIN FAMILIA') as \"Familia\""),
            DB::raw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA') as \"SubFamilia\""),
            DB::raw("TRIM(r.cod_producto) as \"CodProducto\""),
            DB::raw("TRIM(r.nom_producto) as \"Producto\""),
            DB::raw("TRIM(r.cod_lote) as \"Lote\""),
            DB::raw("TRIM(r.um) as \"Unidad\""),
            'r.fec_inv as UltMov',
            DB::raw("COALESCE(r.stock, 0) as \"Stock\""),
            DB::raw("ROUND(({$peso50Expr})::numeric, 4) as \"Stock50kg\""),
            DB::raw("COALESCE(r.costo_unit, 0) as \"CostoUnit\""),
            DB::raw("COALESCE(r.costo_total, 0) as \"CostoTotal\""),
            DB::raw("ROUND(({$tCostoExpr})::numeric, 4) as \"TCosto\"")
        ])
        ->orderBy('r.fecha_ejecucion', 'asc')
        ->orderBy(DB::raw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro))"), 'asc')
        ->orderBy(DB::raw("COALESCE(NULLIF(TRIM(r.familia), ''), 'SIN FAMILIA')"), 'asc')
        ->orderBy(DB::raw("TRIM(r.nom_producto)"), 'asc');

        $filename = $filenamePrefix . '_' . date('Ymd_His') . '.csv';
        $headers = [
            'Content-type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=$filename",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0'
        ];

        $callback = function () use ($query) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $headerWritten = false;
            foreach ($query->cursor() as $row) {
                $arr = (array)$row;
                if (!$headerWritten) {
                    fputcsv($file, array_keys($arr), ';');
                    $headerWritten = true;
                }
                fputcsv($file, $arr, ';');
            }

            if (!$headerWritten) {
                fputcsv($file, ['Mensaje'], ';');
                fputcsv($file, ['No hay registros detallados para exportar con los filtros seleccionados'], ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
