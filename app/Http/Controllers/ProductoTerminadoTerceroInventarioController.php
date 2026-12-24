<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use App\Traits\UserTraits;
use App\Traits\InventarioComercialTraits;

class ProductoTerminadoTerceroInventarioController extends Controller
{
    use UserTraits;
    use InventarioComercialTraits;

    public function actionListarProductoTerminadoTercero($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        View::share('titulo', 'Producto Terminado - Terceros');

        $base = $this->obtenerFiltrosBaseInventario();

        return View::make('pages/inventariocomercial/productoterminadotercero', array_merge($base, [
            'idopcion' => $idopcion,
        ]));
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            return $this->respuestaFiltrosDependientesInventario($request->all());
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes (PT Terceros): ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Pestaña "Prodcuto termiando-Terceros":
     * ALMACEN -> PRODUCTO (T Stock, Costo Unt, T Costo, T Stock 50 kg)
     */
    public function actionAjaxListarProductoTerminadoTercero(Request $request)
    {
        try {
            $filtros = $request->all();
            $tCostoExpr = $this->sqlTCosto2('r', 'igv');
            $peso50Expr = $this->sqlPeso50kg('r', 'prod');

            $data = $this->stockComercialBase($filtros, true)
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(r.nom_almacen), ''), 'SIN ALMACEN') as almacen"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.nom_producto), ''), 'SIN PRODUCTO') as producto"),
                    DB::raw("SUM(COALESCE(r.stock, 0)) as t_stock"),
                    DB::raw("SUM({$peso50Expr}) as t_stock_50kg"),
                    DB::raw("SUM({$tCostoExpr}) as t_costo")
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(r.nom_almacen), ''), 'SIN ALMACEN')"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.nom_producto), ''), 'SIN PRODUCTO')")
                ])
                ->orderBy('almacen', 'asc')
                ->orderBy('producto', 'asc')
                ->get();

            return response()->json($data);
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxListarProductoTerminadoTercero: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionExportarDetalleProductoTerminadoTercero(Request $request)
    {
        try {
            $filtros       = $request->all();
            $almacen_clic  = $request->input('almacen_clic');
            $producto_clic = $request->input('producto_clic');

            $query = $this->stockComercialBase($filtros, true)
                ->when($almacen_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(r.nom_almacen), ''), 'SIN ALMACEN') = ?", [$almacen_clic]))
                ->when($producto_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(r.nom_producto), ''), 'SIN PRODUCTO') = ?", [$producto_clic]));

            return $this->streamDetalleInventarioCsv($query, 'detalle_pt_terceros');
        } catch (\Throwable $e) {
            logger()->error('Error en actionExportarDetalleProductoTerminadoTercero: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }
}
