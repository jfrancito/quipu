<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use App\Traits\UserTraits;
use App\Traits\VentaCostoTraits;

class PrecioPromedioController extends Controller
{
    use UserTraits;
    use VentaCostoTraits;

    public function actionListarPrecioPromedio($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Precio Promedio');

        // Carga de filtros iniciales con Cache para rendimiento ultra rápido
        $filtrosIniciales = Cache::remember('precio_promedio_filtros_base_v2', 1800, function () {
            $anios = DB::table('venta_arroz_costeada as v')
                ->whereNotNull('v.fecha_orden')
                ->where('v.fecha_orden', '<>', '1900-01-01')
                ->whereNotNull('v.cantidad_producto2')
                ->where('v.cantidad_producto2', '<>', 0)
                ->whereRaw("TRIM(UPPER(v.familia)) IN ('ARROZ BLANCO', 'CASCARAS', 'MATERIAS PRIMAS', 'PACAS')")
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

            $centros = (clone $baseQuery)
                ->whereNotNull('v.centro')
                ->select('v.centro')
                ->distinct()
                ->orderBy('v.centro', 'asc')
                ->get();

            $tipos_clientes = (clone $baseQuery)
                ->whereNotNull('v.tipo_cliente')
                ->select('v.tipo_cliente')
                ->distinct()
                ->orderBy('v.tipo_cliente', 'asc')
                ->get();

            return compact('anios', 'empresas', 'centros', 'tipos_clientes', 'maxFecha');
        });

        return View::make(
            'pages/ventacosto/preciopromedio',
            [
                'idopcion' => $idopcion,
                'anios' => $filtrosIniciales['anios'],
                'empresas' => $filtrosIniciales['empresas'],
                'centros' => $filtrosIniciales['centros'],
                'tipos_clientes' => $filtrosIniciales['tipos_clientes'],
                'ultima_actualizacion' => $filtrosIniciales['maxFecha'] ? date('d/m/Y', strtotime($filtrosIniciales['maxFecha'])) : 'N/A'
            ]
        );
    }

    /**
     * Cascada de filtros interactivos tipo slicer (excel-slicer-filters)
     */
    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $anio = $request->input('anio') ? (is_array($request->input('anio')) ? $request->input('anio') : array_filter(explode(',', $request->input('anio')))) : [];
            $cacheKey = 'pp_dep_v2_' . implode('_', (array)$anio);

            $result = Cache::remember($cacheKey, 600, function () use ($anio) {
                $anios = DB::table('venta_arroz_costeada as v')
                    ->whereNotNull('v.fecha_orden')
                    ->where('v.fecha_orden', '<>', '1900-01-01')
                    ->whereNotNull('v.cantidad_producto2')
                    ->where('v.cantidad_producto2', '<>', 0)
                    ->whereRaw("TRIM(UPPER(v.familia)) IN ('ARROZ BLANCO', 'CASCARAS', 'MATERIAS PRIMAS', 'PACAS')")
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

                $empresas = (clone $baseQuery)
                    ->whereNotNull('v.empresa')
                    ->selectRaw("DISTINCT CASE WHEN v.empresa = 'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA' THEN 'INDUAMERICA COMERCIAL SAC' ELSE v.empresa END as empresa")
                    ->orderBy('empresa', 'asc')
                    ->pluck('empresa')
                    ->toArray();

                $centros = (clone $baseQuery)
                    ->whereNotNull('v.centro')
                    ->select('v.centro')
                    ->distinct()
                    ->orderBy('v.centro', 'asc')
                    ->pluck('v.centro')
                    ->toArray();

                $tipos_clientes = (clone $baseQuery)
                    ->whereNotNull('v.tipo_cliente')
                    ->select('v.tipo_cliente')
                    ->distinct()
                    ->orderBy('v.tipo_cliente', 'asc')
                    ->pluck('v.tipo_cliente')
                    ->toArray();

                return [
                    'anios' => array_values(array_filter($anios)),
                    'empresas' => array_values(array_filter($empresas)),
                    'centros' => array_values(array_filter($centros)),
                    'tipos_clientes' => array_values(array_filter($tipos_clientes))
                ];
            });

