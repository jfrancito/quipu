<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use App\Traits\UserTraits;
use App\Traits\InventarioComercialTraits;

class IFamiliaInventarioController extends Controller
{
    use UserTraits;
    use InventarioComercialTraits;

    public function actionListarIFamilia($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'I Familia - Inventario Comercial');

        // Consulta instantánea sobre índice B-Tree para invalidar caché automáticamente cuando entran nuevos días
        $maxFecha = DB::table('reporte_inventario')->max('fecha_ejecucion');
        $cacheKey = 'ifamilia_inv_filtros_base_v2_' . ($maxFecha ?: 'empty');

        $filtrosIniciales = Cache::remember($cacheKey, 1800, function () use ($maxFecha) {
            // Skip-scan sobre índice B-Tree (<15 ms incluso con +4.5M de filas)
            $fechas = $this->obtenerFechasInventarioDisponibles();

            $aniosMap = [];
            $mesesPorAnio = [];
            $diasPorAnioMes = [];
            $fechasArbol = [];

            foreach ($fechas as $f) {
                $y = (int)substr($f, 0, 4);
                $m = (int)substr($f, 5, 2);
                $d = (int)substr($f, 8, 2);
                $aniosMap[$y] = true;
                $mesesPorAnio[$y][$m] = true;
                $diasPorAnioMes["{$y}-{$m}"][$d] = true;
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
            $mesesActivos = !empty($mesesPorAnio[$defaultYear]) ? array_keys($mesesPorAnio[$defaultYear]) : [];
            sort($mesesActivos);

            $defaultMonth = !empty($mesesActivos) ? end($mesesActivos) : 1;
            $diasActivos = !empty($diasPorAnioMes["{$defaultYear}-{$defaultMonth}"])
                ? array_keys($diasPorAnioMes["{$defaultYear}-{$defaultMonth}"])
                : [];
            sort($diasActivos);

            // Tomar empresas sobre la última fecha disponible (usa índice B-Tree, ~5k filas en <10 ms)
            $emprSql = $this->sqlEmprPropietaria('r');
            $empresasQuery = DB::table('reporte_inventario as r')
                ->whereNotNull('r.empr_propietaria')
                ->whereRaw("TRIM(r.empr_propietaria) <> ''");
            if ($maxFecha) {
                $empresasQuery->where('r.fecha_ejecucion', $maxFecha);
            }
            $empresasTodas = $empresasQuery
                ->selectRaw("DISTINCT {$emprSql} as empr_propietaria")
                ->orderBy('empr_propietaria', 'asc')
                ->get();

            if ($empresasTodas->isEmpty()) {
                $empresasTodas = collect([
                    (object)['empr_propietaria' => 'INDUAMERICA COMERCIAL SAC'],
                    (object)['empr_propietaria' => 'INDUAMERICA INTERNACIONAL S.A.C.'],
                ]);
            }

            // Catálogo de Tipos de Almacén desde maestro tipo_almacen (FISICO, VIRTUAL)
            $tiposCatalogo = DB::table('tipo_almacen')
                ->whereNotNull('tipo')
                ->whereRaw("TRIM(tipo) <> ''")
                ->selectRaw("DISTINCT TRIM(tipo) as tipo")
                ->orderBy('tipo', 'asc')
                ->pluck('tipo')
                ->values();

            if ($tiposCatalogo->isEmpty()) {
                $tiposCatalogo = collect(['FISICO', 'VIRTUAL']);
            }
            $tiposActivos = $tiposCatalogo->toArray();

            return compact(
                'anios',
                'defaultYear',
                'defaultMonth',
                'mesesActivos',
                'diasActivos',
                'fechasArbol',
                'empresasTodas',
                'tiposCatalogo',
                'tiposActivos',
                'maxFecha'
            );
        });

        $nombresMeses = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        return View::make('pages/inventariocomercial/ifamilia', [
            'idopcion'             => $idopcion,
            'anios'                => $filtrosIniciales['anios'],
            'nombresMeses'         => $nombresMeses,
            'mesesActivos'         => $filtrosIniciales['mesesActivos'],
            'diasActivos'          => $filtrosIniciales['diasActivos'],
            'fechasArbol'          => $filtrosIniciales['fechasArbol'],
            'empresas'             => $filtrosIniciales['empresasTodas'],
            'tiposCatalogo'        => $filtrosIniciales['tiposCatalogo'],
            'tiposActivos'         => $filtrosIniciales['tiposActivos'],
            'ultima_actualizacion' => $filtrosIniciales['maxFecha'] ? date('d/m/Y', strtotime($filtrosIniciales['maxFecha'])) : 'N/A'
        ]);
    }

