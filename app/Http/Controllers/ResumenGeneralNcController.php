<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use App\Traits\UserTraits;

class ResumenGeneralNcController extends Controller
{
    use UserTraits;

    /**
     * Vista principal del reporte Resumen General - Notas de Crédito
     */
    public function actionListarResumenGeneralNc($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Resumen General - Notas de Crédito');

        $filtrosIniciales = Cache::remember('nc_resumen_general_filtros_base_v1', 1800, function () {
            $anios = DB::table('nota_credito_arroz')
                ->whereNotNull('fecha')
                ->select(DB::raw('EXTRACT(YEAR FROM fecha)::integer as anio'))
                ->distinct()
                ->orderBy('anio', 'desc')
                ->get();

            $maxFecha = DB::table('nota_credito_arroz')
                ->whereNotNull('fecha')
                ->max('fecha');

            $defaultYear = $anios->isNotEmpty() ? $anios->first()->anio : 2026;
            $defaultMonth = $maxFecha ? (int)date('n', strtotime($maxFecha)) : 9;

            $baseQuery = DB::table('nota_credito_arroz')
                ->whereBetween('fecha', ["{$defaultYear}-01-01", "{$defaultYear}-12-31"]);

            $canales = (clone $baseQuery)
                ->whereNotNull('canal')
                ->whereRaw("TRIM(canal) <> ''")
                ->select('canal')
                ->distinct()
                ->orderBy('canal', 'asc')
                ->get();

            $empresas = (clone $baseQuery)
                ->whereNotNull('empresa')
                ->whereRaw("TRIM(empresa) <> ''")
                ->select('empresa')
                ->distinct()
                ->orderBy('empresa', 'asc')
                ->get();

            $estados_doc = (clone $baseQuery)
                ->whereNotNull('estado_doc_ctble')
                ->whereRaw("TRIM(estado_doc_ctble) <> ''")
                ->select('estado_doc_ctble')
                ->distinct()
                ->orderBy('estado_doc_ctble', 'asc')
                ->get();

            return compact('anios', 'canales', 'empresas', 'estados_doc', 'maxFecha', 'defaultYear', 'defaultMonth');
        });

        return View::make(
            'pages/notacredito/resumengeneral',
            [
                'idopcion' => $idopcion,
                'anios' => $filtrosIniciales['anios'],
                'canales' => $filtrosIniciales['canales'],
                'empresas' => $filtrosIniciales['empresas'],
                'estados_doc' => $filtrosIniciales['estados_doc'],
                'defaultYear' => $filtrosIniciales['defaultYear'],
                'defaultMonth' => $filtrosIniciales['defaultMonth'],
                'ultima_actualizacion' => $filtrosIniciales['maxFecha'] ? date('d/m/Y', strtotime($filtrosIniciales['maxFecha'])) : 'N/A'
            ]
        );
    }

    /**
     * Cascada de filtros dependientes (slicers interactivos)
     */
    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $anio = $request->input('anio');
            $cacheKey = 'nc_filtros_dep_' . (is_array($anio) ? implode('_', $anio) : $anio);

            $result = Cache::remember($cacheKey, 600, function () use ($anio) {
                $baseQuery = DB::table('nota_credito_arroz');

                if (!empty($anio)) {
                    $baseQuery->where(function ($q) use ($anio) {
                        foreach ((array)$anio as $yr) {
                            $y = intval($yr);
                            if ($y > 0) {
                                $q->orWhereBetween('fecha', ["{$y}-01-01", "{$y}-12-31"]);
                            }
                        }
                    });
                }

                $meses = (clone $baseQuery)
                    ->whereNotNull('fecha')
                    ->selectRaw('DISTINCT EXTRACT(MONTH FROM fecha)::integer as mes')
                    ->orderBy('mes', 'asc')
                    ->pluck('mes')
                    ->toArray();

                $defaultMonth = !empty($meses) ? max($meses) : (int)date('n');

                $canales = (clone $baseQuery)
                    ->whereNotNull('canal')
                    ->whereRaw("TRIM(canal) <> ''")
                    ->select('canal')
                    ->distinct()
                    ->orderBy('canal', 'asc')
                    ->pluck('canal')
                    ->toArray();

                $empresas = (clone $baseQuery)
                    ->whereNotNull('empresa')
                    ->whereRaw("TRIM(empresa) <> ''")
                    ->select('empresa')
                    ->distinct()
                    ->orderBy('empresa', 'asc')
                    ->pluck('empresa')
                    ->toArray();

                $estados_doc = (clone $baseQuery)
                    ->whereNotNull('estado_doc_ctble')
                    ->whereRaw("TRIM(estado_doc_ctble) <> ''")
                    ->select('estado_doc_ctble')
                    ->distinct()
                    ->orderBy('estado_doc_ctble', 'asc')
                    ->pluck('estado_doc_ctble')
                    ->toArray();

                return [
                    'meses' => array_values(array_filter($meses)),
                    'defaultMonth' => $defaultMonth,
                    'canales' => array_values(array_filter($canales)),
                    'empresas' => array_values(array_filter($empresas)),
                    'estados_doc' => array_values(array_filter($estados_doc))
                ];
            });

