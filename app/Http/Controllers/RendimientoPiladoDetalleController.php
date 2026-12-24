<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

use App\Traits\UserTraits;

class RendimientoPiladoDetalleController extends Controller
{
    use UserTraits;

    public function actionListarRendimientoPiladoDetalle(Request $request, $idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Rendimiento Pilado Detalle');

        // 2. Obtener datos iniciales para los filtros Slicer (Sin filtros, traemos todo)
        $qConsumo = $this->ProduccionConsumo();
        $qIncorp = $this->ProduccionIncorporacion();
        $qResultado = $this->ProduccionResultado();

        // Extraer valores únicos usando solo ProduccionConsumo (como en Resumen)
        $qConsumo = $this->ProduccionConsumo();

        $anios = (clone $qConsumo)->selectRaw('EXTRACT(YEAR FROM fecha)::integer AS anio')->distinct()->orderBy('anio', 'desc')->pluck('anio')->toArray();
        $meses = (clone $qConsumo)->selectRaw('EXTRACT(MONTH FROM fecha)::integer AS mes')->distinct()->orderBy('mes', 'asc')->pluck('mes')->toArray();
        $empresas = (clone $qConsumo)->whereNotNull('empresa_servicio_nombre')->select('empresa_servicio_nombre')->distinct()->orderBy('empresa_servicio_nombre', 'asc')->pluck('empresa_servicio_nombre')->toArray();
        $centros = (clone $qConsumo)->whereNotNull('centro_nombre')->select('centro_nombre')->distinct()->orderBy('centro_nombre', 'asc')->pluck('centro_nombre')->toArray();
        $tiposproceso = (clone $qConsumo)->whereNotNull('tipo_proceso')->select('tipo_proceso')->distinct()->orderBy('tipo_proceso', 'asc')->pluck('tipo_proceso')->toArray();

        // Eliminar nulos por si acaso
        $anios = array_filter($anios);
        $meses = array_filter($meses);
        $empresas = array_filter($empresas);
        $centros = array_filter($centros);
        $tiposproceso = array_filter($tiposproceso);

        $ultima_actualizacion = DB::table('produccion_raw')->max('fecha');
        $formatted_actualizacion = $ultima_actualizacion ? date('d/m/Y', strtotime($ultima_actualizacion)) : '02/06/2026';

        // Enviar idopcion a la vista por si lo necesita el sidebar
        return view('pages.produccion.rendimientopiladodetalle', [
            'anios' => $anios,
            'meses' => $meses,
            'empresas' => $empresas,
            'centros' => $centros,
            'tiposproceso' => $tiposproceso,
            'idopcion' => $idopcion,
            'ultima_actualizacion' => $formatted_actualizacion,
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

            // 1. Años: siempre todos los años
            $anios = $this->ProduccionConsumo()
                ->selectRaw('EXTRACT(YEAR FROM fecha)::integer AS anio')
                ->distinct()
                ->orderBy('anio', 'desc')
                ->pluck('anio')
                ->toArray();

            // 2. Meses: dependen de Año
            $meses = $this->ProduccionConsumo(['anio' => $anio])
                ->selectRaw('EXTRACT(MONTH FROM fecha)::integer AS mes')
                ->distinct()
                ->orderBy('mes', 'asc')
                ->pluck('mes')
                ->toArray();

            // 3. Centros: dependen de Año y Mes
            $centros = $this->ProduccionConsumo(['anio' => $anio, 'mes' => $mes])
                ->whereNotNull('centro_nombre')
                ->select('centro_nombre')
                ->distinct()
                ->orderBy('centro_nombre', 'asc')
                ->pluck('centro_nombre')
                ->toArray();

            // 4. Empresas: dependen de Año, Mes y Centro
            $empresas = $this->ProduccionConsumo(['anio' => $anio, 'mes' => $mes, 'centro' => $centro])
                ->whereNotNull('empresa_servicio_nombre')
                ->select('empresa_servicio_nombre')
                ->distinct()
                ->orderBy('empresa_servicio_nombre', 'asc')
                ->pluck('empresa_servicio_nombre')
                ->toArray();

            // 5. Tipos de Proceso: dependen de Año, Mes y Centro
            $tiposproceso = $this->ProduccionConsumo(['anio' => $anio, 'mes' => $mes, 'centro' => $centro])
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

            return response()->json([
                'success' => true,
                'anios' => $anios,
                'meses' => $meses,
                'empresas' => $empresas,
                'centros' => $centros,
                'tiposproceso' => $tiposproceso,
            ]);
        } catch (\Exception $e) {
            logger()->error('Error en AjaxFiltrosDependientes (Pilado Detalle): ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxListadoDetalle(Request $request)
    {
        try {
            $filtros = $request->all();

            // 1. Obtener datos de Consumo (T P Seco 01) agrupados por numero_produccion
            $dataConsumo = $this->ProduccionConsumo($filtros)
                ->select(
                    'numero_produccion',
                    'numero_produccion_externo',
                    DB::raw('EXTRACT(DAY FROM fecha)::integer as dia'),
                    DB::raw('SUM(CASE WHEN cantidad_producto = cantidad_kilogramos THEN peso_seco_rendimiento ELSE cantidad_kilogramos END) AS t_p_seco_01')
                )
                ->whereNotNull('numero_produccion')
                ->groupBy('numero_produccion', 'numero_produccion_externo', DB::raw('EXTRACT(DAY FROM fecha)::integer'))
                ->get();

            // 2. Obtener datos de Incorporación (T Incorp kg)
            $subInc = $this->ProduccionIncorporacion($filtros);
            $dataInc = DB::query()
                ->fromSub($subInc, 'inc_agg')
                ->select(
                    'numero_produccion',
                    DB::raw('SUM(p_incorporacion_kg) as t_incorp_kg')
                )
                ->whereNotNull('numero_produccion')
                ->groupBy('numero_produccion')
                ->get();

            // 3. Obtener datos de Resultado (T Res KG)
            $dataRes = $this->ProduccionResultado($filtros)
                ->select(
                    'numero_produccion',
                    DB::raw('SUM(cantidad_kilogramos) as t_res_kg')
                )
                ->whereNotNull('numero_produccion')
                ->groupBy('numero_produccion')
                ->get();

            // 4. Combinar
            $combined = [];
            foreach ($dataConsumo as $c) {
                $num = trim($c->numero_produccion);
                $combined[$num] = [
                    'numero_produccion'         => $num,
                    'numero_produccion_externo' => $c->numero_produccion_externo,
                    'dia'                       => $c->dia,
                    't_p_seco_01'               => (float)$c->t_p_seco_01,
                    't_incorp_kg'               => 0.0,
                    't_res_kg'                  => 0.0
                ];
            }

            foreach ($dataInc as $i) {
                $num = trim($i->numero_produccion);
                if (!isset($combined[$num])) {
                    $combined[$num] = [
                        'numero_produccion'         => $num,
                        'numero_produccion_externo' => '-',
                        'dia'                       => '-',
                        't_p_seco_01'               => 0.0,
                        't_incorp_kg'               => 0.0,
                        't_res_kg'                  => 0.0
                    ];
                }
                $combined[$num]['t_incorp_kg'] += (float)$i->t_incorp_kg;
            }

            foreach ($dataRes as $r) {
                $num = trim($r->numero_produccion);
                if (!isset($combined[$num])) {
                    $combined[$num] = [
                        'numero_produccion'         => $num,
                        'numero_produccion_externo' => '-',
                        'dia'                       => '-',
                        't_p_seco_01'               => 0.0,
                        't_incorp_kg'               => 0.0,
                        't_res_kg'                  => 0.0
                    ];
                }
                $combined[$num]['t_res_kg'] += (float)$r->t_res_kg;
            }

            // Generar arreglo final
            $formattedData = [];
            foreach ($combined as $num => $vals) {
                $divisor = $vals['t_p_seco_01'] - $vals['t_incorp_kg'];
                $dividendo = $vals['t_res_kg'] - $vals['t_incorp_kg'];
                
                $rendimiento_rpp = 0;
                if ($divisor != 0) {
                    $rendimiento_rpp = ($dividendo / $divisor) * 100;
                }

                $formattedData[] = [
                    'numero_produccion'         => $vals['numero_produccion'],
                    'numero_produccion_externo' => $vals['numero_produccion_externo'] ?: '-',
                    'dia'                       => $vals['dia'],
                    't_p_seco_01'               => $vals['t_p_seco_01'],
                    't_incorp_kg'               => $vals['t_incorp_kg'],
                    't_res_kg'                  => $vals['t_res_kg'],
                    'rendimiento_rpp'           => $rendimiento_rpp
                ];
            }

            // Ordenar por numero_produccion (opcional)
            usort($formattedData, function($a, $b) {
                return strcmp($a['numero_produccion'], $b['numero_produccion']);
            });

            return response()->json([
                'success' => true,
                'data'    => $formattedData
            ]);

        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxListadoDetalle: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    private function getValoresUnicos($expresion, $alias, $qConsumo, $qIncorp, $qResultado)
    {
        $select = "$expresion AS $alias";
        $q1 = (clone $qConsumo)->select(DB::raw($select))->whereNotNull(DB::raw($expresion))->groupBy(DB::raw($expresion));
        $q2 = (clone $qIncorp)->select(DB::raw($select))->whereNotNull(DB::raw($expresion))->groupBy(DB::raw($expresion));
        $q3 = (clone $qResultado)->select(DB::raw($select))->whereNotNull(DB::raw($expresion))->groupBy(DB::raw($expresion));
        
        $union = $q1->union($q2)->union($q3);
        $result = DB::query()->fromSub($union, 't')->pluck($alias)->toArray();
        return array_filter($result, function($v) { return $v !== null && $v !== ''; });
    }

    private function ProduccionConsumo($filtros = [])
    {
        $query = DB::table('produccion_raw')
            ->where('tipo_movimiento', 'CONSUMO')
            ->whereIn('clase_nombre', ['ARROZ', 'ARROZ CASCARA', 'SUB_PROD']);
        return $this->aplicarFiltrosBase($query, $filtros);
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

        $queryBase = $this->aplicarFiltrosBase($queryBase, $filtros);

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
        return $this->aplicarFiltrosBase($query, $filtros);
    }

    private function aplicarFiltrosBase($query, $filtros)
    {
        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('EXTRACT(YEAR FROM produccion_raw.fecha)::integer'), array_map('intval', $values));
            }
        }
        
        if (!empty($filtros['mes'])) {
            $values = is_array($filtros['mes']) ? $filtros['mes'] : array_filter(explode(',', $filtros['mes']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('EXTRACT(MONTH FROM produccion_raw.fecha)::integer'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['empresa'])) {
            $values = is_array($filtros['empresa']) ? $filtros['empresa'] : array_filter(explode(',', $filtros['empresa']));
            if (!empty($values)) {
                $query->whereIn('produccion_raw.empresa_servicio_nombre', $values);
            }
        }

        if (!empty($filtros['centro'])) {
            $values = is_array($filtros['centro']) ? $filtros['centro'] : array_filter(explode(',', $filtros['centro']));
            if (!empty($values)) {
                $query->whereIn('produccion_raw.centro_nombre', $values);
            }
        }

        if (!empty($filtros['tipoproceso'])) {
            $values = is_array($filtros['tipoproceso']) ? $filtros['tipoproceso'] : array_filter(explode(',', $filtros['tipoproceso']));
            if (!empty($values)) {
                $query->whereIn('produccion_raw.tipo_proceso', $values);
            }
        }

        return $query;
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
            logger()->error('Error en actionAjaxRendimientoAcumuladoCalidad (Maquila): ' . $e->getMessage());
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
            logger()->error('Error en actionAjaxDetalleRendimientoAcumuladoCalidad (Maquila): ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxPivotMaquilaCalidad(Request $request)
    {
        try {
            $filtros = $request->all();

            // 1. Obtener numero_produccion únicos de ProduccionConsumo (filas del pivot)
            $numProducciones = $this->ProduccionConsumo($filtros)
                ->select('numero_produccion')
                ->whereNotNull('numero_produccion')
                ->distinct()
                ->orderBy('numero_produccion', 'asc')
                ->pluck('numero_produccion')
                ->map(fn($v) => trim($v))
                ->toArray();

            // 2. Obtener columnas únicas: clase_nombre_2 de ProduccionResultado
            $columnas = $this->ProduccionResultado($filtros)
                ->select('clase_nombre_2')
                ->whereNotNull('clase_nombre_2')
                ->where('clase_nombre_2', '!=', '')
                ->whereIn('numero_produccion', $numProducciones)
                ->distinct()
                ->orderBy('clase_nombre_2', 'asc')
                ->pluck('clase_nombre_2')
                ->map(fn($v) => trim($v))
                ->toArray();

            // 3. Obtener datos de T Res KG agrupados por numero_produccion y clase_nombre_2
            $dataRes = $this->ProduccionResultado($filtros)
                ->select(
                    'numero_produccion',
                    'clase_nombre_2',
                    DB::raw('SUM(cantidad_kilogramos) as t_res_kg')
                )
                ->whereNotNull('numero_produccion')
                ->whereNotNull('clase_nombre_2')
                ->where('clase_nombre_2', '!=', '')
                ->whereIn('numero_produccion', $numProducciones)
                ->groupBy('numero_produccion', 'clase_nombre_2')
                ->get();

            // 4. Construir matriz pivot
            $matriz = [];
            foreach ($numProducciones as $np) {
                $matriz[trim($np)] = [];
            }

            foreach ($dataRes as $row) {
                $np  = trim($row->numero_produccion);
                $cal = trim($row->clase_nombre_2);
                if (!isset($matriz[$np])) {
                    $matriz[$np] = [];
                }
                $matriz[$np][$cal] = ($matriz[$np][$cal] ?? 0) + (float)$row->t_res_kg;
            }

            // 5. Formatear salida, calculando Total general por fila
            $formattedData   = [];
            $totalesColumnas = array_fill_keys($columnas, 0.0);
            $totalGeneral    = 0.0;

            foreach ($matriz as $np => $calidades) {
                $totalFila = 0.0;
                $rowCalidades = [];
                foreach ($columnas as $col) {
                    $val = $calidades[$col] ?? null; // null = celda vacía en el pivot
                    if ($val !== null) {
                        $totalFila += $val;
                        $totalesColumnas[$col] += $val;
                    }
                    $rowCalidades[$col] = $val;
                }
                $totalGeneral += $totalFila;

                $formattedData[] = [
                    'numero_produccion' => $np,
                    'calidades'         => $rowCalidades,
                    'total_general'     => $totalFila > 0 ? $totalFila : null,
                ];
            }

            // Filtrar filas completamente vacías
            $formattedData = array_values(array_filter($formattedData, function ($row) {
                return $row['total_general'] !== null;
            }));

            return response()->json([
                'success'          => true,
                'columnas'         => $columnas,
                'data'             => $formattedData,
                'totales_columnas' => $totalesColumnas,
                'total_general'    => $totalGeneral,
            ]);

        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxPivotMaquilaCalidad: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxDetalleMaquila(Request $request)
    {
        try {
            $numProduccion = $request->input('numero_produccion');
            if (empty($numProduccion)) {
                return response()->json(['error' => true, 'message' => 'Número de producción no especificado'], 400);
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

            $dataConsumo = $this->ProduccionConsumo()->where('numero_produccion', $numProduccion)->select($colsConsumo)->get();
            $subInc = $this->ProduccionIncorporacion()->where('produccion_raw.numero_produccion', $numProduccion);
            $dataIncorp = DB::query()->fromSub($subInc, 'inc_agg')->select($colsIncorp)->get();
            $dataRes = $this->ProduccionResultado()->where('numero_produccion', $numProduccion)->select($colsRes)->get();

            $detalles = [];
            foreach ($dataConsumo as $row) { $detalles[] = (array)$row; }
            foreach ($dataIncorp as $row) { $detalles[] = (array)$row; }
            foreach ($dataRes as $row) { $detalles[] = (array)$row; }

            return response()->json([
                'success' => true,
                'data'    => $detalles
            ]);

        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxDetalleMaquila: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
