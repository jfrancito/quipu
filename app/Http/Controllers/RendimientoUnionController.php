<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use App\Traits\UserTraits;

class RendimientoUnionController extends Controller
{
    use UserTraits;

    private function CarrosUnionConsumo($filtros = [])
    {
        $puenteQuery = $this->PuenteTipoMaquila();

        $query = DB::table('produccion_raw')
            ->leftJoinSub($puenteQuery, 'ptm', 'produccion_raw.numero_produccion', '=', 'ptm.nro_produccion')
            ->where('produccion_raw.tipo_movimiento', 'CONSUMO')
            ->where('produccion_raw.tipo_proceso', 'PILADO')
            ->where('ptm.tipo_maquila', 'UNION')
            ->whereNotNull('produccion_raw.numero_carro')
            ->where('produccion_raw.numero_carro', '<>', '');

        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('CAST(EXTRACT(YEAR FROM produccion_raw.fecha) AS integer)'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['mes'])) {
            $values = is_array($filtros['mes']) ? $filtros['mes'] : array_filter(explode(',', $filtros['mes']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('CAST(EXTRACT(MONTH FROM produccion_raw.fecha) AS integer)'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['centro'])) {
            $values = is_array($filtros['centro']) ? $filtros['centro'] : array_filter(explode(',', $filtros['centro']));
            if (!empty($values)) {
                $query->whereIn('produccion_raw.centro_nombre', $values);
            }
        }

        if (!empty($filtros['cliente'])) {
            $values = is_array($filtros['cliente']) ? $filtros['cliente'] : array_filter(explode(',', $filtros['cliente']));
            if (!empty($values)) {
                $query->whereIn('produccion_raw.cliente_nombre', $values);
            }
        }

        $query->select([
            'produccion_raw.id_produccion',
            'produccion_raw.tipo_proceso',
            'produccion_raw.numero_produccion',
            'produccion_raw.numero_produccion_externo',
            'produccion_raw.produccion_externa_lote',
            'produccion_raw.centro_codigo',
            'produccion_raw.centro_nombre',
            'produccion_raw.fecha',
            'produccion_raw.codigo',
            'produccion_raw.cliente_codigo',
            'produccion_raw.cliente_nombre',
            'produccion_raw.empresa_servicio_codigo',
            'produccion_raw.empresa_servicio_nombre',
            'produccion_raw.tipo_movimiento',
            'produccion_raw.producto_codigo',
            'produccion_raw.producto_nombre',
            'produccion_raw.cantidad_producto',
            'produccion_raw.cantidad_kilogramos',
            'produccion_raw.numero_carro',
            'produccion_raw.variedad',
            'produccion_raw.factor_servicio',
            'produccion_raw.factor_materia_prima',
            'produccion_raw.peso_consumido',
            'produccion_raw.peso_seco_rendimiento',
            'ptm.tipo_maquila AS tipo_maquila'
        ]);

        return $query;
    }

    private function ReferenciaResultadoUnion()
    {
        $query = $this->CarrosUnionConsumo()
            ->select(
                'produccion_raw.numero_produccion',
                'produccion_raw.numero_carro',
                DB::raw('CAST(EXTRACT(YEAR FROM produccion_raw.fecha) AS integer) as anio_cons')
            )
            ->where('produccion_raw.numero_carro', 'LIKE', '%U%')
            ->groupBy(
                'produccion_raw.numero_produccion',
                'produccion_raw.numero_carro',
                DB::raw('CAST(EXTRACT(YEAR FROM produccion_raw.fecha) AS integer)')
            );

        return $query;
    }

    private function CarrosUnionResultado($filtros = [])
    {
        $subReferencia = $this->ReferenciaResultadoUnion();

        $query = DB::table('produccion_raw')
            ->joinSub($subReferencia, 'ref_union', function ($join) {
                $join->on('produccion_raw.numero_produccion', '=', 'ref_union.numero_produccion')
                     ->on(DB::raw('CAST(EXTRACT(YEAR FROM produccion_raw.fecha) AS integer)'), '=', 'ref_union.anio_cons');
            })
            ->where('produccion_raw.tipo_movimiento', 'RESULTADO')
            ->where('produccion_raw.tipo_proceso', 'PILADO');

        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('CAST(EXTRACT(YEAR FROM produccion_raw.fecha) AS integer)'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['mes'])) {
            $values = is_array($filtros['mes']) ? $filtros['mes'] : array_filter(explode(',', $filtros['mes']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('CAST(EXTRACT(MONTH FROM produccion_raw.fecha) AS integer)'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['centro'])) {
            $values = is_array($filtros['centro']) ? $filtros['centro'] : array_filter(explode(',', $filtros['centro']));
            if (!empty($values)) {
                $query->whereIn('produccion_raw.centro_nombre', $values);
            }
        }

        if (!empty($filtros['cliente'])) {
            $values = is_array($filtros['cliente']) ? $filtros['cliente'] : array_filter(explode(',', $filtros['cliente']));
            if (!empty($values)) {
                $query->whereIn('produccion_raw.cliente_nombre', $values);
            }
        }

        $query->select([
            'produccion_raw.id_produccion',
            'produccion_raw.numero_produccion',
            'produccion_raw.cliente_codigo',
            'produccion_raw.cliente_nombre',
            'produccion_raw.producto_codigo',
            'produccion_raw.producto_nombre',
            'produccion_raw.lote_produccion',
            'produccion_raw.cantidad_kilogramos',
            'ref_union.numero_carro AS numero_carro'
        ]);

        return $query;
    }

    private function CarroUnion($filtros = [])
    {
        // En Power Query / Data Model de Excel, la tabla CarroUnion calcula MAX(fecha)
        // a nivel histórico total del carro (sin pre-filtrar año ni mes en la tabla base).
        // La pertenencia del carro al Año y Mes está determinada exclusivamente por su fecha de cierre MAX(fecha).
        $filtrosBase = $filtros;
        unset($filtrosBase['anio'], $filtrosBase['mes']);

        $query = $this->CarrosUnionConsumo($filtrosBase);

        $query->select(
            'produccion_raw.centro_nombre AS centro',
            'produccion_raw.cliente_nombre AS cliente',
            'produccion_raw.numero_carro AS nro_carro',
            'produccion_raw.variedad AS nom_variedad',
            DB::raw('MAX(produccion_raw.fecha) as fecha')
        )
        ->where('produccion_raw.numero_carro', 'LIKE', '%U%')
        ->groupBy(
            'produccion_raw.centro_nombre',
            'produccion_raw.cliente_nombre',
            'produccion_raw.numero_carro',
            'produccion_raw.variedad'
        );

        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $query->havingRaw('CAST(EXTRACT(YEAR FROM MAX(produccion_raw.fecha)) AS integer) IN (' . implode(',', array_map('intval', $values)) . ')');
            }
        }

        if (!empty($filtros['mes'])) {
            $values = is_array($filtros['mes']) ? $filtros['mes'] : array_filter(explode(',', $filtros['mes']));
            if (!empty($values)) {
                $query->havingRaw('CAST(EXTRACT(MONTH FROM MAX(produccion_raw.fecha)) AS integer) IN (' . implode(',', array_map('intval', $values)) . ')');
            }
        }

        return $query;
    }

