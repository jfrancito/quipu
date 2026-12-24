<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Session;
use App\Traits\UserTraits;

class VolumenProduccionCostoController extends Controller
{
    use UserTraits;

    private function CarrosUnionConsumo($filtros = [], $includePuente = false)
    {
        $query = DB::table('produccion_raw')
            ->where('produccion_raw.tipo_movimiento', 'CONSUMO')
            ->where('produccion_raw.tipo_proceso', 'PILADO')
            ->whereNotNull('produccion_raw.numero_carro')
            ->where('produccion_raw.numero_carro', '<>', '');

        if ($includePuente) {
            $puenteQuery = $this->PuenteTipoMaquila();
            $query->leftJoinSub($puenteQuery, 'ptm', 'produccion_raw.numero_produccion', '=', 'ptm.nro_produccion');
        }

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

        $selects = [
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
            'produccion_raw.peso_seco_rendimiento'
        ];

        if ($includePuente) {
            $selects[] = 'ptm.tipo_maquila AS tipo_maquila';
        }

        $query->select($selects);

        return $query;
    }

    private function CarrosUnionResultado($filtros = [])
    {
        // Subconsulta para obtener la correspondencia de NRO_PRODUCCION -> NRO_CARRO
        // desde los consumos (ReferenciaResultadoUnion)
        $subReferencia = DB::table('produccion_raw')
            ->select('numero_produccion', 'numero_carro')
            ->where('tipo_movimiento', 'CONSUMO')
            ->where('tipo_proceso', 'PILADO')
            ->whereNotNull('numero_carro')
            ->where('numero_carro', '<>', '')
            ->distinct();

        $query = DB::table('produccion_raw')
            ->where('produccion_raw.tipo_movimiento', 'RESULTADO')
            ->where('produccion_raw.tipo_proceso', 'PILADO');

        // Left Join para traer NRO_CARRO (numero_carro) de la subconsulta
        $query->leftJoinSub($subReferencia, 'ref_union', function ($join) {
            $join->on('produccion_raw.numero_produccion', '=', 'ref_union.numero_produccion');
        });

        // Aplicamos los filtros dinámicos si se pasan
        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('EXTRACT(YEAR FROM produccion_raw.fecha)::integer'), array_map('intval', $values));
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

        // Selección excluyendo las columnas quitadas en el Table.RemoveColumns de Power Query
        // Nota: Se incluye ref_union.numero_carro (renombrado como numero_carro)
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
        // Reutilizamos la consulta base de CarrosUnionConsumo
        $query = $this->CarrosUnionConsumo($filtros);

        // Aplicamos la nueva selección, filtro y agrupación de Power Query
        $query->select(
            'centro_nombre AS centro',
            'cliente_nombre AS cliente',
            'numero_carro AS nro_carro',
            'variedad AS nom_variedad',
            DB::raw('MAX(fecha) as fecha')
        )
        ->where('numero_carro', 'LIKE', '%U%')
        ->groupBy('centro_nombre', 'cliente_nombre', 'numero_carro', 'variedad');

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

        // 1. Obtener órdenes activas en el periodo acotado para acelerar la subconsulta
        $baseOrdersQuery = DB::table('produccion_raw')
            ->where('tipo_movimiento', 'CONSUMO')
            ->where('tipo_proceso', 'PILADO')
            ->whereNotNull('numero_carro')
            ->where('numero_carro', '<>', '');

        if (!empty($filtrosSinMes['anio'])) {
            $values = is_array($filtrosSinMes['anio']) ? $filtrosSinMes['anio'] : array_filter(explode(',', $filtrosSinMes['anio']));
            if (!empty($values)) {
                $baseOrdersQuery->whereIn(DB::raw('CAST(EXTRACT(YEAR FROM fecha) AS integer)'), array_map('intval', $values));
            }
        }

        if (!empty($filtrosSinMes['centro'])) {
            $values = is_array($filtrosSinMes['centro']) ? $filtrosSinMes['centro'] : array_filter(explode(',', $filtrosSinMes['centro']));
            if (!empty($values)) {
                $baseOrdersQuery->whereIn('centro_nombre', $values);
            }
        }