    /**
     * Cascada ultra-rápida de filtros dependientes (Año -> Mes -> Día, Empresas, Tipos)
     */
    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $parse = fn($key) => $request->input($key)
                ? (is_array($request->input($key)) ? $request->input($key) : array_filter(explode(',', (string)$request->input($key))))
                : [];

            $anio = array_values(array_filter(array_map('intval', $parse('anio')), fn($y) => $y > 0));
            $mes  = array_values(array_filter(array_map('intval', $parse('mes')), fn($m) => $m >= 1 && $m <= 12));

            $maxFecha = DB::table('reporte_inventario')->max('fecha_ejecucion');
            $fechasCacheKey = 'ifamilia_inv_fechas_v2_' . ($maxFecha ?: '0');

            // Cachear el árbol completo de fechas + catálogos (<20 ms en frío, <1 ms en caliente)
            $catalogo = Cache::remember($fechasCacheKey, 600, function () use ($maxFecha) {
                $fechas = $this->obtenerFechasInventarioDisponibles();

                $emprSql = $this->sqlEmprPropietaria('r');
                $empQuery = DB::table('reporte_inventario as r')
                    ->whereNotNull('r.empr_propietaria')
                    ->whereRaw("TRIM(r.empr_propietaria) <> ''");
                if ($maxFecha) {
                    $empQuery->where('r.fecha_ejecucion', $maxFecha);
                }
                $empresas = $empQuery
                    ->selectRaw("DISTINCT {$emprSql} as empr_propietaria")
                    ->orderBy('empr_propietaria', 'asc')
                    ->pluck('empr_propietaria')
                    ->toArray();

                if (empty($empresas)) {
                    $empresas = ['INDUAMERICA COMERCIAL SAC', 'INDUAMERICA INTERNACIONAL S.A.C.'];
                }

                $tipos = DB::table('tipo_almacen')
                    ->whereNotNull('tipo')
                    ->whereRaw("TRIM(tipo) <> ''")
                    ->selectRaw("DISTINCT TRIM(tipo) as tipo")
                    ->orderBy('tipo', 'asc')
                    ->pluck('tipo')
                    ->toArray();

                if (empty($tipos)) {
                    $tipos = ['FISICO', 'VIRTUAL'];
                }

                return compact('fechas', 'empresas', 'tipos');
            });

            $aniosMap = [];
            $mesesMap = [];
            $diasPorMes = [];

            foreach ($catalogo['fechas'] as $f) {
                $y = (int)substr($f, 0, 4);
                $m = (int)substr($f, 5, 2);
                $d = (int)substr($f, 8, 2);
                $aniosMap[$y] = true;

                if (empty($anio) || in_array($y, $anio, true)) {
                    $mesesMap[$m] = true;
                    $diasPorMes[$m][$d] = true;
                }
            }

