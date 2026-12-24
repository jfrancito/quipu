<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use App\Traits\UserTraits;
use App\Traits\VentaCostoTraits;

class VentaMarcaMesNetoController extends Controller
{
    use UserTraits;
    use VentaCostoTraits;

    public function actionListarVentaMarcaMesNeto($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Venta Marca Mes Neto');

        // Carga de filtros iniciales con Cache
        $filtrosIniciales = Cache::remember('vmmn_filtros_base_v1', 1800, function () {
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
            'pages/ventacosto/ventamarcamesneto',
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
            $cacheKey = 'vmmn_dep_v1_' . implode('_', (array)$anio);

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
            logger()->error('Error en actionAjaxFiltrosDependientes en VentaMarcaMesNetoController: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Listado mensual para Venta Marca Mes Neto
     */
    public function actionAjaxListarVentaMarcaMesNeto(Request $request)
    {
        try {
            $filtros = $request->all();
            $data = $this->ventaMarcaMesNetoData($filtros);

            return response()->json($data);
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxListarVentaMarcaMesNeto: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exportación de detalle al hacer doble clic en una fila o celda
     */
    public function actionExportarDetalleVentaMarcaMesNeto(Request $request)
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
                    'v.fecha_orden',
                    'v.empresa',
                    'v.centro',
                    'v.canal',
                    'v.tipo_cliente',
                    'v.cliente',
                    'v.orden',
                    'v.factura',
                    'prod.marca',
                    'v.sub_familia',
                    'prod.presentacion',
                    'v.nombre_producto',
                    'v.cantidad_producto2 as cantidad_sacar',
                    'v.kilos',
                    'v.peso_producto',
                    DB::raw("(v.cantidad_producto2 * v.peso_producto / 50.0) as peso_50kg"),
                    'vt.Pre Unt as precio_unitario',
                    DB::raw('(vt."Pre Unt" * v.cantidad_producto2) as total_venta'),
                    'vt.PreVenNeto as precio_venta_neto_unitario',
                    DB::raw('(vt."PreVenNeto" * v.cantidad_producto2) as total_venta_neta'),
                    'v.costo_unitario_arroz_salida as costo_unitario',
                    DB::raw('(v.costo_unitario_arroz_salida * v.cantidad_producto2) as total_costo')
                ])
                ->orderBy('v.fecha_orden', 'desc')
                ->limit(10000);

            $rows = $query->get();

            $filename = "detalle_venta_marca_mes_neto_" . date('Ymd_His') . ".csv";
            $headers = [
                "Content-type"        => "text/csv; charset=UTF-8",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ];

            $callback = function () use ($rows) {
                $file = fopen('php://output', 'w');
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8

                fputcsv($file, [
                    'Fecha', 'Empresa', 'Centro', 'Canal', 'Tipo Cliente', 'Cliente',
                    'Orden', 'Factura', 'Marca', 'SubFamilia', 'Presentación', 'Producto',
                    'Cantidad (Sacos)', 'Kilos', 'Peso Unit', '50kg', 'Pre Unt',
                    'TVenta', 'Pre Ven Neto Unt', 'Total Venta Neta', 'Costo Unt', 'Total Costo'
                ]);

                foreach ($rows as $r) {
                    fputcsv($file, [
                        $r->fecha_orden,
                        $r->empresa,
                        $r->centro,
                        $r->canal,
                        $r->tipo_cliente,
                        $r->cliente,
                        $r->orden,
                        $r->factura,
                        $r->marca,
                        $r->sub_familia,
                        $r->presentacion,
                        $r->nombre_producto,
                        number_format($r->cantidad_sacar, 2, '.', ''),
                        number_format($r->kilos, 2, '.', ''),
                        number_format($r->peso_producto, 2, '.', ''),
                        number_format($r->peso_50kg, 2, '.', ''),
                        number_format($r->precio_unitario, 2, '.', ''),
                        number_format($r->total_venta, 2, '.', ''),
                        number_format($r->precio_venta_neto_unitario, 2, '.', ''),
                        number_format($r->total_venta_neta, 2, '.', ''),
                        number_format($r->costo_unitario, 2, '.', ''),
                        number_format($r->total_costo, 2, '.', '')
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Throwable $e) {
            logger()->error('Error en actionExportarDetalleVentaMarcaMesNeto: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
