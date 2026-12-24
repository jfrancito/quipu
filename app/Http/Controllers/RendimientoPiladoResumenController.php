<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Session;

use App\Traits\UserTraits;

class RendimientoPiladoResumenController extends Controller
{
    use UserTraits;

    private function ProduccionConsumo($filtros = [])
    {
        $query = DB::table('produccion_raw')
            ->where('tipo_movimiento', 'CONSUMO')
            ->whereIn('clase_nombre', ['ARROZ', 'ARROZ CASCARA', 'SUB_PROD']);

        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('EXTRACT(YEAR FROM fecha)::integer'), array_map('intval', $values));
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

        if (!empty($filtros['cliente'])) {
            $values = is_array($filtros['cliente']) ? $filtros['cliente'] : array_filter(explode(',', $filtros['cliente']));
            if (!empty($values)) {
                $query->whereIn('cliente_nombre', $values);
            }
        }

        return $query;
    }

    private function ProduccionIncorporacion($filtros = [])
    {
        $queryBase = DB::table('produccion_raw')
            ->where('produccion_raw.tipo_movimiento', 'CONSUMO')
            ->where('produccion_raw.tipo_proceso', 'PILADO')
            ->where(function ($q) {
                $q->where('produccion_raw.subfamilia_nombre', '<>', 'ARROZ CASCARA')
                  ->orWhereNull('produccion_raw.subfamilia_nombre');
            });

        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $queryBase->whereIn(DB::raw('EXTRACT(YEAR FROM produccion_raw.fecha)::integer'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['empresa'])) {
            $values = is_array($filtros['empresa']) ? $filtros['empresa'] : array_filter(explode(',', $filtros['empresa']));
            if (!empty($values)) {
                $queryBase->whereIn('produccion_raw.empresa_servicio_nombre', $values);
            }
        }

        if (!empty($filtros['centro'])) {
            $values = is_array($filtros['centro']) ? $filtros['centro'] : array_filter(explode(',', $filtros['centro']));
            if (!empty($values)) {
                $queryBase->whereIn('produccion_raw.centro_nombre', $values);
            }
        }

        if (!empty($filtros['cliente'])) {
            $values = is_array($filtros['cliente']) ? $filtros['cliente'] : array_filter(explode(',', $filtros['cliente']));
            if (!empty($values)) {
                $queryBase->whereIn('produccion_raw.cliente_nombre', $values);
            }
        }

        $subConsumo = $this->ProduccionConsumo($filtros)
            ->select('codigo', 'cliente_nombre', DB::raw('
                SUM(CASE WHEN peso_seco_muestra_humedad = 0 THEN cantidad_kilogramos ELSE peso_seco_muestra_humedad END) as t_peso_seco_mh
            '))
            ->groupBy('codigo', 'cliente_nombre');

        $queryBase->leftJoinSub($subConsumo, 'consumo_agg', function ($join) {
            $join->on('produccion_raw.codigo', '=', 'consumo_agg.codigo')
                 ->on('produccion_raw.cliente_nombre', '=', 'consumo_agg.cliente_nombre');
        });

        $queryBase->select(
            'produccion_raw.codigo',
            'produccion_raw.numero_produccion',
            'produccion_raw.cliente_nombre',
            'produccion_raw.fecha',
            'produccion_raw.centro_nombre',
            DB::raw('SUM(CASE WHEN produccion_raw.cantidad_kilogramos = 0 THEN produccion_raw.muestra_seco ELSE produccion_raw.cantidad_kilogramos END) as p_incorporacion_kg'),
            DB::raw('SUM(produccion_raw.costo_total_material) as c_incorporacion_soles'),
            DB::raw('COALESCE(MAX(consumo_agg.t_peso_seco_mh), 0) as t_peso_seco_mh')
        )
        ->groupBy(
            'produccion_raw.codigo',
            'produccion_raw.numero_produccion',
            'produccion_raw.cliente_nombre',
            'produccion_raw.fecha',
            'produccion_raw.centro_nombre'
        )
        ->havingRaw('
            SUM(CASE WHEN produccion_raw.cantidad_kilogramos = 0 THEN produccion_raw.muestra_seco ELSE produccion_raw.cantidad_kilogramos END)
            <> COALESCE(MAX(consumo_agg.t_peso_seco_mh), 0)
        ');

        return $queryBase;
    }

    private function ProduccionResultado($filtros = [])
    {
        $query = DB::table('produccion_raw')
            ->where('tipo_movimiento', 'RESULTADO')
            ->whereIn('clase_nombre', ['ARROZ', 'SUB_PROD']);

        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('EXTRACT(YEAR FROM fecha)::integer'), array_map('intval', $values));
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

        if (!empty($filtros['cliente'])) {
            $values = is_array($filtros['cliente']) ? $filtros['cliente'] : array_filter(explode(',', $filtros['cliente']));
            if (!empty($values)) {
                $query->whereIn('cliente_nombre', $values);
            }
        }

        if (!empty($filtros['mes'])) {
            $values = is_array($filtros['mes']) ? $filtros['mes'] : array_filter(explode(',', $filtros['mes']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('EXTRACT(MONTH FROM fecha)::integer'), array_map('intval', $values));
            }
        }

        return $query;
    }

    public function actionListarRendimientoPiladoResumen($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Rendimiento Pilado Resumen');

        $baseQuery = $this->ProduccionConsumo();

        $anios = (clone $baseQuery)
            ->selectRaw('EXTRACT(YEAR FROM fecha)::integer AS anio')
            ->distinct()
            ->orderBy('anio', 'desc')
            ->get();

        $empresas = (clone $baseQuery)
            ->select('empresa_servicio_nombre')
            ->whereNotNull('empresa_servicio_nombre')
            ->distinct()
            ->orderBy('empresa_servicio_nombre', 'asc')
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

        $ultima_actualizacion = DB::table('produccion_raw')->max('fecha');

        return View::make(
            'pages/produccion/rendimientopiladoresumen',
            [
                'idopcion'            => $idopcion,
                'anios'               => $anios,
                'empresas'            => $empresas,
                'centros'             => $centros,
                'tiposproceso'        => $tiposproceso,
                'ultima_actualizacion'=> $ultima_actualizacion
                    ? date('d/m/Y', strtotime($ultima_actualizacion))
                    : 'N/A',
            ]
        );
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $anio = $request->input('anio') ? (is_array($request->input('anio')) ? $request->input('anio') : array_filter(explode(',', $request->input('anio')))) : [];
            $centro = $request->input('centro') ? (is_array($request->input('centro')) ? $request->input('centro') : array_filter(explode(',', $request->input('centro')))) : [];

            // 1. Centros: dependiente de Año
            $centrosQuery = $this->ProduccionConsumo(['anio' => $anio])
                ->select('centro_nombre')
                ->whereNotNull('centro_nombre')
                ->distinct()
                ->orderBy('centro_nombre', 'asc');
            $centros = $centrosQuery->pluck('centro_nombre')->toArray();

            // 2. Empresas: dependiente de Año y Centro
            $empresasQuery = $this->ProduccionConsumo(['anio' => $anio, 'centro' => $centro])
                ->select('empresa_servicio_nombre')
                ->whereNotNull('empresa_servicio_nombre')
                ->distinct()
                ->orderBy('empresa_servicio_nombre', 'asc');
            $empresas = $empresasQuery->pluck('empresa_servicio_nombre')->toArray();

            // 3. Tipos de Proceso: dependiente de Año y Centro
            $tiposprocesoQuery = $this->ProduccionConsumo(['anio' => $anio, 'centro' => $centro])
                ->select('tipo_proceso')
                ->whereNotNull('tipo_proceso')
                ->distinct()
                ->orderBy('tipo_proceso', 'asc');
            $tiposproceso = $tiposprocesoQuery->pluck('tipo_proceso')->toArray();

            return response()->json([
                'success' => true,
                'empresas' => $empresas,
                'centros' => $centros,
                'tiposproceso' => $tiposproceso
            ]);
        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes en RendimientoPiladoResumenController: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionAjaxRendimientoZona(Request $request)
    {
        try {
            // 1. Obtener datos de Consumo (T P Seco 01) agrupados por centro_nombre
            $dataConsumo = $this->ProduccionConsumo($request->all())
                ->select(
                    'centro_nombre',
                    DB::raw('SUM(CASE WHEN cantidad_producto = cantidad_kilogramos THEN peso_seco_rendimiento ELSE cantidad_kilogramos END) AS t_p_seco_01')
                )
                ->whereNotNull('centro_nombre')
                ->groupBy('centro_nombre')
                ->get();

            // 2. Obtener datos de Incorporación (T Incorp kg) agrupados por centro_nombre
            $subInc = $this->ProduccionIncorporacion($request->all());
            $dataInc = DB::query()
                ->fromSub($subInc, 'inc_agg')
                ->select(
                    'centro_nombre',
                    DB::raw('SUM(p_incorporacion_kg) as t_incorp_kg')
                )
                ->whereNotNull('centro_nombre')
                ->groupBy('centro_nombre')
                ->get();

            // 3. Obtener datos de Resultado (T Res KG) agrupados por centro_nombre
            $dataRes = $this->ProduccionResultado($request->all())
                ->select(
                    'centro_nombre',
                    DB::raw('SUM(cantidad_kilogramos) as t_res_kg')
                )
                ->whereNotNull('centro_nombre')
                ->groupBy('centro_nombre')
                ->get();

            // 4. Combinar por centro_nombre
            $combined = [];
            foreach ($dataConsumo as $c) {
                $cnt = trim($c->centro_nombre);
                $combined[$cnt] = [
                    'zona'        => $cnt,
                    't_p_seco_01' => (float)$c->t_p_seco_01,
                    't_incorp_kg' => 0.0,
                    't_res_kg'    => 0.0
                ];
            }

            foreach ($dataInc as $i) {
                $cnt = trim($i->centro_nombre);
                if (!isset($combined[$cnt])) {
                    $combined[$cnt] = [
                        'zona'        => $cnt,
                        't_p_seco_01' => 0.0,
                        't_incorp_kg' => 0.0,
                        't_res_kg'    => 0.0
                    ];
                }
                $combined[$cnt]['t_incorp_kg'] += (float)$i->t_incorp_kg;
            }

            foreach ($dataRes as $r) {
                $cnt = trim($r->centro_nombre);
                if (!isset($combined[$cnt])) {
                    $combined[$cnt] = [
                        'zona'        => $cnt,
                        't_p_seco_01' => 0.0,
                        't_incorp_kg' => 0.0,
                        't_res_kg'    => 0.0
                    ];
                }
                $combined[$cnt]['t_res_kg'] += (float)$r->t_res_kg;
            }

            // Ordenar por nombre de zona alfabéticamente
            ksort($combined);

            $formattedData = [];
            $total_p_seco = 0;
            $total_incorp = 0;
            $total_res = 0;

            foreach ($combined as $cnt => $vals) {
                $divisor = $vals['t_p_seco_01'] - $vals['t_incorp_kg'];
                $dividendo = $vals['t_res_kg'] - $vals['t_incorp_kg'];
                
                $rendimiento_rpp = 0;
                if ($divisor != 0) {
                    $rendimiento_rpp = ($dividendo / $divisor) * 100;
                }

                $formattedData[] = [
                    'zona'            => $vals['zona'],
                    't_p_seco_01'     => $vals['t_p_seco_01'],
                    't_incorp_kg'     => $vals['t_incorp_kg'],
                    't_res_kg'        => $vals['t_res_kg'],
                    'rendimiento_rpp' => $rendimiento_rpp
                ];

                $total_p_seco += $vals['t_p_seco_01'];
                $total_incorp += $vals['t_incorp_kg'];
                $total_res    += $vals['t_res_kg'];
            }

            // Totales Generales
            $divisor_total = $total_p_seco - $total_incorp;
            $dividendo_total = $total_res - $total_incorp;
            $rendimiento_total = 0;
            if ($divisor_total != 0) {
                $rendimiento_total = ($dividendo_total / $divisor_total) * 100;
            }

            $totals = [
                't_p_seco_01'     => $total_p_seco,
                't_incorp_kg'     => $total_incorp,
                't_res_kg'        => $total_res,
                'rendimiento_rpp' => $rendimiento_total
            ];

            return response()->json([
                'success' => true,
                'data'    => $formattedData,
                'totals'  => $totals
            ]);

        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxRendimientoZona: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxDetalleRendimientoZona(Request $request)
    {
        try {
            $filtros = $request->all();
            $nodeZona = $request->input('node_zona');
            
            // Forzar filtro por zona si viene de un doble clic
            if (!empty($nodeZona) && $nodeZona !== 'todos') {
                $filtros['centro'] = [$nodeZona];
            }

            $colsConsumo = [
                DB::raw("'CONSUMO' as origen"),
                'codigo',
                'numero_produccion',
                'fecha',
                'centro_nombre as zona',
                'empresa_servicio_nombre as empresa',
                'cliente_nombre as cliente',
                'tipo_proceso',
                'clase_nombre as clase',
                'subfamilia_nombre as subfamilia',
                'unidad_medida',
                DB::raw('CASE WHEN cantidad_producto = cantidad_kilogramos THEN peso_seco_rendimiento ELSE cantidad_kilogramos END AS cantidad_calculada'),
                'costo_total_material'
            ];

            $colsIncorp = [
                DB::raw("'INCORPORACION' as origen"),
                'codigo',
                'numero_produccion',
                'fecha',
                'centro_nombre as zona',
                DB::raw("'' as empresa"),
                'cliente_nombre as cliente',
                DB::raw("'' as tipo_proceso"),
                DB::raw("'' as clase"),
                DB::raw("'' as subfamilia"),
                DB::raw("'' as unidad_medida"),
                'p_incorporacion_kg as cantidad_calculada',
                'c_incorporacion_soles as costo_total_material'
            ];
            
            $colsRes = [
                DB::raw("'RESULTADO' as origen"),
                'codigo',
                'numero_produccion',
                'fecha',
                'centro_nombre as zona',
                'empresa_servicio_nombre as empresa',
                'cliente_nombre as cliente',
                'tipo_proceso',
                'clase_nombre as clase',
                'subfamilia_nombre as subfamilia',
                'unidad_medida',
                'cantidad_kilogramos as cantidad_calculada',
                'costo_total_material'
            ];

            $dataConsumo = $this->ProduccionConsumo($filtros)
                ->select($colsConsumo)
                ->get();

            $subInc = $this->ProduccionIncorporacion($filtros);
            $dataIncorp = DB::query()
                ->fromSub($subInc, 'inc_agg')
                ->select($colsIncorp)
                ->get();

            $dataRes = $this->ProduccionResultado($filtros)
                ->select($colsRes)
                ->get();

            $detalles = [];
            foreach ($dataConsumo as $row) { $detalles[] = (array)$row; }
            foreach ($dataIncorp as $row) { $detalles[] = (array)$row; }
            foreach ($dataRes as $row) { $detalles[] = (array)$row; }

            return response()->json([
                'success' => true,
                'data'    => $detalles
            ]);

        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxDetalleRendimientoZona: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxRendimientoMes(Request $request)
    {
        try {
            // 1. Obtener datos de Consumo (T P Seco 01) agrupados por centro y mes
            $dataConsumo = $this->ProduccionConsumo($request->all())
                ->select(
                    'centro_nombre',
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer AS mes'),
                    DB::raw('SUM(CASE WHEN cantidad_producto = cantidad_kilogramos THEN peso_seco_rendimiento ELSE cantidad_kilogramos END) AS t_p_seco_01')
                )
                ->whereNotNull('centro_nombre')
                ->groupBy('centro_nombre', DB::raw('EXTRACT(MONTH FROM fecha)'))
                ->get();

            // 2. Obtener datos de Incorporación (T Incorp kg) agrupados por centro y mes
            $subInc = $this->ProduccionIncorporacion($request->all());
            $dataInc = DB::query()
                ->fromSub($subInc, 'inc_agg')
                ->select(
                    'centro_nombre',
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer AS mes'),
                    DB::raw('SUM(p_incorporacion_kg) as t_incorp_kg')
                )
                ->whereNotNull('centro_nombre')
                ->groupBy('centro_nombre', DB::raw('EXTRACT(MONTH FROM fecha)'))
                ->get();

            // 3. Obtener datos de Resultado (T Res KG) agrupados por centro y mes
            $dataRes = $this->ProduccionResultado($request->all())
                ->select(
                    'centro_nombre',
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer AS mes'),
                    DB::raw('SUM(cantidad_kilogramos) as t_res_kg')
                )
                ->whereNotNull('centro_nombre')
                ->groupBy('centro_nombre', DB::raw('EXTRACT(MONTH FROM fecha)'))
                ->get();

            // 4. Combinar datos en matriz: [zona][mes]
            $matriz = [];
            $mesesSet = []; // para recolectar los meses que existen
            
            // Inicializar zonas con consumo
            foreach ($dataConsumo as $row) {
                $z = trim($row->centro_nombre);
                $m = $row->mes;
                $mesesSet[$m] = true;
                
                if (!isset($matriz[$z])) $matriz[$z] = [];
                if (!isset($matriz[$z][$m])) $matriz[$z][$m] = ['t_p_seco_01' => 0, 't_incorp_kg' => 0, 't_res_kg' => 0];
                $matriz[$z][$m]['t_p_seco_01'] += (float)$row->t_p_seco_01;
            }

            // Incorporación
            foreach ($dataInc as $row) {
                $z = trim($row->centro_nombre);
                $m = $row->mes;
                $mesesSet[$m] = true;
                
                if (!isset($matriz[$z])) $matriz[$z] = [];
                if (!isset($matriz[$z][$m])) $matriz[$z][$m] = ['t_p_seco_01' => 0, 't_incorp_kg' => 0, 't_res_kg' => 0];
                $matriz[$z][$m]['t_incorp_kg'] += (float)$row->t_incorp_kg;
            }

            // Resultados
            foreach ($dataRes as $row) {
                $z = trim($row->centro_nombre);
                $m = $row->mes;
                $mesesSet[$m] = true;
                
                if (!isset($matriz[$z])) $matriz[$z] = [];
                if (!isset($matriz[$z][$m])) $matriz[$z][$m] = ['t_p_seco_01' => 0, 't_incorp_kg' => 0, 't_res_kg' => 0];
                $matriz[$z][$m]['t_res_kg'] += (float)$row->t_res_kg;
            }

            // Obtener array ordenado de meses presentes
            $mesesDisponibles = array_keys($mesesSet);
            sort($mesesDisponibles);

            // Calcular porcentajes por zona y mes
            $resultado = [];
            $totalesPorMes = []; // Para la fila "Total General" inferior (t_p_seco_01, t_incorp, t_res)
            $totalGeneralZona = ['t_p_seco_01' => 0, 't_incorp_kg' => 0, 't_res_kg' => 0];

            foreach ($mesesDisponibles as $m) {
                $totalesPorMes[$m] = ['t_p_seco_01' => 0, 't_incorp_kg' => 0, 't_res_kg' => 0];
            }

            // Ordenar alfabéticamente por nombre de zona
            ksort($matriz);

            foreach ($matriz as $zona => $mesesDatos) {
                $rowZona = ['zona' => $zona];
                
                $sumaTotalZonaP = 0;
                $sumaTotalZonaInc = 0;
                $sumaTotalZonaRes = 0;

                foreach ($mesesDisponibles as $m) {
                    $p = $mesesDatos[$m]['t_p_seco_01'] ?? 0;
                    $inc = $mesesDatos[$m]['t_incorp_kg'] ?? 0;
                    $res = $mesesDatos[$m]['t_res_kg'] ?? 0;

                    $sumaTotalZonaP += $p;
                    $sumaTotalZonaInc += $inc;
                    $sumaTotalZonaRes += $res;

                    $totalesPorMes[$m]['t_p_seco_01'] += $p;
                    $totalesPorMes[$m]['t_incorp_kg'] += $inc;
                    $totalesPorMes[$m]['t_res_kg'] += $res;

                    // Cálculo del porcentaje del mes
                    $divisor = $p - $inc;
                    $dividendo = $res - $inc;
                    if ($divisor != 0) {
                        $rowZona['mes_' . $m] = ($dividendo / $divisor) * 100;
                    } else {
                        $rowZona['mes_' . $m] = 0;
                    }
                }

                // Cálculo de la columna Total General de la Zona
                $divisorTotal = $sumaTotalZonaP - $sumaTotalZonaInc;
                $dividendoTotal = $sumaTotalZonaRes - $sumaTotalZonaInc;
                if ($divisorTotal != 0) {
                    $rowZona['total_general'] = ($dividendoTotal / $divisorTotal) * 100;
                } else {
                    $rowZona['total_general'] = 0;
                }

                $totalGeneralZona['t_p_seco_01'] += $sumaTotalZonaP;
                $totalGeneralZona['t_incorp_kg'] += $sumaTotalZonaInc;
                $totalGeneralZona['t_res_kg'] += $sumaTotalZonaRes;

                $resultado[] = $rowZona;
            }

            // Calcular porcentajes de la Fila "Total General" inferior
            $totalesInferior = [];
            foreach ($mesesDisponibles as $m) {
                $p = $totalesPorMes[$m]['t_p_seco_01'];
                $inc = $totalesPorMes[$m]['t_incorp_kg'];
                $res = $totalesPorMes[$m]['t_res_kg'];
                
                $divisor = $p - $inc;
                $dividendo = $res - $inc;
                
                if ($divisor != 0) {
                    $totalesInferior['mes_' . $m] = ($dividendo / $divisor) * 100;
                } else {
                    $totalesInferior['mes_' . $m] = 0;
                }
            }

            // Total General de la esquina inferior derecha
            $divisorG = $totalGeneralZona['t_p_seco_01'] - $totalGeneralZona['t_incorp_kg'];
            $dividendoG = $totalGeneralZona['t_res_kg'] - $totalGeneralZona['t_incorp_kg'];
            if ($divisorG != 0) {
                $totalesInferior['total_general'] = ($dividendoG / $divisorG) * 100;
            } else {
                $totalesInferior['total_general'] = 0;
            }

            return response()->json([
                'success' => true,
                'meses'   => $mesesDisponibles,
                'data'    => $resultado,
                'totales' => $totalesInferior
            ]);

        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxRendimientoMes: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxRendimientoAnioMes(Request $request)
    {
        try {
            // 1. Obtener datos de Consumo (T P Seco 01) agrupados por año y mes
            $dataConsumo = $this->ProduccionConsumo($request->all())
                ->select(
                    DB::raw('EXTRACT(YEAR FROM fecha)::integer AS anio'),
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer AS mes'),
                    DB::raw('SUM(CASE WHEN cantidad_producto = cantidad_kilogramos THEN peso_seco_rendimiento ELSE cantidad_kilogramos END) AS t_p_seco_01')
                )
                ->groupBy(DB::raw('EXTRACT(YEAR FROM fecha)'), DB::raw('EXTRACT(MONTH FROM fecha)'))
                ->get();

            // 2. Obtener datos de Incorporación (T Incorp kg) agrupados por año y mes
            $subInc = $this->ProduccionIncorporacion($request->all());
            $dataInc = DB::query()
                ->fromSub($subInc, 'inc_agg')
                ->select(
                    DB::raw('EXTRACT(YEAR FROM fecha)::integer AS anio'),
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer AS mes'),
                    DB::raw('SUM(p_incorporacion_kg) as t_incorp_kg')
                )
                ->groupBy(DB::raw('EXTRACT(YEAR FROM fecha)'), DB::raw('EXTRACT(MONTH FROM fecha)'))
                ->get();

            // 3. Obtener datos de Resultado (T Res KG) agrupados por año y mes
            $dataRes = $this->ProduccionResultado($request->all())
                ->select(
                    DB::raw('EXTRACT(YEAR FROM fecha)::integer AS anio'),
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer AS mes'),
                    DB::raw('SUM(cantidad_kilogramos) as t_res_kg')
                )
                ->groupBy(DB::raw('EXTRACT(YEAR FROM fecha)'), DB::raw('EXTRACT(MONTH FROM fecha)'))
                ->get();

            // 4. Combinar datos en matriz: [anio][mes]
            $matriz = [];
            $mesesSet = [];
            
            foreach ($dataConsumo as $row) {
                if (empty($row->anio)) continue;
                $y = $row->anio;
                $m = $row->mes;
                $mesesSet[$m] = true;
                
                if (!isset($matriz[$y])) $matriz[$y] = [];
                if (!isset($matriz[$y][$m])) $matriz[$y][$m] = ['t_p_seco_01' => 0, 't_incorp_kg' => 0, 't_res_kg' => 0];
                $matriz[$y][$m]['t_p_seco_01'] += (float)$row->t_p_seco_01;
            }

            foreach ($dataInc as $row) {
                if (empty($row->anio)) continue;
                $y = $row->anio;
                $m = $row->mes;
                $mesesSet[$m] = true;
                
                if (!isset($matriz[$y])) $matriz[$y] = [];
                if (!isset($matriz[$y][$m])) $matriz[$y][$m] = ['t_p_seco_01' => 0, 't_incorp_kg' => 0, 't_res_kg' => 0];
                $matriz[$y][$m]['t_incorp_kg'] += (float)$row->t_incorp_kg;
            }

            foreach ($dataRes as $row) {
                if (empty($row->anio)) continue;
                $y = $row->anio;
                $m = $row->mes;
                $mesesSet[$m] = true;
                
                if (!isset($matriz[$y])) $matriz[$y] = [];
                if (!isset($matriz[$y][$m])) $matriz[$y][$m] = ['t_p_seco_01' => 0, 't_incorp_kg' => 0, 't_res_kg' => 0];
                $matriz[$y][$m]['t_res_kg'] += (float)$row->t_res_kg;
            }

            $mesesDisponibles = array_keys($mesesSet);
            sort($mesesDisponibles);

            $resultado = [];
            $totalesPorMes = []; 
            $totalGeneralAnios = ['t_p_seco_01' => 0, 't_incorp_kg' => 0, 't_res_kg' => 0];

            foreach ($mesesDisponibles as $m) {
                $totalesPorMes[$m] = ['t_p_seco_01' => 0, 't_incorp_kg' => 0, 't_res_kg' => 0];
            }

            // Ordenar por año
            ksort($matriz);

            foreach ($matriz as $anio => $mesesDatos) {
                $rowAnio = ['anio' => (string)$anio];
                
                $sumaTotalP = 0;
                $sumaTotalInc = 0;
                $sumaTotalRes = 0;

                foreach ($mesesDisponibles as $m) {
                    $p = $mesesDatos[$m]['t_p_seco_01'] ?? 0;
                    $inc = $mesesDatos[$m]['t_incorp_kg'] ?? 0;
                    $res = $mesesDatos[$m]['t_res_kg'] ?? 0;

                    $sumaTotalP += $p;
                    $sumaTotalInc += $inc;
                    $sumaTotalRes += $res;

                    $totalesPorMes[$m]['t_p_seco_01'] += $p;
                    $totalesPorMes[$m]['t_incorp_kg'] += $inc;
                    $totalesPorMes[$m]['t_res_kg'] += $res;

                    $divisor = $p - $inc;
                    $dividendo = $res - $inc;
                    if ($divisor != 0) {
                        $rowAnio['mes_' . $m] = ($dividendo / $divisor) * 100;
                    } else {
                        $rowAnio['mes_' . $m] = null; // Para mostrar (en blanco)
                    }
                }

                $divisorTotal = $sumaTotalP - $sumaTotalInc;
                $dividendoTotal = $sumaTotalRes - $sumaTotalInc;
                if ($divisorTotal != 0) {
                    $rowAnio['total_general'] = ($dividendoTotal / $divisorTotal) * 100;
                } else {
                    $rowAnio['total_general'] = null;
                }

                $totalGeneralAnios['t_p_seco_01'] += $sumaTotalP;
                $totalGeneralAnios['t_incorp_kg'] += $sumaTotalInc;
                $totalGeneralAnios['t_res_kg'] += $sumaTotalRes;

                $resultado[] = $rowAnio;
            }

            $totalesInferior = [];
            foreach ($mesesDisponibles as $m) {
                $p = $totalesPorMes[$m]['t_p_seco_01'];
                $inc = $totalesPorMes[$m]['t_incorp_kg'];
                $res = $totalesPorMes[$m]['t_res_kg'];
                
                $divisor = $p - $inc;
                $dividendo = $res - $inc;
                
                if ($divisor != 0) {
                    $totalesInferior['mes_' . $m] = ($dividendo / $divisor) * 100;
                } else {
                    $totalesInferior['mes_' . $m] = null;
                }
            }

            $divisorG = $totalGeneralAnios['t_p_seco_01'] - $totalGeneralAnios['t_incorp_kg'];
            $dividendoG = $totalGeneralAnios['t_res_kg'] - $totalGeneralAnios['t_incorp_kg'];
            if ($divisorG != 0) {
                $totalesInferior['total_general'] = ($dividendoG / $divisorG) * 100;
            } else {
                $totalesInferior['total_general'] = null;
            }

            return response()->json([
                'success' => true,
                'meses'   => $mesesDisponibles,
                'data'    => $resultado,
                'totales' => $totalesInferior
            ]);

        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxRendimientoAnioMes: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxDetalleRendimientoAnio(Request $request)
    {
        try {
            $filtros = $request->all();
            $nodeAnio = $request->input('node_anio');
            
            // Forzar filtro por año si viene de un doble clic
            if (!empty($nodeAnio) && $nodeAnio !== 'todos') {
                $filtros['anio'] = [$nodeAnio];
            }

            $colsConsumo = [
                DB::raw("'CONSUMO' as origen"),
                'codigo',
                'numero_produccion',
                'fecha',
                'centro_nombre as zona',
                'empresa_servicio_nombre as empresa',
                'cliente_nombre as cliente',
                'tipo_proceso',
                'clase_nombre as clase',
                'subfamilia_nombre as subfamilia',
                'unidad_medida',
                DB::raw('CASE WHEN cantidad_producto = cantidad_kilogramos THEN peso_seco_rendimiento ELSE cantidad_kilogramos END AS cantidad_calculada'),
                'costo_total_material'
            ];

            $colsIncorp = [
                DB::raw("'INCORPORACION' as origen"),
                'codigo',
                'numero_produccion',
                'fecha',
                'centro_nombre as zona',
                DB::raw("'' as empresa"),
                'cliente_nombre as cliente',
                DB::raw("'' as tipo_proceso"),
                DB::raw("'' as clase"),
                DB::raw("'' as subfamilia"),
                DB::raw("'' as unidad_medida"),
                'p_incorporacion_kg as cantidad_calculada',
                'c_incorporacion_soles as costo_total_material'
            ];
            
            $colsRes = [
                DB::raw("'RESULTADO' as origen"),
                'codigo',
                'numero_produccion',
                'fecha',
                'centro_nombre as zona',
                'empresa_servicio_nombre as empresa',
                'cliente_nombre as cliente',
                'tipo_proceso',
                'clase_nombre as clase',
                'subfamilia_nombre as subfamilia',
                'unidad_medida',
                'cantidad_kilogramos as cantidad_calculada',
                'costo_total_material'
            ];

            $dataConsumo = $this->ProduccionConsumo($filtros)
                ->select($colsConsumo)
                ->get();

            $subInc = $this->ProduccionIncorporacion($filtros);
            $dataIncorp = DB::query()
                ->fromSub($subInc, 'inc_agg')
                ->select($colsIncorp)
                ->get();

            $dataRes = $this->ProduccionResultado($filtros)
                ->select($colsRes)
                ->get();

            $detalles = [];
            foreach ($dataConsumo as $row) { $detalles[] = (array)$row; }
            foreach ($dataIncorp as $row) { $detalles[] = (array)$row; }
            foreach ($dataRes as $row) { $detalles[] = (array)$row; }

            return response()->json([
                'success' => true,
                'data'    => $detalles
            ]);

        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxDetalleRendimientoAnio: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxRendimientoAcumuladoMes(Request $request)
    {
        try {
            // Nombres de los meses en español
            $nombresMeses = [
                1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
            ];

            // 1. Obtener datos de Consumo (T P Seco 01) agrupados por MES
            $dataConsumo = $this->ProduccionConsumo($request->all())
                ->select(
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer as mes'),
                    DB::raw('SUM(CASE WHEN cantidad_producto = cantidad_kilogramos THEN peso_seco_rendimiento ELSE cantidad_kilogramos END) AS t_p_seco_01')
                )
                ->whereNotNull('fecha')
                ->groupBy(DB::raw('EXTRACT(MONTH FROM fecha)::integer'))
                ->get();

            // 2. Obtener datos de Incorporación (T Incorp kg) agrupados por MES
            $subInc = $this->ProduccionIncorporacion($request->all());
            $dataInc = DB::query()
                ->fromSub($subInc, 'inc_agg')
                ->select(
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer as mes'),
                    DB::raw('SUM(p_incorporacion_kg) as t_incorp_kg')
                )
                ->whereNotNull('fecha')
                ->groupBy(DB::raw('EXTRACT(MONTH FROM fecha)::integer'))
                ->get();

            // 3. Obtener datos de Resultado (T Res KG) agrupados por MES
            $dataRes = $this->ProduccionResultado($request->all())
                ->select(
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer as mes'),
                    DB::raw('SUM(cantidad_kilogramos) as t_res_kg')
                )
                ->whereNotNull('fecha')
                ->groupBy(DB::raw('EXTRACT(MONTH FROM fecha)::integer'))
                ->get();

            // 4. Combinar por número de mes
            $combined = [];
            foreach ($dataConsumo as $c) {
                $m = (int)$c->mes;
                $combined[$m] = [
                    'mes_num'     => $m,
                    'mes_nombre'  => $nombresMeses[$m] ?? "Mes $m",
                    't_p_seco_01' => (float)$c->t_p_seco_01,
                    't_incorp_kg' => 0.0,
                    't_res_kg'    => 0.0
                ];
            }

            foreach ($dataInc as $i) {
                $m = (int)$i->mes;
                if (!isset($combined[$m])) {
                    $combined[$m] = [
                        'mes_num'     => $m,
                        'mes_nombre'  => $nombresMeses[$m] ?? "Mes $m",
                        't_p_seco_01' => 0.0,
                        't_incorp_kg' => 0.0,
                        't_res_kg'    => 0.0
                    ];
                }
                $combined[$m]['t_incorp_kg'] += (float)$i->t_incorp_kg;
            }

            foreach ($dataRes as $r) {
                $m = (int)$r->mes;
                if (!isset($combined[$m])) {
                    $combined[$m] = [
                        'mes_num'     => $m,
                        'mes_nombre'  => $nombresMeses[$m] ?? "Mes $m",
                        't_p_seco_01' => 0.0,
                        't_incorp_kg' => 0.0,
                        't_res_kg'    => 0.0
                    ];
                }
                $combined[$m]['t_res_kg'] += (float)$r->t_res_kg;
            }

            // Ordenar por número de mes de menor a mayor
            ksort($combined);

            $formattedData = [];
            $total_p_seco = 0;
            $total_incorp = 0;
            $total_res = 0;

            foreach ($combined as $m => $vals) {
                $divisor = $vals['t_p_seco_01'] - $vals['t_incorp_kg'];
                $dividendo = $vals['t_res_kg'] - $vals['t_incorp_kg'];
                
                $rendimiento_rpp = 0;
                if ($divisor != 0) {
                    $rendimiento_rpp = ($dividendo / $divisor) * 100;
                }

                $formattedData[] = [
                    'mes_num'         => $vals['mes_num'],
                    'mes'             => $vals['mes_nombre'],
                    't_p_seco_01'     => $vals['t_p_seco_01'],
                    't_incorp_kg'     => $vals['t_incorp_kg'],
                    't_res_kg'        => $vals['t_res_kg'],
                    'rendimiento_rpp' => $rendimiento_rpp
                ];

                $total_p_seco += $vals['t_p_seco_01'];
                $total_incorp += $vals['t_incorp_kg'];
                $total_res    += $vals['t_res_kg'];
            }

            // Totales Generales
            $divisor_total = $total_p_seco - $total_incorp;
            $dividendo_total = $total_res - $total_incorp;
            $rendimiento_total = 0;
            if ($divisor_total != 0) {
                $rendimiento_total = ($dividendo_total / $divisor_total) * 100;
            }

            $totals = [
                't_p_seco_01'     => $total_p_seco,
                't_incorp_kg'     => $total_incorp,
                't_res_kg'        => $total_res,
                'rendimiento_rpp' => $rendimiento_total
            ];

            return response()->json([
                'success' => true,
                'data'    => $formattedData,
                'totales' => $totals
            ]);

        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxRendimientoAcumuladoMes: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxDetalleRendimientoAcumuladoMes(Request $request)
    {
        try {
            $filtros = $request->all();
            
            // Reemplazar filtro de mes con el mes específico del dblclick
            if ($request->filled('node_mes')) {
                $filtros['mes'] = $request->input('node_mes');
            }

            $colsConsumo = [
                DB::raw("'CONSUMO' as origen"),
                'codigo',
                'numero_produccion',
                'fecha',
                'centro_nombre as zona',
                'empresa_servicio_nombre as empresa',
                'cliente_nombre as cliente',
                'tipo_proceso',
                'clase_nombre as clase',
                'subfamilia_nombre as subfamilia',
                'unidad_medida',
                DB::raw('CASE WHEN cantidad_producto = cantidad_kilogramos THEN peso_seco_rendimiento ELSE cantidad_kilogramos END as cantidad_calculada'),
                'costo_total_material'
            ];

            $colsIncorp = [
                DB::raw("'INCORPORACION' as origen"),
                'codigo',
                'numero_produccion',
                'fecha',
                'centro_nombre as zona',
                'empresa_servicio_nombre as empresa',
                'cliente_nombre as cliente',
                'tipo_proceso',
                'clase_nombre as clase',
                'subfamilia_nombre as subfamilia',
                'unidad_medida',
                'p_incorporacion_kg as cantidad_calculada',
                'costo_total_material'
            ];
            
            $colsRes = [
                DB::raw("'RESULTADO' as origen"),
                'codigo',
                'numero_produccion',
                'fecha',
                'centro_nombre as zona',
                'empresa_servicio_nombre as empresa',
                'cliente_nombre as cliente',
                'tipo_proceso',
                'clase_nombre as clase',
                'subfamilia_nombre as subfamilia',
                'unidad_medida',
                'cantidad_kilogramos as cantidad_calculada',
                'costo_total_material'
            ];

            $dataConsumo = $this->ProduccionConsumo($filtros)->select($colsConsumo)->get();
            $subInc = $this->ProduccionIncorporacion($filtros);
            $dataIncorp = DB::query()->fromSub($subInc, 'inc_agg')->select($colsIncorp)->get();
            $dataRes = $this->ProduccionResultado($filtros)->select($colsRes)->get();

            $detalles = [];
            foreach ($dataConsumo as $row) { $detalles[] = (array)$row; }
            foreach ($dataIncorp as $row) { $detalles[] = (array)$row; }
            foreach ($dataRes as $row) { $detalles[] = (array)$row; }

            return response()->json([
                'success' => true,
                'data'    => $detalles
            ]);

        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxDetalleRendimientoAcumuladoMes: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxRendimientoAcumuladoCalidad(Request $request)
    {
        try {
            $nombresMeses = [
                1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
            ];

            // 1. Obtener Denominador (T P Seco 01) agrupado por MES desde Consumo
            // Ignoramos la calidad aquí, es el total del mes según la fórmula DAX
            $dataConsumo = $this->ProduccionConsumo($request->all())
                ->select(
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer as mes'),
                    DB::raw('SUM(CASE WHEN cantidad_producto = cantidad_kilogramos THEN peso_seco_rendimiento ELSE cantidad_kilogramos END) AS t_p_seco_01')
                )
                ->whereNotNull('fecha')
                ->groupBy(DB::raw('EXTRACT(MONTH FROM fecha)::integer'))
                ->get()
                ->keyBy('mes');

            // 2. Obtener Numerador (cantidad_kilogramos) agrupado por MES y clase_nombre_2 desde Resultado
            $dataRes = $this->ProduccionResultado($request->all())
                ->select(
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer as mes'),
                    'clase_nombre_2',
                    DB::raw('SUM(cantidad_kilogramos) as cantidad_kg')
                )
                ->whereNotNull('fecha')
                ->whereNotNull('clase_nombre_2')
                ->where('clase_nombre_2', '!=', '')
                ->groupBy(DB::raw('EXTRACT(MONTH FROM fecha)::integer'), 'clase_nombre_2')
                ->get();

            // 3. Estructurar Matriz
            $calidadesUnicas = [];
            $matrizMeses = [];

            foreach ($dataRes as $row) {
                $mes = (int)$row->mes;
                $calidad = trim($row->clase_nombre_2);
                $kg = (float)$row->cantidad_kg;

                if (!in_array($calidad, $calidadesUnicas)) {
                    $calidadesUnicas[] = $calidad;
                }

                if (!isset($matrizMeses[$mes])) {
                    $matrizMeses[$mes] = [];
                }
                
                if (!isset($matrizMeses[$mes][$calidad])) {
                    $matrizMeses[$mes][$calidad] = 0;
                }

                $matrizMeses[$mes][$calidad] += $kg;
            }

            // Ordenar alfabéticamente las calidades para las columnas
            sort($calidadesUnicas);

            // 4. Calcular Porcentajes
            $formattedData = [];
            $totalesGenerales = []; // Para la fila inferior
            $sumaDenominadorTotal = 0;

            // Inicializar totales generales por calidad
            foreach ($calidadesUnicas as $cal) {
                $totalesGenerales[$cal] = 0; 
            }
            $sumaNumeradorGlobal = 0;

            foreach ($dataConsumo as $mes => $c) {
                $denominadorMes = (float)$c->t_p_seco_01;
                $sumaDenominadorTotal += $denominadorMes;
            }

            ksort($matrizMeses); // Ordenar por mes

            foreach ($matrizMeses as $mes => $calidades) {
                $denominadorMes = isset($dataConsumo[$mes]) ? (float)$dataConsumo[$mes]->t_p_seco_01 : 0;
                
                $row = [
                    'mes_num' => $mes,
                    'mes' => $nombresMeses[$mes] ?? "Mes $mes",
                    'calidades' => [],
                    'total_general_fila' => 0 
                ];

                $sumaNumeradoresFila = 0;

                foreach ($calidadesUnicas as $cal) {
                    $numerador = $calidades[$cal] ?? 0;
                    $sumaNumeradoresFila += $numerador;
                    $totalesGenerales[$cal] += $numerador;
                    $sumaNumeradorGlobal += $numerador;

                    $porcentaje = 0;
                    if ($denominadorMes != 0) {
                        $porcentaje = ($numerador / $denominadorMes) * 100;
                    }

                    $row['calidades'][$cal] = $porcentaje;
                }

                // Total general de la fila
                if ($denominadorMes != 0) {
                    $row['total_general_fila'] = ($sumaNumeradoresFila / $denominadorMes) * 100;
                }

                $formattedData[] = $row;
            }

            // 5. Calcular los porcentajes de la fila "Total General" inferior
            $filaTotales = [
                'calidades' => [],
                'total_general_global' => 0
            ];

            foreach ($calidadesUnicas as $cal) {
                $porcentaje = 0;
                if ($sumaDenominadorTotal != 0) {
                    $porcentaje = ($totalesGenerales[$cal] / $sumaDenominadorTotal) * 100;
                }
                $filaTotales['calidades'][$cal] = $porcentaje;
            }

            if ($sumaDenominadorTotal != 0) {
                $filaTotales['total_general_global'] = ($sumaNumeradorGlobal / $sumaDenominadorTotal) * 100;
            }

            return response()->json([
                'success' => true,
                'columnas' => $calidadesUnicas,
                'data'    => $formattedData,
                'totales' => $filaTotales
            ]);

        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxRendimientoAcumuladoCalidad: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxDetalleRendimientoAcumuladoCalidad(Request $request)
    {
        try {
            $filtros = $request->all();
            
            if ($request->filled('node_mes')) {
                $filtros['mes'] = $request->input('node_mes');
            }

            $colsConsumo = [
                DB::raw("'CONSUMO' as origen"),
                'codigo',
                'numero_produccion',
                'fecha',
                'centro_nombre as zona',
                'empresa_servicio_nombre as empresa',
                'cliente_nombre as cliente',
                'tipo_proceso',
                'clase_nombre as clase',
                'clase_nombre_2',
                'subfamilia_nombre as subfamilia',
                'unidad_medida',
                DB::raw('CASE WHEN cantidad_producto = cantidad_kilogramos THEN peso_seco_rendimiento ELSE cantidad_kilogramos END as cantidad_calculada'),
                'costo_total_material'
            ];

            $colsIncorp = [
                DB::raw("'INCORPORACION' as origen"),
                'codigo',
                'numero_produccion',
                'fecha',
                'centro_nombre as zona',
                'empresa_servicio_nombre as empresa',
                'cliente_nombre as cliente',
                'tipo_proceso',
                'clase_nombre as clase',
                'clase_nombre_2',
                'subfamilia_nombre as subfamilia',
                'unidad_medida',
                'p_incorporacion_kg as cantidad_calculada',
                'costo_total_material'
            ];
            
            $colsRes = [
                DB::raw("'RESULTADO' as origen"),
                'codigo',
                'numero_produccion',
                'fecha',
                'centro_nombre as zona',
                'empresa_servicio_nombre as empresa',
                'cliente_nombre as cliente',
                'tipo_proceso',
                'clase_nombre as clase',
                'clase_nombre_2',
                'subfamilia_nombre as subfamilia',
                'unidad_medida',
                'cantidad_kilogramos as cantidad_calculada',
                'costo_total_material'
            ];

            $dataConsumo = $this->ProduccionConsumo($filtros)->select($colsConsumo)->get();
            $subInc = $this->ProduccionIncorporacion($filtros);
            $dataIncorp = DB::query()->fromSub($subInc, 'inc_agg')->select($colsIncorp)->get();
            $dataRes = $this->ProduccionResultado($filtros)->select($colsRes)->get();

            $detalles = [];
            foreach ($dataConsumo as $row) { $detalles[] = (array)$row; }
            foreach ($dataIncorp as $row) { $detalles[] = (array)$row; }
            foreach ($dataRes as $row) { $detalles[] = (array)$row; }

            return response()->json([
                'success' => true,
                'data'    => $detalles
            ]);

        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxDetalleRendimientoAcumuladoCalidad: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
