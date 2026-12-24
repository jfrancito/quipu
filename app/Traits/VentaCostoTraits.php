<?php

namespace App\Traits;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

trait VentaCostoTraits
{
    /**
     * Construye rangos de fechas (inicio y fin) a partir de filtros de año y mes
     * para permitir a PostgreSQL usar los índices b-tree (idx_vac_fecha / idx_ventas_fecha)
     * en lugar de escaneos secuenciales lentos con EXTRACT().
     */
    protected function construirRangosFecha($filtros = [])
    {
        $anios = !empty($filtros['anio']) ? (is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']))) : [];
        $meses = !empty($filtros['mes']) ? (is_array($filtros['mes']) ? $filtros['mes'] : array_filter(explode(',', $filtros['mes']))) : [];

        $anios = array_map('intval', (array)$anios);
        $anios = array_filter($anios, fn($y) => $y > 0);

        $meses = array_map('intval', (array)$meses);
        $meses = array_filter($meses, fn($m) => $m >= 1 && $m <= 12);

        if (empty($anios) && empty($meses)) {
            return [];
        }

        if (empty($anios)) {
            $anios = [intval(date('Y'))];
        }

        $rangos = [];
        foreach ($anios as $y) {
            if (empty($meses)) {
                $rangos[] = ["{$y}-01-01", "{$y}-12-31"];
            } else {
                foreach ($meses as $m) {
                    $mStr = str_pad($m, 2, '0', STR_PAD_LEFT);
                    $start = "{$y}-{$mStr}-01";
                    $lastDay = date('t', strtotime($start));
                    $end = "{$y}-{$mStr}-{$lastDay}";
                    $rangos[] = [$start, $end];
                }
            }
        }

        return $rangos;
    }

    /**
     * Proceso previo BASEDATOS desde venta_arroz_costeada (Salida_Ventas) y DESCUENTO:
     * 1. Excluye FechaOrden = 1900-01-01
     * 2. Filtra por las 4 Empresas autorizadas
     * 3. LEFT JOIN con tabla descuento (vigencia, cliente, nombre_producto) para obtener Desc.Maestro (total)
     * 4. Homologa Empresa 'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA' -> 'INDUAMERICA COMERCIAL SAC'
     * 5. Homologa Cliente 'SUPERMERCADOS PERUANOS SA' -> 'SUPERMERCADOS PERUANOS S.A.'
     *
     * @return \Illuminate\Database\Query\Builder
     */
    public function baseDatos()
    {
        $descSub = DB::table('descuento')
            ->select([
                'cliente',
                'nombre_producto',
                'total',
                'vigencia',
                DB::raw("COALESCE(LEAD(vigencia) OVER (PARTITION BY cliente, nombre_producto ORDER BY vigencia ASC), '9999-12-31'::date) as fecha_fin")
            ]);

        return DB::table('venta_arroz_costeada as v')
            // Left join con tabla descuento como en Power Query (rango de vigencia)
            ->leftJoinSub($descSub, 'd', function ($join) {
                $join->on('v.cliente', '=', 'd.cliente')
                     ->on('v.nombre_producto', '=', 'd.nombre_producto')
                     ->whereRaw('v.fecha >= d.vigencia AND v.fecha < d.fecha_fin');
            })
            // Filtro 1: FechaOrden <> 1900-01-01
            ->where(function ($q) {
                $q->whereNull('v.fecha_orden')
                  ->orWhere('v.fecha_orden', '<>', '1900-01-01');
            })
            // Filtro 2: Empresas autorizadas
            ->whereIn('v.empresa', [
                'INDUAMERICA COMERCIAL SAC',
                'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA',
                'INDUAMERICA INTERNACIONAL S.A.C.',
                'INDUSTRIA ARROCERA DE AMERICA SAC'
            ]);
    }

    /**
     * Función CONSOLIDADO_VENTAS desde la tabla venta_arroz_raw en PostgreSQL (Carga automática Consolidado_Ventas):
     * - Filtra por las 3 empresas de Consolidado_Ventas
     * - Filtra subfamilia_nombre no nulo
     * - Agrupa por ORDEN (numero_orden), NOM_PRODUCTO (producto_nombre), TRANFERENCIA_GRA, MONEDA
     * - Calcula Pre Unt = Total S/ / Total Prd (con todos sus decimales reales sin redondeo)
     * - Clave: OrdenProducto = ORDEN & NOM_PRODUCTO
     *
     * @return \Illuminate\Database\Query\Builder
     */
    public function consolidadoVentas($filtros = [])
    {
        $query = DB::table('venta_arroz_raw')
            ->whereNotNull('subfamilia_nombre');

        // Filtro de empresa dinámico si se especifica, o las 3 autorizadas por defecto
        if (!empty($filtros['empresa'])) {
            $values = is_array($filtros['empresa']) ? $filtros['empresa'] : array_filter(explode(',', $filtros['empresa']));
            if (!empty($values)) {
                if (in_array('INDUAMERICA COMERCIAL SAC', $values) && !in_array('INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA', $values)) {
                    $values[] = 'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA';
                }
                $query->whereIn('empresa_nombre', $values);
            }
        } else {
            $query->whereIn('empresa_nombre', [
                'INDUAMERICA COMERCIAL SAC',
                'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA',
                'INDUAMERICA INTERNACIONAL S.A.C.'
            ]);
        }

        // Filtro por rango de fechas (con margen de 30 días para cubrir desfases fecha_orden / fecha_venta)
        $rangos = $this->construirRangosFecha($filtros);
        if (!empty($rangos)) {
            $query->where(function ($q) use ($rangos) {
                foreach ($rangos as $r) {
                    $inicio = date('Y-m-d', strtotime($r[0] . ' -30 days'));
                    $fin = date('Y-m-d', strtotime($r[1] . ' +30 days'));
                    $q->orWhereBetween('fecha_venta', [$inicio, $fin]);
                }
            });
        }


        return $query->select([
                'numero_orden as orden',
                'producto_nombre as nombre_producto',
                DB::raw('CONCAT(numero_orden, producto_nombre) as orden_producto'),
                DB::raw('SUM(cantidad_unidades) as total_prd'),
                DB::raw('SUM(importe_total_con_igv) as total_soles'),
                DB::raw('CASE WHEN SUM(cantidad_unidades) > 0 THEN SUM(importe_total_con_igv) / SUM(cantidad_unidades) ELSE 0 END as pre_unt')
            ])
            ->groupBy('numero_orden', 'producto_nombre');
    }

    /**
     * Función SALIDA que replica la transformación de Power Query desde BaseDatos:
     * - Filtra: CantidadProducto2 <> 0
     * - Filtra: Familia IN ('ARROZ BLANCO', 'CASCARAS', 'MATERIAS PRIMAS', 'PACAS')
     * - Aplica filtros dinámicos (anio, empresa, centro, canal, tipo_cliente)
     *
     * @param array $filtros
     * @return \Illuminate\Database\Query\Builder
     */
    public function salida($filtros = [])
    {
        $query = $this->baseDatos()
            ->whereNotNull('v.cantidad_producto2')
            ->where('v.cantidad_producto2', '<>', 0)
            ->whereRaw("TRIM(UPPER(v.familia)) IN ('ARROZ BLANCO', 'CASCARAS', 'MATERIAS PRIMAS', 'PACAS')");

        // Filtro Fechas (desde campo fecha_orden con whereBetween para coincidir con modelo Excel)
        $rangos = $this->construirRangosFecha($filtros);
        if (!empty($rangos)) {
            $query->where(function ($q) use ($rangos) {
                foreach ($rangos as $r) {
                    $q->orWhereBetween('v.fecha_orden', [$r[0], $r[1]]);
                }
            });
        }

        // Filtro Empresa (considerando homologación de razón social)
        if (!empty($filtros['empresa'])) {
            $values = is_array($filtros['empresa']) ? $filtros['empresa'] : array_filter(explode(',', $filtros['empresa']));
            if (!empty($values)) {
                if (in_array('INDUAMERICA COMERCIAL SAC', $values) && !in_array('INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA', $values)) {
                    $values[] = 'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA';
                }
                $query->whereIn('v.empresa', $values);
            }
        }

        // Filtro Centro
        if (!empty($filtros['centro'])) {
            $values = is_array($filtros['centro']) ? $filtros['centro'] : array_filter(explode(',', $filtros['centro']));
            if (!empty($values)) {
                $query->whereIn('v.centro', $values);
            }
        }

        // Filtro Canal
        if (!empty($filtros['canal'])) {
            $values = is_array($filtros['canal']) ? $filtros['canal'] : array_filter(explode(',', $filtros['canal']));
            if (!empty($values)) {
                $query->whereIn('v.canal', $values);
            }
        }

        // Filtro Tipo Cliente (TIPOCLIENTE)
        if (!empty($filtros['tipo_cliente'])) {
            $values = is_array($filtros['tipo_cliente']) ? $filtros['tipo_cliente'] : array_filter(explode(',', $filtros['tipo_cliente']));
            if (!empty($values)) {
                $query->whereIn('v.tipo_cliente', $values);
            }
        }

        // Filtro SubFamilia
        if (!empty($filtros['sub_familia'])) {
            $values = is_array($filtros['sub_familia']) ? $filtros['sub_familia'] : array_filter(explode(',', $filtros['sub_familia']));
            if (!empty($values)) {
                $query->whereIn('v.sub_familia', $values);
            }
        }

        // Filtro Tipo de Producto (desde catálogo productos, ej. PRODUCTO TERMINADO)
        if (!empty($filtros['tipo'])) {
            $values = is_array($filtros['tipo']) ? $filtros['tipo'] : array_filter(explode(',', $filtros['tipo']));
            if (!empty($values)) {
                $query->join('productos as prod', 'prod.nombre', '=', 'v.nombre_producto')
                    ->whereIn('prod.tipo', $values);
            }
        }

        return $query;
    }

    /**
     * Función VENTA que replica la transformación de Power Query:
     * - Une BaseDatos con Consolidado_Ventas por OrdenProducto
     * - Agrupa por dimensiones y calcula CantProd, TotalVenta, PrecioVenta, Pre Unt
     * - Calcula DescAplicado, Total Neto y PreVenNeto
     *
     * @param array $filtros
     * @return \Illuminate\Database\Query\Builder
     */
    public function venta($filtros = [])
    {
        $consolidadoSub = $this->consolidadoVentas($filtros);

        $query = $this->baseDatos()
            ->leftJoinSub($consolidadoSub, 'cv', function ($join) {
                $join->on('v.orden', '=', 'cv.orden')
                     ->on('v.nombre_producto', '=', 'cv.nombre_producto');
            });

        // Aplicar filtros dinámicos (usando índice en fecha_orden para coincidir con modelo Excel)
        $rangos = $this->construirRangosFecha($filtros);
        if (!empty($rangos)) {
            $query->where(function ($q) use ($rangos) {
                foreach ($rangos as $r) {
                    $q->orWhereBetween('v.fecha_orden', [$r[0], $r[1]]);
                }
            });
        }

        if (!empty($filtros['empresa'])) {
            $values = is_array($filtros['empresa']) ? $filtros['empresa'] : array_filter(explode(',', $filtros['empresa']));
            if (!empty($values)) {
                if (in_array('INDUAMERICA COMERCIAL SAC', $values) && !in_array('INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA', $values)) {
                    $values[] = 'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA';
                }
                $query->whereIn('v.empresa', $values);
            }
        }

        if (!empty($filtros['centro'])) {
            $values = is_array($filtros['centro']) ? $filtros['centro'] : array_filter(explode(',', $filtros['centro']));
            if (!empty($values)) {
                $query->whereIn('v.centro', $values);
            }
        }

        if (!empty($filtros['canal'])) {
            $values = is_array($filtros['canal']) ? $filtros['canal'] : array_filter(explode(',', $filtros['canal']));
            if (!empty($values)) {
                $query->whereIn('v.canal', $values);
            }
        }

        if (!empty($filtros['tipo_cliente'])) {
            $values = is_array($filtros['tipo_cliente']) ? $filtros['tipo_cliente'] : array_filter(explode(',', $filtros['tipo_cliente']));
            if (!empty($values)) {
                $query->whereIn('v.tipo_cliente', $values);
            }
        }

        return $query->select([
            'v.empresa as Empresa',
            'v.centro as Centro',
            'v.fecha as Fecha',
            'v.orden as Orden',
            'v.cliente as Cliente',
            'v.sub_canal as SubCanal',
            'v.familia as Familia',
            'v.nombre_producto as NombreProducto',
            DB::raw("CONCAT(v.orden, v.nombre_producto) as \"OrdenProducto\""),
            'v.tipo_cliente as TIPOCLIENTE',
            'v.canal as Canal',
            'v.tipo_descuento as TipoDescuento',
            DB::raw("d.total as \"Desc.Maestro\""),
            'v.cantidad_descuento as CantidadDescuento',
            DB::raw('SUM(COALESCE(v.cantidad_producto, 0)) as "CantProd"'),
            DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as "CantProd_50kg"'),
            DB::raw('SUM(COALESCE(v.subtotal, 0)) as "TotalVenta"'),
            DB::raw('AVG(COALESCE(v.precio_venta, 0)) as "PrecioVenta"'),
            DB::raw('COALESCE(AVG(cv.pre_unt), 0) as "Pre Unt"'),
            // DescAplicado
            DB::raw("CASE 
                WHEN v.familia = 'ARROZ BLANCO' THEN
                    CASE 
                        WHEN v.canal = 'EXPORTACION' THEN 0
                        WHEN v.tipo_descuento = '%' THEN COALESCE(v.cantidad_descuento, 0) + 3.85
                        ELSE COALESCE(d.total, 3.85)
                    END
                ELSE 0
            END as \"DescAplicado\""),
            // Total Neto
            DB::raw("CASE 
                WHEN COALESCE(AVG(cv.pre_unt), 0) = 0 THEN 0
                WHEN v.tipo_descuento = 'S/' THEN (AVG(COALESCE(v.precio_venta, 0)) * (1 - 0.0385)) * SUM(COALESCE(v.cantidad_producto, 0))
                WHEN (CASE 
                        WHEN v.familia = 'ARROZ BLANCO' THEN
                            CASE 
                                WHEN v.canal = 'EXPORTACION' THEN 0
                                WHEN v.tipo_descuento = '%' THEN COALESCE(v.cantidad_descuento, 0) + 3.85
                                ELSE COALESCE(d.total, 3.85)
                            END
                        ELSE 0
                    END) / 100.0 = 0 THEN AVG(COALESCE(v.precio_venta, 0)) * SUM(COALESCE(v.cantidad_producto, 0))
                ELSE ((1 - (CASE 
                        WHEN v.familia = 'ARROZ BLANCO' THEN
                            CASE 
                                WHEN v.canal = 'EXPORTACION' THEN 0
                                WHEN v.tipo_descuento = '%' THEN COALESCE(v.cantidad_descuento, 0) + 3.85
                                ELSE COALESCE(d.total, 3.85)
                            END
                        ELSE 0
                    END) / 100.0) * COALESCE(AVG(cv.pre_unt), 0)) * SUM(COALESCE(v.cantidad_producto, 0))
            END as \"Total Neto\""),
            // PreVenNeto
            DB::raw("CASE 
                WHEN SUM(COALESCE(v.cantidad_producto, 0)) > 0 THEN
                    (CASE 
                        WHEN COALESCE(AVG(cv.pre_unt), 0) = 0 THEN 0
                        WHEN v.tipo_descuento = 'S/' THEN (AVG(COALESCE(v.precio_venta, 0)) * (1 - 0.0385)) * SUM(COALESCE(v.cantidad_producto, 0))
                        WHEN (CASE 
                                WHEN v.familia = 'ARROZ BLANCO' THEN
                                    CASE 
                                        WHEN v.canal = 'EXPORTACION' THEN 0
                                        WHEN v.tipo_descuento = '%' THEN COALESCE(v.cantidad_descuento, 0) + 3.85
                                        ELSE COALESCE(d.total, 3.85)
                                    END
                                ELSE 0
                            END) / 100.0 = 0 THEN AVG(COALESCE(v.precio_venta, 0)) * SUM(COALESCE(v.cantidad_producto, 0))
                        ELSE ((1 - (CASE 
                                WHEN v.familia = 'ARROZ BLANCO' THEN
                                    CASE 
                                        WHEN v.canal = 'EXPORTACION' THEN 0
                                        WHEN v.tipo_descuento = '%' THEN COALESCE(v.cantidad_descuento, 0) + 3.85
                                        ELSE COALESCE(d.total, 3.85)
                                    END
                                ELSE 0
                            END) / 100.0) * COALESCE(AVG(cv.pre_unt), 0)) * SUM(COALESCE(v.cantidad_producto, 0))
                    END) / SUM(COALESCE(v.cantidad_producto, 0))
                ELSE 0
            END as \"PreVenNeto\"")
        ])
        ->groupBy([
            'v.empresa',
            'v.centro',
            'v.fecha',
            'v.orden',
            'v.cliente',
            'v.sub_canal',
            'v.familia',
            'v.nombre_producto',
            'v.tipo_cliente',
            'v.canal',
            'v.tipo_descuento',
            'v.cantidad_descuento',
            'd.total'
        ]);
    }

    /**
     * Subconsulta DetalleSalidaProducto agrupada por orden_salida y nombre_producto
     * para obtener CantProd y CantProdKg (kilos por unidad de producto):
     *
     * @param array $filtros
     * @return \Illuminate\Database\Query\Builder
     */
    public function detalleSalidaProducto($filtros = [])
    {
        $query = DB::table('venta_arroz_costeada as v')
            ->where(function ($q) {
                $q->whereNull('v.fecha_orden')
                  ->orWhere('v.fecha_orden', '<>', '1900-01-01');
            })
            ->whereIn('v.empresa', [
                'INDUAMERICA COMERCIAL SAC',
                'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA',
                'INDUAMERICA INTERNACIONAL S.A.C.',
                'INDUSTRIA ARROCERA DE AMERICA SAC'
            ])
            ->whereNotNull('v.orden_salida')
            ->whereRaw("TRIM(v.orden_salida) <> ''");

        $rangos = $this->construirRangosFecha($filtros);
        if (!empty($rangos)) {
            $query->where(function ($q) use ($rangos) {
                foreach ($rangos as $r) {
                    $inicio = date('Y-m-d', strtotime($r[0] . ' -15 days'));
                    $fin = date('Y-m-d', strtotime($r[1] . ' +15 days'));
                    $q->orWhereBetween('v.fecha_orden', [$inicio, $fin]);
                }
            });
        }

        return $query->select([
                'v.orden_salida as orden_1',
                'v.nombre_producto',
                DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as cant_prod'),
                DB::raw('SUM(COALESCE(v.peso_kilogramos, 0)) as cant_prod_kg')
            ])
            ->groupBy('v.orden_salida', 'v.nombre_producto');
    }

    /**
     * Subconsulta TServiciokg que calcula el costo de servicio/flete por kg para cada orden de salida (nro_orden):
     * - Origen: servicio_orden_oi_os (movimiento = 'SALIDA POR VENTAS') y contrato_transporte_carga
     * - Calcula peso_kg asociado a cada CTC y luego t_serv_x_kg = total / peso_kg
     * - Agrupa por nro_orden y suma servicio_x_kg
     *
     * @param array $filtros
     * @return \Illuminate\Database\Query\Builder
     */
    public function tServiciokg($filtros = [])
    {
        $rangos = $this->construirRangosFecha($filtros);
        $dateCondRvs = '';
        $dateCondDg = '';
        $dateCondCtc = '';

        if (!empty($rangos)) {
            $partsRvs = [];
            $partsDg = [];
            $partsCtc = [];
            foreach ($rangos as $r) {
                $inicio = date('Y-m-d', strtotime($r[0] . ' -15 days'));
                $fin = date('Y-m-d', strtotime($r[1] . ' +15 days'));
                $partsRvs[] = "v.fecha_orden BETWEEN '{$inicio}' AND '{$fin}'";
                $partsDg[] = "s.fec_doc BETWEEN '{$inicio}' AND '{$fin}'";
                $partsCtc[] = "c.fecha BETWEEN '{$inicio}' AND '{$fin}'";
            }
            $dateCondRvs = 'AND (' . implode(' OR ', $partsRvs) . ')';
            $dateCondDg = 'AND (' . implode(' OR ', $partsDg) . ')';
            $dateCondCtc = 'AND (' . implode(' OR ', $partsCtc) . ')';
        }

        $sql = "
            WITH rvs AS (
                SELECT 
                    v.orden_salida as orden_1, 
                    SUM(COALESCE(v.peso_kilogramos, 0)) as peso_os_kg
                FROM venta_arroz_costeada v
                WHERE (v.fecha_orden IS NULL OR v.fecha_orden <> '1900-01-01')
                  AND v.empresa IN (
                      'INDUAMERICA COMERCIAL SAC',
                      'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA',
                      'INDUAMERICA INTERNACIONAL S.A.C.',
                      'INDUSTRIA ARROCERA DE AMERICA SAC'
                  )
                  AND v.orden_salida IS NOT NULL AND TRIM(v.orden_salida) <> ''
                  {$dateCondRvs}
                GROUP BY v.orden_salida
            ),
            dg AS (
                SELECT 
                    s.empresa,
                    s.centro,
                    s.nro_orden,
                    s.documento,
                    s.fec_doc as fecha,
                    s.proveedor,
                    s.total,
                    s.estado_doc_contable as estado,
                    CONCAT(s.serie_doc, '-', s.nro_doc) as nro_ctc
                FROM servicio_orden_oi_os s
                WHERE s.movimiento = 'SALIDA POR VENTAS'
                  {$dateCondDg}

                UNION ALL

                SELECT 
                    c.empresa,
                    c.centro,
                    c.os as nro_orden,
                    'CONTRATO DE TRANSPORTE DE CARGA' as documento,
                    c.fecha as fecha,
                    c.transportista as proveedor,
                    c.importe as total,
                    c.estado as estado,
                    c.nro_ctc as nro_ctc
                FROM contrato_transporte_carga c
                WHERE c.os IS NOT NULL AND TRIM(c.os) <> ''
                  AND UPPER(TRIM(c.estado)) <> 'EXTORNADO'
                  {$dateCondCtc}
            ),
            limpieza AS (
                SELECT DISTINCT empresa, centro, fecha, nro_ctc, documento, proveedor, nro_orden
                FROM dg
            ),
            g2kg AS (
                SELECT 
                    l.empresa, l.centro, l.fecha, l.nro_ctc, l.documento, l.proveedor,
                    SUM(COALESCE(rvs.peso_os_kg, 0)) as peso_kg
                FROM limpieza l
                LEFT JOIN rvs ON l.nro_orden = rvs.orden_1
                GROUP BY l.empresa, l.centro, l.fecha, l.nro_ctc, l.documento, l.proveedor
            ),
            dg_dist AS (
                SELECT DISTINCT empresa, centro, fecha, nro_ctc, documento, proveedor, total, estado
                FROM dg
                WHERE total IS NOT NULL
            ),
            g3 AS (
                SELECT 
                    d.empresa, d.centro, d.nro_ctc, d.documento, d.proveedor,
                    CASE 
                        WHEN d.estado = 'EXTORNADO' THEN 0
                        WHEN COALESCE(k.peso_kg, 0) = 0 THEN 0
                        ELSE d.total / k.peso_kg
                    END as t_serv_x_kg
                FROM dg_dist d
                LEFT JOIN g2kg k ON d.empresa = k.empresa 
                                AND d.centro = k.centro 
                                AND d.nro_ctc = k.nro_ctc 
                                AND d.documento = k.documento 
                                AND d.proveedor = k.proveedor
            ),
            src_dist AS (
                SELECT DISTINCT empresa, centro, nro_ctc, proveedor, documento, nro_orden
                FROM dg
                WHERE nro_orden IS NOT NULL AND TRIM(nro_orden) <> ''
            ),
            ts_calculado AS (
                SELECT 
                    s.nro_orden,
                    SUM(COALESCE(g.t_serv_x_kg, 0)) as servicio_x_kg
                FROM src_dist s
                LEFT JOIN g3 g ON s.empresa = g.empresa
                              AND s.centro = g.centro
                              AND s.nro_ctc = g.nro_ctc
                              AND s.proveedor = g.proveedor
                              AND s.documento = g.documento
                GROUP BY s.nro_orden
            )
            SELECT 
                tc.nro_orden,
                tc.servicio_x_kg
            FROM ts_calculado tc
        ";

        return DB::query()->fromRaw("({$sql}) as ts");
    }

    /**
     * Datos agrupados para el reporte Margen Marca Mercado:
     * - Jerarquía: tipo_mercado -> clase -> marca -> nombre_producto
     * - Métricas: Cant 50kg, Cant Unidades, Total Venta, Venta Neta, Costo Extendido, Gastos de Venta (fletes/servicios), Comisiones
     */
    public function margenMarcaMercadoData($filtros = [])
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);
        $ventaSub = $this->venta($filtros);
        $tsSub = $this->tServiciokg($filtros);
        $dspSub = $this->detalleSalidaProducto($filtros);