            return response()->json(array_merge(['success' => true], $result));
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxFiltrosDependientes en ResumenGeneralNcController: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Construye la consulta base aplicando los filtros de usuario
     */
    protected function queryBase($filtros = [])
    {
        $q = DB::table('nota_credito_arroz as nc')
            ->leftJoin('tipomotivonc as tm', function ($join) {
                $join->on(DB::raw("TRIM(UPPER(nc.motivo_emision))"), '=', DB::raw("TRIM(UPPER(tm.motivo_emision))"));
            });

        // 1. Filtro Año
        if (!empty($filtros['anio'])) {
            $anios = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($anios)) {
                $q->where(function ($sub) use ($anios) {
                    foreach ($anios as $yr) {
                        $y = intval($yr);
                        if ($y > 0) {
                            $sub->orWhereBetween('nc.fecha', ["{$y}-01-01", "{$y}-12-31"]);
                        }
                    }
                });
            }
        }

        // 2. Filtro Mes
        if (!empty($filtros['mes'])) {
            $meses = is_array($filtros['mes']) ? $filtros['mes'] : array_filter(explode(',', $filtros['mes']));
            $meses = array_map('intval', (array)$meses);
            $meses = array_filter($meses, fn($m) => $m >= 1 && $m <= 12);
            if (!empty($meses)) {
                $q->whereIn(DB::raw('EXTRACT(MONTH FROM nc.fecha)::int'), $meses);
            }
        }

        // 3. Filtro Canal
        if (!empty($filtros['canal'])) {
            $canales = is_array($filtros['canal']) ? $filtros['canal'] : array_filter(explode(',', $filtros['canal']));
            if (!empty($canales)) {
                $q->whereIn('nc.canal', $canales);
            }
        }

        // 4. Filtro Empresa
        if (!empty($filtros['empresa'])) {
            $empresas = is_array($filtros['empresa']) ? $filtros['empresa'] : array_filter(explode(',', $filtros['empresa']));
            if (!empty($empresas)) {
                $q->whereIn('nc.empresa', $empresas);
            }
        }

        // 5. Filtro Estado Doc Contable
        if (!empty($filtros['estado_doc'])) {
            $estados = is_array($filtros['estado_doc']) ? $filtros['estado_doc'] : array_filter(explode(',', $filtros['estado_doc']));
            if (!empty($estados)) {
                $q->whereIn('nc.estado_doc_ctble', $estados);
            }
        }