    private function CodigoCarro()
    {
        return DB::table('codigocarro')
            ->select('cod', 'tipo');
    }

    private function TipoMaquila($filtros = [])
    {
        $query = DB::table('produccion_raw')
            ->join('codigocarro', DB::raw('SUBSTR(produccion_raw.numero_carro, 1, 3)'), '=', 'codigocarro.cod')
            ->where('produccion_raw.tipo_movimiento', 'CONSUMO')
            ->where('produccion_raw.tipo_proceso', 'PILADO')
            ->whereNotNull('codigocarro.tipo')
            ->whereNotNull('produccion_raw.numero_carro')
            ->where('produccion_raw.numero_carro', '<>', '');

        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('CAST(EXTRACT(YEAR FROM produccion_raw.fecha) AS integer)'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['centro'])) {
            $values = is_array($filtros['centro']) ? $filtros['centro'] : array_filter(explode(',', $filtros['centro']));
            if (!empty($values)) {
                $query->whereIn('produccion_raw.centro_nombre', $values);
            }
        }

        if (!empty($filtros['cliente'])) {
            $values = is_array($filtros['cliente']) ? $filtros['cliente'] : array_filter(explode(',', $filtros['cliente']));
            if (!empty($values)) {
                $query->whereIn('produccion_raw.cliente_nombre', $values);
            }
        }

        $query->select(
            'produccion_raw.numero_produccion as nro_produccion',
            'codigocarro.tipo as tipo_carro',
            DB::raw('SUM(produccion_raw.peso_seco_rendimiento) as peso_seco_rpp')
        )
        ->groupBy('produccion_raw.numero_produccion', 'codigocarro.tipo');

