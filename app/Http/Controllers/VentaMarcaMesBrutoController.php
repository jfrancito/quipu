<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use App\Traits\UserTraits;
use App\Traits\VentaCostoTraits;

class VentaMarcaMesBrutoController extends Controller
{
    use UserTraits;
    use VentaCostoTraits;

    public function actionListarVentaMarcaMesBruto($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Venta Marca Mes Bruto');

        // Carga de filtros iniciales con Cache
        $filtrosIniciales = Cache::remember('vmmb_filtros_base_v1', 1800, function () {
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
                ->join('productos as prod', 'prod.nombre', '=', 'v.nombre_producto')
                ->where('prod.tipo', 'PRODUCTO TERMINADO')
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

            $subfamilias = (clone $baseQuery)
                ->whereNotNull('v.sub_familia')
                ->whereRaw("TRIM(v.sub_familia) <> ''")
                ->select('v.sub_familia')
                ->distinct()
                ->orderBy('v.sub_familia', 'asc')
                ->get();

            $presentaciones = (clone $baseQuery)
                ->whereNotNull('prod.presentacion')
                ->whereRaw("TRIM(prod.presentacion) <> ''")
                ->select('prod.presentacion')
                ->distinct()
                ->orderBy('prod.presentacion', 'asc')
                ->get();

            $centros = (clone $baseQuery)
                ->whereNotNull('v.centro')
                ->select('v.centro')
                ->distinct()
                ->orderBy('v.centro', 'asc')
                ->get();

            $canales = (clone $baseQuery)
                ->whereNotNull('v.canal')
                ->select('v.canal')
                ->distinct()
                ->orderBy('v.canal', 'asc')
                ->get();

            $tipos_clientes = (clone $baseQuery)
                ->whereNotNull('v.tipo_cliente')
                ->select('v.tipo_cliente')
                ->distinct()
                ->orderBy('v.tipo_cliente', 'asc')
                ->get();

            return compact('anios', 'empresas', 'subfamilias', 'presentaciones', 'centros', 'canales', 'tipos_clientes', 'maxFecha');
        });

        return View::make(
            'pages/ventacosto/ventamarcamesbruto',
            [
                'idopcion' => $idopcion,
                'anios' => $filtrosIniciales['anios'] ?? [],
                'empresas' => $filtrosIniciales['empresas'] ?? [],
                'subfamilias' => $filtrosIniciales['subfamilias'] ?? [],
                'presentaciones' => $filtrosIniciales['presentaciones'] ?? [],
                'centros' => $filtrosIniciales['centros'] ?? [],
                'canales' => $filtrosIniciales['canales'] ?? [],
                'tipos_clientes' => $filtrosIniciales['tipos_clientes'] ?? [],
                'ultima_actualizacion' => isset($filtrosIniciales['maxFecha']) && $filtrosIniciales['maxFecha'] ? date('d/m/Y', strtotime($filtrosIniciales['maxFecha'])) : 'N/A'
            ]
        );
    }

    /**
     * Cascada de filtros interactivos tipo slicer
     */
    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $anio = $request->input('anio') ? (is_array($request->input('anio')) ? $request->input('anio') : array_filter(explode(',', $request->input('anio')))) : [];
            $cacheKey = 'vmmb_dep_v1_' . implode('_', (array)$anio);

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
                    ->join('productos as prod', 'prod.nombre', '=', 'v.nombre_producto')
                    ->where('prod.tipo', 'PRODUCTO TERMINADO')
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

                $subfamilias = (clone $baseQuery)
                    ->whereNotNull('v.sub_familia')
                    ->whereRaw("TRIM(v.sub_familia) <> ''")
                    ->select('v.sub_familia')
                    ->distinct()
                    ->orderBy('v.sub_familia', 'asc')
                    ->pluck('v.sub_familia')
                    ->toArray();

                $presentaciones = (clone $baseQuery)
                    ->whereNotNull('prod.presentacion')
                    ->whereRaw("TRIM(prod.presentacion) <> ''")
                    ->select('prod.presentacion')
                    ->distinct()
                    ->orderBy('prod.presentacion', 'asc')
                    ->pluck('prod.presentacion')
                    ->toArray();

                $centros = (clone $baseQuery)
                    ->whereNotNull('v.centro')
                    ->select('v.centro')
                    ->distinct()
                    ->orderBy('v.centro', 'asc')
                    ->pluck('v.centro')
                    ->toArray();

