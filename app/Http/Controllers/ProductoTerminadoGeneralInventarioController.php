<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use App\Traits\UserTraits;
use App\Traits\InventarioComercialTraits;

class ProductoTerminadoGeneralInventarioController extends Controller
{
    use UserTraits;
    use InventarioComercialTraits;

    public function actionListarProductoTerminadoGeneral($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        View::share('titulo', 'Producto Terminado - General');

        $base = $this->obtenerFiltrosBaseInventario();

        return View::make('pages/inventariocomercial/productoterminadogeneral', array_merge($base, [
            'idopcion' => $idopcion,
        ]));
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            return $this->respuestaFiltrosDependientesInventario($request->all());
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes (PT General): ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Retorna las dos tablas de la pestaña "Prodcuto termiando - General":
     * 1. principal: SUBFAMILIA -> PRODUCTO (T Stock 50 kg, T Stock, Costo Unt, T Costo)
     * 2. empresaTipo: TIPO -> SUBFAMILIA -> CENTRO (T Stock 50 kg, T Costo) sin restringir por slicer TIPO
     */
    public function actionAjaxListarProductoTerminadoGeneral(Request $request)
    {
        try {
            $filtros = $request->all();
            $tCostoExpr = $this->sqlTCosto2('r', 'igv');
            $peso50Expr = $this->sqlPeso50kg('r', 'prod');

            $principal = $this->stockComercialBase($filtros, true)
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA') as subfamilia"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.nom_producto), ''), 'SIN PRODUCTO') as producto"),
                    DB::raw("SUM({$peso50Expr}) as t_stock_50kg"),
                    DB::raw("SUM(COALESCE(r.stock, 0)) as t_stock"),
                    DB::raw("SUM({$tCostoExpr}) as t_costo")
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA')"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.nom_producto), ''), 'SIN PRODUCTO')")
                ])
                ->orderBy('subfamilia', 'asc')
                ->orderBy('producto', 'asc')
                ->get();

            // Tabla lateral EmpresaTipo (en Excel no filtra por TIPO para comparar FISICO vs VIRTUAL)
            $filtrosResumen = $filtros;
            unset($filtrosResumen['tipo']);

            $resumenTipo = $this->stockComercialBase($filtrosResumen, true)
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(alm.tipo), ''), 'SIN TIPO') as tipo"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA') as subfamilia"),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro)) as centro"),
                    DB::raw("SUM({$peso50Expr}) as t_stock_50kg"),
                    DB::raw("SUM({$tCostoExpr}) as t_costo")
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(alm.tipo), ''), 'SIN TIPO')"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA')"),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro))")
                ])
                ->orderBy('tipo', 'asc')
                ->orderBy('subfamilia', 'asc')
                ->orderBy('centro', 'asc')
                ->get();

            return response()->json([
                'principal'   => $principal,
                'resumenTipo' => $resumenTipo,
            ]);
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxListarProductoTerminadoGeneral: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionExportarDetalleProductoTerminadoGeneral(Request $request)
    {
        try {
            $filtros         = $request->all();
            $origen_resumen  = $request->input('origen_resumen');
            $tipo_clic       = $request->input('tipo_clic');
            $subfamilia_clic = $request->input('subfamilia_clic');
            $producto_clic   = $request->input('producto_clic');
            $centro_clic     = $request->input('centro_clic');

            if ($origen_resumen === '1') {
                unset($filtros['tipo']);
            }

            $query = $this->stockComercialBase($filtros, true)
                ->when($tipo_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(alm.tipo), ''), 'SIN TIPO') = ?", [$tipo_clic]))
                ->when($subfamilia_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA') = ?", [$subfamilia_clic]))
                ->when($producto_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(r.nom_producto), ''), 'SIN PRODUCTO') = ?", [$producto_clic]))
                ->when($centro_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro)) = ?", [$centro_clic]));

            return $this->streamDetalleInventarioCsv($query, 'detalle_pt_general');
        } catch (\Throwable $e) {
            logger()->error('Error en actionExportarDetalleProductoTerminadoGeneral: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }
}