        return $this->salida($filtros)
            ->whereNotNull('v.nombre_producto')
            ->whereNotNull('v.fecha')
            ->leftJoin('canales_venta as cv_tipo', function ($join) {
                $join->on(DB::raw("REGEXP_REPLACE(TRIM(UPPER(v.canal)), '\s+', ' ', 'g')"), '=', DB::raw("TRIM(UPPER(cv_tipo.canal_venta))"));
            })
            ->leftJoinSub($ventaSub, 'vt', function ($join) {
                $join->on('v.orden', '=', 'vt.Orden')
                     ->on('v.nombre_producto', '=', 'vt.NombreProducto');
            })
            ->leftJoinSub($tsSub, 'ts', function ($join) {
                $join->on('v.orden_salida', '=', 'ts.nro_orden');
            })
            ->leftJoinSub($dspSub, 'dsp', function ($join) {
                $join->on('v.orden_salida', '=', 'dsp.orden_1')
                     ->on('v.nombre_producto', '=', 'dsp.nombre_producto');
            })
            ->select([
                DB::raw("COALESCE(cv_tipo.tipo_mercado, 'TRADICIONAL') as tipo_mercado"),
                DB::raw("COALESCE(NULLIF(TRIM(prod.clase), ''), 'SIN CLASE') as clase"),
                DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA') as marca"),
                'v.nombre_producto',
                DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                DB::raw('SUM(COALESCE(v.costo_extendido, 0)) as total_costo'),
                DB::raw('SUM(COALESCE(ts.servicio_x_kg, 0) * (CASE WHEN COALESCE(dsp.cant_prod, 0) > 0 THEN dsp.cant_prod_kg / dsp.cant_prod ELSE 0 END) * COALESCE(v.cantidad_producto2, 0)) as total_gast_venta'),
                DB::raw('SUM(COALESCE(v.comision, 0)) as total_comision')
            ])
            ->groupBy([
                DB::raw("COALESCE(cv_tipo.tipo_mercado, 'TRADICIONAL')"),
                DB::raw("COALESCE(NULLIF(TRIM(prod.clase), ''), 'SIN CLASE')"),
                DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA')"),
                'v.nombre_producto'
            ])
            ->orderBy('tipo_mercado', 'asc')
            ->orderBy('clase', 'asc')
            ->orderBy('marca', 'asc')
            ->orderBy('v.nombre_producto', 'asc')
            ->get();
    }

    /**
     * Datos agrupados para el reporte Precio Promedio (matriz mensual):
     * Retorna agregaciones por:
     * 1. Sub Familia: tipo_mercado -> sub_familia -> mes
     * 2. Calidad: tipo_mercado -> calidad -> mes
     */
    public function precioPromedioData($filtros = [])
    {
        $ventaSub = $this->venta($filtros);

        // Agrupación por SubFamilia (TIPO MERCADO -> Sub Familia desde prod.sub_familia como en Excel)
        $porSubFamilia = $this->salida($filtros)
            ->whereNotNull('v.fecha_orden')
            ->leftJoin('productos as prod', 'prod.nombre', '=', 'v.nombre_producto')
            ->leftJoin('canales_venta as cv_tipo', function ($join) {
                $join->on(DB::raw("REGEXP_REPLACE(TRIM(UPPER(v.canal)), '\s+', ' ', 'g')"), '=', DB::raw("TRIM(UPPER(cv_tipo.canal_venta))"));
            })
            ->leftJoinSub($ventaSub, 'vt', function ($join) {
                $join->on('v.orden', '=', 'vt.Orden')
                     ->on('v.nombre_producto', '=', 'vt.NombreProducto');
            })
            ->select([
                DB::raw("COALESCE(cv_tipo.tipo_mercado, CASE WHEN UPPER(TRIM(v.canal)) = 'AUTOSERVICIOS' THEN 'MODERNO' ELSE 'TRADICIONAL' END) as tipo_mercado"),
                DB::raw("COALESCE(NULLIF(TRIM(prod.sub_familia), ''), NULLIF(TRIM(v.sub_familia), ''), 'OTRO') as sub_familia"),
                DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer as mes'),
                DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg')
            ])
            ->groupBy([
                DB::raw("COALESCE(cv_tipo.tipo_mercado, CASE WHEN UPPER(TRIM(v.canal)) = 'AUTOSERVICIOS' THEN 'MODERNO' ELSE 'TRADICIONAL' END)"),
                DB::raw("COALESCE(NULLIF(TRIM(prod.sub_familia), ''), NULLIF(TRIM(v.sub_familia), ''), 'OTRO')"),
                DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer')
            ])
            ->orderBy('tipo_mercado', 'asc')
            ->orderBy('sub_familia', 'asc')
            ->orderBy('mes', 'asc')
            ->get();

        // Agrupación por Calidad (TIPO MERCADO -> Calidad desde prod.calidad como en Excel)
        $porCalidad = $this->salida($filtros)
            ->whereNotNull('v.fecha_orden')
            ->leftJoin('productos as prod', 'prod.nombre', '=', 'v.nombre_producto')
            ->leftJoin('canales_venta as cv_tipo', function ($join) {
                $join->on(DB::raw("REGEXP_REPLACE(TRIM(UPPER(v.canal)), '\s+', ' ', 'g')"), '=', DB::raw("TRIM(UPPER(cv_tipo.canal_venta))"));
            })
            ->leftJoinSub($ventaSub, 'vt', function ($join) {
                $join->on('v.orden', '=', 'vt.Orden')
                     ->on('v.nombre_producto', '=', 'vt.NombreProducto');
            })
            ->select([
                DB::raw("COALESCE(cv_tipo.tipo_mercado, CASE WHEN UPPER(TRIM(v.canal)) = 'AUTOSERVICIOS' THEN 'MODERNO' ELSE 'TRADICIONAL' END) as tipo_mercado"),
                DB::raw("COALESCE(NULLIF(TRIM(prod.calidad), ''), 'OTRO') as calidad"),
                DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer as mes'),
                DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg')
            ])
            ->groupBy([
                DB::raw("COALESCE(cv_tipo.tipo_mercado, CASE WHEN UPPER(TRIM(v.canal)) = 'AUTOSERVICIOS' THEN 'MODERNO' ELSE 'TRADICIONAL' END)"),
                DB::raw("COALESCE(NULLIF(TRIM(prod.calidad), ''), 'OTRO')"),
                DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer')
            ])
            ->orderBy('tipo_mercado', 'asc')
            ->orderBy('calidad', 'asc')
            ->orderBy('mes', 'asc')
            ->get();

        return compact('porSubFamilia', 'porCalidad');
    }

    /**
     * Datos agrupados para el reporte Margen Marca:
     * - Jerarquía: marca -> nombre_producto
     * - Métricas: Cant 50kg, Cant Unidades, Total Venta, Venta Neta, Costo Extendido, Gastos de Venta (fletes/servicios), Comisiones
     */
    public function margenMarcaData($filtros = [])
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);
        $ventaSub = $this->venta($filtros);
        $tsSub = $this->tServiciokg($filtros);
        $dspSub = $this->detalleSalidaProducto($filtros);

        return $this->salida($filtros)
            ->whereNotNull('v.nombre_producto')
            ->whereNotNull('v.fecha')
            ->leftJoinSub($ventaSub, 'vt', function ($join) {
                $join->on('v.orden', '=', 'vt.Orden')
                     ->on('v.nombre_producto', '=', 'vt.NombreProducto');
            })
            ->leftJoinSub($tsSub, 'ts', function ($join) {
                $join->on('v.orden_salida', '=', 'ts.nro_orden');
            })
            ->leftJoinSub($dspSub, 'dsp', function ($join) {
                $join->on('v.orden_salida', '=', 'dsp.orden_1')
                     ->on('v.nombre_producto', '=', 'dsp.nombre_producto');
            })
            ->select([
                DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA') as marca"),
                'v.nombre_producto',
                DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                DB::raw('SUM(COALESCE(v.costo_extendido, 0)) as total_costo'),
                DB::raw('SUM(COALESCE(ts.servicio_x_kg, 0) * (CASE WHEN COALESCE(dsp.cant_prod, 0) > 0 THEN dsp.cant_prod_kg / dsp.cant_prod ELSE 0 END) * COALESCE(v.cantidad_producto2, 0)) as total_gast_venta'),
                DB::raw('SUM(COALESCE(v.comision, 0)) as total_comision')
            ])
            ->groupBy([
                DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA')"),
                'v.nombre_producto'
            ])
            ->orderBy('marca', 'asc')
            ->orderBy('v.nombre_producto', 'asc')
            ->get();
    }

    /**
     * Datos agrupados para el reporte Precio-Costo:
     * - Jerarquía: peso (presentación en kg) -> marca -> nombre_producto
     * - Métricas: Cant 50kg, Cant Unidades, Total Venta, Venta Neta, Costo Extendido, Gastos de Venta, Comisiones
     */
    public function precioCostoData($filtros = [])
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);
        $ventaSub = $this->venta($filtros);
        $tsSub = $this->tServiciokg($filtros);
        $dspSub = $this->detalleSalidaProducto($filtros);

        return $this->salida($filtros)
            ->whereNotNull('v.nombre_producto')
            ->whereNotNull('v.fecha')
            ->leftJoinSub($ventaSub, 'vt', function ($join) {
                $join->on('v.orden', '=', 'vt.Orden')
                     ->on('v.nombre_producto', '=', 'vt.NombreProducto');
            })
            ->leftJoinSub($tsSub, 'ts', function ($join) {
                $join->on('v.orden_salida', '=', 'ts.nro_orden');
            })
            ->leftJoinSub($dspSub, 'dsp', function ($join) {
                $join->on('v.orden_salida', '=', 'dsp.orden_1')
                     ->on('v.nombre_producto', '=', 'dsp.nombre_producto');
            })
            ->select([
                DB::raw("COALESCE(NULLIF(TRIM(prod.peso::text), ''), '0') as peso"),
                DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA') as marca"),
                'v.nombre_producto',
                DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                DB::raw('SUM(COALESCE(v.costo_extendido, 0)) as total_costo'),
                DB::raw('SUM(COALESCE(ts.servicio_x_kg, 0) * (CASE WHEN COALESCE(dsp.cant_prod, 0) > 0 THEN dsp.cant_prod_kg / dsp.cant_prod ELSE 0 END) * COALESCE(v.cantidad_producto2, 0)) as total_gast_venta'),
                DB::raw('SUM(COALESCE(v.comision, 0)) as total_comision')
            ])
            ->groupBy([
                DB::raw("COALESCE(NULLIF(TRIM(prod.peso::text), ''), '0')"),
                DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA')"),
                'v.nombre_producto'
            ])
            ->orderByRaw("COALESCE(NULLIF(TRIM(prod.peso::text), ''), '0')::numeric asc")
            ->orderBy('marca', 'asc')
            ->orderBy('v.nombre_producto', 'asc')
            ->get();
    }

    /**
     * Datos agrupados para el reporte Margen01:
     * Puede retornar una sección específica ('zona', 'canal', 'marca') o las 3 si no se especifica.
     *
     * Cache: 5 minutos por combinación de filtros y sección para máxima velocidad.
     */
    public function margen01Data($filtros = [], $seccion = null)
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);

        // Clave de caché única por sección y combinación de filtros
        $cacheKey = 'margen01_' . ($seccion ?: 'all') . '_' . md5(json_encode($filtros));

        return Cache::remember($cacheKey, 300, function () use ($filtros, $seccion) {
            $ventaSub = $this->venta($filtros);
            $tsSub    = $this->tServiciokg($filtros);
            $dspSub   = $this->detalleSalidaProducto($filtros);

            $base = $this->salida($filtros)
                ->whereNotNull('v.nombre_producto')
                ->whereNotNull('v.fecha')
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on('v.orden', '=', 'vt.Orden')
                         ->on('v.nombre_producto', '=', 'vt.NombreProducto');
                })
                ->leftJoinSub($tsSub, 'ts', function ($join) {
                    $join->on('v.orden_salida', '=', 'ts.nro_orden');
                })
                ->leftJoinSub($dspSub, 'dsp', function ($join) {
                    $join->on('v.orden_salida', '=', 'dsp.orden_1')
                         ->on('v.nombre_producto', '=', 'dsp.nombre_producto');
                });

            $resultado = [];

            // 1. Por Zona (Centro)
            if (!$seccion || $seccion === 'zona') {
                $resultado['porZona'] = (clone $base)
                    ->select([
                        DB::raw("COALESCE(NULLIF(TRIM(v.centro), ''), 'SIN CENTRO') as zona"),
                        DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                        DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                        DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                        DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                        DB::raw('SUM(COALESCE(v.costo_extendido, 0)) as total_costo'),
                        DB::raw('SUM(COALESCE(ts.servicio_x_kg, 0) * (CASE WHEN COALESCE(dsp.cant_prod, 0) > 0 THEN dsp.cant_prod_kg / dsp.cant_prod ELSE 0 END) * COALESCE(v.cantidad_producto2, 0)) as total_gast_venta'),
                        DB::raw('SUM(COALESCE(v.comision, 0)) as total_comision')
                    ])
                    ->groupBy(DB::raw("COALESCE(NULLIF(TRIM(v.centro), ''), 'SIN CENTRO')"))
                    ->orderBy('zona', 'asc')
                    ->get();
            }

            // 2. Por Canal
            if (!$seccion || $seccion === 'canal') {
                $resultado['porCanal'] = (clone $base)
                    ->select([
                        DB::raw("COALESCE(NULLIF(TRIM(v.canal), ''), 'SIN CANAL') as canal"),
                        DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                        DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                        DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                        DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                        DB::raw('SUM(COALESCE(v.costo_extendido, 0)) as total_costo'),
                        DB::raw('SUM(COALESCE(ts.servicio_x_kg, 0) * (CASE WHEN COALESCE(dsp.cant_prod, 0) > 0 THEN dsp.cant_prod_kg / dsp.cant_prod ELSE 0 END) * COALESCE(v.cantidad_producto2, 0)) as total_gast_venta'),
                        DB::raw('SUM(COALESCE(v.comision, 0)) as total_comision')
                    ])
                    ->groupBy(DB::raw("COALESCE(NULLIF(TRIM(v.canal), ''), 'SIN CANAL')"))
                    ->orderBy('canal', 'asc')
                    ->get();
            }

            // 3. Por Marca y Producto
            if (!$seccion || $seccion === 'marca') {
                $resultado['porMarca'] = (clone $base)
                    ->select([
                        DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA') as marca"),
                        'v.nombre_producto',
                        DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                        DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                        DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                        DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                        DB::raw('SUM(COALESCE(v.costo_extendido, 0)) as total_costo'),
                        DB::raw('SUM(COALESCE(ts.servicio_x_kg, 0) * (CASE WHEN COALESCE(dsp.cant_prod, 0) > 0 THEN dsp.cant_prod_kg / dsp.cant_prod ELSE 0 END) * COALESCE(v.cantidad_producto2, 0)) as total_gast_venta'),
                        DB::raw('SUM(COALESCE(v.comision, 0)) as total_comision')
                    ])
                    ->groupBy([
                        DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA')"),
                        'v.nombre_producto'
                    ])
                    ->orderBy('marca', 'asc')
                    ->orderBy('v.nombre_producto', 'asc')
                    ->get();
            }

            return $resultado;
        });
    }

    /**
     * Datos agrupados para el reporte Margen Producto:
     * - Jerarquía: clase -> sub_familia -> peso -> nombre_producto
     * - Métricas: Cant 50kg, Cant Unidades, Total Venta, Venta Neta, Costo Extendido, Gastos de Venta, Comisiones
     */
    public function margenProductoData($filtros = [])
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);

        $cacheKey = 'mp_data_' . md5(json_encode($filtros));

        return Cache::remember($cacheKey, 300, function () use ($filtros) {
            $ventaSub = $this->venta($filtros);
            $tsSub = $this->tServiciokg($filtros);
            $dspSub = $this->detalleSalidaProducto($filtros);

            return $this->salida($filtros)
                ->whereNotNull('v.nombre_producto')
                ->whereNotNull('v.fecha')
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on('v.orden', '=', 'vt.Orden')
                         ->on('v.nombre_producto', '=', 'vt.NombreProducto');
                })
                ->leftJoinSub($tsSub, 'ts', function ($join) {
                    $join->on('v.orden_salida', '=', 'ts.nro_orden');
                })
                ->leftJoinSub($dspSub, 'dsp', function ($join) {
                    $join->on('v.orden_salida', '=', 'dsp.orden_1')
                         ->on('v.nombre_producto', '=', 'dsp.nombre_producto');
                })
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(prod.clase), ''), 'SIN CLASE') as clase"),
                    DB::raw("COALESCE(NULLIF(TRIM(v.sub_familia), ''), 'SIN SUBFAMILIA') as sub_familia"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.peso::text), ''), '0') as peso"),
                    'v.nombre_producto',
                    DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                    DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                    DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                    DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                    DB::raw('SUM(COALESCE(v.costo_extendido, 0)) as total_costo'),
                    DB::raw('SUM(COALESCE(ts.servicio_x_kg, 0) * (CASE WHEN COALESCE(dsp.cant_prod, 0) > 0 THEN dsp.cant_prod_kg / dsp.cant_prod ELSE 0 END) * COALESCE(v.cantidad_producto2, 0)) as total_gast_venta'),
                    DB::raw('SUM(COALESCE(v.comision, 0)) as total_comision')
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(prod.clase), ''), 'SIN CLASE')"),
                    DB::raw("COALESCE(NULLIF(TRIM(v.sub_familia), ''), 'SIN SUBFAMILIA')"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.peso::text), ''), '0')"),
                    'v.nombre_producto'
                ])
                ->orderBy('clase', 'asc')
                ->orderBy('sub_familia', 'asc')
                ->orderByRaw("COALESCE(NULLIF(TRIM(prod.peso::text), ''), '0')::numeric asc")
                ->orderBy('v.nombre_producto', 'asc')
                ->get();
        });
    }

    /**
     * Datos agrupados para el reporte Margen Presentación:
     * - Jerarquía: presentacion -> peso -> clase -> nombre_producto
     * - Métricas: Cant 50kg, Cant Unidades, Total Venta, Venta Neta, Costo Extendido, Gastos de Venta, Comisiones
     */
    public function margenPresentacionData($filtros = [])
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);
        $cacheKey = 'mpres_data_' . md5(json_encode($filtros));

        return Cache::remember($cacheKey, 300, function () use ($filtros) {
            $ventaSub = $this->venta($filtros);
            $tsSub = $this->tServiciokg($filtros);
            $dspSub = $this->detalleSalidaProducto($filtros);

            return $this->salida($filtros)
                ->whereNotNull('v.nombre_producto')
                ->whereNotNull('v.fecha')
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on('v.orden', '=', 'vt.Orden')
                         ->on('v.nombre_producto', '=', 'vt.NombreProducto');
                })
                ->leftJoinSub($tsSub, 'ts', function ($join) {
                    $join->on('v.orden_salida', '=', 'ts.nro_orden');
                })
                ->leftJoinSub($dspSub, 'dsp', function ($join) {
                    $join->on('v.orden_salida', '=', 'dsp.orden_1')
                         ->on('v.nombre_producto', '=', 'dsp.nombre_producto');
                })
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(prod.presentacion), ''), 'SIN PRESENTACION') as presentacion"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.peso::text), ''), '0') as peso"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.clase), ''), 'SIN CLASE') as clase"),
                    'v.nombre_producto',
                    DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                    DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                    DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                    DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                    DB::raw('SUM(COALESCE(v.costo_extendido, 0)) as total_costo'),
                    DB::raw('SUM(COALESCE(ts.servicio_x_kg, 0) * (CASE WHEN COALESCE(dsp.cant_prod, 0) > 0 THEN dsp.cant_prod_kg / dsp.cant_prod ELSE 0 END) * COALESCE(v.cantidad_producto2, 0)) as total_gast_venta'),
                    DB::raw('SUM(COALESCE(v.comision, 0)) as total_comision')
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(prod.presentacion), ''), 'SIN PRESENTACION')"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.peso::text), ''), '0')"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.clase), ''), 'SIN CLASE')"),
                    'v.nombre_producto'
                ])
                ->orderBy('presentacion', 'asc')
                ->orderByRaw("COALESCE(NULLIF(TRIM(prod.peso::text), ''), '0')::numeric asc")
                ->orderBy('clase', 'asc')
                ->orderBy('v.nombre_producto', 'asc')
                ->get();
        });
    }

    /**
     * Datos agrupados para el reporte Margen Cliente:
     * - Jerarquía: nombre_producto -> cliente
     * - Métricas: Cant 50kg, Total Venta, Cant Unidades, Gastos de Venta
     */
    public function margenClienteData($filtros = [])
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);
        $cacheKey = 'mcli_data_' . md5(json_encode($filtros));

        return Cache::remember($cacheKey, 300, function () use ($filtros) {
            $ventaSub = $this->venta($filtros);
            $tsSub = $this->tServiciokg($filtros);
            $dspSub = $this->detalleSalidaProducto($filtros);

            return $this->salida($filtros)
                ->whereNotNull('v.nombre_producto')
                ->whereNotNull('v.fecha')
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on('v.orden', '=', 'vt.Orden')
                         ->on('v.nombre_producto', '=', 'vt.NombreProducto');
                })
                ->leftJoinSub($tsSub, 'ts', function ($join) {
                    $join->on('v.orden_salida', '=', 'ts.nro_orden');
                })
                ->leftJoinSub($dspSub, 'dsp', function ($join) {
                    $join->on('v.orden_salida', '=', 'dsp.orden_1')
                         ->on('v.nombre_producto', '=', 'dsp.nombre_producto');
                })
                ->select([
                    'v.nombre_producto',
                    DB::raw("CASE WHEN v.cliente = 'SUPERMERCADOS PERUANOS SA' THEN 'SUPERMERCADOS PERUANOS S.A.' ELSE COALESCE(NULLIF(TRIM(v.cliente), ''), 'SIN CLIENTE') END as cliente"),
                    DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                    DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                    DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                    DB::raw('SUM(COALESCE(ts.servicio_x_kg, 0) * (CASE WHEN COALESCE(dsp.cant_prod, 0) > 0 THEN dsp.cant_prod_kg / dsp.cant_prod ELSE 0 END) * COALESCE(v.cantidad_producto2, 0)) as total_gast_venta')
                ])
                ->groupBy([
                    'v.nombre_producto',
                    DB::raw("CASE WHEN v.cliente = 'SUPERMERCADOS PERUANOS SA' THEN 'SUPERMERCADOS PERUANOS S.A.' ELSE COALESCE(NULLIF(TRIM(v.cliente), ''), 'SIN CLIENTE') END")
                ])
                ->orderBy('v.nombre_producto', 'asc')
                ->orderBy('cliente', 'asc')
                ->get();
        });
    }

    /**
     * Datos agrupados para el reporte Margen Jefe de Venta:
     * - Jerarquía: jefe_venta -> cliente -> nombre_producto
     * - Métricas: Cant 50kg, Cant Unidades, Total Venta, Venta Neta, Costo Extendido, Gastos de Venta, Comisiones
     */
    public function margenJefeVentaData($filtros = [])
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);
        $cacheKey = 'mjefe_data_' . md5(json_encode($filtros));

        return Cache::remember($cacheKey, 300, function () use ($filtros) {
            $ventaSub = $this->venta($filtros);
            $tsSub = $this->tServiciokg($filtros);
            $dspSub = $this->detalleSalidaProducto($filtros);

            return $this->salida($filtros)
                ->whereNotNull('v.nombre_producto')
                ->whereNotNull('v.fecha')
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on('v.orden', '=', 'vt.Orden')
                         ->on('v.nombre_producto', '=', 'vt.NombreProducto');
                })
                ->leftJoinSub($tsSub, 'ts', function ($join) {
                    $join->on('v.orden_salida', '=', 'ts.nro_orden');
                })
                ->leftJoinSub($dspSub, 'dsp', function ($join) {
                    $join->on('v.orden_salida', '=', 'dsp.orden_1')
                         ->on('v.nombre_producto', '=', 'dsp.nombre_producto');
                })
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(v.jefe_venta), ''), 'SIN JEFE VENTA') as jefe_venta"),
                    DB::raw("CASE WHEN v.cliente = 'SUPERMERCADOS PERUANOS SA' THEN 'SUPERMERCADOS PERUANOS S.A.' ELSE COALESCE(NULLIF(TRIM(v.cliente), ''), 'SIN CLIENTE') END as cliente"),
                    'v.nombre_producto',
                    DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                    DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                    DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                    DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                    DB::raw('SUM(COALESCE(v.costo_extendido, 0)) as total_costo'),
                    DB::raw('SUM(COALESCE(ts.servicio_x_kg, 0) * (CASE WHEN COALESCE(dsp.cant_prod, 0) > 0 THEN dsp.cant_prod_kg / dsp.cant_prod ELSE 0 END) * COALESCE(v.cantidad_producto2, 0)) as total_gast_venta'),
                    DB::raw('SUM(COALESCE(v.comision, 0)) as total_comision')
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(v.jefe_venta), ''), 'SIN JEFE VENTA')"),
                    DB::raw("CASE WHEN v.cliente = 'SUPERMERCADOS PERUANOS SA' THEN 'SUPERMERCADOS PERUANOS S.A.' ELSE COALESCE(NULLIF(TRIM(v.cliente), ''), 'SIN CLIENTE') END"),
                    'v.nombre_producto'
                ])
                ->orderBy('jefe_venta', 'asc')
                ->orderBy('cliente', 'asc')
                ->orderBy('v.nombre_producto', 'asc')
                ->get();
        });
    }

    /**
     * Datos agrupados para el reporte Resumen Margen:
     * - Agrupación por Mes (1 a 12)
     * - Métricas: Cant 50kg, Cant Unidades, Total Venta, Venta Neta, Costo Extendido, Gastos de Venta, Comisiones
     */
    public function resumenMargenData($filtros = [])
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);
        unset($filtros['mes']); // Resumen muestra todos los meses del año seleccionado
        $cacheKey = 'resmargen_data_' . md5(json_encode($filtros));

        return Cache::remember($cacheKey, 300, function () use ($filtros) {
            $ventaSub = $this->venta($filtros);
            $tsSub = $this->tServiciokg($filtros);
            $dspSub = $this->detalleSalidaProducto($filtros);

            return $this->salida($filtros)
                ->whereNotNull('v.nombre_producto')
                ->whereNotNull('v.fecha')
                ->whereNotNull('v.fecha_orden')
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on('v.orden', '=', 'vt.Orden')
                         ->on('v.nombre_producto', '=', 'vt.NombreProducto');
                })
                ->leftJoinSub($tsSub, 'ts', function ($join) {
                    $join->on('v.orden_salida', '=', 'ts.nro_orden');
                })
                ->leftJoinSub($dspSub, 'dsp', function ($join) {
                    $join->on('v.orden_salida', '=', 'dsp.orden_1')
                         ->on('v.nombre_producto', '=', 'dsp.nombre_producto');
                })
                ->select([
                    DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer as mes'),
                    DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                    DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                    DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta'),
                    DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                    DB::raw('SUM(COALESCE(v.costo_extendido, 0)) as total_costo'),
                    DB::raw('SUM(COALESCE(ts.servicio_x_kg, 0) * (CASE WHEN COALESCE(dsp.cant_prod, 0) > 0 THEN dsp.cant_prod_kg / dsp.cant_prod ELSE 0 END) * COALESCE(v.cantidad_producto2, 0)) as total_gast_venta'),
                    DB::raw('SUM(COALESCE(v.comision, 0)) as total_comision')
                ])
                ->groupBy([
                    DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer')
                ])
                ->orderBy('mes', 'asc')
                ->get();
        });
    }

    /**
     * Datos agrupados para el reporte Venta Marca Mes Bruto:
     * - Jerarquía: marca -> presentacion -> nombre_producto
     * - Eje Columnas: Mes (1 a 12)
     * - Métricas: Cant 50kg, Total Venta
     */
    public function ventaMarcaMesBrutoData($filtros = [])
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);
        unset($filtros['mes']); // Matriz muestra todos los meses
        $cacheKey = 'vmmb_data_' . md5(json_encode($filtros));

        return Cache::remember($cacheKey, 300, function () use ($filtros) {
            $ventaSub = $this->venta($filtros);

            return $this->salida($filtros)
                ->whereNotNull('v.nombre_producto')
                ->whereNotNull('v.fecha')
                ->whereNotNull('v.fecha_orden')
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on('v.orden', '=', 'vt.Orden')
                         ->on('v.nombre_producto', '=', 'vt.NombreProducto');
                })
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA') as marca"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.presentacion), ''), 'SIN PRESENTACION') as presentacion"),
                    'v.nombre_producto',
                    DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer as mes'),
                    DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                    DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta')
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA')"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.presentacion), ''), 'SIN PRESENTACION')"),
                    'v.nombre_producto',
                    DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer')
                ])
                ->orderBy('marca', 'asc')
                ->orderBy('presentacion', 'asc')
                ->orderBy('v.nombre_producto', 'asc')
                ->orderBy('mes', 'asc')
                ->get();
        });
    }

    /**
     * Datos agrupados para el reporte Venta Marca Mes Neto:
     * - Jerarquía: marca -> presentacion -> nombre_producto
     * - Eje Columnas: Mes (1 a 12)
     * - Métricas: Cant 50kg, Total Venta Neta
     */
    public function ventaMarcaMesNetoData($filtros = [])
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);
        unset($filtros['mes']);
        $cacheKey = 'vmmn_data_v2_' . md5(json_encode($filtros));

        return Cache::remember($cacheKey, 300, function () use ($filtros) {
            $ventaSub = $this->venta($filtros);

            return $this->salida($filtros)
                ->whereNotNull('v.nombre_producto')
                ->whereNotNull('v.fecha')
                ->whereNotNull('v.fecha_orden')
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on('v.orden', '=', 'vt.Orden')
                         ->on('v.nombre_producto', '=', 'vt.NombreProducto');
                })
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA') as marca"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.presentacion), ''), 'SIN PRESENTACION') as presentacion"),
                    'v.nombre_producto',
                    DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer as mes'),
                    DB::raw('SUM(COALESCE(v.cantidad_sacos_50kg, 0)) as total_50kg'),
                    DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta'),
                    DB::raw('SUM(COALESCE(vt."Pre Unt", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta')
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA')"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.presentacion), ''), 'SIN PRESENTACION')"),
                    'v.nombre_producto',
                    DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer')
                ])
                ->orderBy('marca', 'asc')
                ->orderBy('presentacion', 'asc')
                ->orderBy('v.nombre_producto', 'asc')
                ->orderBy('mes', 'asc')
                ->get();
        });
    }

    /**
     * Datos agrupados para el reporte Costo Histórico:
     * - Jerarquía: marca -> presentacion -> nombre_producto
     * - Eje Columnas: Mes (1 a 12)
     * - Métricas: Cant Unidades (prd), Costo Extendido (costo) -> Para calcular C Unt mensual y anual
     */
    public function costoHistoricoData($filtros = [])
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);
        unset($filtros['mes']);
        $cacheKey = 'costohist_data_' . md5(json_encode($filtros));

        return Cache::remember($cacheKey, 300, function () use ($filtros) {
            return $this->salida($filtros)
                ->whereNotNull('v.nombre_producto')
                ->whereNotNull('v.fecha')
                ->whereNotNull('v.fecha_orden')
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA') as marca"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.presentacion), ''), 'SIN PRESENTACION') as presentacion"),
                    'v.nombre_producto',
                    DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer as mes'),
                    DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                    DB::raw('SUM(COALESCE(v.costo_extendido, 0)) as total_costo')
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA')"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.presentacion), ''), 'SIN PRESENTACION')"),
                    'v.nombre_producto',
                    DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer')
                ])
                ->orderBy('marca', 'asc')
                ->orderBy('presentacion', 'asc')
                ->orderBy('v.nombre_producto', 'asc')
                ->orderBy('mes', 'asc')
                ->get();
        });
    }

    /**
     * Datos agrupados para el reporte Precio Neto Histórico:
     * - Jerarquía: marca -> presentacion -> nombre_producto
     * - Eje Columnas: Mes (1 a 12)
     * - Métricas: Cant Unidades (prd), Total Venta Neta -> Para calcular P Ven UntN mensual y anual
     */
    public function precioNetoHistoricoData($filtros = [])
    {
        $filtros = array_merge($filtros, ['tipo' => 'PRODUCTO TERMINADO']);
        unset($filtros['mes']);
        $cacheKey = 'precionetohist_data_' . md5(json_encode($filtros));

        return Cache::remember($cacheKey, 300, function () use ($filtros) {
            $ventaSub = $this->venta($filtros);

            return $this->salida($filtros)
                ->whereNotNull('v.nombre_producto')
                ->whereNotNull('v.fecha')
                ->whereNotNull('v.fecha_orden')
                ->leftJoinSub($ventaSub, 'vt', function ($join) {
                    $join->on('v.orden', '=', 'vt.Orden')
                         ->on('v.nombre_producto', '=', 'vt.NombreProducto');
                })
                ->select([
                    DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA') as marca"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.presentacion), ''), 'SIN PRESENTACION') as presentacion"),
                    'v.nombre_producto',
                    DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer as mes'),
                    DB::raw('SUM(COALESCE(v.cantidad_producto2, 0)) as total_prd'),
                    DB::raw('SUM(COALESCE(vt."PreVenNeto", 0) * COALESCE(v.cantidad_producto2, 0)) as total_venta_neta')
                ])
                ->groupBy([
                    DB::raw("COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA')"),
                    DB::raw("COALESCE(NULLIF(TRIM(prod.presentacion), ''), 'SIN PRESENTACION')"),
                    'v.nombre_producto',
                    DB::raw('EXTRACT(MONTH FROM v.fecha_orden)::integer')
                ])
                ->orderBy('marca', 'asc')
                ->orderBy('presentacion', 'asc')
                ->orderBy('v.nombre_producto', 'asc')
                ->orderBy('mes', 'asc')
                ->get();
        });
    }

    /**
     * Datos agrupados para el reporte Margen Pacas (Cascarilla y Pacas):
     * - Familia: CASCARAS y PACAS
     * - Agrupado por: nombre_producto
     * - Métricas: Cant 50kg, Cant Unidades, Total Venta, Venta Neta, Costo Extendido, Gastos de Venta, Comisiones
     */
    public function margenPacasData($filtros = [])
    {
        $cacheKey = 'mpacas_data_v3_' . md5(json_encode($filtros));

        return Cache::remember($cacheKey, 300, function () use ($filtros) {
            $salidaPacas = $this->salida($filtros)
                ->whereRaw("TRIM(UPPER(v.familia)) IN ('CASCARAS', 'PACAS')")
                ->whereNotNull('v.nombre_producto')
                ->whereNotNull('v.fecha')
                ->select([
                    'v.orden',
                    'v.orden_salida',
                    'v.nombre_producto',
                    'v.cantidad_sacos_50kg',
                    'v.cantidad_producto2',
                    'v.costo_extendido',
                    'v.comision'
                ])
                ->get();

            if ($salidaPacas->isEmpty()) {
                return collect([]);
            }

            $ordenes = $salidaPacas->pluck('orden')->unique()->filter()->values()->toArray();
            $ordenesSalida = $salidaPacas->pluck('orden_salida')->unique()->filter()->values()->toArray();

            // 1. Venta filtrada a las órdenes de pacas
            $ventaSub = $this->venta($filtros);
            if (!empty($ordenes)) {
                $ventaSub->whereIn('v.orden', $ordenes);
            }
            $ventaRows = $ventaSub->get();

            $vtMap = [];
            foreach ($ventaRows as $row) {
                $vtMap[$row->Orden . '_' . $row->NombreProducto] = [
                    'pre_unt' => (float)$row->{'Pre Unt'},
                    'pre_ven_neto' => (float)$row->PreVenNeto
                ];
            }

            // 2. TS filtrado a las órdenes de salida de pacas
            $tsSub = $this->tServiciokg($filtros);
            if (!empty($ordenesSalida)) {
                $tsSub->whereIn('ts.nro_orden', $ordenesSalida);
            }
            $tsRows = $tsSub->get();
            $tsMap = [];
            foreach ($tsRows as $row) {
                $tsMap[$row->nro_orden] = (float)$row->servicio_x_kg;
            }

            // 3. DSP filtrado a las órdenes de salida de pacas
            $dspSub = $this->detalleSalidaProducto($filtros);
            if (!empty($ordenesSalida)) {
                $dspSub->whereIn('v.orden_salida', $ordenesSalida);
            }
            $dspRows = $dspSub->get();
            $dspMap = [];
            foreach ($dspRows as $row) {
                $dspMap[$row->orden_1 . '_' . $row->nombre_producto] = [
                    'cant_prod' => (float)$row->cant_prod,
                    'cant_prod_kg' => (float)$row->cant_prod_kg
                ];
            }

            // 4. Agrupación precisa en memoria
            $grouped = [];
            foreach ($salidaPacas as $row) {
                $prod = $row->nombre_producto;
                if (!isset($grouped[$prod])) {
                    $grouped[$prod] = (object)[
                        'nombre_producto' => $prod,
                        'total_50kg' => 0.0,
                        'total_prd' => 0.0,
                        'total_venta' => 0.0,
                        'total_venta_neta' => 0.0,
                        'total_costo' => 0.0,
                        'total_gast_venta' => 0.0,
                        'total_comision' => 0.0
                    ];
                }

                $vol50 = (float)($row->cantidad_sacos_50kg ?? 0);
                $prd = (float)($row->cantidad_producto2 ?? 0);
                $costo = (float)($row->costo_extendido ?? 0);
                $com = (float)($row->comision ?? 0);

                $vtKey = $row->orden . '_' . $row->nombre_producto;
                $vt = $vtMap[$vtKey] ?? ['pre_unt' => 0.0, 'pre_ven_neto' => 0.0];
                $preUnt = $vt['pre_unt'];
                $preNeto = $vt['pre_ven_neto'];

                $venta = $preUnt * $prd;
                $ventaNeta = $preNeto * $prd;

                $tsServ = $tsMap[$row->orden_salida] ?? 0.0;
                $dspKey = $row->orden_salida . '_' . $row->nombre_producto;
                $dsp = $dspMap[$dspKey] ?? ['cant_prod' => 0.0, 'cant_prod_kg' => 0.0];

                $factorKg = $dsp['cant_prod'] > 0 ? ($dsp['cant_prod_kg'] / $dsp['cant_prod']) : 0.0;
                $gastVenta = $tsServ * $factorKg * $prd;

                $grouped[$prod]->total_50kg += $vol50;
                $grouped[$prod]->total_prd += $prd;
                $grouped[$prod]->total_venta += $venta;
                $grouped[$prod]->total_venta_neta += $ventaNeta;
                $grouped[$prod]->total_costo += $costo;
                $grouped[$prod]->total_gast_venta += $gastVenta;
                $grouped[$prod]->total_comision += $com;
            }

            return collect(array_values($grouped))->sortBy('nombre_producto')->values();
        });
    }
}

