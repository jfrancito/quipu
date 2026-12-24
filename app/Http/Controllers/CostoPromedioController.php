<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Session;

use App\Traits\UserTraits;

class CostoPromedioController extends Controller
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

        if (!empty($filtros['clase'])) {
            $values = is_array($filtros['clase']) ? $filtros['clase'] : array_filter(explode(',', $filtros['clase']));
            if (!empty($values)) {
                $query->whereIn('clase_nombre', $values);
            }
        }

        if (!empty($filtros['mes'])) {
            $values = is_array($filtros['mes']) ? $filtros['mes'] : array_filter(explode(',', $filtros['mes']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('EXTRACT(MONTH FROM fecha)::integer'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['cliente'])) {
            $values = is_array($filtros['cliente']) ? $filtros['cliente'] : array_filter(explode(',', $filtros['cliente']));
            if (!empty($values)) {
                $query->whereIn('cliente_nombre', $values);
            }
        }

        return $query;
    }

    public function actionListarCostoPromedio($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Costo Promedio');

        $baseQuery = $this->maquila2();

        $anios = (clone $baseQuery)
            ->selectRaw('EXTRACT(YEAR FROM fecha)::integer AS anio')
            ->distinct()
            ->orderBy('anio', 'desc')
            ->get();

        $centros = (clone $baseQuery)
            ->select('centro_nombre')
            ->whereNotNull('centro_nombre')
            ->distinct()
            ->orderBy('centro_nombre', 'asc')
            ->get();

        $tiposproceso = (clone $baseQuery)
            ->select('tipo_proceso')
            ->whereNotNull('tipo_proceso')
            ->distinct()
            ->orderBy('tipo_proceso', 'asc')
            ->get();

        $clases = (clone $baseQuery)
            ->select('clase_nombre')
            ->whereNotNull('clase_nombre')
            ->distinct()
            ->orderBy('clase_nombre', 'asc')
            ->get();

        $clientes = (clone $baseQuery)
            ->select('cliente_nombre')
            ->whereNotNull('cliente_nombre')
            ->distinct()
            ->orderBy('cliente_nombre', 'asc')
            ->get();

        $latestRecord = (clone $baseQuery)
            ->whereNotNull('fecha')
            ->selectRaw('EXTRACT(YEAR FROM fecha)::integer as anio, EXTRACT(MONTH FROM fecha)::integer as mes')
            ->orderBy('fecha', 'desc')
            ->first();
        
        $dbAnio = $latestRecord ? $latestRecord->anio : intval(date('Y'));
        $dbMes = $latestRecord ? $latestRecord->mes : intval(date('m'));

        $sessionAnio = Session::get('costopromedio_max_anio', 0);
        $sessionMes = Session::get('costopromedio_max_mes', 0);

        $dbVal = $dbAnio * 100 + $dbMes;
        $sessionVal = $sessionAnio * 100 + $sessionMes;

        if ($dbVal > $sessionVal) {
            Session::put('costopromedio_max_anio', $dbAnio);
            Session::put('costopromedio_max_mes', $dbMes);
            $defAnio = $dbAnio;
            $defMes = $dbMes;
        } else {
            $defAnio = $sessionAnio;
            $defMes = $sessionMes;
        }

        $ultima_actualizacion = (clone $baseQuery)->whereNotNull('fecha')->max('fecha');

        return View::make(
            'pages/costopromedio/resultadocostopromedio',
            [
                'idopcion'     => $idopcion,
                'anios'        => $anios,
                'centros'      => $centros,
                'tiposproceso' => $tiposproceso,
                'clases'       => $clases,
                'clientes'     => $clientes,
                'defAnio'      => $defAnio,
                'defMes'       => $defMes,
                'ultima_actualizacion' => $ultima_actualizacion
                    ? date('d/m/Y', strtotime($ultima_actualizacion))
                    : 'N/A',
            ]
        );
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        $start = microtime(true);
        try {
            $anio = $request->input('anio') ? (is_array($request->input('anio')) ? $request->input('anio') : array_filter(explode(',', $request->input('anio')))) : [];
            $centro = $request->input('centro') ? (is_array($request->input('centro')) ? $request->input('centro') : array_filter(explode(',', $request->input('centro')))) : [];
            $tipoproceso = $request->input('tipoproceso') ? (is_array($request->input('tipoproceso')) ? $request->input('tipoproceso') : array_filter(explode(',', $request->input('tipoproceso')))) : [];
            $clase = $request->input('clase') ? (is_array($request->input('clase')) ? $request->input('clase') : array_filter(explode(',', $request->input('clase')))) : [];
            $mes = $request->input('mes') ? (is_array($request->input('mes')) ? $request->input('mes') : array_filter(explode(',', $request->input('mes')))) : [];
            $cliente = $request->input('cliente') ? (is_array($request->input('cliente')) ? $request->input('cliente') : array_filter(explode(',', $request->input('cliente')))) : [];

            // 1. Centros: dependen de Año, Mes, Cliente
            $centrosQuery = $this->maquila2(['anio' => $anio, 'mes' => $mes, 'cliente' => $cliente])
                ->select('centro_nombre')
                ->whereNotNull('centro_nombre')
                ->distinct()
                ->orderBy('centro_nombre', 'asc');
            $centros = $centrosQuery->pluck('centro_nombre')->toArray();

            // 2. Tipos de Proceso: dependen de Año, Mes, Cliente, Centro
            $tiposprocesoQuery = $this->maquila2(['anio' => $anio, 'mes' => $mes, 'cliente' => $cliente, 'centro' => $centro])
                ->select('tipo_proceso')
                ->whereNotNull('tipo_proceso')
                ->distinct()
                ->orderBy('tipo_proceso', 'asc');
            $tiposproceso = $tiposprocesoQuery->pluck('tipo_proceso')->toArray();

            // 3. Clases: dependen de Año, Mes, Cliente, Centro y Tipo de Proceso
            $clasesQuery = $this->maquila2(['anio' => $anio, 'mes' => $mes, 'cliente' => $cliente, 'centro' => $centro, 'tipoproceso' => $tipoproceso])
                ->select('clase_nombre')
                ->whereNotNull('clase_nombre')
                ->distinct()
                ->orderBy('clase_nombre', 'asc');
            $clases = $clasesQuery->pluck('clase_nombre')->toArray();

            // 4. Clientes: dependen de Año, Mes
            $clientesQuery = $this->maquila2(['anio' => $anio, 'mes' => $mes])
                ->select('cliente_nombre')
                ->whereNotNull('cliente_nombre')
                ->distinct()
                ->orderBy('cliente_nombre', 'asc');
            $clientes = $clientesQuery->pluck('cliente_nombre')->toArray();

            // 0. Meses: dependen de Año
            $mesesQuery = $this->maquila2(['anio' => $anio])
                ->selectRaw('EXTRACT(MONTH FROM fecha)::integer as mes_numero')
                ->whereNotNull('fecha')
                ->distinct()
                ->orderBy('mes_numero', 'asc');
            $meses = $mesesQuery->get()->pluck('mes_numero')->toArray();

            $defMes = !empty($meses) ? max($meses) : intval(date('m'));

            // Evitar regresión del mes por defecto por réplicas desincronizadas
            $sessionAnio = Session::get('costopromedio_max_anio', 0);
            $sessionMes = Session::get('costopromedio_max_mes', 0);
            
            if (!empty($anio) && in_array($sessionAnio, array_map('intval', $anio))) {
                if ($sessionMes > $defMes) {
                    $defMes = $sessionMes;
                }
                if (!in_array($sessionMes, $meses)) {
                    $meses[] = $sessionMes;
                    sort($meses);
                }
            }

            $timeMs = round((microtime(true) - $start) * 1000, 2);

            return response()->json([
                'success'      => true,
                'centros'      => $centros,
                'tiposproceso' => $tiposproceso,
                'clases'       => $clases,
                'clientes'     => $clientes,
                'meses'        => $meses,
                'defMes'       => $defMes,
                'time_ms'      => $timeMs
            ]);
        } catch (\Throwable $e) {
            $timeMs = round((microtime(true) - $start) * 1000, 2);
            logger()->error('Error en actionAjaxFiltrosDependientes en CostoPromedioController: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error'   => true,
                'message' => $e->getMessage(),
                'time_ms' => $timeMs
            ], 500);
        }
    }

    public function actionAjaxListarCostoPromedio(Request $request)
    {
        $start = microtime(true);
        try {
            $query = $this->maquila2($request->all());

            // Agrupar por producto_nombre
            $data = $query->select(
                'producto_nombre',
                DB::raw("SUM(CASE WHEN tipo_movimiento = 'CONSUMO' THEN (cantidad_kilogramos / 50.0) ELSE 0 END) as consumo_cant"),
                DB::raw("SUM(CASE WHEN tipo_movimiento = 'CONSUMO' THEN costo_total_material ELSE 0 END) as consumo_costo"),
                DB::raw("SUM(CASE WHEN tipo_movimiento = 'RESULTADO' THEN (cantidad_kilogramos / 50.0) ELSE 0 END) as resultado_cant"),
                DB::raw("SUM(CASE WHEN tipo_movimiento = 'RESULTADO' THEN costo_total_material ELSE 0 END) as resultado_costo")
            )
            ->whereNotNull('producto_nombre')
            ->groupBy('producto_nombre')
            ->orderBy('producto_nombre', 'asc')
            ->get();

            $formatted = [];
            foreach ($data as $row) {
                $rowArray = (array)$row;
                $rowArray['producto_nombre'] = trim($rowArray['producto_nombre']);
                
                // Totales
                $rowArray['total_cant'] = (float)$rowArray['consumo_cant'] + (float)$rowArray['resultado_cant'];
                $rowArray['total_costo'] = (float)$rowArray['consumo_costo'] + (float)$rowArray['resultado_costo'];
                
                $formatted[] = $rowArray;
            }

            $timeMs = round((microtime(true) - $start) * 1000, 2);

            return response()->json([
                'success' => true,
                'data'    => $formatted,
                'time_ms' => $timeMs
            ]);
        } catch (\Exception $e) {
            $timeMs = round((microtime(true) - $start) * 1000, 2);
            logger()->error('Error en actionAjaxListarCostoPromedio: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error'   => true,
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
                'time_ms' => $timeMs
            ], 500);
        }
    }

    public function actionAjaxDetalleCostoPromedio(Request $request)
    {
        try {
            $query = $this->maquila2($request->all());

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

                // Asegurar limpieza de textos
                foreach ($rowArray as $key => $val) {
                    if (is_string($val)) {
                        $rowArray[$key] = trim($val);
                    }
                }
                $formatted[] = $rowArray;
            }

            return response()->json([
                'success' => true,
                'data'    => $formatted
            ]);
        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxDetalleCostoPromedio: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
