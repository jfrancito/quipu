<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RefreshQuipuAiViewCommand extends Command
{
    protected $signature = 'quipu:refresh-ai-view {--rebuild : Drop and recreate the materialized view and indexes}';
    protected $description = 'Crea o refresca la vista materializada oficial mv_quipu_ventas_gerencia para el Asistente Inteligente QUIPU';

    public function handle(): int
    {
        $start = microtime(true);
        $rebuild = (bool) $this->option('rebuild');

        DB::statement('SET statement_timeout = 300000'); // 5 min para build/refresh

        $exists = DB::selectOne("
            SELECT matviewname
            FROM pg_matviews
            WHERE schemaname = 'public' AND matviewname = 'mv_quipu_ventas_gerencia'
        ");

        if ($rebuild || !$exists) {
            $this->info('Construyendo vista materializada public.mv_quipu_ventas_gerencia...');
            DB::statement('DROP MATERIALIZED VIEW IF EXISTS public.mv_quipu_ventas_gerencia CASCADE');
            DB::statement($this->buildCreateSql());
            $this->createIndexes();
            $this->createMetadataTable();
        } else {
            $this->info('Refrescando CONCURRENTLY public.mv_quipu_ventas_gerencia...');
            try {
                DB::statement('REFRESH MATERIALIZED VIEW CONCURRENTLY public.mv_quipu_ventas_gerencia');
            } catch (\Throwable $e) {
                $this->warn('Refresh concurrente no disponible, ejecutando refresh estándar...');
                DB::statement('REFRESH MATERIALIZED VIEW public.mv_quipu_ventas_gerencia');
            }
            $this->createMetadataTable();
        }

        // Registrar timestamp de sincronización y limpiar caché del esquema IA
        $maxFecha = DB::table('mv_quipu_ventas_gerencia')->max('fecha_orden');
        $totalRows = DB::table('mv_quipu_ventas_gerencia')->count();

        DB::table('quipu_ai_sync_meta')->updateOrInsert(
            ['key' => 'mv_quipu_ventas_gerencia'],
            [
                'last_refreshed_at' => now(),
                'max_fecha_datos' => $maxFecha,
                'total_rows' => $totalRows,
            ]
        );

        Cache::forget('quipu_ai_catalog_context_v1');

        $elapsed = round(microtime(true) - $start, 2);
        $this->info("Vista mv_quipu_ventas_gerencia lista ({$totalRows} filas consolidadas, max fecha: {$maxFecha}) en {$elapsed}s.");

        return self::SUCCESS;
    }

    private function createMetadataTable(): void
    {
        DB::statement("
            CREATE TABLE IF NOT EXISTS public.quipu_ai_sync_meta (
                key VARCHAR(100) PRIMARY KEY,
                last_refreshed_at TIMESTAMP NULL,
                max_fecha_datos DATE NULL,
                total_rows BIGINT DEFAULT 0
            )
        ");
    }

    private function createIndexes(): void
    {
        $this->info('Creando índices de alta velocidad en mv_quipu_ventas_gerencia...');
        DB::statement('CREATE UNIQUE INDEX idx_mv_qvg_uid ON public.mv_quipu_ventas_gerencia (row_id)');
        DB::statement('CREATE INDEX idx_mv_qvg_anio_mes_tc ON public.mv_quipu_ventas_gerencia (anio, mes, tipo_cliente, tipo_producto)');
        DB::statement('CREATE INDEX idx_mv_qvg_fecha ON public.mv_quipu_ventas_gerencia (fecha_orden)');
        DB::statement('CREATE INDEX idx_mv_qvg_marca ON public.mv_quipu_ventas_gerencia (marca)');
        DB::statement('CREATE INDEX idx_mv_qvg_cliente ON public.mv_quipu_ventas_gerencia (cliente)');
        DB::statement('CREATE INDEX idx_mv_qvg_jefe ON public.mv_quipu_ventas_gerencia (jefe_venta)');
        DB::statement('CREATE INDEX idx_mv_qvg_empresa_canal ON public.mv_quipu_ventas_gerencia (empresa, canal, centro)');
    }

    private function buildCreateSql(): string
    {
        return <<<'SQL'
CREATE MATERIALIZED VIEW public.mv_quipu_ventas_gerencia AS
WITH desc_vig AS (
    SELECT
        cliente,
        nombre_producto,
        total,
        vigencia,
        COALESCE(
            LEAD(vigencia) OVER (PARTITION BY cliente, nombre_producto ORDER BY vigencia ASC),
            '9999-12-31'::date
        ) AS fecha_fin
    FROM public.descuento
),
consolidado_ventas AS (
    SELECT
        numero_orden AS orden,
        producto_nombre AS nombre_producto,
        CASE
            WHEN SUM(cantidad_unidades) > 0 THEN SUM(importe_total_con_igv) / SUM(cantidad_unidades)
            ELSE 0
        END AS pre_unt
    FROM public.venta_arroz_raw
    WHERE subfamilia_nombre IS NOT NULL
      AND empresa_nombre IN (
          'INDUAMERICA COMERCIAL SAC',
          'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA',
          'INDUAMERICA INTERNACIONAL S.A.C.'
      )
    GROUP BY numero_orden, producto_nombre
),
venta_calc AS (
    SELECT
        v.orden AS orden,
        v.nombre_producto AS nombre_producto,
        COALESCE(AVG(cv.pre_unt), 0) AS pre_unt,
        CASE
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
        END AS pre_ven_neto
    FROM public.venta_arroz_costeada v
    LEFT JOIN desc_vig d
        ON v.cliente = d.cliente
       AND v.nombre_producto = d.nombre_producto
       AND v.fecha >= d.vigencia
       AND v.fecha < d.fecha_fin
    LEFT JOIN consolidado_ventas cv
        ON v.orden = cv.orden
       AND v.nombre_producto = cv.nombre_producto
    WHERE (v.fecha_orden IS NULL OR v.fecha_orden <> '1900-01-01')
      AND v.empresa IN (
          'INDUAMERICA COMERCIAL SAC',
          'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA',
          'INDUAMERICA INTERNACIONAL S.A.C.',
          'INDUSTRIA ARROCERA DE AMERICA SAC'
      )
    GROUP BY
        v.empresa,
        v.centro,
        v.fecha,
        v.orden,
        v.cliente,
        v.sub_canal,
        v.familia,
        v.nombre_producto,
        v.tipo_cliente,
        v.canal,
        v.tipo_descuento,
        v.cantidad_descuento,
        d.total
),
detalle_salida_prod AS (
    SELECT
        v.orden_salida AS orden_1,
        v.nombre_producto,
        SUM(COALESCE(v.cantidad_producto2, 0)) AS cant_prod,
        SUM(COALESCE(v.peso_kilogramos, 0)) AS cant_prod_kg
    FROM public.venta_arroz_costeada v
    WHERE (v.fecha_orden IS NULL OR v.fecha_orden <> '1900-01-01')
      AND v.empresa IN (
          'INDUAMERICA COMERCIAL SAC',
          'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA',
          'INDUAMERICA INTERNACIONAL S.A.C.',
          'INDUSTRIA ARROCERA DE AMERICA SAC'
      )
      AND v.orden_salida IS NOT NULL
      AND TRIM(v.orden_salida) <> ''
    GROUP BY v.orden_salida, v.nombre_producto
),
rvs AS (
    SELECT
        v.orden_salida AS orden_1,
        SUM(COALESCE(v.peso_kilogramos, 0)) AS peso_os_kg
    FROM public.venta_arroz_costeada v
    WHERE (v.fecha_orden IS NULL OR v.fecha_orden <> '1900-01-01')
      AND v.empresa IN (
          'INDUAMERICA COMERCIAL SAC',
          'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA',
          'INDUAMERICA INTERNACIONAL S.A.C.',
          'INDUSTRIA ARROCERA DE AMERICA SAC'
      )
      AND v.orden_salida IS NOT NULL
      AND TRIM(v.orden_salida) <> ''
    GROUP BY v.orden_salida
),
dg AS (
    SELECT
        s.empresa,
        s.centro,
        s.nro_orden,
        s.documento,
        s.fec_doc AS fecha,
        s.proveedor,
        s.total,
        s.estado_doc_contable AS estado,
        CONCAT(s.serie_doc, '-', s.nro_doc) AS nro_ctc
    FROM public.servicio_orden_oi_os s
    WHERE s.movimiento = 'SALIDA POR VENTAS'

    UNION ALL

    SELECT
        c.empresa,
        c.centro,
        c.os AS nro_orden,
        'CONTRATO DE TRANSPORTE DE CARGA' AS documento,
        c.fecha AS fecha,
        c.transportista AS proveedor,
        c.importe AS total,
        c.estado AS estado,
        c.nro_ctc AS nro_ctc
    FROM public.contrato_transporte_carga c
    WHERE c.os IS NOT NULL
      AND TRIM(c.os) <> ''
      AND UPPER(TRIM(c.estado)) <> 'EXTORNADO'
),
limpieza AS (
    SELECT DISTINCT empresa, centro, fecha, nro_ctc, documento, proveedor, nro_orden
    FROM dg
),
g2kg AS (
    SELECT
        l.empresa, l.centro, l.fecha, l.nro_ctc, l.documento, l.proveedor,
        SUM(COALESCE(rvs.peso_os_kg, 0)) AS peso_kg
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
        END AS t_serv_x_kg
    FROM dg_dist d
    LEFT JOIN g2kg k
        ON d.empresa = k.empresa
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
        SUM(COALESCE(g.t_serv_x_kg, 0)) AS servicio_x_kg
    FROM src_dist s
    LEFT JOIN g3 g
        ON s.empresa = g.empresa
       AND s.centro = g.centro
       AND s.nro_ctc = g.nro_ctc
       AND s.proveedor = g.proveedor
       AND s.documento = g.documento
    GROUP BY s.nro_orden
),
agrupado AS (
    SELECT
        v.fecha_orden::date AS fecha_orden,
        EXTRACT(YEAR FROM v.fecha_orden)::integer AS anio,
        EXTRACT(MONTH FROM v.fecha_orden)::integer AS mes,
        EXTRACT(QUARTER FROM v.fecha_orden)::integer AS trimestre,
        (v.fecha IS NOT NULL) AS tiene_fecha_salida,
        CASE
            WHEN v.empresa = 'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA' THEN 'INDUAMERICA COMERCIAL SAC'
            ELSE COALESCE(NULLIF(TRIM(v.empresa), ''), 'SIN EMPRESA')
        END AS empresa,
        COALESCE(NULLIF(TRIM(v.centro), ''), 'SIN CENTRO') AS centro,
        COALESCE(
            cv_tipo.tipo_mercado,
            CASE WHEN UPPER(TRIM(v.canal)) = 'AUTOSERVICIOS' THEN 'MODERNO' ELSE 'TRADICIONAL' END
        ) AS tipo_mercado,
        COALESCE(NULLIF(TRIM(v.canal), ''), 'SIN CANAL') AS canal,
        COALESCE(NULLIF(TRIM(v.sub_canal), ''), 'SIN SUBCANAL') AS sub_canal,
        COALESCE(NULLIF(TRIM(UPPER(v.tipo_cliente)), ''), 'SIN TIPO') AS tipo_cliente,
        COALESCE(NULLIF(TRIM(v.jefe_venta), ''), 'SIN JEFE VENTA') AS jefe_venta,
        CASE
            WHEN v.cliente = 'SUPERMERCADOS PERUANOS SA' THEN 'SUPERMERCADOS PERUANOS S.A.'
            ELSE COALESCE(NULLIF(TRIM(v.cliente), ''), 'SIN CLIENTE')
        END AS cliente,
        COALESCE(NULLIF(TRIM(prod.tipo), ''), 'OTRO') AS tipo_producto,
        TRIM(UPPER(v.familia)) AS familia,
        COALESCE(NULLIF(TRIM(v.sub_familia), ''), 'SIN SUBFAMILIA') AS sub_familia,
        COALESCE(NULLIF(TRIM(prod.sub_familia), ''), NULLIF(TRIM(v.sub_familia), ''), 'OTRO') AS sub_familia_catalogo,
        COALESCE(NULLIF(TRIM(prod.clase), ''), 'SIN CLASE') AS clase,
        COALESCE(NULLIF(TRIM(prod.marca), ''), 'SIN MARCA') AS marca,
        COALESCE(NULLIF(TRIM(prod.presentacion), ''), 'SIN PRESENTACION') AS presentacion,
        COALESCE(NULLIF(TRIM(prod.peso::text), ''), '0')::numeric AS peso_presentacion,
        COALESCE(NULLIF(TRIM(prod.calidad), ''), 'OTRO') AS calidad,
        v.nombre_producto AS nombre_producto,
        COUNT(DISTINCT v.orden)::integer AS num_ordenes,
        SUM(COALESCE(v.cantidad_sacos_50kg, 0))::numeric(18,4) AS sacos_50kg,
        SUM(COALESCE(v.cantidad_producto2, 0))::numeric(18,4) AS unidades,
        SUM(COALESCE(v.peso_kilogramos, 0))::numeric(18,4) AS kilos,
        SUM(COALESCE(vt.pre_unt, 0) * COALESCE(v.cantidad_producto2, 0))::numeric(18,4) AS venta_bruta,
        SUM(COALESCE(vt.pre_ven_neto, 0) * COALESCE(v.cantidad_producto2, 0))::numeric(18,4) AS venta_neta,
        SUM(COALESCE(v.costo_extendido, 0))::numeric(18,4) AS costo_total,
        SUM(
            COALESCE(ts.servicio_x_kg, 0)
            * (CASE WHEN COALESCE(dsp.cant_prod, 0) > 0 THEN dsp.cant_prod_kg / dsp.cant_prod ELSE 0 END)
            * COALESCE(v.cantidad_producto2, 0)
        )::numeric(18,4) AS gasto_venta,
        SUM(COALESCE(v.comision, 0))::numeric(18,4) AS comision_venta
    FROM public.venta_arroz_costeada v
    LEFT JOIN public.productos prod
        ON prod.nombre = v.nombre_producto
    LEFT JOIN public.canales_venta cv_tipo
        ON REGEXP_REPLACE(TRIM(UPPER(v.canal)), '\s+', ' ', 'g') = TRIM(UPPER(cv_tipo.canal_venta))
    LEFT JOIN venta_calc vt
        ON v.orden = vt.orden
       AND v.nombre_producto = vt.nombre_producto
    LEFT JOIN ts_calculado ts
        ON v.orden_salida = ts.nro_orden
    LEFT JOIN detalle_salida_prod dsp
        ON v.orden_salida = dsp.orden_1
       AND v.nombre_producto = dsp.nombre_producto
    WHERE v.fecha_orden IS NOT NULL
      AND v.fecha_orden <> '1900-01-01'
      AND v.nombre_producto IS NOT NULL
      AND v.cantidad_producto2 IS NOT NULL
      AND v.cantidad_producto2 <> 0
      AND TRIM(UPPER(v.familia)) IN ('ARROZ BLANCO', 'CASCARAS', 'MATERIAS PRIMAS', 'PACAS')
      AND v.empresa IN (
          'INDUAMERICA COMERCIAL SAC',
          'INDUAMERICA COMERCIAL SOCIEDAD ANONIMA CERRADA',
          'INDUAMERICA INTERNACIONAL S.A.C.',
          'INDUSTRIA ARROCERA DE AMERICA SAC'
      )
    GROUP BY
        1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23
)
SELECT
    ROW_NUMBER() OVER ()::bigint AS row_id,
    agrupado.*,
    (agrupado.venta_neta - agrupado.costo_total)::numeric(18,4) AS margen_operativo,
    (agrupado.venta_neta - agrupado.costo_total - agrupado.gasto_venta - agrupado.comision_venta)::numeric(18,4) AS margen_despues_gasto
FROM agrupado
SQL;
    }
}
