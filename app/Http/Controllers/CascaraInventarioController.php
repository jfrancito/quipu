<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use App\Traits\UserTraits;
use App\Traits\InventarioComercialTraits;

class CascaraInventarioController extends Controller
{
    use UserTraits;
    use InventarioComercialTraits;

    public function actionListarCascara($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        View::share('titulo', 'Inventario de Arroz Cáscara');

        $base = $this->obtenerFiltrosBaseInventario();

        return View::make('pages/inventariocomercial/cascara', array_merge($base, [
            'idopcion' => $idopcion,
        ]));
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            return $this->respuestaFiltrosDependientesInventario($request->all());
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes (Cascara): ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Pestaña "Cascara":
     * EMPR PROPIETARIA -> PRODUCTO (T Stock en kg, Costo Unt, T Costo)
     */
    public function actionAjaxListarCascara(Request $request)
    {
        try {
            $filtros    = $request->all();
            $emprSql    = $this->sqlEmprPropietaria('r');
            $tCostoExpr = $this->sqlTCosto2('r', 'igv');

            $data = $this->stockComercialBase($filtros, false)
                ->select([
                    DB::raw("COALESCE(NULLIF({$emprSql}, ''), 'SIN EMPRESA') as empr_propietaria"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.nom_producto), ''), 'SIN PRODUCTO') as producto"),
                    DB::raw("SUM(COALESCE(r.stock, 0)) as t_stock"),
                    DB::raw("SUM({$tCostoExpr}) as t_costo")
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF({$emprSql}, ''), 'SIN EMPRESA')"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.nom_producto), ''), 'SIN PRODUCTO')")
                ])
                ->orderBy('empr_propietaria', 'asc')
                ->orderBy('producto', 'asc')
                ->get();

            return response()->json($data);
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxListarCascara: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionExportarDetalleCascara(Request $request)
    {
        try {
            $filtros       = $request->all();
            $empresa_clic  = $request->input('empresa_clic');
            $producto_clic = $request->input('producto_clic');
            $emprSql       = $this->sqlEmprPropietaria('r');

            $query = $this->stockComercialBase($filtros, true)
                ->when($empresa_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF({$emprSql}, ''), 'SIN EMPRESA') = ?", [$empresa_clic]))
                ->when($producto_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(r.nom_producto), ''), 'SIN PRODUCTO') = ?", [$producto_clic]));

            return $this->streamDetalleInventarioCsv($query, 'detalle_arroz_cascara');
        } catch (\Throwable $e) {
            logger()->error('Error en actionExportarDetalleCascara: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }
}
