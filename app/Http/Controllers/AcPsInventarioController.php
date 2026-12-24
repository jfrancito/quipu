<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use App\Traits\UserTraits;
use App\Traits\InventarioComercialTraits;

class AcPsInventarioController extends Controller
{
    use UserTraits;
    use InventarioComercialTraits;

    public function actionListarAcPs($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        View::share('titulo', 'AC-PS - Inventario Comercial');

        $base = $this->obtenerFiltrosBaseInventario();

        return View::make('pages/inventariocomercial/acps', array_merge($base, [
            'idopcion' => $idopcion,
        ]));
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            return $this->respuestaFiltrosDependientesInventario($request->all());
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes (AC-PS): ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Pestaña "AC-PS":
     * Filas: TIPO -> FAMILIA
     * Columnas: [Empresa] -> [Centro] (con subtotales por Empresa y Total general)
     * Valor: T Costo (S/)
     */
    public function actionAjaxListarAcPs(Request $request)
    {
        try {
            $filtros    = $request->all();
            $emprSql    = $this->sqlEmprPropietaria('r');
            $tCostoExpr = $this->sqlTCosto2('r', 'igv');

            $data = $this->stockComercialBase($filtros, false)
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(alm.tipo), ''), 'SIN TIPO') as tipo"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.familia), ''), 'SIN FAMILIA') as familia"),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.empresa), ''), {$emprSql}) as empresa"),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro)) as centro"),
                    DB::raw("SUM({$tCostoExpr}) as t_costo")
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(alm.tipo), ''), 'SIN TIPO')"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.familia), ''), 'SIN FAMILIA')"),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.empresa), ''), {$emprSql})"),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro))")
                ])
                ->orderBy('tipo', 'asc')
                ->orderBy('familia', 'asc')
                ->orderBy('empresa', 'asc')
                ->orderBy('centro', 'asc')
                ->get();

            return response()->json($data);
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxListarAcPs: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionExportarDetalleAcPs(Request $request)
    {
        try {
            $filtros      = $request->all();
            $tipo_clic    = $request->input('tipo_clic');
            $familia_clic = $request->input('familia_clic');
            $empresa_clic = $request->input('empresa_clic');
            $centro_clic  = $request->input('centro_clic');
            $emprSql      = $this->sqlEmprPropietaria('r');

            $query = $this->stockComercialBase($filtros, true)
                ->when($tipo_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(alm.tipo), ''), 'SIN TIPO') = ?", [$tipo_clic]))
                ->when($familia_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(r.familia), ''), 'SIN FAMILIA') = ?", [$familia_clic]))
                ->when($empresa_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(alm.empresa), ''), {$emprSql}) = ?", [$empresa_clic]))
                ->when($centro_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(alm.centro), ''), TRIM(r.nom_centro)) = ?", [$centro_clic]));

            return $this->streamDetalleInventarioCsv($query, 'detalle_inventario_acps');
        } catch (\Throwable $e) {
            logger()->error('Error en actionExportarDetalleAcPs: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }
}