        if (!empty($filtrosSinMes['cliente'])) {
            $values = is_array($filtrosSinMes['cliente']) ? $filtrosSinMes['cliente'] : array_filter(explode(',', $filtrosSinMes['cliente']));
            if (!empty($values)) {
                $baseOrdersQuery->whereIn('cliente_nombre', $values);
            }
        }

        $activeOrders = $baseOrdersQuery->pluck('numero_produccion')->unique()->values()->toArray();

        if (empty($activeOrders)) {
            return DB::query()->from(DB::raw('(SELECT NULL::text as nro_produccion, NULL::text as tipo_maquila WHERE 1=0) as dummy'));
        }

        // 2. Calcular la clasificación histórica global sobre dichas órdenes acotadas
        $query = DB::table('produccion_raw')
            ->join('codigocarro', DB::raw('SUBSTR(produccion_raw.numero_carro, 1, 3)'), '=', 'codigocarro.cod')
            ->where('produccion_raw.tipo_movimiento', 'CONSUMO')
            ->where('produccion_raw.tipo_proceso', 'PILADO')
            ->whereIn('produccion_raw.numero_produccion', $activeOrders)
            ->whereNotNull('codigocarro.tipo')
            ->whereNotNull('produccion_raw.numero_carro')
            ->where('produccion_raw.numero_carro', '<>', '');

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

        if (!empty($filtros['cliente'])) {
            $values = is_array($filtros['cliente']) ? $filtros['cliente'] : array_filter(explode(',', $filtros['cliente']));
            if (!empty($values)) {
                $query->whereIn('cliente_nombre', $values);
            }
        }

