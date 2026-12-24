<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use App\Traits\UserTraits;

class BobinasEnvasesController extends Controller
{
    use UserTraits;

    private function queryResultadoEmbolsado($filtros = [])
    {
        $query = DB::table('produccion_raw')
            ->where('tipo_movimiento', 'RESULTADO')
            ->where('tipo_proceso', 'EMBOLSADO');

        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('CAST(EXTRACT(YEAR FROM fecha) AS integer)'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['mes'])) {
            $values = is_array($filtros['mes']) ? $filtros['mes'] : array_filter(explode(',', $filtros['mes']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('CAST(EXTRACT(MONTH FROM fecha) AS integer)'), array_map('intval', $values));
            }
        }

        return $query;
    }

    public function actionListarBobinasEnvases($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Bobinas y Envases');

        // Consulta base sin filtros para obtener opciones de slicers
        $baseQuery = DB::table('produccion_raw')
            ->where('tipo_movimiento', 'RESULTADO')
            ->where('tipo_proceso', 'EMBOLSADO');

        $anios = (clone $baseQuery)
            ->selectRaw('CAST(EXTRACT(YEAR FROM fecha) AS integer) AS anio')
            ->distinct()
            ->orderBy('anio', 'desc')
            ->pluck('anio')
            ->toArray();

        $anios = array_values(array_filter($anios));

        // Obtener el año pre-seleccionado (último año disponible) para filtrar los meses iniciales
        $ultimoAnio = !empty($anios) ? $anios[0] : null;

        $mesesQuery = (clone $baseQuery);
        if ($ultimoAnio) {
            $mesesQuery->whereRaw('CAST(EXTRACT(YEAR FROM fecha) AS integer) = ?', [$ultimoAnio]);
        }

        $meses = $mesesQuery
            ->selectRaw('CAST(EXTRACT(MONTH FROM fecha) AS integer) AS mes')
            ->distinct()
            ->orderBy('mes', 'asc')
            ->pluck('mes')
            ->toArray();

        $meses = array_values(array_filter($meses));

        $ultima_actualizacion = DB::table('produccion_raw')->max('fecha');
        $formatted_actualizacion = $ultima_actualizacion ? date('d/m/Y', strtotime($ultima_actualizacion)) : 'N/A';

        return View::make('pages/produccion/bobinasenvases', [
            'idopcion' => $idopcion,
            'anios' => $anios,
            'meses' => $meses,
            'ultima_actualizacion' => $formatted_actualizacion
        ]);
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $anio = $request->input('anio') ? (is_array($request->input('anio')) ? $request->input('anio') : array_filter(explode(',', $request->input('anio')))) : [];
            $mes = $request->input('mes') ? (is_array($request->input('mes')) ? $request->input('mes') : array_filter(explode(',', $request->input('mes')))) : [];

            $query = DB::table('produccion_raw')
                ->where('tipo_movimiento', 'RESULTADO')
                ->where('tipo_proceso', 'EMBOLSADO');

            // 1. Años
            $anios = (clone $query)
                ->selectRaw('CAST(EXTRACT(YEAR FROM fecha) AS integer) AS anio')
                ->distinct()
                ->orderBy('anio', 'desc')
                ->pluck('anio')
                ->toArray();

            // Aplica Año
            if (!empty($anio)) {
                $query->whereIn(DB::raw('CAST(EXTRACT(YEAR FROM fecha) AS integer)'), array_map('intval', $anio));
            }

            // 2. Meses: dependen de Año
            $meses = (clone $query)
                ->selectRaw('CAST(EXTRACT(MONTH FROM fecha) AS integer) AS mes')
                ->distinct()
                ->orderBy('mes', 'asc')
                ->pluck('mes')
                ->toArray();

            return response()->json([
                'success' => true,
                'anios' => array_values(array_filter($anios)),
                'meses' => array_values(array_filter($meses))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function actionAjaxListadoBobinasEnvases(Request $request)
    {
        $start = microtime(true);
        try {
            $filtros = $request->all();
            $query = $this->queryResultadoEmbolsado($filtros);

            $data = $query->select(
                'numero_produccion',
                'producto_nombre',
                'producto_envase_nombre',
                'producto_bobina_nombre',
                DB::raw('SUM(cantidad_producto) as t_res_ppt'),
                DB::raw('SUM(cantidad_kilogramos) as t_res_kg'),
                DB::raw('SUM(costo_total_material) as t_res_costo'),
                DB::raw('SUM(total_servicios) as t_res_serv'),
                DB::raw('SUM(cantidad_envases) as t_res_envase'),
                DB::raw('SUM(envase_total) as t_costo_envase'),
                DB::raw('SUM(bobina_cantidad) as sum_bobina_cantidad'),
                DB::raw('SUM(bobina_merma_porcentaje) as sum_bobina_merma_porcentaje'),
                DB::raw('SUM(bobina_cantidad * bobina_costo) as sum_costo_bobina'),
                DB::raw('SUM(cantidad_envases) / NULLIF(SUM(cantidad_producto), 0) as rend_envase'),
                DB::raw('(SUM(bobina_cantidad) + SUM(bobina_merma_porcentaje)) / NULLIF(SUM(cantidad_producto), 0) as rend_bobina_kg'),
                DB::raw('SUM(bobina_cantidad * bobina_costo) / NULLIF(SUM(cantidad_producto), 0) as c_bxb'),
                DB::raw('SUM(envase_total) / NULLIF(SUM(cantidad_producto), 0) as c_exb'),
                DB::raw('SUM(total_servicios) / NULLIF(SUM(cantidad_producto), 0) as c_serv_bolsa')
            )
            ->groupBy(
                'numero_produccion',
                'producto_nombre',
                'producto_envase_nombre',
                'producto_bobina_nombre'
            )
            ->orderBy('numero_produccion', 'desc')
            ->get();

            $duration = round((microtime(true) - $start) * 1000, 2);

            return response()->json([
                'success' => true,
                'data' => $data,
                'time_ms' => $duration
            ]);
        } catch (\Exception $e) {
            $duration = round((microtime(true) - $start) * 1000, 2);
            logger()->error('Error en actionAjaxListadoBobinasEnvases (' . $duration . 'ms): ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function actionAjaxDetalleBobinasEnvases(Request $request)
    {
        try {
            $filtros = $request->all();
            $query = $this->queryResultadoEmbolsado($filtros);

            if ($request->filled('numero_produccion')) {
                $query->where('numero_produccion', $request->input('numero_produccion'));
            }
            if ($request->filled('producto_nombre')) {
                $query->where('producto_nombre', $request->input('producto_nombre'));
            }
            if ($request->filled('producto_envase_nombre')) {
                $query->where('producto_envase_nombre', $request->input('producto_envase_nombre'));
            }
            if ($request->filled('producto_bobina_nombre')) {
                $query->where('producto_bobina_nombre', $request->input('producto_bobina_nombre'));
            }

            $data = $query->select('*')
                ->orderBy('fecha', 'asc')
                ->get();

            $formatted = [];
            foreach ($data as $row) {
                $rowArray = (array)$row;
                if (!empty($row->fecha)) {
                    $rowArray['fecha'] = date('d/m/Y', strtotime($row->fecha));
                }
                foreach ($rowArray as $key => $val) {
                    if (is_string($val)) {
                        $rowArray[$key] = trim($val);
                    }
                }
                $formatted[] = $rowArray;
            }

            return response()->json([
                'success' => true,
                'data' => $formatted
            ]);
        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxDetalleBobinasEnvases: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
