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
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Margen Acumulado');

        // Carga de filtros iniciales con Cache para carga ultra rápida
        $filtrosIniciales = Cache::remember('margen_acumulado_filtros_base_v4', 1800, function () {
            // Anios con tipo = PRODUCTO TERMINADO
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

            return compact('anios', 'empresas', 'centros', 'canales', 'tipos_clientes', 'maxFecha');
        });

        return View::make(
            'pages/ventacosto/margenacumulado',
            [
                'idopcion' => $idopcion,
                'anios' => $filtrosIniciales['anios'],
                'empresas' => $filtrosIniciales['empresas'],
                'centros' => $filtrosIniciales['centros'],
                'canales' => $filtrosIniciales['canales'],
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
            $cacheKey = 'margen_acumulado_dep_v4_' . implode('_', (array)$anio);

            $result = Cache::remember($cacheKey, 600, function () use ($anio) {
                // 1. Años disponibles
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
                    'centros' => array_values(array_filter($centros)),
                    'canales' => array_values(array_filter($canales)),
                    'tipos_clientes' => array_values(array_filter($tipos_clientes))
                ];
            });

            return response()->json(array_merge(['success' => true], $result));
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes en MargenAcumuladoController: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Listado agrupado para la matriz de Margen Acumulado
     */
    public function actionAjaxListarMargenAcumulado(Request $request)
    {
        try {
            $filtros = array_merge($request->all(), ['tipo' => 'PRODUCTO TERMINADO']);
            $ventaSub = $this->venta($filtros);

            $data = $this->salida($filtros)
                ->whereNotNull('v.sub_familia')
                ->whereNotNull('v.nombre_producto')
                ->whereNotNull('v.fecha_orden')
                ->where('v.fecha_orden', '<>', '1900-01-01')
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on(DB::raw("CONCAT(v.orden, v.nombre_producto)"), '=', 'vt.OrdenProducto');
                })
                ->select(
                    'v.sub_familia',
                    'v.nombre_producto',
                    DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer as mes'),
                    DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                    DB::raw('SUM(COALESCE(v.costo_extendido, 0)) as total_costo')
                )
                ->groupBy('v.sub_familia', 'v.nombre_producto', DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer'))
                ->orderBy('v.sub_familia', 'asc')
                ->orderBy('v.nombre_producto', 'asc')
                ->orderBy('mes', 'asc')
                ->get();

            return response()->json($data);
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxListarMargenAcumulado: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exportación de detalle al hacer doble clic en una celda
     */
    public function actionExportarDetalleMargenAcumulado(Request $request)
    {
        try {
            $sub_familia_clic = $request->input('sub_familia_clic');
            $producto_clic = $request->input('producto_clic');
            $mes_clic = $request->input('mes_clic');

            $filtros = array_merge($request->all(), ['tipo' => 'PRODUCTO TERMINADO']);
            $ventaSub = $this->venta($filtros);

            $query = $this->salida($filtros)
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on(DB::raw("CONCAT(v.orden, v.nombre_producto)"), '=', 'vt.OrdenProducto');
                })
                ->when($sub_familia_clic, function ($q) use ($sub_familia_clic) {
                    return $q->where('v.sub_familia', $sub_familia_clic);
                })
                ->when($producto_clic, function ($q) use ($producto_clic) {
                    return $q->where('v.nombre_producto', $producto_clic);
                })
                ->when($mes_clic, function ($q) use ($mes_clic) {
                    return $q->where(DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer'), intval($mes_clic));
                })
                ->select([
                    DB::raw("CASE WHEN v.empresa = 'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA' THEN 'INDUAMERICA COMERCIAL SAC' ELSE v.empresa END as \"Empresa\""),
                    'v.centro as Centro',
                    'v.fecha as Fecha',
                    'v.orden as Orden',
                    DB::raw("CASE WHEN v.cliente = 'SUPERMERCADOS PERUANOS SA' THEN 'SUPERMERCADOS PERUANOS S.A.' ELSE v.cliente END as \"Cliente\""),
                    'v.tipo_venta as TipoVenta',
                    'v.sub_canal as SubCanal',
                    'v.jefe_venta as JefeVenta',
                    'v.total_venta as TotalVenta',
                    'v.subtotal as Subtotal',
                    'v.descuento_ivap as DescuentoIvap',
                    DB::raw('COALESCE(vt."PreVenNeto", 0) as "PreVenNeto"'),
                    DB::raw('(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as "TotalVentaNeta"'),
                    'v.estado as Estado',
                    'v.nombre_producto as NombreProducto',
                    'v.familia as Familia',
                    'v.sub_familia as SubFamilia',
                    'v.fecha_orden as FechaOrden',
                    'v.fecha_ejecuta as FechaEjecuta',
                    'v.orden_salida as Orden_1',
                    'v.tipo_cliente as TIPOCLIENTE',
                    'v.canal as Canal',
                    'v.cantidad_producto2 as CantidadProducto2',
                    'v.cantidad_sacos_50kg as Cant50kg',
                    'v.precio_50kg as P50Kg',
                    'v.costo_unitario as CostoUnitario',
                    'v.costo_50kg as C50Kg',
                    'v.costo_extendido as CostoExtendido',
                    'v.comision as Comision',
                    DB::raw("d.total as \"Desc.Maestro\""),
                    DB::raw("CONCAT(v.orden, v.nombre_producto) as \"OrdenProducto\"")
                ])
                ->orderBy('v.fecha_orden', 'asc')
                ->orderBy('v.orden', 'asc');

            $data = $query->get();

            if ($data->isEmpty()) {
                return "No hay registros detallados para exportar con los filtros seleccionados";
            }

            $filename = "detalle_margen_acumulado_" . date('Ymd_His') . ".csv";
            $headers = [
                "Content-type" => "text/csv; charset=UTF-8",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma" => "no-cache",
                "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
                "Expires" => "0"
            ];

            $callback = function () use ($data) {
                $file = fopen('php://output', 'w');
                // UTF-8 BOM para compatibilidad total con Excel
                fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

                $columns = array_keys((array)$data[0]);
                fputcsv($file, $columns, ';');

                foreach ($data as $row) {
                    fputcsv($file, (array)$row, ';');
                }
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Throwable $e) {
            logger()->error('Error en actionExportarDetalleMargenAcumulado: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}