        return $query;
    }

    private function PuenteTipoMaquila($filtros = [])
    {
        $filtrosSinMes = $filtros;
        unset($filtrosSinMes['mes']);

        $query = DB::table('produccion_raw')
            ->join('codigocarro', DB::raw('SUBSTR(produccion_raw.numero_carro, 1, 3)'), '=', 'codigocarro.cod')
            ->where('produccion_raw.tipo_movimiento', 'CONSUMO')
            ->where('produccion_raw.tipo_proceso', 'PILADO')
            ->whereNotNull('codigocarro.tipo')
            ->whereNotNull('produccion_raw.numero_carro')
            ->where('produccion_raw.numero_carro', '<>', '');

        if (!empty($filtrosSinMes['anio'])) {
            $values = is_array($filtrosSinMes['anio']) ? $filtrosSinMes['anio'] : array_filter(explode(',', $filtrosSinMes['anio']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('CAST(EXTRACT(YEAR FROM produccion_raw.fecha) AS integer)'), array_map('intval', $values));
            }
        }

        if (!empty($filtrosSinMes['centro'])) {
            $values = is_array($filtrosSinMes['centro']) ? $filtrosSinMes['centro'] : array_filter(explode(',', $filtrosSinMes['centro']));
            if (!empty($values)) {
                $query->whereIn('produccion_raw.centro_nombre', $values);
            }
        }

        if (!empty($filtrosSinMes['cliente'])) {
            $values = is_array($filtrosSinMes['cliente']) ? $filtrosSinMes['cliente'] : array_filter(explode(',', $filtrosSinMes['cliente']));
            if (!empty($values)) {
                $query->whereIn('produccion_raw.cliente_nombre', $values);
            }
        }

        $sub = $query->select(
            'produccion_raw.numero_produccion as nro_produccion',
            'codigocarro.tipo as tipo_maquila',
            DB::raw('ROW_NUMBER() OVER (PARTITION BY produccion_raw.numero_produccion ORDER BY SUM(produccion_raw.peso_seco_rendimiento) DESC) as rn')
        )
        ->groupBy('produccion_raw.numero_produccion', 'codigocarro.tipo');

        return DB::query()
            ->fromSub($sub, 'tm_ranked')
            ->where('rn', 1)
            ->select('nro_produccion', 'tipo_maquila');
    }

    public function actionListarRendimientoUnion($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Rendimiento Unión');

        // Consulta base sin filtros para obtener opciones de slicers
        $baseQuery = DB::table('produccion_raw')
            ->where('tipo_movimiento', 'CONSUMO')
            ->where('tipo_proceso', 'PILADO')
            ->whereNotNull('numero_carro')
            ->where('numero_carro', 'LIKE', '%U%');

        $anios = (clone $baseQuery)
            ->selectRaw('CAST(EXTRACT(YEAR FROM fecha) AS integer) AS anio')
            ->distinct()
            ->orderBy('anio', 'desc')
            ->pluck('anio')
            ->toArray();

        $centros = (clone $baseQuery)
            ->whereNotNull('centro_nombre')
            ->select('centro_nombre')
            ->distinct()
            ->orderBy('centro_nombre', 'asc')
            ->pluck('centro_nombre')
            ->toArray();

        $anios = array_values(array_filter($anios));
        $centros = array_values(array_filter($centros));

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

        return View::make('pages/produccion/rendimientounion', [
            'idopcion' => $idopcion,
            'anios' => $anios,
            'centros' => $centros,
            'meses' => $meses,
            'ultima_actualizacion' => $formatted_actualizacion
        ]);
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $anio = $request->input('anio') ? (is_array($request->input('anio')) ? $request->input('anio') : array_filter(explode(',', $request->input('anio')))) : [];
            $centro = $request->input('centro') ? (is_array($request->input('centro')) ? $request->input('centro') : array_filter(explode(',', $request->input('centro')))) : [];
            $mes = $request->input('mes') ? (is_array($request->input('mes')) ? $request->input('mes') : array_filter(explode(',', $request->input('mes')))) : [];

            $query = DB::table('produccion_raw')
                ->where('tipo_movimiento', 'CONSUMO')
                ->where('tipo_proceso', 'PILADO')
                ->whereNotNull('numero_carro')
                ->where('numero_carro', 'LIKE', '%U%');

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

            // 3. Centros: dependen de Año
            $centros = (clone $query)
                ->whereNotNull('centro_nombre')
                ->select('centro_nombre')
                ->distinct()
                ->orderBy('centro_nombre', 'asc')
                ->pluck('centro_nombre')
                ->toArray();

            // Aplica Mes
            if (!empty($mes)) {
                $query->whereIn(DB::raw('CAST(EXTRACT(MONTH FROM fecha) AS integer)'), array_map('intval', $mes));
            }

            return response()->json([
                'success' => true,
                'anios' => array_values(array_filter($anios)),
                'meses' => array_values(array_filter($meses)),
                'centros' => array_values(array_filter($centros))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function actionAjaxListadoRendimientoUnion(Request $request)
    {
        $start = microtime(true);
        try {
            $filtros = $request->all();

            // 1. Obtener la lista de carros activos desde CarroUnion
            $carrosDelMesQuery = $this->CarroUnion($filtros);

            // 2. Consumo acumulado HISTÓRICO TOTAL del carro (T Peso U 01)
            // El Excel suma TODO el peso_seco histórico del carro sin importar el año/mes seleccionado.
            // CU0153-C25 tiene consumos en 2025 Y 2026, y el Excel muestra la suma total (883,989.40).
            $filtrosConsumoTotal = $filtros;
            unset($filtrosConsumoTotal['anio'], $filtrosConsumoTotal['mes']); // Sin filtro → total histórico

            $consumoAnioQuery = $this->CarrosUnionConsumo($filtrosConsumoTotal)
                ->where('numero_carro', 'LIKE', '%U%')
                ->select(
                    'numero_carro',
                    DB::raw('MAX(centro_nombre) as centro'),
                    DB::raw('MAX(cliente_nombre) as cliente'),
                    DB::raw('MAX(variedad) as nom_variedad'),
                    DB::raw('SUM(peso_seco_rendimiento) as t_peso_u_01')
                )
                ->groupBy('numero_carro');

            // 3. Subconsulta de resultados HISTÓRICO TOTAL del carro (T Result U)
            // El Excel muestra la suma TOTAL histórica de resultados sin importar año/mes.
            // CU0153-C25: resultados en Nov/Dic 2025 + Ene/Feb 2026 = 708,110 total.
            $filtrosResultadoTotal = $filtros;
            unset($filtrosResultadoTotal['anio'], $filtrosResultadoTotal['mes']); // Sin filtro → total histórico

            $resultadoQuery = $this->CarrosUnionResultado($filtrosResultadoTotal)
                ->select('ref_union.numero_carro', DB::raw('SUM(produccion_raw.cantidad_kilogramos) as t_result_u'))
                ->groupBy('ref_union.numero_carro');

            // 4. Subconsulta de resultados HISTÓRICO TOTAL por Calidad (clase_nombre_2) del carro
            $resultadoCalidadQuery = $this->CarrosUnionResultado($filtrosResultadoTotal)
                ->select(
                    'ref_union.numero_carro',
                    DB::raw('TRIM(produccion_raw.clase_nombre_2) as clase'),
                    DB::raw('SUM(produccion_raw.cantidad_kilogramos) as total_kg')
                )
                ->whereNotNull('produccion_raw.clase_nombre_2')
                ->where('produccion_raw.clase_nombre_2', '<>', '')
                ->groupBy('ref_union.numero_carro', DB::raw('TRIM(produccion_raw.clase_nombre_2)'));

            $resultadoCalidad = DB::query()
                ->fromSub($carrosDelMesQuery, 'cmes')
                ->joinSub($resultadoCalidadQuery, 'res_cal', 'cmes.nro_carro', '=', 'res_cal.numero_carro')
                ->select(
                    'cmes.nro_carro AS nro_carro',
                    'res_cal.clase',
                    'res_cal.total_kg'
                )
                ->get();

            $resultadoCalidadMap = [];
            foreach ($resultadoCalidad as $rc) {
                $resultadoCalidadMap[$rc->nro_carro][$rc->clase] = floatval($rc->total_kg);
            }

            // Unir partiendo ÚNICAMENTE de los carros que tuvieron actividad en el mes seleccionado (CarroUnion)
            $data = DB::query()
                ->fromSub($carrosDelMesQuery, 'cmes')
                ->joinSub($consumoAnioQuery, 'cons', 'cmes.nro_carro', '=', 'cons.numero_carro')
                ->leftJoinSub($resultadoQuery, 'res', 'cmes.nro_carro', '=', 'res.numero_carro')
                ->select(
                    'cmes.nro_carro AS nro_carro',
                    'cons.centro',
                    'cons.cliente',
                    'cons.nom_variedad',
                    'cons.t_peso_u_01',
                    DB::raw('COALESCE(res.t_result_u, 0) as t_result_u'),
                    DB::raw('CASE WHEN cons.t_peso_u_01 > 0 THEN (COALESCE(res.t_result_u, 0) / cons.t_peso_u_01) ELSE 0 END as r_union_cal')
                )
                ->orderBy('cmes.nro_carro', 'asc')
                ->get();

            $clasesList = ['1EXTRA', '1INTEGRAL', '2SUPERIOR', 'ARROCILLO', 'DESCARTE', 'ÑELEN', 'POLVILLO'];
            foreach ($data as $row) {
                $row->t_peso_u_01 = floatval($row->t_peso_u_01);
                $row->t_result_u = floatval($row->t_result_u);
                $row->r_union_cal = floatval($row->r_union_cal);
                
                $rowCalidades = [];
                foreach ($clasesList as $clase) {
                    $rowCalidades[$clase] = $resultadoCalidadMap[$row->nro_carro][$clase] ?? 0.0;
                }
                $row->calidades = $rowCalidades;
            }

            $duration = round((microtime(true) - $start) * 1000, 2);
            logger()->info("actionAjaxListadoRendimientoUnion query took {$duration}ms and returned " . count($data) . " rows.");

            return response()->json([
                'success' => true,
                'data' => $data,
                'time_ms' => $duration
            ]);

        } catch (\Exception $e) {
            $duration = round((microtime(true) - $start) * 1000, 2);
            logger()->error("Error en actionAjaxListadoRendimientoUnion ({$duration}ms): " . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function actionAjaxDetalleRendimientoUnion(Request $request)
    {
        try {
            $filtros = $request->all();
            unset($filtros['anio'], $filtros['mes']);

            $subRef = $this->ReferenciaResultadoUnion();

            $queryConsumo = DB::table('produccion_raw')
                ->joinSub($subRef, 'ref_union', 'produccion_raw.numero_produccion', '=', 'ref_union.numero_produccion')
                ->where('produccion_raw.tipo_movimiento', 'CONSUMO')
                ->where('produccion_raw.tipo_proceso', 'PILADO');

            $queryResultado = DB::table('produccion_raw')
                ->joinSub($subRef, 'ref_union', 'produccion_raw.numero_produccion', '=', 'ref_union.numero_produccion')
                ->where('produccion_raw.tipo_movimiento', 'RESULTADO')
                ->where('produccion_raw.tipo_proceso', 'PILADO');

            if (!empty($filtros['centro'])) {
                $values = is_array($filtros['centro']) ? $filtros['centro'] : array_filter(explode(',', $filtros['centro']));
                if (!empty($values)) {
                    $queryConsumo->whereIn('produccion_raw.centro_nombre', $values);
                    $queryResultado->whereIn('produccion_raw.centro_nombre', $values);
                }
            }

            if ($request->filled('numero_carro')) {
                $carro = $request->input('numero_carro');
                $queryConsumo->where('ref_union.numero_carro', $carro);
                $queryResultado->where('ref_union.numero_carro', $carro);
            }

            $consumoData = $queryConsumo->select(
                'ref_union.numero_carro AS nro_carro',
                'produccion_raw.numero_produccion',
                'produccion_raw.fecha',
                'produccion_raw.centro_nombre AS centro',
                'produccion_raw.cliente_nombre AS cliente',
                'produccion_raw.tipo_movimiento',
                'produccion_raw.producto_nombre',
                'produccion_raw.cantidad_producto',
                'produccion_raw.cantidad_kilogramos',
                'produccion_raw.peso_seco_rendimiento'
            );

            $resultadoData = $queryResultado->select(
                'ref_union.numero_carro AS nro_carro',
                'produccion_raw.numero_produccion',
                'produccion_raw.fecha',
                'produccion_raw.centro_nombre AS centro',
                'produccion_raw.cliente_nombre AS cliente',
                'produccion_raw.tipo_movimiento',
                'produccion_raw.producto_nombre',
                'produccion_raw.cantidad_producto',
                'produccion_raw.cantidad_kilogramos',
                'produccion_raw.peso_seco_rendimiento'
            );

            $data = $consumoData->unionAll($resultadoData)
                ->orderBy('nro_carro')
                ->orderBy('fecha')
                ->get();

            $formatted = [];
            foreach ($data as $row) {
                $rowArray = (array)$row;
                if (!empty($row->fecha)) {
                    $rowArray['fecha'] = date('d/m/Y', strtotime($row->fecha));
                }
                foreach ($rowArray as $k => $v) {
                    if (is_string($v)) {
                        $rowArray[$k] = trim($v);
                    }
                }
                $formatted[] = $rowArray;
            }

            return response()->json([
                'success' => true,
                'data' => $formatted
            ]);
        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxDetalleRendimientoUnion: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