        return $query;
    }

    public function actionListarVolumenProduccionCosto($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Volumen y Costo de Producción');

        $baseQuery = $this->maquila2();

        $anios = (clone $baseQuery)
            ->selectRaw('EXTRACT(YEAR FROM fecha)::integer AS anio')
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

        $clientes = (clone $baseQuery)
            ->whereNotNull('cliente_nombre')
            ->select('cliente_nombre')
            ->distinct()
            ->orderBy('cliente_nombre', 'asc')
            ->pluck('cliente_nombre')
            ->toArray();

        $anios = array_values(array_filter($anios));
        $centros = array_values(array_filter($centros));
        $tiposproceso = array_values(array_filter($tiposproceso));
        $clases = array_values(array_filter($clases));
        $clientes = array_values(array_filter($clientes));

        $ultima_actualizacion = DB::table('produccion_raw')->max('fecha');
        $formatted_actualizacion = $ultima_actualizacion ? date('d/m/Y', strtotime($ultima_actualizacion)) : 'N/A';

        return View::make('pages/produccion/volumenproduccioncosto', [
            'idopcion' => $idopcion,
            'anios' => $anios,
            'centros' => $centros,
            'tiposproceso' => $tiposproceso,
            'clases' => $clases,
            'clientes' => $clientes,
            'ultima_actualizacion' => $formatted_actualizacion
        ]);
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $anio = $request->input('anio') ? (is_array($request->input('anio')) ? $request->input('anio') : array_filter(explode(',', $request->input('anio')))) : [];
            $centro = $request->input('centro') ? (is_array($request->input('centro')) ? $request->input('centro') : array_filter(explode(',', $request->input('centro')))) : [];
            $tipoproceso = $request->input('tipoproceso') ? (is_array($request->input('tipoproceso')) ? $request->input('tipoproceso') : array_filter(explode(',', $request->input('tipoproceso')))) : [];
            $clase = $request->input('clase') ? (is_array($request->input('clase')) ? $request->input('clase') : array_filter(explode(',', $request->input('clase')))) : [];
            $cliente = $request->input('cliente') ? (is_array($request->input('cliente')) ? $request->input('cliente') : array_filter(explode(',', $request->input('cliente')))) : [];

            // 1. Años
            $anios = $this->maquila2()
                ->selectRaw('EXTRACT(YEAR FROM fecha)::integer AS anio')
                ->distinct()
                ->orderBy('anio', 'desc')
                ->pluck('anio')
                ->toArray();

            // 2. Centros: dependen del Año
            $centros = $this->maquila2(['anio' => $anio])
                ->whereNotNull('centro_nombre')
                ->select('centro_nombre')
                ->distinct()
                ->orderBy('centro_nombre', 'asc')
                ->pluck('centro_nombre')
                ->toArray();

            // 3. Tipos de Proceso: dependen del Año y Centro
            $tiposproceso = $this->maquila2(['anio' => $anio, 'centro' => $centro])
                ->whereNotNull('tipo_proceso')
                ->select('tipo_proceso')
                ->distinct()
                ->orderBy('tipo_proceso', 'asc')
                ->pluck('tipo_proceso')
                ->toArray();

            // 4. Clases: dependen del Año, Centro y Tipo Proceso
            $clases = $this->maquila2(['anio' => $anio, 'centro' => $centro, 'tipoproceso' => $tipoproceso])
                ->whereNotNull('clase_nombre')
                ->select('clase_nombre')
                ->distinct()
                ->orderBy('clase_nombre', 'asc')
                ->pluck('clase_nombre')
                ->toArray();

            // 5. Clientes: dependen del Año, Centro, Tipo Proceso y Clase
            $clientes = $this->maquila2(['anio' => $anio, 'centro' => $centro, 'tipoproceso' => $tipoproceso, 'clase' => $clase])
                ->whereNotNull('cliente_nombre')
                ->select('cliente_nombre')
                ->distinct()
                ->orderBy('cliente_nombre', 'asc')
                ->pluck('cliente_nombre')
                ->toArray();

            return response()->json([
                'success' => true,
                'anios' => array_values(array_filter($anios)),
                'centros' => array_values(array_filter($centros)),
                'tipoproceso' => array_values(array_filter($tiposproceso)),
                'clases' => array_values(array_filter($clases)),
                'clientes' => array_values(array_filter($clientes))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function actionAjaxListadoVolumenProduccionCosto(Request $request)
    {
        $start = microtime(true);
        try {
            $query = $this->maquila2($request->all());

            $data = $query->select(
                'producto_nombre',
                'tipo_movimiento',
                DB::raw('EXTRACT(MONTH FROM fecha)::integer AS mes'),
                DB::raw('SUM(cantidad_kilogramos) as total_cant_kg'),
                DB::raw('SUM(costo_total_material) as total_costo'),
                DB::raw('MIN(CASE WHEN cantidad_kilogramos > 0 THEN (costo_total_material / (cantidad_kilogramos / 50.0)) ELSE NULL END) as min_cost_50'),
                DB::raw('MAX(CASE WHEN cantidad_kilogramos > 0 THEN (costo_total_material / (cantidad_kilogramos / 50.0)) ELSE NULL END) as max_cost_50')
            )
            ->groupBy(
                'producto_nombre',
                'tipo_movimiento',
                DB::raw('EXTRACT(MONTH FROM fecha)::integer')
            )
            ->get();

            $duration = round((microtime(true) - $start) * 1000, 2);

            return response()->json([
                'success' => true,
                'data' => $data,
                'time_ms' => $duration
            ]);
        } catch (\Exception $e) {
            $duration = round((microtime(true) - $start) * 1000, 2);
            logger()->error('Error en actionAjaxListadoVolumenProduccionCosto (' . $duration . 'ms): ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function actionAjaxDetalleVolumenProduccion(Request $request)
    {
        try {
            $query = $this->maquila2($request->all());

            if ($request->filled('node_producto')) {
                $query->where('producto_nombre', $request->input('node_producto'));
            }
            if ($request->filled('node_mes')) {
                $query->whereRaw('EXTRACT(MONTH FROM fecha)::integer = ?', [$request->input('node_mes')]);
            }
            if ($request->filled('node_movimiento')) {
                $query->where('tipo_movimiento', $request->input('node_movimiento'));
            }

            $data = $query->select('*')
                ->orderBy('fecha', 'asc')
                ->orderBy('producto_nombre', 'asc')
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
            logger()->error('Error en actionAjaxDetalleVolumenProduccion: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
