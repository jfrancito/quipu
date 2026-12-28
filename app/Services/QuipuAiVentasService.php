<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class QuipuAiVentasService
{
    private const VIEW_NAME = 'mv_quipu_ventas_gerencia';

    /**
     * Ejecuta una consulta conversacional gerencial en 2 etapas estrictas:
     * Etapa 1: Planificación SQL sobre mv_quipu_ventas_gerencia (con auto-corrección real de Postgres).
     * Etapa 2: Redacción ejecutiva basada ÚNICAMENTE en los resultados reales verificados por PHP.
     */
    public function consultar(string $question, array $uiFilters = [], array $history = []): array
    {
        $catalog = $this->getCatalogContext();
        if (!empty($catalog['error'])) {
            return ['error' => $catalog['error']];
        }

        $systemPrompt = $this->buildSqlPlannerSystemPrompt($catalog, $uiFilters);

        $maxAttempts = 3;
        $attempt = 1;
        $lastPgError = null;
        $lastFailedSql = null;
        $plan = null;
        $rows = [];
        $providerUsed = '';

        while ($attempt <= $maxAttempts) {
            $userPrompt = $this->buildPlannerUserPrompt($question, $uiFilters, $lastPgError, $lastFailedSql);
            $llmRes = $this->callLLMJson($systemPrompt, $userPrompt, $history, 1024);

            if (isset($llmRes['error'])) {
                return ['error' => $llmRes['error']];
            }

            $plan = $llmRes['data'];
            $providerUsed = $llmRes['provider'] ?? 'gemini';

            // Si la pregunta no es de negocio / saludo general sin SQL requerido
            if (!empty($plan['es_conversacional']) && empty($plan['sql'])) {
                return [
                    'success' => true,
                    'es_conversacional' => true,
                    'mensaje' => $plan['respuesta_directa'] ?? 'Soy el Asistente Gerencial QUIPU. Puedo analizar Ventas, Margen Operativo, Margen Después de Gastos, Precios, Costos, Sacos de 50 kg, Clientes, Marcas y Jefes de Venta.',
                    'insight_principal' => 'Consulta general',
                    'titulo_reporte' => 'Asistente Gerencial QUIPU',
                    'filtros_aplicados' => [],
                    'tipo_consulta' => 'conversational',
                    'chart_type' => 'none',
                    'data' => [],
                    'totals' => [],
                    'columns_meta' => [],
                    'preguntas_sugeridas' => [
                        'Resumen mensual de ventas y márgenes en ' . ($catalog['default_anio'] ?? date('Y')),
                        'Top 10 marcas por Venta Neta y ambos márgenes este año',
                        'Ranking de Jefes de Venta por Margen Op. y Margen D.Gasto',
                    ],
                    'provider' => $providerUsed,
                ];
            }

            $sql = trim((string) ($plan['sql'] ?? ''));
            if ($sql === '') {
                $lastPgError = 'No devolviste un campo "sql" válido en el JSON.';
                $attempt++;
                continue;
            }

            $exec = $this->validateAndExecuteSql($sql);
            if (isset($exec['error'])) {
                $lastPgError = $exec['pg_error'] ?? $exec['error'];
                $lastFailedSql = $sql;
                Log::warning("QUIPU AI SQL Intento #{$attempt} falló", [
                    'sql' => $sql,
                    'pg_error' => $lastPgError,
                ]);
                $attempt++;
                continue;
            }

            $rows = $exec['rows'];
            $plan['sql'] = $exec['sql'];
            break;
        }

        if ($attempt > $maxAttempts) {
            return [
                'error' => 'No se pudo construir una consulta válida para esa solicitud. Detalle técnico: ' . ($lastPgError ?? 'SQL inválido'),
            ];
        }

        // Calcular totales y metadatos de columnas de forma 100% determinística en PHP
        $summary = $this->computeDeterministicTotals($rows);

        // Etapa 2: Interpretación ejecutiva sobre los datos reales (CERO alucinaciones)
        $interpretation = $this->generateGroundedExecutiveAnalysis(
            $question,
            $plan,
            $rows,
            $summary['totals'],
            $catalog
        );

        $chartPayload = $this->buildChartPayload($rows, $summary['columns_meta'], $plan['chart_type'] ?? 'bar');

        return [
            'success' => true,
            'titulo_reporte' => $plan['titulo_reporte'] ?? 'Análisis Ejecutivo de Ventas y Márgenes',
            'mensaje' => $interpretation['mensaje'],
            'insight_principal' => $interpretation['insight_principal'],
            'filtros_aplicados' => $plan['filtros_aplicados'] ?? [],
            'tipo_consulta' => $plan['tipo_consulta'] ?? 'ranking',
            'chart_type' => $chartPayload['chart_type'],
            'labels' => $chartPayload['labels'],
            'values' => $chartPayload['values'],
            'datasets' => $chartPayload['datasets'],
            'label_col' => $chartPayload['label_col'],
            'value_col' => $chartPayload['value_col'],
            'data' => $rows,
            'totals' => $summary['totals'],
            'columns_meta' => $summary['columns_meta'],
            'preguntas_sugeridas' => $interpretation['preguntas_sugeridas'],
            'sql_generado' => $plan['sql'],
            'provider' => $providerUsed,
            'sync_info' => [
                'max_fecha' => $catalog['max_fecha'] ?? null,
                'last_refreshed_at' => $catalog['last_refreshed_at'] ?? null,
            ],
        ];
    }

    /**
     * Obtiene y cachea por 24h los catálogos reales de mv_quipu_ventas_gerencia.
     */
    public function getCatalogContext(): array
    {
        return Cache::remember('quipu_ai_catalog_context_v1', 86400, function () {
            $exists = DB::selectOne("
                SELECT matviewname
                FROM pg_matviews
                WHERE schemaname = 'public' AND matviewname = ?
            ", [self::VIEW_NAME]);

            if (!$exists) {
                return [
                    'error' => 'La vista oficial mv_quipu_ventas_gerencia aún no está inicializada. Ejecuta: php artisan quipu:refresh-ai-view --rebuild',
                ];
            }

            $stats = DB::selectOne("
                SELECT
                    MIN(fecha_orden)::text AS min_fecha,
                    MAX(fecha_orden)::text AS max_fecha,
                    MAX(anio)::int AS max_anio,
                    COUNT(*)::bigint AS total_filas
                FROM public.mv_quipu_ventas_gerencia
            ");

            $syncMeta = null;
            try {
                $syncMeta = DB::table('quipu_ai_sync_meta')
                    ->where('key', self::VIEW_NAME)
                    ->first();
            } catch (\Throwable $e) {
                $syncMeta = null;
            }

            $pluckDistinct = function (string $col, int $limit = 40) {
                return DB::table(self::VIEW_NAME)
                    ->select($col)
                    ->whereNotNull($col)
                    ->distinct()
                    ->orderBy($col, 'asc')
                    ->limit($limit)
                    ->pluck($col)
                    ->toArray();
            };

            $anios = DB::table(self::VIEW_NAME)
                ->select('anio')
                ->distinct()
                ->orderBy('anio', 'desc')
                ->pluck('anio')
                ->map(fn($a) => (int) $a)
                ->toArray();

            // Último mes con datos en el año más reciente
            $defaultAnio = $anios[0] ?? (int) date('Y');
            $maxMesAnioActual = (int) DB::table(self::VIEW_NAME)
                ->where('anio', $defaultAnio)
                ->max('mes');

            return [
                'anios' => $anios,
                'default_anio' => $defaultAnio,
                'max_mes_anio_actual' => $maxMesAnioActual ?: (int) date('n'),
                'min_fecha' => $stats->min_fecha ?? null,
                'max_fecha' => $stats->max_fecha ?? null,
                'last_refreshed_at' => $syncMeta->last_refreshed_at ?? null,
                'empresas' => $pluckDistinct('empresa', 10),
                'tipos_cliente' => $pluckDistinct('tipo_cliente', 10),
                'tipos_mercado' => $pluckDistinct('tipo_mercado', 10),
                'canales' => $pluckDistinct('canal', 25),
                'centros' => $pluckDistinct('centro', 25),
                'tipos_producto' => $pluckDistinct('tipo_producto', 10),
                'familias' => $pluckDistinct('familia', 10),
                'sub_familias' => $pluckDistinct('sub_familia', 35),
                'clases' => $pluckDistinct('clase', 25),
                'marcas' => $pluckDistinct('marca', 60),
                'presentaciones' => $pluckDistinct('presentacion', 30),
                'calidades' => $pluckDistinct('calidad', 25),
                'jefes_venta' => $pluckDistinct('jefe_venta', 45),
            ];
        });
    }

    /**
     * System Prompt de Etapa 1: Traductor exacto de lenguaje gerencial a PostgreSQL sobre mv_quipu_ventas_gerencia.
     */
    private function buildSqlPlannerSystemPrompt(array $cat, array $uiFilters): string
    {
        $hoy = date('Y-m-d');
        $defaultAnio = $cat['default_anio'];
        $maxFecha = $cat['max_fecha'] ?? $hoy;
        $maxMes = $cat['max_mes_anio_actual'];

        $fmtList = fn(array $arr) => '[' . implode(', ', array_map(fn($v) => "'" . addslashes((string) $v) . "'", $arr)) . ']';

        $aniosStr = implode(', ', $cat['anios']);
        $empresasStr = $fmtList($cat['empresas']);
        $tiposClienteStr = $fmtList($cat['tipos_cliente']);
        $tiposMercadoStr = $fmtList($cat['tipos_mercado']);
        $canalesStr = $fmtList($cat['canales']);
        $centrosStr = $fmtList($cat['centros']);
        $familiasStr = $fmtList($cat['familias']);
        $subFamiliasStr = $fmtList($cat['sub_familias']);
        $clasesStr = $fmtList($cat['clases']);
        $marcasStr = $fmtList($cat['marcas']);
        $presentacionesStr = $fmtList($cat['presentaciones']);
        $calidadesStr = $fmtList($cat['calidades']);
        $jefesStr = $fmtList($cat['jefes_venta']);

        return <<<PROMPT
Eres el Motor Analítico Oficial de QUIPU (Reportes Gerenciales de Ventas, Costos y Márgenes — Induamerica).
Tu ÚNICA misión en esta etapa es traducir la pregunta de Gerencia a una consulta PostgreSQL 100% exacta sobre la vista materializada oficial `mv_quipu_ventas_gerencia`.

⚠️ PROHIBIDO INVENTAR DATOS: En esta etapa NO conoces los resultados. SOLO planificas el SQL y describes los filtros aplicados.

═══ CONTEXTO TEMPORAL REAL DE LA BASE DE DATOS ═══
- Fecha del sistema: {$hoy}
- Última fecha con datos cargados en BD: {$maxFecha} (actualización diaria 06:30 AM)
- Años disponibles: [{$aniosStr}]
- Año vigente por defecto: {$defaultAnio} (datos hasta el mes {$maxMes})

═══ ÚNICA TABLA / VISTA PERMITIDA: `mv_quipu_ventas_gerencia` ═══
Esta vista ya consolida las 7 tablas oficiales de los 16 reportes gerenciales (Ventas Costeadas, Precios Reales, Descuentos + 3.85% IVAP, Catálogo de Productos, Canales Moderno/Tradicional, Fletes/Servicios prorrateados por kg y Comisiones).

COLUMNAS DE DIMENSIÓN:
- `fecha_orden` (date): Fecha oficial de la orden (usar para rangos de días).
- `anio` (int): Año de la orden ({$aniosStr}).
- `mes` (int): Mes numérico (1 al 12).
- `trimestre` (int): Trimestre (1 al 4).
- `tiene_fecha_salida` (boolean): `true` cuando la orden tiene fecha de despacho/salida registrada.
- `empresa` (varchar): {$empresasStr}
- `centro` (varchar - Zona/Centro): {$centrosStr}
- `tipo_mercado` (varchar): {$tiposMercadoStr}
- `canal` (varchar): {$canalesStr}
- `sub_canal` (varchar): Subcanal comercial.
- `tipo_cliente` (varchar): {$tiposClienteStr}
- `jefe_venta` (varchar): Persona responsable comercial: {$jefesStr}
- `cliente` (varchar): Razón social del cliente (usar `ILIKE '%texto%'` si el usuario escribe nombre parcial).
- `tipo_producto` (varchar): `'PRODUCTO TERMINADO'` u `'OTRO'`.
- `familia` (varchar): {$familiasStr}
- `sub_familia` (varchar): {$subFamiliasStr}
- `sub_familia_catalogo` (varchar): Subfamilia del catálogo maestro (usada en reporte Precio Promedio).
- `clase` (varchar): {$clasesStr}
- `marca` (varchar): {$marcasStr}
- `presentacion` (varchar): {$presentacionesStr}
- `peso_presentacion` (numeric): Peso en kg del envase/presentación (ej: 50, 25, 5, 1, 0.75).
- `calidad` (varchar): {$calidadesStr}
- `nombre_producto` (varchar): Nombre completo del producto (usar `ILIKE '%texto%'` para búsquedas parciales).

COLUMNAS DE MÉTRICAS (YA PRE-CALCULADAS A NIVEL FILA — SIEMPRE USAR `SUM(...)`):
- `sacos_50kg` (numeric): Volumen equivalente en Sacos de 50 kg (`T Prd 50kg` en los reportes).
- `unidades` (numeric): Cantidad de unidades comerciales vendidas (`Cant. Unid.`).
- `kilos` (numeric): Peso total despachado en kilogramos.
- `num_ordenes` (int): Cantidad de órdenes.
- `venta_bruta` (numeric): Total Venta Bruta en S/. (`Total Venta` / `Venta Bruta`).
- `venta_neta` (numeric): Total Venta Neta en S/. después de descuentos e IVAP (`Venta Neta`).
- `costo_total` (numeric): Costo Extendido total en S/. (`Costo Total`).
- `margen_operativo` (numeric): `venta_neta - costo_total` (`Margen Op.`).
- `gasto_venta` (numeric): Gastos de venta / fletes y servicios de transporte en S/. (`Gasto Venta`).
- `comision_venta` (numeric): Comisiones de venta en S/. (`Com. Venta`).
- `margen_despues_gasto` (numeric): `venta_neta - costo_total - gasto_venta - comision_venta` (`Margen D.Gasto`).

═══ REGLAS OBLIGATORIAS DE NEGOCIO (CRÍTICO — CERO ERRORES) ═══
1. **FILTROS POR DEFECTO CUANDO GERENCIA NO LOS ESPECIFICA** (idénticos a los 16 reportes oficiales):
   - **`tipo_cliente = 'TERCERO'`**: SIEMPRE aplica `tipo_cliente = 'TERCERO'` por defecto para no mezclar ventas entre empresas relacionadas, SALVO que el usuario pida explícitamente "relacionadas", "intercompañía" o "todos los tipos de cliente".
   - **`tipo_producto = 'PRODUCTO TERMINADO'`**: SIEMPRE aplica `tipo_producto = 'PRODUCTO TERMINADO'` por defecto, EXCEPTO cuando el usuario pregunte por **pacas, cascarilla, cáscaras o materias primas** (en cuyo caso NO filtres `tipo_producto = 'PRODUCTO TERMINADO'` y filtra `familia IN ('CASCARAS', 'PACAS')` o `familia = 'MATERIAS PRIMAS'`).
   - **`tiene_fecha_salida = true`**: SIEMPRE incluye `tiene_fecha_salida = true` para cuadrar exacto con Resumen Margen, Margen Marca, Margen 01, Margen Cliente, Margen Jefe Venta, Precio-Costo y Venta Marca Mes. (Única excepción: si el usuario pide explícitamente el reporte "Margen Acumulado" por sub_familia, omite `tiene_fecha_salida = true` y agrega `sub_familia <> 'SIN SUBFAMILIA'`).
   - **Año por defecto**: Si el usuario NO menciona año ni pide evolución histórica multianual, filtra `anio = {$defaultAnio}` (salvo que en los filtros fijos de interfaz venga otro año o "todos").

2. **REGLA DE ORO DE AMBOS MÁRGENES (OBLIGATORIO)**:
   - Siempre que la consulta involucre **margen, rentabilidad, utilidad, ganancia o resumen gerencial/financiero**, DEBES incluir **AMBOS MÁRGENES Y SUS PORCENTAJES** en el `SELECT` con estos alias exactos:
     - `ROUND(SUM(sacos_50kg), 2) AS sacos_50kg`
     - `ROUND(SUM(venta_bruta), 2) AS venta_bruta`
     - `ROUND(SUM(venta_neta), 2) AS venta_neta`
     - `ROUND(SUM(costo_total), 2) AS costo_total`
     - `ROUND(SUM(margen_operativo), 2) AS margen_op`
     - `ROUND(CASE WHEN SUM(venta_neta) <> 0 THEN (SUM(margen_operativo) / SUM(venta_neta)) * 100 ELSE 0 END, 2) AS pct_margen_op`
     - `ROUND(SUM(gasto_venta), 2) AS gasto_venta`
     - `ROUND(SUM(comision_venta), 2) AS comision_venta`
     - `ROUND(SUM(margen_despues_gasto), 2) AS margen_d_gasto`
     - `ROUND(CASE WHEN SUM(venta_neta) <> 0 THEN (SUM(margen_despues_gasto) / SUM(venta_neta)) * 100 ELSE 0 END, 2) AS pct_margen_d_gasto`

3. **FÓRMULAS EXACTAS DE PRECIOS Y COSTOS UNITARIOS (NUNCA USAR `AVG()` DIRECTO)**:
   - Precio Bruto por Saco 50kg: `ROUND(SUM(venta_bruta) / NULLIF(SUM(sacos_50kg), 0), 2) AS precio_bruto_50kg`
   - Precio Neto por Saco 50kg: `ROUND(SUM(venta_neta) / NULLIF(SUM(sacos_50kg), 0), 2) AS precio_neto_50kg`
   - Precio Neto Unitario (por unidad comercial): `ROUND(SUM(venta_neta) / NULLIF(SUM(unidades), 0), 2) AS precio_neto_unit`
   - Costo Unitario (por unidad comercial): `ROUND(SUM(costo_total) / NULLIF(SUM(unidades), 0), 2) AS costo_unit`

4. **BÚSQUEDA INTELIGENTE DE NOMBRES**:
   - Para `marca`, `canal`, `centro`, `empresa`, `clase`, `presentacion`, verifica la lista exacta de valores de arriba.
   - Para `cliente`, `nombre_producto` o `jefe_venta`, si el texto del usuario es parcial (ej: "Supermercados Peruanos", "Paisana 5kg", "Juan"), usa `ILIKE '%termino%'`.

5. **MEMORIA CONVERSACIONAL**:
   - Revisa los mensajes previos. Si el usuario hace una repregunta corta ("¿Y en 2025?", "¿Y solo canal moderno?", "Desglósalo por marca", "Incluye relacionadas"), mantén la consulta anterior cambiando únicamente lo que pidió.
   - Si hace una pregunta de un tema nuevo, inicia limpia con los filtros por defecto.

6. **REGLAS DE SQL POSTGRESQL**:
   - Solo `SELECT` o `WITH ... SELECT` sobre `mv_quipu_ventas_gerencia`.
   - Cuando agrupes por `mes`, devuelve el número `mes` ordenando `ORDER BY mes ASC` (o `anio, mes`).
   - Puedes devolver 1 sola fila si piden un total puntual, o múltiples filas si piden ranking/desglose/evolución.
   - Máximo `LIMIT 100`. Sin punto y coma final.

═══ FORMATO DE SALIDA (JSON PURO Y VÁLIDO) ═══
{
  "es_conversacional": false,
  "titulo_reporte": "Título ejecutivo corto de la consulta",
  "sql": "SELECT ...",
  "filtros_aplicados": [
    "Año: {$defaultAnio}",
    "Tipo Cliente: TERCERO",
    "Producto Terminado"
  ],
  "tipo_consulta": "ranking" | "evolution" | "compare" | "kpi" | "distribution",
  "chart_type": "bar" | "bar_horizontal" | "line" | "doughnut" | "none"
}
(Si el usuario solo saluda o pregunta qué puedes hacer sin pedir datos, pon `"es_conversacional": true`, `"sql": ""` y `"respuesta_directa": "..."`).
PROMPT;
    }

    private function buildPlannerUserPrompt(string $question, array $uiFilters, ?string $pgError, ?string $failedSql): string
    {
        $parts = [];

        if (!empty($uiFilters['anio']) && $uiFilters['anio'] !== 'todos') {
            $parts[] = "FILTRO FIJO SELECCIONADO EN INTERFAZ — AÑO: {$uiFilters['anio']} (respétalo salvo que la pregunta compare explícitamente contra otro año).";
        }
        if (!empty($uiFilters['empresa']) && $uiFilters['empresa'] !== 'todas') {
            $parts[] = "FILTRO FIJO SELECCIONADO EN INTERFAZ — EMPRESA: '{$uiFilters['empresa']}'.";
        }
        if (!empty($uiFilters['tipo_cliente']) && $uiFilters['tipo_cliente'] !== 'todos') {
            $parts[] = "FILTRO FIJO SELECCIONADO EN INTERFAZ — TIPO CLIENTE: '{$uiFilters['tipo_cliente']}'.";
        }

        $parts[] = "PREGUNTA DE GERENCIA: {$question}";

        if ($pgError) {
            $parts[] = "\n⚠️ TU SQL ANTERIOR FALLÓ EN POSTGRESQL:\nSQL FALLIDO: {$failedSql}\nERROR EXACTO DE POSTGRESQL: {$pgError}\nCorrige el SQL respetando exactamente los nombres de columna de `mv_quipu_ventas_gerencia` y las reglas de GROUP BY / ORDER BY de PostgreSQL.";
        }

        return implode("\n", $parts);
    }

    /**
     * Valida estrictamente que el SQL sea de solo lectura sobre mv_quipu_ventas_gerencia y lo ejecuta.
     */
    private function validateAndExecuteSql(string $sql): array
    {
        $sql = trim($sql);
        $sql = preg_replace('/^```(?:sql)?\s*/i', '', $sql);
        $sql = preg_replace('/\s*```$/', '', $sql);
        $sql = rtrim(trim($sql), ';');

        if (!preg_match('/^(SELECT|WITH)\b/i', $sql)) {
            return ['error' => 'Solo se permiten consultas SELECT.', 'pg_error' => 'La consulta debe iniciar con SELECT o WITH.'];
        }

        // Bloquear múltiples sentencias
        if (strpos($sql, ';') !== false) {
            return ['error' => 'No se permiten múltiples sentencias SQL.', 'pg_error' => 'Remueve cualquier punto y coma (;) intermedio.'];
        }

        $forbidden = [
            'INSERT', 'UPDATE', 'DELETE', 'DROP', 'ALTER', 'CREATE', 'TRUNCATE',
            'GRANT', 'REVOKE', 'COPY', 'EXECUTE', 'CALL', 'PG_SLEEP', 'SET ', 'INTO '
        ];
        foreach ($forbidden as $kw) {
            if (preg_match('/\b' . preg_quote(trim($kw), '/') . '\b/i', $sql)) {
                return ['error' => "Operación no permitida ($kw).", 'pg_error' => "Palabra reservada prohibida: $kw"];
            }
        }

        // Verificar tablas usadas (solo mv_quipu_ventas_gerencia o CTEs declarados)
        $cteNames = [];
        if (preg_match_all('/(?:WITH|,)\s*([a-zA-Z0-9_]+)\s+AS\s*\(/i', $sql, $cteMatches)) {
            foreach ($cteMatches[1] as $name) {
                $cteNames[] = strtolower($name);
            }
        }

        $sqlCleanExtract = preg_replace('/EXTRACT\s*\([^)]+\)/i', 'FUNC_EXTRACT', $sql);
        $sqlCleanExtract = preg_replace('/TRIM\s*\([^)]+\)/i', 'FUNC_TRIM', $sqlCleanExtract);

        if (preg_match_all('/\b(?:FROM|JOIN)\s+([a-zA-Z0-9_.]+)/i', $sqlCleanExtract, $tableMatches)) {
            $allowed = array_merge([self::VIEW_NAME, 'public.' . self::VIEW_NAME], $cteNames);
            foreach ($tableMatches[1] as $tbl) {
                $tblLower = strtolower($tbl);
                if (!in_array($tblLower, $allowed, true)) {
                    return [
                        'error' => "Tabla no permitida: {$tbl}",
                        'pg_error' => "Solo puedes consultar la vista `mv_quipu_ventas_gerencia` (intentaste usar `{$tbl}`).",
                    ];
                }
            }
        } else {
            return ['error' => 'Consulta sin cláusula FROM.', 'pg_error' => 'Debes consultar `FROM mv_quipu_ventas_gerencia`.'];
        }

        if (!preg_match('/\bLIMIT\s+\d+\b/i', $sql)) {
            $sql .= ' LIMIT 200';
        }

        try {
            $rows = DB::transaction(function () use ($sql) {
                DB::statement('SET LOCAL TRANSACTION READ ONLY');
                DB::statement("SET LOCAL statement_timeout = '15000'");
                return DB::select($sql);
            });

            return [
                'sql' => $sql,
                'rows' => $rows,
            ];
        } catch (\Throwable $e) {
            return [
                'error' => 'Error ejecutando consulta en PostgreSQL.',
                'pg_error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Calcula totales exactos en PHP (incluyendo recálculo exacto de % de margen ponderado sobre el total).
     */
    private function computeDeterministicTotals(array $rows): array
    {
        if (empty($rows)) {
            return ['totals' => [], 'columns_meta' => []];
        }

        $first = (array) $rows[0];
        $cols = array_keys($first);
        $columnsMeta = [];
        $sums = [];

        $nonSummableExact = ['anio', 'mes', 'trimestre', 'peso_presentacion'];

        foreach ($cols as $col) {
            $cl = strtolower($col);
            $type = 'text';

            // Detectar si toda la columna (no nula) es numérica
            $isNumeric = false;
            foreach ($rows as $r) {
                $val = ((array) $r)[$col] ?? null;
                if ($val !== null && $val !== '') {
                    $isNumeric = is_numeric($val);
                    break;
                }
            }

            if (in_array($cl, ['anio', 'mes', 'trimestre'], true)) {
                $type = 'period';
            } elseif ($isNumeric) {
                if (preg_match('/(pct|porcentaje|participacion|variacion|crecimiento|share|mg_)/i', $cl)) {
                    $type = 'percent';
                } elseif (preg_match('/(venta|costo|margen|gasto|comision|importe|precio|soles)/i', $cl)) {
                    $type = 'money';
                } elseif (preg_match('/(sacos|50kg|kilos|peso)/i', $cl)) {
                    $type = 'decimal';
                } else {
                    $type = 'integer';
                }
            }

            $columnsMeta[$col] = [
                'key' => $col,
                'label' => $this->humanizeColumnName($col),
                'type' => $type,
            ];

            if ($isNumeric && !in_array($cl, $nonSummableExact, true) && $type !== 'percent' && !preg_match('/^(precio_|costo_unit)/i', $cl)) {
                $sum = 0.0;
                foreach ($rows as $r) {
                    $sum += (float) (((array) $r)[$col] ?? 0);
                }
                $sums[$col] = round($sum, 2);
            }
        }

        // Recalcular porcentajes de margen globales ponderados exactos (NUNCA suma ni promedio simple)
        if (isset($sums['venta_neta']) && $sums['venta_neta'] != 0) {
            if (isset($columnsMeta['pct_margen_op']) && isset($sums['margen_op'])) {
                $sums['pct_margen_op'] = round(($sums['margen_op'] / $sums['venta_neta']) * 100, 2);
            }
            if (isset($columnsMeta['pct_margen_d_gasto']) && isset($sums['margen_d_gasto'])) {
                $sums['pct_margen_d_gasto'] = round(($sums['margen_d_gasto'] / $sums['venta_neta']) * 100, 2);
            }
        }

        // Recalcular precios unitarios ponderados en fila total si aplican
        if (isset($columnsMeta['precio_bruto_50kg']) && isset($sums['venta_bruta'], $sums['sacos_50kg']) && $sums['sacos_50kg'] > 0) {
            $sums['precio_bruto_50kg'] = round($sums['venta_bruta'] / $sums['sacos_50kg'], 2);
        }
        if (isset($columnsMeta['precio_neto_50kg']) && isset($sums['venta_neta'], $sums['sacos_50kg']) && $sums['sacos_50kg'] > 0) {
            $sums['precio_neto_50kg'] = round($sums['venta_neta'] / $sums['sacos_50kg'], 2);
        }
        if (isset($columnsMeta['precio_neto_unit']) && isset($sums['venta_neta'], $sums['unidades']) && $sums['unidades'] > 0) {
            $sums['precio_neto_unit'] = round($sums['venta_neta'] / $sums['unidades'], 2);
        }
        if (isset($columnsMeta['costo_unit']) && isset($sums['costo_total'], $sums['unidades']) && $sums['unidades'] > 0) {
            $sums['costo_unit'] = round($sums['costo_total'] / $sums['unidades'], 2);
        }

        return [
            'totals' => $sums,
            'columns_meta' => $columnsMeta,
        ];
    }

    /**
     * Etapa 2: Redacta el resumen ejecutivo entregándole a la IA los datos REALES ya calculados por PostgreSQL y PHP.
     */
    private function generateGroundedExecutiveAnalysis(
        string $question,
        array $plan,
        array $rows,
        array $totals,
        array $catalog
    ): array {
        if (empty($rows)) {
            $filtrosTxt = !empty($plan['filtros_aplicados']) ? implode(' · ', $plan['filtros_aplicados']) : 'los criterios indicados';
            return [
                'insight_principal' => 'Sin registros para los filtros seleccionados',
                'mensaje' => "No se encontraron operaciones registradas bajo **{$filtrosTxt}**. Verifica el nombre buscado o prueba ampliando el rango de años o el tipo de cliente.",
                'preguntas_sugeridas' => [
                    'Ver resumen mensual de ventas y márgenes en ' . ($catalog['default_anio'] ?? date('Y')),
                    'Top 10 clientes por Venta Neta en ' . ($catalog['default_anio'] ?? date('Y')),
                    'Margen por marca en ' . ($catalog['default_anio'] ?? date('Y')),
                ],
            ];
        }

        $sampleRows = array_slice($rows, 0, 25);
        $totalCount = count($rows);
        $filtrosJson = json_encode($plan['filtros_aplicados'] ?? [], JSON_UNESCAPED_UNICODE);
        $totalsJson = json_encode($totals, JSON_UNESCAPED_UNICODE);
        $rowsJson = json_encode($sampleRows, JSON_UNESCAPED_UNICODE);

        $sys = <<<SYS
Eres un Director Financiero y Analista Senior de Inteligencia Comercial (QUIPU — Induamerica).
Se acaba de ejecutar una consulta auditada en PostgreSQL. A continuación recibes las FILAS REALES y los TOTALES EXACTOS calculados en servidor.

REGLAS ESTRICTAS (CERO ALUCINACIÓN):
1. USA ÚNICAMENTE las cifras exactas presentes en `TOTALES_VERIFICADOS` y `FILAS_REALES`. JAMÁS inventes, estimes ni alteres un número.
2. Moneda en Perú: formatea montos en Soles como `S/ 1,234,567` (o `S/ 12.45` para precios unitarios) y porcentajes con 2 decimales (`14.25%`).
3. Si en los datos están ambos márgenes (`margen_op` y `margen_d_gasto`), menciona claramente la diferencia entre el **Margen Operativo** (antes de fletes/comisiones) y el **Margen Después de Gastos** (neto final).
4. Sé directo, ejecutivo y conciso (máximo 3 viñetas o un párrafo breve con `<b>` para resaltar hallazgos clave: líder, total acumulado y rentabilidad).
5. Sugiere 3 repreguntas gerenciales inteligentes que profundicen este mismo análisis.

Devuelve ÚNICAMENTE JSON válido:
{
  "insight_principal": "Titular ejecutivo de 1 línea con el dato más relevante",
  "mensaje": "Análisis ejecutivo en HTML limpio (usa <b> y <br> o <ul><li>, sin markdown crudo)",
  "preguntas_sugeridas": ["...", "...", "..."]
}
SYS;

        $usr = "PREGUNTA ORIGINAL: {$question}\n"
            . "FILTROS APLICADOS: {$filtrosJson}\n"
            . "TOTAL DE FILAS DEVUELTAS: {$totalCount}\n"
            . "TOTALES_VERIFICADOS (exactos): {$totalsJson}\n"
            . "FILAS_REALES (primeras 25): {$rowsJson}";

        $res = $this->callLLMJson($sys, $usr, [], 0);

        if (isset($res['data']) && !empty($res['data']['mensaje'])) {
            return [
                'insight_principal' => $res['data']['insight_principal'] ?? ($plan['titulo_reporte'] ?? 'Resumen Ejecutivo'),
                'mensaje' => $res['data']['mensaje'],
                'preguntas_sugeridas' => array_slice((array) ($res['data']['preguntas_sugeridas'] ?? []), 0, 3),
            ];
        }

        // Fallback determinístico en PHP si la llamada de redacción fallara (nunca deja a gerencia sin respuesta)
        return $this->buildDeterministicFallbackSummary($plan, $rows, $totals);
    }

    private function buildDeterministicFallbackSummary(array $plan, array $rows, array $totals): array
    {
        $parts = [];
        if (isset($totals['venta_neta'])) {
            $parts[] = '<b>Venta Neta:</b> S/ ' . number_format($totals['venta_neta'], 2);
        } elseif (isset($totals['venta_bruta'])) {
            $parts[] = '<b>Venta Bruta:</b> S/ ' . number_format($totals['venta_bruta'], 2);
        }
        if (isset($totals['sacos_50kg'])) {
            $parts[] = '<b>Volumen (50kg):</b> ' . number_format($totals['sacos_50kg'], 2) . ' sacos';
        }
        if (isset($totals['margen_op'])) {
            $pct = isset($totals['pct_margen_op']) ? " ({$totals['pct_margen_op']}%)" : '';
            $parts[] = '<b>Margen Op.:</b> S/ ' . number_format($totals['margen_op'], 2) . $pct;
        }
        if (isset($totals['margen_d_gasto'])) {
            $pct = isset($totals['pct_margen_d_gasto']) ? " ({$totals['pct_margen_d_gasto']}%)" : '';
            $parts[] = '<b>Margen D.Gasto:</b> S/ ' . number_format($totals['margen_d_gasto'], 2) . $pct;
        }

        return [
            'insight_principal' => $plan['titulo_reporte'] ?? 'Resultados verificados',
            'mensaje' => !empty($parts)
                ? implode(' &middot; ', $parts)
                : ('Se encontraron <b>' . count($rows) . '</b> registros verificados.'),
            'preguntas_sugeridas' => [
                'Desglosar este resultado por mes',
                'Ver este mismo análisis por marca',
                'Comparar contra el año anterior',
            ],
        ];
    }

    /**
     * Construye datos listos para Chart.js (incluyendo soporte comparativo de Venta Neta + Ambos Márgenes).
     */
    private function buildChartPayload(array $rows, array $columnsMeta, string $suggestedChartType): array
    {
        if (count($rows) <= 1) {
            return [
                'chart_type' => 'none',
                'labels' => [],
                'values' => [],
                'datasets' => [],
                'label_col' => null,
                'value_col' => null,
            ];
        }

        $mesesNombres = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];

        // 1. Elegir columna etiqueta (eje X)
        $labelCol = null;
        foreach ($columnsMeta as $col => $meta) {
            if ($meta['type'] === 'text') {
                $labelCol = $col;
                break;
            }
        }
        if (!$labelCol) {
            foreach (['mes', 'trimestre', 'anio'] as $pCol) {
                if (isset($columnsMeta[$pCol])) {
                    $labelCol = $pCol;
                    break;
                }
            }
        }
        $labelCol = $labelCol ?: array_key_first($columnsMeta);

        $labels = [];
        foreach ($rows as $r) {
            $arr = (array) $r;
            $raw = $arr[$labelCol] ?? '';
            if (strtolower($labelCol) === 'mes' && isset($mesesNombres[(int) $raw])) {
                $suffixAnio = isset($arr['anio']) ? (' ' . $arr['anio']) : '';
                $labels[] = $mesesNombres[(int) $raw] . $suffixAnio;
            } elseif (strtolower($labelCol) === 'trimestre') {
                $suffixAnio = isset($arr['anio']) ? (' ' . $arr['anio']) : '';
                $labels[] = 'T' . $raw . $suffixAnio;
            } else {
                $labels[] = (string) $raw;
            }
        }

        // 2. Elegir columna métrica principal y datasets opcionales (ambos márgenes)
        $priorityMetrics = ['venta_neta', 'margen_d_gasto', 'margen_op', 'venta_bruta', 'sacos_50kg'];
        $valueCol = null;
        foreach ($priorityMetrics as $pm) {
            if (isset($columnsMeta[$pm])) {
                $valueCol = $pm;
                break;
            }
        }
        if (!$valueCol) {
            foreach ($columnsMeta as $col => $meta) {
                if ($col !== $labelCol && in_array($meta['type'], ['money', 'decimal', 'integer', 'percent'], true)) {
                    $valueCol = $col;
                    break;
                }
            }
        }

        $values = [];
        if ($valueCol) {
            foreach ($rows as $r) {
                $values[] = round((float) (((array) $r)[$valueCol] ?? 0), 2);
            }
        }

        $datasets = [];
        if (isset($columnsMeta['margen_op']) && isset($columnsMeta['margen_d_gasto']) && !in_array($suggestedChartType, ['doughnut', 'pie'], true)) {
            if (isset($columnsMeta['venta_neta']) && count($rows) <= 14) {
                $datasets[] = [
                    'label' => 'Venta Neta (S/)',
                    'key' => 'venta_neta',
                    'color' => '#0f172a',
                    'data' => array_map(fn($r) => round((float) (((array) $r)['venta_neta'] ?? 0), 2), $rows),
                ];
            }
            $datasets[] = [
                'label' => 'Margen Op. (S/)',
                'key' => 'margen_op',
                'color' => '#d4af37',
                'data' => array_map(fn($r) => round((float) (((array) $r)['margen_op'] ?? 0), 2), $rows),
            ];
            $datasets[] = [
                'label' => 'Margen D.Gasto (S/)',
                'key' => 'margen_d_gasto',
                'color' => '#059669',
                'data' => array_map(fn($r) => round((float) (((array) $r)['margen_d_gasto'] ?? 0), 2), $rows),
            ];
        } elseif ($valueCol) {
            $datasets[] = [
                'label' => $columnsMeta[$valueCol]['label'] ?? $valueCol,
                'key' => $valueCol,
                'color' => '#0f172a',
                'data' => $values,
            ];
        }

        $chartType = $suggestedChartType ?: 'bar';
        if (strtolower($labelCol) === 'mes' && $chartType === 'bar_horizontal') {
            $chartType = 'line';
        }
        if (count($rows) > 10 && $chartType === 'bar' && count($datasets) === 1 && strtolower($labelCol) !== 'mes') {
            $chartType = 'bar_horizontal';
        }

        return [
            'chart_type' => $chartType,
            'labels' => $labels,
            'values' => $values,
            'datasets' => $datasets,
            'label_col' => $labelCol,
            'value_col' => $valueCol,
        ];
    }

    private function humanizeColumnName(string $col): string
    {
        $map = [
            'anio' => 'Año',
            'mes' => 'Mes',
            'trimestre' => 'Trimestre',
            'fecha_orden' => 'Fecha Orden',
            'empresa' => 'Empresa',
            'centro' => 'Centro / Zona',
            'tipo_mercado' => 'Mercado',
            'canal' => 'Canal',
            'sub_canal' => 'Subcanal',
            'tipo_cliente' => 'Tipo Cliente',
            'jefe_venta' => 'Jefe de Venta',
            'cliente' => 'Cliente',
            'familia' => 'Familia',
            'sub_familia' => 'Subfamilia',
            'sub_familia_catalogo' => 'Subfamilia',
            'clase' => 'Clase',
            'marca' => 'Marca',
            'presentacion' => 'Presentación',
            'peso_presentacion' => 'Peso Envase (kg)',
            'calidad' => 'Calidad',
            'nombre_producto' => 'Producto',
            'num_ordenes' => 'Órdenes',
            'sacos_50kg' => 'T Prd 50kg',
            'unidades' => 'Cant. Unid.',
            'kilos' => 'Peso Total (kg)',
            'venta_bruta' => 'Venta Bruta (S/)',
            'venta_neta' => 'Venta Neta (S/)',
            'costo_total' => 'Costo Total (S/)',
            'margen_op' => 'Margen Op. (S/)',
            'margen_operativo' => 'Margen Op. (S/)',
            'pct_margen_op' => '% Mg.Op',
            'gasto_venta' => 'Gasto Venta (S/)',
            'comision_venta' => 'Com. Venta (S/)',
            'margen_d_gasto' => 'Margen D.Gasto (S/)',
            'margen_despues_gasto' => 'Margen D.Gasto (S/)',
            'pct_margen_d_gasto' => '% Mg.DGasto',
            'precio_bruto_50kg' => 'P. Bruto 50kg (S/)',
            'precio_neto_50kg' => 'P. Neto 50kg (S/)',
            'precio_neto_unit' => 'P. Neto Unit. (S/)',
            'costo_unit' => 'Costo Unit. (S/)',
        ];

        $lower = strtolower($col);
        if (isset($map[$lower])) {
            return $map[$lower];
        }

        return ucwords(str_replace('_', ' ', $col));
    }

    private function getAiSetting(string $configKey, string $envKey, string $default = ''): string
    {
        $val = config($configKey);
        if (is_string($val) && trim($val) !== '') {
            return trim($val);
        }

        $envVal = $_ENV[$envKey] ?? $_SERVER[$envKey] ?? getenv($envKey);
        if (is_string($envVal) && trim($envVal) !== '') {
            return trim($envVal);
        }

        // Respaldo directo leyendo .env si Apache/Laragon tiene variables_order sin E o caché stale
        static $parsedEnv = null;
        if ($parsedEnv === null) {
            $parsedEnv = [];
            $envPath = base_path('.env');
            if (is_file($envPath)) {
                foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    $line = trim($line);
                    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                        continue;
                    }
                    [$k, $v] = explode('=', $line, 2);
                    $k = trim($k);
                    $v = trim($v);
                    // Quitar comillas envolventes o comentarios inline
                    if ((str_starts_with($v, '"') && str_ends_with($v, '"')) || (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
                        $v = substr($v, 1, -1);
                    } elseif (str_contains($v, ' #')) {
                        $v = trim(explode(' #', $v, 2)[0]);
                    }
                    $parsedEnv[$k] = $v;
                }
            }
        }

        return isset($parsedEnv[$envKey]) && $parsedEnv[$envKey] !== ''
            ? $parsedEnv[$envKey]
            : $default;
    }

    /**
     * Enrutador Multi-IA económico con respaldo automático (Google Gemini Flash -> DeepSeek).
     */
    private function callLLMJson(string $systemPrompt, string $userPrompt, array $history = [], int $thinkingBudget = 0): array
    {
        $primary = strtolower($this->getAiSetting('services.ai.driver', 'AI_DRIVER', 'gemini'));
        $fallback = strtolower($this->getAiSetting('services.ai.fallback_driver', 'AI_FALLBACK_DRIVER', 'deepseek'));

        $drivers = array_values(array_unique(array_filter([$primary, $fallback, 'gemini', 'deepseek'])));
        $errors = [];

        foreach ($drivers as $drv) {
            try {
                if ($drv === 'gemini') {
                    $parsed = $this->callGeminiJson($systemPrompt, $userPrompt, $history, $thinkingBudget);
                    return ['data' => $parsed, 'provider' => 'gemini'];
                }
                if ($drv === 'deepseek') {
                    $parsed = $this->callDeepSeekJson($systemPrompt, $userPrompt, $history);
                    return ['data' => $parsed, 'provider' => 'deepseek'];
                }
            } catch (\Throwable $e) {
                $errors[] = "{$drv}: " . $e->getMessage();
                Log::warning("QUIPU AI Driver '{$drv}' falló, probando respaldo...", ['err' => $e->getMessage()]);
            }
        }

        Log::error('QUIPU AI: Todos los proveedores fallaron', ['errors' => $errors]);
        return ['error' => 'No fue posible conectar con el motor de IA en este momento.'];
    }

    private function callGeminiJson(string $systemPrompt, string $userPrompt, array $history, int $thinkingBudget = 0): array
    {
        $apiKey = $this->getAiSetting('services.gemini.key', 'GEMINI_API_KEY', '');
        if ($apiKey === '') {
            throw new \RuntimeException('GEMINI_API_KEY vacío');
        }

        $model = $this->getAiSetting('services.gemini.model', 'GEMINI_MODEL', 'gemini-flash-latest');
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $contents = [];
        foreach ($history as $h) {
            $role = ($h['role'] ?? 'user') === 'assistant' ? 'model' : 'user';
            $text = trim((string) ($h['content'] ?? ''));
            if ($text !== '') {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => $text]],
                ];
            }
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $userPrompt]],
        ];

        $resp = Http::withOptions(['verify' => false])
            ->timeout(35)
            ->post($url, [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.05,
                    'responseMimeType' => 'application/json',
                    'thinkingConfig' => [
                        'thinkingBudget' => $thinkingBudget,
                    ],
                ],
            ]);

        if ($resp->failed()) {
            throw new \RuntimeException('HTTP ' . $resp->status() . ': ' . substr($resp->body(), 0, 220));
        }

        $parts = $resp->json('candidates.0.content.parts') ?? [];
        $text = '';
        foreach ($parts as $p) {
            if (empty($p['thought']) && isset($p['text'])) {
                $text .= $p['text'];
            }
        }
        if ($text === '' && isset($parts[0]['text'])) {
            $text = $parts[0]['text'];
        }

        return $this->decodeJsonStrict($text);
    }

    private function callDeepSeekJson(string $systemPrompt, string $userPrompt, array $history): array
    {
        $apiKey = $this->getAiSetting('services.deepseek.key', 'DEEPSEEK_API_KEY', '');
        if ($apiKey === '') {
            throw new \RuntimeException('DEEPSEEK_API_KEY vacío');
        }

        $baseUrl = rtrim($this->getAiSetting('services.deepseek.base_url', 'DEEPSEEK_BASE_URL', 'https://api.deepseek.com'), '/');
        $model = $this->getAiSetting('services.deepseek.model', 'DEEPSEEK_MODEL', 'deepseek-chat');

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];
        foreach ($history as $h) {
            $role = ($h['role'] ?? 'user') === 'assistant' ? 'assistant' : 'user';
            $text = trim((string) ($h['content'] ?? ''));
            if ($text !== '') {
                $messages[] = ['role' => $role, 'content' => $text];
            }
        }
        $messages[] = ['role' => 'user', 'content' => $userPrompt];

        $resp = Http::withOptions(['verify' => false])
            ->timeout(40)
            ->withToken($apiKey)
            ->post("{$baseUrl}/chat/completions", [
                'model' => $model,
                'messages' => $messages,
                'temperature' => 0.05,
                'max_tokens' => 2500,
                'response_format' => ['type' => 'json_object'],
            ]);

        if ($resp->failed()) {
            throw new \RuntimeException('HTTP ' . $resp->status() . ': ' . substr($resp->body(), 0, 220));
        }

        $text = (string) ($resp->json('choices.0.message.content') ?? '');
        return $this->decodeJsonStrict($text);
    }

    private function decodeJsonStrict(string $raw): array
    {
        $clean = trim($raw);
        if (preg_match('/```(?:json)?\s*(.*?)\s*```/s', $clean, $m)) {
            $clean = trim($m[1]);
        }

        $decoded = json_decode($clean, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($clean, '{');
        $end = strrpos($clean, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $sub = substr($clean, $start, $end - $start + 1);
            $decoded = json_decode($sub, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        throw new \RuntimeException('Respuesta de IA no es JSON válido: ' . substr($raw, 0, 180));
    }
}