                $canales = (clone $baseQuery)
                    ->whereNotNull('v.canal')
                    ->select('v.canal')
                    ->distinct()
                    ->orderBy('v.canal', 'asc')
                    ->pluck('v.canal')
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
                    'subfamilias' => array_values(array_filter($subfamilias)),
                    'presentaciones' => array_values(array_filter($presentaciones)),
                    'centros' => array_values(array_filter($centros)),
                    'canales' => array_values(array_filter($canales)),
                    'tipos_clientes' => array_values(array_filter($tipos_clientes))
                ];
            });

            return response()->json(array_merge(['success' => true], $result));
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes en VentaMarcaMesBrutoController: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Listado mensual para Venta Marca Mes Bruto
     */
    public function actionAjaxListarVentaMarcaMesBruto(Request $request)
    {
        try {
            $filtros = $request->all();
            $data = $this->ventaMarcaMesBrutoData($filtros);

            return response()->json($data);
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxListarVentaMarcaMesBruto: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exportación de detalle al hacer doble clic en una fila o celda
     */
    public function actionExportarDetalleVentaMarcaMesBruto(Request $request)
    {
        try {
            $marca_clic = $request->input('marca_clic');
            $presentacion_clic = $request->input('presentacion_clic');
            $producto_clic = $request->input('producto_clic');
            $mes_clic = $request->input('mes_clic');

            $filtros = array_merge($request->all(), ['tipo' => 'PRODUCTO TERMINADO']);
            if ($mes_clic) {
                $filtros['mes'] = $mes_clic;
            }
            $ventaSub = $this->venta($filtros);

            $query = $this->salida($filtros)
                ->join('productos as prod', 'prod.nombre', '=', 'v.nombre_producto')
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on('v.orden', '=', 'vt.Orden')
                         ->on('v.nombre_producto', '=', 'vt.NombreProducto');
                })
                ->when($marca_clic, function ($q) use ($marca_clic) {
                    return $q->whereRaw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA') = ?", [$marca_clic]);
                })
                ->when($presentacion_clic, function ($q) use ($presentacion_clic) {
                    return $q->whereRaw("COALESCE(NULLIF(TRIM(prod.presentacion), ''), 'SIN PRESENTACION') = ?", [$presentacion_clic]);
                })
                ->when($producto_clic, function ($q) use ($producto_clic) {
                    return $q->where('v.nombre_producto', $producto_clic);
                })
                ->when($mes_clic, function ($q) use ($mes_clic) {
                    return $q->whereRaw("EXTRACT(MONTH FROM v.fecha_orden)::integer = ?", [$mes_clic]);
                })
                ->select([
                    DB::raw('COALESCE(NULLIF(TRIM(prod.marca), \'\'), \'SIN MARCA\') as "Marca"'),
                    DB::raw('COALESCE(NULLIF(TRIM(prod.presentacion), \'\'), \'SIN PRESENTACION\') as "Presentacion"'),
                    'v.nombre_producto as NombreProducto',
                    DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer as "Mes"'),
                    DB::raw('CASE WHEN v.cliente = \'SUPERMERCADOS PERUANOS SA\' THEN \'SUPERMERCADOS PERUANOS S.A.\' ELSE v.cliente END as "Cliente"'),
                    DB::raw('CASE WHEN v.empresa = \'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA\' THEN \'INDUAMERICA COMERCIAL SAC\' ELSE v.empresa END as "Empresa"'),
                    'v.centro as Centro',
                    'v.fecha as Fecha',
                    'v.fecha_orden as FechaOrden',
                    'v.orden as Orden',
                    'v.sub_canal as SubCanal',
                    'v.canal as Canal',
                    'v.tipo_cliente as TIPOCLIENTE',
                    'v.cantidad_sacos_50kg as Cant50kg',
                    'v.cantidad_producto2 as CantidadProducto2',
                    DB::raw('COALESCE(vt."Pre Unt", 0) as "PreUnt"'),
                    DB::raw('(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as "TotalVenta"')
                ])
                ->orderBy('v.fecha_orden', 'asc')
                ->orderBy('v.orden', 'asc');

            $data = $query->get();

            if ($data->isEmpty()) {
                return "No hay registros detallados para exportar con los filtros seleccionados";
            }

            $filename = "detalle_venta_marca_mes_bruto_" . date('Ymd_His') . ".csv";
            $headers = [
                "Content-type" => "text/csv; charset=UTF-8",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma" => "no-cache",
                "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
                "Expires" => "0"
            ];

            $callback = function () use ($data) {
                $file = fopen('php://output', 'w');
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
                if ($data->isNotEmpty()) {
                    fputcsv($file, array_keys((array)$data->first()));
                    foreach ($data as $row) {
                        fputcsv($file, (array)$row);
                    }
                }
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Throwable $e) {
            logger()->error('Error en actionExportarDetalleVentaMarcaMesBruto: ' . $e->getMessage());
            return "Error al exportar detalle: " . $e->getMessage();
        }
    }
}