        return $q;
    }

    /**
     * Consulta AJAX para las matrices y KPI del reporte Resumen General
     */
    public function actionAjaxListarResumenGeneralNc(Request $request)
    {
        try {
            $filtros = $request->all();

            // 1. Tabla 1: Cantidad de Emisiones por Estado Contable (Recuento de ESTADO_DOC_CTBLE vs Meses)
            // Esta tabla NO coge el filtro del mes, debe salir todos los meses del año seleccionado
            $filtrosT1 = $filtros;
            unset($filtrosT1['mes']);
            $t1Query = $this->queryBase($filtrosT1);
            $cantEmision = $t1Query->selectRaw("
                COALESCE(NULLIF(TRIM(nc.estado_doc_ctble), ''), 'SIN ESTADO') as estado_doc_ctble,
                EXTRACT(MONTH FROM nc.fecha)::int as mes,
                COUNT(*) as cantidad
            ")
            ->groupByRaw("COALESCE(NULLIF(TRIM(nc.estado_doc_ctble), ''), 'SIN ESTADO'), EXTRACT(MONTH FROM nc.fecha)::int")
            ->orderBy('estado_doc_ctble')
            ->orderBy('mes')
            ->get();

            $mesesT1 = $cantEmision->pluck('mes')->unique()->sort()->values()->toArray();
            if (empty($mesesT1)) {
                $mesesT1 = range(1, 12);
            }

            // 3. Tabla 2: Importe Total por Tipo de Motivo y Motivo Interno (S/)
            // Jerarquía Nivel 1: TipoMotivo (ANULACION, DESCRIPCION, DESCUENTO, DEVOLUCION, OTROS)
            // Jerarquía Nivel 2: Motivo Interno
            // Nota: En el Excel original esta tabla no está vinculada al slicer de Mes y muestra todos los meses del año
            $filtrosT2 = $filtros;
            unset($filtrosT2['mes']);
            $t2Query = $this->queryBase($filtrosT2);
            $motivoEmision = $t2Query->selectRaw("
                COALESCE(tm.tipo_motivo, 'OTROS') as tipo_motivo,
                COALESCE(NULLIF(TRIM(nc.motivo_interno), ''), 'SIN MOTIVO INTERNO') as motivo_interno,
                EXTRACT(MONTH FROM nc.fecha)::int as mes,
                COALESCE(SUM(nc.monto), 0) as total_monto,
                COUNT(*) as total_nc
            ")
            ->groupByRaw("COALESCE(tm.tipo_motivo, 'OTROS'), COALESCE(NULLIF(TRIM(nc.motivo_interno), ''), 'SIN MOTIVO INTERNO'), EXTRACT(MONTH FROM nc.fecha)::int")
            ->orderBy('tipo_motivo')
            ->orderBy('motivo_interno')
            ->orderBy('mes')
            ->get();

            // 4. Tabla 3: Importe Total por Canal de Venta (S/)
            // Nota: En el Excel original esta tabla tampoco está vinculada al slicer de Mes y muestra todos los meses del año
            $filtrosT3 = $filtros;
            unset($filtrosT3['mes']);
            $t3Query = $this->queryBase($filtrosT3);
            $canalEmision = $t3Query->selectRaw("
                COALESCE(NULLIF(TRIM(nc.canal), ''), 'SIN CANAL') as canal,
                EXTRACT(MONTH FROM nc.fecha)::int as mes,
                COALESCE(SUM(nc.monto), 0) as total_monto,
                COUNT(*) as total_nc
            ")
            ->groupByRaw("COALESCE(NULLIF(TRIM(nc.canal), ''), 'SIN CANAL'), EXTRACT(MONTH FROM nc.fecha)::int")
            ->orderBy('canal')
            ->orderBy('mes')
            ->get();

            // 5. Tabla 4: Importe Total por Cliente y Motivo (S/)
            // Esta tabla responde a la interacción con Mes y Canal
            $t4Query = $this->queryBase($filtros);
            $clienteMotivo = $t4Query->selectRaw("
                COALESCE(NULLIF(TRIM(nc.cliente), ''), 'SIN CLIENTE') as cliente,
                COALESCE(tm.tipo_motivo, 'OTROS') as tipo_motivo,
                COALESCE(SUM(nc.monto), 0) as total_monto,
                COUNT(*) as total_nc
            ")
            ->groupByRaw("COALESCE(NULLIF(TRIM(nc.cliente), ''), 'SIN CLIENTE'), COALESCE(tm.tipo_motivo, 'OTROS')")
            ->orderByDesc('total_monto')
            ->get();

            return response()->json([
                'success' => true,
                'cantEmision' => $cantEmision,
                'mesesT1' => $mesesT1,
                'motivoEmision' => $motivoEmision,
                'canalEmision' => $canalEmision,
                'clienteMotivo' => $clienteMotivo
            ]);
        } catch (\Throwable $e) {
            logger()->error('Error en actionAjaxListarResumenGeneralNc: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exportación de Detalle CSV con soporte de BOM UTF-8 y filtro por clic
     */
    public function actionExportarDetalleResumenGeneralNc(Request $request)
    {
        try {
            $filtros = $request->all();

            $tipo_motivo_clic = $request->input('tipo_motivo_clic');
            $motivo_interno_clic = $request->input('motivo_interno_clic');
            $canal_clic = $request->input('canal_clic');
            $cliente_clic = $request->input('cliente_clic');
            $estado_doc_clic = $request->input('estado_doc_clic');
            $mes_clic = $request->input('mes_clic');

            $query = $this->queryBase($filtros);

            if (!empty($mes_clic)) {
                $mVal = intval($mes_clic);
                if ($mVal >= 1 && $mVal <= 12) {
                    $query->whereRaw("EXTRACT(MONTH FROM nc.fecha)::int = {$mVal}");
                }
            }

            if (!empty($tipo_motivo_clic)) {
                $tmEsc = DB::getPdo()->quote($tipo_motivo_clic);
                $query->whereRaw("COALESCE(tm.tipo_motivo, 'OTROS') = {$tmEsc}");
            }

            if (!empty($motivo_interno_clic)) {
                $miEsc = DB::getPdo()->quote($motivo_interno_clic);
                $query->whereRaw("COALESCE(NULLIF(TRIM(nc.motivo_interno), ''), 'SIN MOTIVO INTERNO') = {$miEsc}");
            }

            if (!empty($canal_clic)) {
                $cnEsc = DB::getPdo()->quote($canal_clic);
                $query->whereRaw("COALESCE(NULLIF(TRIM(nc.canal), ''), 'SIN CANAL') = {$cnEsc}");
            }

            if (!empty($cliente_clic)) {
                $clEsc = DB::getPdo()->quote($cliente_clic);
                $query->whereRaw("COALESCE(NULLIF(TRIM(nc.cliente), ''), 'SIN CLIENTE') = {$clEsc}");
            }

            if (!empty($estado_doc_clic)) {
                $edEsc = DB::getPdo()->quote($estado_doc_clic);
                $query->whereRaw("COALESCE(NULLIF(TRIM(nc.estado_doc_ctble), ''), 'SIN ESTADO') = {$edEsc}");
            }

            $query->select([
                'nc.empresa as EMPRESA',
                'nc.centro as CENTRO',
                'nc.fecha as FECHA',
                'nc.tipo as TIPO_DOCUMENTO',
                'nc.motivo_emision as MOTIVO_EMISION',
                DB::raw("COALESCE(tm.tipo_motivo, 'OTROS') as TIPO_MOTIVO"),
                DB::raw("COALESCE(NULLIF(TRIM(nc.motivo_interno), ''), 'SIN MOTIVO INTERNO') as MOTIVO_INTERNO"),
                DB::raw("CONCAT(COALESCE(nc.serie, ''), '-', COALESCE(nc.numero::text, '')) as SERIE_NUMERO"),
                'nc.estado_doc_ctble as ESTADO_DOC_CTBLE',
                'nc.cliente as CLIENTE',
                'nc.tipo_cuenta as TIPO_CUENTA',
                'nc.canal as CANAL',
                'nc.sub_canal as SUB_CANAL',
                'nc.jefe_venta as JEFE_VENTA',
                'nc.cod_ord_vta as COD_ORD_VTA',
                'nc.cod_ord_ing as COD_ORD_ING',
                'nc.docformal as DOCFORMAL',
                'nc.producto as PRODUCTO',
                'nc.can_producto as CAN_PRODUCTO',
                'nc.precio as PRECIO',
                'nc.monto as MONTO',
                'nc.glosa as GLOSA',
                'nc.usuario_crea as USUARIO_CREA',
                'nc.solicita as SOLICITA',
                'nc.aprueba as APRUEBA'
            ])
            ->orderBy('nc.fecha', 'desc')
            ->orderBy('nc.id_nota_credito', 'asc');

            $data = $query->get();

            if ($data->isEmpty()) {
                return "No hay registros detallados para exportar con los filtros seleccionados";
            }

            $filename = "detalle_resumen_general_nc_" . date('Ymd_His') . ".csv";
            $headers = [
                "Content-type" => "text/csv; charset=UTF-8",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma" => "no-cache",
                "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
                "Expires" => "0"
            ];

            $callback = function () use ($data) {
                $file = fopen('php://output', 'w');
                fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8

                $columns = array_keys((array)$data[0]);
                fputcsv($file, $columns, ';');

                foreach ($data as $row) {
                    fputcsv($file, (array)$row, ';');
                }
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Throwable $e) {
            logger()->error('Error en actionExportarDetalleResumenGeneralNc: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
