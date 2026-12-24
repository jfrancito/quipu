<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Session;

use App\Traits\UserTraits;

class ResultadoProduccionController extends Controller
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
        // 1. Origen = Maquilas
        // #"Filas filtradas" = Table.SelectRows(Origen, each ([TIPO] = "CONSUMO") and ([PROCESO] = "PILADO") and ([PRODUCTO.Sub Familia] <> "ARROZ CASCARA"))
        $queryBase = DB::table('produccion_raw')
            ->where('produccion_raw.tipo_movimiento', 'CONSUMO')
            ->where('produccion_raw.tipo_proceso', 'PILADO')
            ->where(function ($q) {
                $q->where('produccion_raw.subfamilia_nombre', '<>', 'ARROZ CASCARA')
                  ->orWhereNull('produccion_raw.subfamilia_nombre');
            });

        // Filtros dinámicos (chips)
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

        // Subconsulta de ProduccionConsumo agrupada por CODIGO y CLIENTE (representando ProcesoCliente)
        // PESO SECO MH (calculado en Maquilas): if [PESO_SECO_MH] = 0 then [CANTIDAD_KG] else [PESO_SECO_MH]
        $subConsumo = $this->ProduccionConsumo($filtros)
            ->select('codigo', 'cliente_nombre', DB::raw('
                SUM(CASE WHEN peso_seco_muestra_humedad = 0 THEN cantidad_kilogramos ELSE peso_seco_muestra_humedad END) as t_peso_seco_mh
            '))
            ->groupBy('codigo', 'cliente_nombre');

        // #"Consultas combinadas" = Table.NestedJoin(#"Filas agrupadas", {"ProcesoCliente"}, ProduccionConsumo, {"ProcesoCliente"}, "ProduccionConsumo", JoinKind.LeftOuter)
        $queryBase->leftJoinSub($subConsumo, 'consumo_agg', function ($join) {
            $join->on('produccion_raw.codigo', '=', 'consumo_agg.codigo')
                 ->on('produccion_raw.cliente_nombre', '=', 'consumo_agg.cliente_nombre');
        });

        // #"Se expandió ProduccionConsumo" y #"Personalizada agregada" y #"Filas filtradas1"
        // Agrupación y filtro del HAVING: [P Incorporacio kg] <> [ProduccionConsumo.TPesoSeco MH]
        $queryBase->select(
            'produccion_raw.codigo',
            'produccion_raw.numero_produccion',
            'produccion_raw.cliente_nombre',
            'produccion_raw.fecha',
            'produccion_raw.centro_nombre',
            // PESO SECO MS (calculado en Maquilas): if [CANTIDAD_KG] = 0 then [MUESTRA_SEC] else [CANTIDAD_KG]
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

    public function actionListarResultadoProduccion($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Resultado de Producción');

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

        $clientes = (clone $baseQuery)
            ->select('cliente_nombre')
            ->whereNotNull('cliente_nombre')
            ->distinct()
            ->orderBy('cliente_nombre', 'asc')
            ->get();

        $ultima_actualizacion = (clone $baseQuery)->max('fecha');

        return View::make(
            'pages/produccion/resultadoproduccion',
            [
                'idopcion'            => $idopcion,
                'anios'               => $anios,
                'empresas'            => $empresas,
                'centros'             => $centros,
                'tiposproceso'        => $tiposproceso,
                'clientes'            => $clientes,
                'ultima_actualizacion'=> $ultima_actualizacion
                    ? date('d/m/Y', strtotime($ultima_actualizacion))
                    : 'N/A',
            ]
        );
    }

    public function actionAjaxListarResultadoProduccion(Request $request)
    {
        try {
            // 1. Obtener datos de Consumo (T P Seco 01, Suma de TCosto)
            $dataConsumo = $this->ProduccionConsumo($request->all())
                ->select(
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer AS mes_numero'),
                    'centro_nombre',
                    DB::raw('SUM(CASE WHEN cantidad_producto = cantidad_kilogramos THEN peso_seco_rendimiento ELSE cantidad_kilogramos END) AS total_peso_seco_rpp'),
                    DB::raw('SUM(costo_total_material) AS total_costo')
                )
                ->groupBy(
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer'),
                    'centro_nombre'
                )
                ->get();

            // 2. Obtener datos de Incorporación (T Incorp kg)
            $subInc = $this->ProduccionIncorporacion($request->all());
            $dataInc = DB::query()
                ->fromSub($subInc, 'inc_agg')
                ->select(
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer AS mes_numero'),
                    'centro_nombre',
                    DB::raw('SUM(p_incorporacion_kg) as total_peso_seco_mh')
                )
                ->groupBy(
                    DB::raw('EXTRACT(MONTH FROM fecha)::integer'),
                    'centro_nombre'
                )
                ->get();

            // 3. Combinar ambos conjuntos de datos por Mes y Centro
            $combined = [];
            foreach ($dataConsumo as $c) {
                $m = (int)$c->mes_numero;
                $cnt = trim($c->centro_nombre);
                $combined[$m][$cnt] = [
                    'mes_numero'    => $m,
                    'centro_nombre' => $cnt,
                    't_p_seco_01'   => (float)$c->total_peso_seco_rpp,
                    't_incorp_kg'   => 0.0,
                    'suma_tcosto'   => (float)$c->total_costo
                ];
            }

            foreach ($dataInc as $i) {
                $m = (int)$i->mes_numero;
                $cnt = trim($i->centro_nombre);
                if (!isset($combined[$m][$cnt])) {
                    $combined[$m][$cnt] = [
                        'mes_numero'    => $m,
                        'centro_nombre' => $cnt,
                        't_p_seco_01'   => 0.0,
                        't_incorp_kg'   => 0.0,
                        'suma_tcosto'   => 0.0
                    ];
                }
                $combined[$m][$cnt]['t_incorp_kg'] = (float)$i->total_peso_seco_mh;
            }

            $mesesNombres = [
                1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
            ];

            $formattedData = [];
            foreach ($combined as $m => $centers) {
                foreach ($centers as $cnt => $vals) {
                    $formattedData[] = [
                        'mes_numero'   => $m,
                        'mes_nombre'   => $mesesNombres[$m] ?? 'Mes ' . $m,
                        'centro_nombre'=> $cnt,
                        't_p_seco_01'  => $vals['t_p_seco_01'],
                        't_incorp_kg'  => $vals['t_incorp_kg'],
                        'suma_tcosto'  => $vals['suma_tcosto']
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'data'    => $formattedData,
            ]);
        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxListarResultadoProduccion: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxMesesProduccion(Request $request)
    {
        try {
            $anio = $request->input('anio');

            $mesesNombres = [
                1=>'Ene', 2=>'Feb', 3=>'Mar', 4=>'Abr',
                5=>'May', 6=>'Jun', 7=>'Jul', 8=>'Ago',
                9=>'Sep', 10=>'Oct', 11=>'Nov', 12=>'Dic'
            ];

            $rows = $this->ProduccionConsumo(['anio' => $anio])
                ->selectRaw('EXTRACT(MONTH FROM fecha)::integer AS mes_numero')
                ->distinct()
                ->orderBy('mes_numero', 'asc')
                ->get()
                ->map(function ($r) use ($mesesNombres) {
                    $r->mes_nombre = $mesesNombres[$r->mes_numero] ?? 'Mes '.$r->mes_numero;
                    return $r;
                });

            return response()->json(['success' => true, 'data' => $rows]);
        } catch (\Exception $e) {
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $anio = $request->input('anio') ? (is_array($request->input('anio')) ? $request->input('anio') : array_filter(explode(',', $request->input('anio')))) : [];
            $centro = $request->input('centro') ? (is_array($request->input('centro')) ? $request->input('centro') : array_filter(explode(',', $request->input('centro')))) : [];

            // 1. Centros: only depends on Año (avoids bidirectional deadlock)
            $centrosQuery = $this->ProduccionConsumo(['anio' => $anio])
                ->select('centro_nombre')
                ->whereNotNull('centro_nombre')
                ->distinct()
                ->orderBy('centro_nombre', 'asc');
            $centros = $centrosQuery->pluck('centro_nombre')->toArray();

            // 2. Empresas: depends on Año and Centro
            $empresasQuery = $this->ProduccionConsumo(['anio' => $anio, 'centro' => $centro])
                ->select('empresa_servicio_nombre')
                ->whereNotNull('empresa_servicio_nombre')
                ->distinct()
                ->orderBy('empresa_servicio_nombre', 'asc');
            $empresas = $empresasQuery->pluck('empresa_servicio_nombre')->toArray();

            // 3. Tipos de Proceso: depends on Año and Centro
            $tiposprocesoQuery = $this->ProduccionConsumo(['anio' => $anio, 'centro' => $centro])
                ->select('tipo_proceso')
                ->whereNotNull('tipo_proceso')
                ->distinct()
                ->orderBy('tipo_proceso', 'asc');
            $tiposproceso = $tiposprocesoQuery->pluck('tipo_proceso')->toArray();

            // 4. Clientes: depends on Año and Centro
            $clientesQuery = $this->ProduccionConsumo(['anio' => $anio, 'centro' => $centro])
                ->select('cliente_nombre')
                ->whereNotNull('cliente_nombre')
                ->distinct()
                ->orderBy('cliente_nombre', 'asc');
            $clientes = $clientesQuery->pluck('cliente_nombre')->toArray();

            return response()->json([
                'success' => true,
                'empresas' => $empresas,
                'centros' => $centros,
                'tiposproceso' => $tiposproceso,
                'clientes' => $clientes
            ]);
        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionAjaxDetalleProduccion(Request $request)
    {
        try {
            $mes_numero = (int)$request->input('mes_numero');

            $query = $this->ProduccionConsumo($request->all());

            if ($mes_numero > 0) {
                $query->where(DB::raw('EXTRACT(MONTH FROM fecha)::integer'), $mes_numero);
            }

            $data = $query->select('*')
                ->orderBy('fecha', 'asc')
                ->orderBy('numero_produccion', 'asc')
                ->get();

            $formatted = [];
            foreach ($data as $row) {
                // Cálculo condicional de Peso Seco RPP
                $cantProd = (float)$row->cantidad_producto;
                $cantKg = (float)$row->cantidad_kilogramos;
                $pesoSecoRppVal = ($cantProd === $cantKg) ? (float)$row->peso_seco_rendimiento : $cantKg;

                // Convertir la fila a array e inyectar el valor calculado
                $rowArray = (array)$row;
                $rowArray['peso_seco_rpp'] = $pesoSecoRppVal;
                
                // Formatear la fecha para que Excel la lea directamente como DD/MM/YYYY
                $rowArray['fecha'] = date('d/m/Y', strtotime($row->fecha));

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
            logger()->error('Error en actionAjaxDetalleProduccion: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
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

    public function actionAjaxListarResultadoIngresos(Request $request)
    {
        try {
            $query = $this->ProduccionResultado($request->all());

            $data = $query->select(
                'cliente_nombre',
                'centro_nombre',
                'subfamilia_nombre',
                'unidad_medida',
                DB::raw('SUM(cantidad_producto) as total_cantidad_producto'),
                DB::raw('SUM(costo_total_material) as total_costo_total_material')
            )
            ->groupBy(
                'cliente_nombre',
                'centro_nombre',
                'subfamilia_nombre',
                'unidad_medida'
            )
            ->orderBy('cliente_nombre', 'asc')
            ->orderBy('centro_nombre', 'asc')
            ->orderBy('subfamilia_nombre', 'asc')
            ->orderBy('unidad_medida', 'asc')
            ->get();

            // Formatear datos
            $formatted = [];
            foreach ($data as $row) {
                $rowArray = (array)$row;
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
                'data'    => $formatted,
            ]);
        } catch (\Exception $e) {
            logger()->error('Error en actionAjaxListarResultadoIngresos: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function actionAjaxDetalleIngresos(Request $request)
    {
        try {
            $query = $this->ProduccionResultado($request->all());

            // Filtros de nodo específicos
            if ($request->filled('node_cliente')) {
                $query->where('cliente_nombre', $request->input('node_cliente'));
            }
            if ($request->filled('node_centro')) {
                $query->where('centro_nombre', $request->input('node_centro'));
            }
            if ($request->filled('node_subfamilia')) {
                $query->where('subfamilia_nombre', $request->input('node_subfamilia'));
            }
            if ($request->filled('node_unidad')) {
                $query->where('unidad_medida', $request->input('node_unidad'));
            }

            $data = $query->select('*')
                ->orderBy('fecha', 'asc')
                ->orderBy('numero_produccion', 'asc')
                ->get();

            $formatted = [];
            foreach ($data as $row) {
                $rowArray = (array)$row;
                $rowArray['fecha'] = date('d/m/Y', strtotime($row->fecha));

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
            logger()->error('Error en actionAjaxDetalleIngresos: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}

