<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Session;
use App\Traits\UserTraits;

class ValidadCalidadController extends Controller
{
    use UserTraits;

    private function maquila2($filtros = [])
    {
        $query = DB::table('produccion_raw')
            ->where(function ($q) {
                $q->where('tipo_proceso', '<>', 'COMPACTADO')
                  ->orWhereNull('tipo_proceso');
            });

        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('EXTRACT(YEAR FROM fecha)::integer'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['mes'])) {
            $values = is_array($filtros['mes']) ? $filtros['mes'] : array_filter(explode(',', $filtros['mes']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('EXTRACT(MONTH FROM fecha)::integer'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['empresa'])) {
            $values = is_array($filtros['empresa']) ? $filtros['empresa'] : array_filter(explode(',', $filtros['empresa']));
            if (!empty($values)) {
                $query->whereIn('empresa_servicio_nombre', $values);
            }
        }

        if (!empty($filtros['centro'])) {
            $values = is_array($filtros['centro']) ? $filtros['centro'] : array_filter(explode(',', $filtros['centro']));
            if (!empty($values)) {
                $query->whereIn('centro_nombre', $values);
            }
        }

        if (!empty($filtros['tipoproceso'])) {
            $values = is_array($filtros['tipoproceso']) ? $filtros['tipoproceso'] : array_filter(explode(',', $filtros['tipoproceso']));
            if (!empty($values)) {
                $query->whereIn('tipo_proceso', $values);
            }
        }

        return $query;
    }

    public function actionListarValidadCalidad($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Validad de Calidad');

        // Obtener valores únicos iniciales para los filtros slicer
        $baseQuery = $this->maquila2();

        $anios = (clone $baseQuery)
            ->selectRaw('EXTRACT(YEAR FROM fecha)::integer AS anio')
            ->distinct()
            ->orderBy('anio', 'desc')
            ->pluck('anio')
            ->toArray();

        $meses = (clone $baseQuery)
            ->selectRaw('EXTRACT(MONTH FROM fecha)::integer AS mes')
            ->distinct()
            ->orderBy('mes', 'asc')
            ->pluck('mes')
            ->toArray();

        $empresas = (clone $baseQuery)
            ->whereNotNull('empresa_servicio_nombre')
            ->select('empresa_servicio_nombre')
            ->distinct()
            ->orderBy('empresa_servicio_nombre', 'asc')
            ->pluck('empresa_servicio_nombre')
            ->toArray();

        $centros = (clone $baseQuery)
            ->whereNotNull('centro_nombre')
            ->select('centro_nombre')
            ->distinct()
            ->orderBy('centro_nombre', 'asc')
            ->pluck('centro_nombre')
            ->toArray();

        $tiposproceso = (clone $baseQuery)
            ->whereNotNull('tipo_proceso')
            ->select('tipo_proceso')
            ->distinct()
            ->orderBy('tipo_proceso', 'asc')
            ->pluck('tipo_proceso')
            ->toArray();

        $anios = array_filter($anios);
        $meses = array_filter($meses);
        $empresas = array_filter($empresas);
        $centros = array_filter($centros);
        $tiposproceso = array_filter($tiposproceso);

        $ultima_actualizacion = DB::table('produccion_raw')->max('fecha');
        $formatted_actualizacion = $ultima_actualizacion ? date('d/m/Y', strtotime($ultima_actualizacion)) : 'N/A';

        return View::make('pages/produccion/validadcalidad', [
            'idopcion' => $idopcion,
            'anios' => $anios,
            'meses' => $meses,
            'empresas' => $empresas,
            'centros' => $centros,
            'tiposproceso' => $tiposproceso,
            'ultima_actualizacion' => $formatted_actualizacion
        ]);
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $anio = $request->input('anio') ? (is_array($request->input('anio')) ? $request->input('anio') : array_filter(explode(',', $request->input('anio')))) : [];
            $mes = $request->input('mes') ? (is_array($request->input('mes')) ? $request->input('mes') : array_filter(explode(',', $request->input('mes')))) : [];
            $empresa = $request->input('empresa') ? (is_array($request->input('empresa')) ? $request->input('empresa') : array_filter(explode(',', $request->input('empresa')))) : [];
            $centro = $request->input('centro') ? (is_array($request->input('centro')) ? $request->input('centro') : array_filter(explode(',', $request->input('centro')))) : [];
            $tipoproceso = $request->input('tipoproceso') ? (is_array($request->input('tipoproceso')) ? $request->input('tipoproceso') : array_filter(explode(',', $request->input('tipoproceso')))) : [];

            // 1. Años
            $anios = $this->maquila2()
                ->selectRaw('EXTRACT(YEAR FROM fecha)::integer AS anio')
                ->distinct()
                ->orderBy('anio', 'desc')
                ->pluck('anio')
                ->toArray();

            // 2. Meses: dependen de Año
            $meses = $this->maquila2(['anio' => $anio])
                ->selectRaw('EXTRACT(MONTH FROM fecha)::integer AS mes')
                ->distinct()
                ->orderBy('mes', 'asc')
                ->pluck('mes')
                ->toArray();

            // 3. Centros: dependen de Año y Mes
            $centros = $this->maquila2(['anio' => $anio, 'mes' => $mes])
                ->whereNotNull('centro_nombre')
                ->select('centro_nombre')
                ->distinct()
                ->orderBy('centro_nombre', 'asc')
                ->pluck('centro_nombre')
                ->toArray();

            // 4. Empresas: dependen de Año, Mes y Centro
            $empresas = $this->maquila2(['anio' => $anio, 'mes' => $mes, 'centro' => $centro])
                ->whereNotNull('empresa_servicio_nombre')
                ->select('empresa_servicio_nombre')
                ->distinct()
                ->orderBy('empresa_servicio_nombre', 'asc')
                ->pluck('empresa_servicio_nombre')
                ->toArray();

            // 5. Tipos de Proceso: dependen de Año, Mes, Centro y Empresa
            $tiposproceso = $this->maquila2(['anio' => $anio, 'mes' => $mes, 'centro' => $centro, 'empresa' => $empresa])
                ->whereNotNull('tipo_proceso')
                ->select('tipo_proceso')
                ->distinct()
                ->orderBy('tipo_proceso', 'asc')
                ->pluck('tipo_proceso')
                ->toArray();

            return response()->json([
                'success' => true,
                'anios' => array_values(array_filter($anios)),
                'meses' => array_values(array_filter($meses)),
                'centros' => array_values(array_filter($centros)),
                'empresas' => array_values(array_filter($empresas)),
                'tipoproceso' => array_values(array_filter($tiposproceso))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function actionAjaxListadoValidadCalidad(Request $request)
    {
        $start = microtime(true);
        try {
            $query = $this->maquila2($request->all());

            $data = $query->select(
                'tipo_proceso',
                'numero_produccion',
                'clase_nombre_2',
                'producto_nombre',
                'tipo_movimiento',
                DB::raw('SUM(cantidad_producto) as total_cant_ppt'),
                DB::raw('SUM(cantidad_kilogramos) as total_cant_kg')
            )
            ->groupBy(
                'tipo_proceso',
                'numero_produccion',
                'clase_nombre_2',
                'producto_nombre',
                'tipo_movimiento'
            )
            ->get();

            $duration = round((microtime(true) - $start) * 1000, 2);
            logger()->info("ValidadCalidad report query took {$duration}ms and returned " . count($data) . " rows.");

            return response()->json([
                'success' => true,
                'data' => $data,
                'time_ms' => $duration
            ]);
        } catch (\Exception $e) {
            $duration = round((microtime(true) - $start) * 1000, 2);
            logger()->error('Error en actionAjaxListadoValidadCalidad (' . $duration . 'ms): ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function actionAjaxDetalleValidadCalidad(Request $request)
    {
        try {
            $query = $this->maquila2($request->all());

            if ($request->filled('node_proceso')) {
                $query->where('tipo_proceso', $request->input('node_proceso'));
            }
            if ($request->filled('node_produccion')) {
                $query->where('numero_produccion', $request->input('node_produccion'));
            }
            if ($request->filled('node_clase2')) {
                $query->where('clase_nombre_2', $request->input('node_clase2'));
            }
            if ($request->filled('node_producto')) {
                $query->where('producto_nombre', $request->input('node_producto'));
            }

            $data = $query->select('*')
                ->orderBy('fecha', 'asc')
                ->orderBy('numero_produccion', 'asc')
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
            logger()->error('Error en actionAjaxDetalleValidadCalidad: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
