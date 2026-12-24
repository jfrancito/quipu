<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use App\Traits\UserTraits;
use App\Traits\InventarioComercialTraits;

class GeneralInventarioController extends Controller
{
    use UserTraits;
    use InventarioComercialTraits;

    public function actionListarGeneral($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        View::share('titulo', 'General - Inventario Comercial');

        $base = $this->obtenerFiltrosBaseInventario();

        return View::make('pages/inventariocomercial/general', array_merge($base, [
            'idopcion' => $idopcion,
        ]));
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            return $this->respuestaFiltrosDependientesInventario($request->all());
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes (General): ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Pestaña "General":
     * TIPO -> INT/EXT -> SUBFAMILIA -> ALMACEN x DIA (1..31) => T Stock
     */
    public function actionAjaxListarGeneral(Request $request)
    {
        try {
            $filtros = $request->all();
            unset($filtros['dia']); // En la pestaña General los días son las columnas 1..31

            $data = $this->stockComercialBase($filtros, false)
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(alm.tipo), ''), 'SIN TIPO') as tipo"),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.int_ext), ''), 'SIN CLASIFICAR') as int_ext"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA') as subfamilia"),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.almacen), ''), TRIM(r.nom_almacen)) as almacen"),
                    DB::raw('EXTRACT(DAY FROM r.fecha_ejecucion)::integer as dia'),
                    DB::raw('SUM(COALESCE(r.stock, 0)) as t_stock')
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(alm.tipo), ''), 'SIN TIPO')"),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.int_ext), ''), 'SIN CLASIFICAR')"),
                    DB::raw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA')"),
                    DB::raw("COALESCE(NULLIF(TRIM(alm.almacen), ''), TRIM(r.nom_almacen))"),
                    DB::raw('EXTRACT(DAY FROM r.fecha_ejecucion)::integer')
                ])
                ->orderBy('tipo', 'asc')
                ->orderBy('int_ext', 'asc')
                ->orderBy('subfamilia', 'asc')
                ->orderBy('almacen', 'asc')
                ->orderBy('dia', 'asc')
                ->get();

            return response()->json($data);
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxListarGeneral: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionExportarDetalleGeneral(Request $request)
    {
        try {
            $filtros         = $request->all();
            $tipo_clic       = $request->input('tipo_clic');
            $int_ext_clic    = $request->input('int_ext_clic');
            $subfamilia_clic = $request->input('subfamilia_clic');
            $almacen_clic    = $request->input('almacen_clic');
            $dia_clic        = $request->input('dia_clic');

            if (!empty($dia_clic)) {
                $filtros['dia'] = $dia_clic;
            } else {
                unset($filtros['dia']);
            }

            $query = $this->stockComercialBase($filtros, true)
                ->when($tipo_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(alm.tipo), ''), 'SIN TIPO') = ?", [$tipo_clic]))
                ->when($int_ext_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(alm.int_ext), ''), 'SIN CLASIFICAR') = ?", [$int_ext_clic]))
                ->when($subfamilia_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(r.subfamilia), ''), 'SIN SUBFAMILIA') = ?", [$subfamilia_clic]))
                ->when($almacen_clic, fn($q) => $q->whereRaw("COALESCE(NULLIF(TRIM(alm.almacen), ''), TRIM(r.nom_almacen)) = ?", [$almacen_clic]));

            return $this->streamDetalleInventarioCsv($query, 'detalle_inventario_general');
        } catch (\Throwable $e) {
            logger()->error('Error en actionExportarDetalleGeneral: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }
}