            $aniosList = array_keys($aniosMap);
            rsort($aniosList);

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
                'empresas' => array_values(array_filter($catalogo['empresas'])),
                'tipos'    => array_values(array_filter($catalogo['tipos'])),
            ]);
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes (IFamiliaInventarioController): ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Listado agrupado para la matriz I Familia (Familia -> SubFamilia x Centro -> T Costo)
     */
    public function actionAjaxListarIFamilia(Request $request)
    {
        try {
            $filtros = $request->all();
            $tCostoExpr = $this->sqlTCosto2('r', 'igv');

            $data = $this->stockComercialBase($filtros, false)
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(r.familia), ''), 'SIN FAMILIA') as familia"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA') as subfamilia"),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro)) as centro"),
                    DB::raw("SUM({$tCostoExpr}) as total_costo"),
                    DB::raw("SUM(COALESCE(r.stock, 0)) as total_stock")
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(r.familia), ''), 'SIN FAMILIA')"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA')"),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro))")
                ])
                ->orderBy('familia', 'asc')
                ->orderBy('subfamilia', 'asc')
                ->orderBy('centro', 'asc')
                ->get();

            return response()->json($data);
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxListarIFamilia: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exportación de detalle transaccional CSV al hacer doble clic en cualquier celda
     */
    public function actionExportarDetalleIFamilia(Request $request)
    {
        try {
            $filtros         = $request->all();
            $familia_clic    = $request->input('familia_clic');
            $subfamilia_clic = $request->input('subfamilia_clic');
            $centro_clic     = $request->input('centro_clic');
            $modo_suministro = $request->input('modo_suministro');

            $emprSql    = $this->sqlEmprPropietaria('r');
            $tCostoExpr = $this->sqlTCosto2('r', 'igv');

            $query = $this->stockComercialBase($filtros, true)
                ->when($familia_clic, function ($q) use ($familia_clic) {
                    return $q->whereRaw("COALESCE(NULLIF(TRIM(r.familia), ''), 'SIN FAMILIA') = ?", [$familia_clic]);
                })
                ->when($subfamilia_clic, function ($q) use ($subfamilia_clic) {
                    return $q->whereRaw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA') = ?", [$subfamilia_clic]);
                })
                ->when($centro_clic, function ($q) use ($centro_clic) {
                    return $q->whereRaw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro)) = ?", [$centro_clic]);
                })
                ->when($modo_suministro === '1', function ($q) {
                    return $q->whereRaw("COALESCE(NULLIF(TRIM(r.familia), ''), 'SIN FAMILIA') NOT IN ('ARROZ BLANCO', 'EQUIPOS DE PRODUCCION', 'EQUIPOS GENERALES', 'MATERIAS PRIMAS')");
                })
                ->select([
                    'r.fecha_ejecucion as Fecha',
                    DB::raw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro)) as \"Centro\""),
                    DB::raw("{$emprSql} as \"Empr.Propietaria\""),
                    DB::raw("TRIM(r.empr_servicio) as \"Empr.Prov.Servicio\""),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.tipo), ''), 'SIN TIPO') as \"TipoAlmacen\""),
                    DB::raw("TRIM(r.nom_almacen) as \"Almacen\""),
                    DB::raw("TRIM(r.tipo_inv) as \"TipoInventario\""),
                    DB::raw("COALESCE(NULLIF(TRIM(r.familia), ''), 'SIN FAMILIA') as \"Familia\""),
                    DB::raw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA') as \"SubFamilia\""),
                    DB::raw("TRIM(r.cod_producto) as \"CodProducto\""),
                    DB::raw("TRIM(r.nom_producto) as \"Producto\""),
                    DB::raw("TRIM(r.cod_lote) as \"Lote\""),
                    DB::raw("TRIM(r.um) as \"Unidad\""),
                    'r.fec_inv as UltMov',
                    DB::raw("COALESCE(r.stock, 0) as \"Stock\""),
                    DB::raw("ROUND(((CASE WHEN prod.peso IS NULL THEN COALESCE(r.stock, 0) ELSE prod.peso * COALESCE(r.stock, 0) END) / 50.0)::numeric, 4) as \"Stock50kg\""),
                    DB::raw("COALESCE(r.costo_unit, 0) as \"CostoUnit\""),
                    DB::raw("COALESCE(r.costo_total, 0) as \"CostoTotal\""),
                    DB::raw("ROUND(({$tCostoExpr})::numeric, 4) as \"TCosto\"")
                ])
                ->orderBy('r.fecha_ejecucion', 'asc')
                ->orderBy(DB::raw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro))"), 'asc')
                ->orderBy(DB::raw("COALESCE(NULLIF(TRIM(r.familia), ''), 'SIN FAMILIA')"), 'asc')
                ->orderBy(DB::raw("TRIM(r.nom_producto)"), 'asc');

            $filename = "detalle_inventario_familia_" . date('Ymd_His') . ".csv";
            $headers = [
                "Content-type"        => "text/csv; charset=UTF-8",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ];

            $callback = function () use ($query) {
                $file = fopen('php://output', 'w');
                // UTF-8 BOM para apertura directa en Excel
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
        } catch (\Throwable $e) {
            logger()->error('Error en actionExportarDetalleIFamilia: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