            return response()->json(array_merge(['success' => true], $result));
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes en PrecioPromedioController: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Listado para matrices mensuales de Precio Promedio (Bruto y Neto)
     */
    public function actionAjaxListarPrecioPromedio(Request $request)
    {
        try {
            $filtros = $request->all();
            $data = $this->precioPromedioData($filtros);

            return response()->json($data);
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxListarPrecioPromedio: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exportación de detalle al hacer doble clic en una celda mensual
     */
    public function actionExportarDetallePrecioPromedio(Request $request)
    {
        try {
            $tipo_mercado_clic = $request->input('tipo_mercado_clic');
            $sub_familia_clic = $request->input('sub_familia_clic');
            $calidad_clic = $request->input('calidad_clic');
            $mes_clic = $request->input('mes_clic');

            $filtros = $request->all();
            if (!empty($mes_clic)) {
                $filtros['mes'] = [$mes_clic];
            }
            $ventaSub = $this->venta($filtros);

            $query = $this->salida($filtros)
                ->whereNotNull('v.fecha_orden')
                ->leftJoin('productos as prod', 'prod.nombre', '=', 'v.nombre_producto')
                ->leftJoin('canales_venta as cv_tipo', function ($join) {
                    $join->on(DB::raw("REGEXP_REPLACE(TRIM(UPPER(v.canal)), '\s+', ' ', 'g')"), '=', DB::raw("TRIM(UPPER(cv_tipo.canal_venta))"));
                })
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on('v.orden', '=', 'vt.Orden')
                         ->on('v.nombre_producto', '=', 'vt.NombreProducto');
                });

            if (!empty($tipo_mercado_clic)) {
                $tmEsc = DB::getPdo()->quote($tipo_mercado_clic);
                $query->whereRaw("COALESCE(cv_tipo.tipo_mercado, CASE WHEN UPPER(TRIM(v.canal)) = 'AUTOSERVICIOS' THEN 'MODERNO' ELSE 'TRADICIONAL' END) = {$tmEsc}");
            }
            if (!empty($sub_familia_clic)) {
                $sfEsc = DB::getPdo()->quote($sub_familia_clic);
                $query->whereRaw("COALESCE(NULLIF(TRIM(prod.sub_familia), ''), NULLIF(TRIM(v.sub_familia), ''), 'OTRO') = {$sfEsc}");
            }
            if (!empty($calidad_clic)) {
                $calEsc = DB::getPdo()->quote($calidad_clic);
                $query->whereRaw("COALESCE(NULLIF(TRIM(prod.calidad), ''), 'OTRO') = {$calEsc}");
            }
            if (!empty($mes_clic)) {
                $mVal = intval($mes_clic);
                $query->whereRaw("EXTRACT(MONTH FROM v.fecha_orden)::integer = {$mVal}");
            }

            $query->select([
                DB::raw('COALESCE(cv_tipo.tipo_mercado, CASE WHEN UPPER(TRIM(v.canal)) = \'AUTOSERVICIOS\' THEN \'MODERNO\' ELSE \'TRADICIONAL\' END) as "TipoMercado"'),
                DB::raw('COALESCE(NULLIF(TRIM(prod.sub_familia), \'\'), NULLIF(TRIM(v.sub_familia), \'\'), \'OTRO\') as "SubFamilia"'),
                DB::raw('COALESCE(NULLIF(TRIM(prod.calidad), \'\'), \'OTRO\') as "Calidad"'),
                'v.nombre_producto as NombreProducto',
                DB::raw('CASE WHEN v.empresa = \'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA\' THEN \'INDUAMERICA COMERCIAL SAC\' ELSE v.empresa END as "Empresa"'),
                'v.centro as Centro',
                'v.fecha as Fecha',
                'v.fecha_orden as FechaOrden',
                'v.orden as Orden',
                'v.orden_salida as OrdenSalida',
                DB::raw('CASE WHEN v.cliente = \'SUPERMERCADOS PERUANOS SA\' THEN \'SUPERMERCADOS PERUANOS S.A.\' ELSE v.cliente END as "Cliente"'),
                'v.sub_canal as SubCanal',
                'v.canal as Canal',
                'v.tipo_cliente as TIPOCLIENTE',
                'v.cantidad_sacos_50kg as Cant50kg',
                'v.cantidad_producto2 as CantidadProducto2',
                DB::raw('COALESCE(vt."Pre Unt", 0) as "PreUnt"'),
                DB::raw('(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as "TotalVenta"'),
                DB::raw('COALESCE(vt."PreVenNeto", 0) as "PreVenNeto"'),
                DB::raw('(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as "TotalVentaNeta"'),
                DB::raw('CASE WHEN COALESCE(v.cantidad_sacos_50kg, 0) > 0 THEN (COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) / v.cantidad_sacos_50kg ELSE 0 END as "PVenUnt50"'),
                DB::raw('CASE WHEN COALESCE(v.cantidad_sacos_50kg, 0) > 0 THEN (COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) / v.cantidad_sacos_50kg ELSE 0 END as "PVenUntN50"')
            ])
            ->orderBy('v.fecha_orden', 'asc')
            ->orderBy('v.orden', 'asc');

            $data = $query->get();

            if ($data->isEmpty()) {
                return "No hay registros detallados para exportar con los filtros seleccionados";
            }

            $filename = "detalle_precio_promedio_" . date('Ymd_His') . ".csv";
            $headers = [
                "Content-type" => "text/csv; charset=UTF-8",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma" => "no-cache",
                "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
                "Expires" => "0"
            ];

            $callback = function () use ($data) {
                $file = fopen('php://output', 'w');
                fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8

                $columns = array_keys((array)$data[0]);
                fputcsv($file, $columns, ';');

                foreach ($data as $row) {
                    fputcsv($file, (array)$row, ';');
                }
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Throwable $e) {
            logger()->error('Error en actionExportarDetallePrecioPromedio: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
