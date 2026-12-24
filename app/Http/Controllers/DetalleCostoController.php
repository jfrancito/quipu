<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Session;
use App\Traits\UserTraits;

class DetalleCostoController extends Controller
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

        if (!empty($filtros['clase2'])) {
            $values = is_array($filtros['clase2']) ? $filtros['clase2'] : array_filter(explode(',', $filtros['clase2']));
            if (!empty($values)) {
                $query->whereIn('clase_nombre_2', $values);
            }
        }

        if (!empty($filtros['marca'])) {
            $values = is_array($filtros['marca']) ? $filtros['marca'] : array_filter(explode(',', $filtros['marca']));
            if (!empty($values)) {
                $query->whereIn('producto_marca', $values);
            }
        }

        if (!empty($filtros['tipoproceso'])) {
            $values = is_array($filtros['tipoproceso']) ? $filtros['tipoproceso'] : array_filter(explode(',', $filtros['tipoproceso']));
            if (!empty($values)) {
                $query->whereIn('tipo_proceso', $values);
            }
        }

        if (!empty($filtros['clase'])) {
            $values = is_array($filtros['clase']) ? $filtros['clase'] : array_filter(explode(',', $filtros['clase']));
            if (!empty($values)) {
                $query->whereIn('clase_nombre', $values);
            }
        }

        if (!empty($filtros['tipo'])) {
            $values = is_array($filtros['tipo']) ? $filtros['tipo'] : array_filter(explode(',', $filtros['tipo']));
            if (!empty($values)) {
                $query->whereIn('tipo_movimiento', $values);
            }
        }

        return $query;
    }

    public function actionListarDetalleCosto($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Validar de Calidad');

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

        $clases2 = (clone $baseQuery)
            ->whereNotNull('clase_nombre_2')
            ->select('clase_nombre_2')
            ->distinct()
            ->orderBy('clase_nombre_2', 'asc')
            ->pluck('clase_nombre_2')
            ->toArray();

        $marcas = (clone $baseQuery)
            ->whereNotNull('producto_marca')
            ->select('producto_marca')
            ->distinct()
            ->orderBy('producto_marca', 'asc')
            ->pluck('producto_marca')
            ->toArray();

        $tiposproceso = (clone $baseQuery)
            ->whereNotNull('tipo_proceso')
            ->select('tipo_proceso')
            ->distinct()
            ->orderBy('tipo_proceso', 'asc')
            ->pluck('tipo_proceso')
            ->toArray();

        $clases = (clone $baseQuery)
            ->whereNotNull('clase_nombre')
            ->select('clase_nombre')
            ->distinct()
            ->orderBy('clase_nombre', 'asc')
            ->pluck('clase_nombre')
            ->toArray();

        $tipos = (clone $baseQuery)
            ->whereNotNull('tipo_movimiento')
            ->select('tipo_movimiento')
            ->distinct()
            ->orderBy('tipo_movimiento', 'asc')
            ->pluck('tipo_movimiento')
            ->toArray();

        $anios = array_filter($anios);
        $meses = array_filter($meses);
        $empresas = array_filter($empresas);
        $clases2 = array_filter($clases2);
        $marcas = array_filter($marcas);
        $tiposproceso = array_filter($tiposproceso);
        $clases = array_filter($clases);
        $tipos = array_filter($tipos);

        $ultima_actualizacion = DB::table('produccion_raw')->max('fecha');
        $formatted_actualizacion = $ultima_actualizacion ? date('d/m/Y', strtotime($ultima_actualizacion)) : 'N/A';

        return View::make('pages/produccion/detallecosto', [
            'idopcion' => $idopcion,
            'anios' => $anios,
            'meses' => $meses,
            'empresas' => $empresas,
            'clases2' => $clases2,
            'marcas' => $marcas,
            'tiposproceso' => $tiposproceso,
            'clases' => $clases,
            'tipos' => $tipos,
            'ultima_actualizacion' => $formatted_actualizacion
        ]);
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $filtros = [
                'anio' => $request->input('anio') ? array_filter(explode(',', $request->input('anio'))) : [],
                'mes' => $request->input('mes') ? array_filter(explode(',', $request->input('mes'))) : [],
                'empresa' => $request->input('empresa') ? array_filter(explode(',', $request->input('empresa'))) : [],
                'clase2' => $request->input('clase2') ? array_filter(explode(',', $request->input('clase2'))) : [],
                'marca' => $request->input('marca') ? array_filter(explode(',', $request->input('marca'))) : [],
                'tipoproceso' => $request->input('tipoproceso') ? array_filter(explode(',', $request->input('tipoproceso'))) : [],
                'clase' => $request->input('clase') ? array_filter(explode(',', $request->input('clase'))) : [],
                'tipo' => $request->input('tipo') ? array_filter(explode(',', $request->input('tipo'))) : []
            ];

            $anios = $this->maquila2()
                ->selectRaw('EXTRACT(YEAR FROM fecha)::integer AS anio')
                ->distinct()
                ->orderBy('anio', 'desc')
                ->pluck('anio')
                ->toArray();

            $meses = $this->maquila2(['anio' => $filtros['anio']])
                ->selectRaw('EXTRACT(MONTH FROM fecha)::integer AS mes')
                ->distinct()
                ->orderBy('mes', 'asc')
                ->pluck('mes')
                ->toArray();

            $empresas = $this->maquila2(['anio' => $filtros['anio'], 'mes' => $filtros['mes']])
                ->whereNotNull('empresa_servicio_nombre')
                ->select('empresa_servicio_nombre')
                ->distinct()
                ->orderBy('empresa_servicio_nombre', 'asc')
                ->pluck('empresa_servicio_nombre')
                ->toArray();

            $clases2 = $this->maquila2(['anio' => $filtros['anio'], 'mes' => $filtros['mes'], 'empresa' => $filtros['empresa']])
                ->whereNotNull('clase_nombre_2')
                ->select('clase_nombre_2')
                ->distinct()
                ->orderBy('clase_nombre_2', 'asc')
                ->pluck('clase_nombre_2')
                ->toArray();

            $marcas = $this->maquila2(['anio' => $filtros['anio'], 'mes' => $filtros['mes'], 'empresa' => $filtros['empresa'], 'clase2' => $filtros['clase2']])
                ->whereNotNull('producto_marca')
                ->select('producto_marca')
                ->distinct()
                ->orderBy('producto_marca', 'asc')
                ->pluck('producto_marca')
                ->toArray();

            $tiposproceso = $this->maquila2(['anio' => $filtros['anio'], 'mes' => $filtros['mes'], 'empresa' => $filtros['empresa'], 'clase2' => $filtros['clase2'], 'marca' => $filtros['marca']])
                ->whereNotNull('tipo_proceso')
                ->select('tipo_proceso')
                ->distinct()
                ->orderBy('tipo_proceso', 'asc')
                ->pluck('tipo_proceso')
                ->toArray();

            $clases = $this->maquila2(['anio' => $filtros['anio'], 'mes' => $filtros['mes'], 'empresa' => $filtros['empresa'], 'clase2' => $filtros['clase2'], 'marca' => $filtros['marca'], 'tipoproceso' => $filtros['tipoproceso']])
                ->whereNotNull('clase_nombre')
                ->select('clase_nombre')
                ->distinct()
                ->orderBy('clase_nombre', 'asc')
                ->pluck('clase_nombre')
                ->toArray();

            $tipos = $this->maquila2(['anio' => $filtros['anio'], 'mes' => $filtros['mes'], 'empresa' => $filtros['empresa'], 'clase2' => $filtros['clase2'], 'marca' => $filtros['marca'], 'tipoproceso' => $filtros['tipoproceso'], 'clase' => $filtros['clase']])
                ->whereNotNull('tipo_movimiento')
                ->select('tipo_movimiento')
                ->distinct()
                ->orderBy('tipo_movimiento', 'asc')
                ->pluck('tipo_movimiento')
                ->toArray();

            return response()->json([
                'success' => true,
                'anios' => array_values(array_filter($anios)),
                'meses' => array_values(array_filter($meses)),
                'empresas' => array_values(array_filter($empresas)),
                'clases2' => array_values(array_filter($clases2)),
                'marcas' => array_values(array_filter($marcas)),
                'tipoproceso' => array_values(array_filter($tiposproceso)),
                'clases' => array_values(array_filter($clases)),
                'tipos' => array_values(array_filter($tipos))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function actionAjaxListadoDetalleCosto(Request $request)
    {
        $start = microtime(true);
        try {
            $query = $this->maquila2($request->all());

            $data = $query->select(
                'producto_nombre',
                'tipo_proceso',
                'centro_nombre',
                DB::raw('EXTRACT(DAY FROM fecha)::integer as dia'),
                DB::raw('SUM(costo_total_material) as total_costo'),
                DB::raw('SUM(cantidad_producto) as total_cant_ppt')
            )
            ->groupBy(
                'producto_nombre',
                'tipo_proceso',
                'centro_nombre',
                DB::raw('EXTRACT(DAY FROM fecha)')
            )
            ->get();

            $duration = round((microtime(true) - $start) * 1000, 2);
            logger()->info("DetalleCosto report query took {$duration}ms and returned " . count($data) . " rows.");

            return response()->json([
                'success' => true,
                'data' => $data,
                'time_ms' => $duration
            ]);
        } catch (\Exception $e) {
            $duration = round((microtime(true) - $start) * 1000, 2);
            logger()->error('Error en actionAjaxListadoDetalleCosto (' . $duration . 'ms): ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function actionAjaxDetalleDetalleCosto(Request $request)
    {
        try {
            $query = $this->maquila2($request->all());

            if ($request->filled('node_producto')) {
                $query->where('producto_nombre', $request->input('node_producto'));
            }
            if ($request->filled('node_proceso')) {
                $query->where('tipo_proceso', $request->input('node_proceso'));
            }
            if ($request->filled('node_centro')) {
                $query->where('centro_nombre', $request->input('node_centro'));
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
            logger()->error('Error en actionAjaxDetalleDetalleCosto: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
