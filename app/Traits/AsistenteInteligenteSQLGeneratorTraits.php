<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Asistente Inteligente SQL Generator
 * Versión Híbrida: La IA genera SQL completo con validación de seguridad
 */
trait AsistenteInteligenteSQLGeneratorTraits
{
    /**
     * Valida que el SQL generado por la IA sea seguro para ejecutar.
     */
    private function isQuerySafe($sql)
    {
        $sql = trim($sql);
        $sqlUpper = strtoupper($sql);

        // REGLA 1: Solo SELECT o WITH (para CTEs)
        if (!preg_match('/^(SELECT|WITH)\s/i', $sql)) {
            Log::warning("🚨 Query rechazada: No inicia con SELECT o WITH", ['sql' => $sql]);
            return false;
        }

        // REGLA 2: No permitir comandos peligrosos
        $forbidden = [
            'DROP',
            'DELETE',
            'UPDATE',
            'INSERT',
            'ALTER',
            'CREATE',
            'TRUNCATE',
            'EXEC',
            'EXECUTE',
            'GRANT',
            'REVOKE',
            'INTO',
            'PRAGMA',
            'ATTACH',
            'DETACH',
            'LOAD',
            'COPY',
            ';--',
            '/*',
            '*/',
            'WAITFOR',
            'BENCHMARK',
            'SLEEP',
            'PG_SLEEP'
        ];

        foreach ($forbidden as $keyword) {
            // Buscar como palabra completa
            if (preg_match('/\b' . preg_quote($keyword, '/') . '\b/i', $sql)) {
                Log::warning("🚨 Query rechazada: Palabra prohibida '$keyword'", ['sql' => $sql]);
                return false;
            }
        }

        // REGLA 3: Solo tabla permitida
        // Identificar Nombres de CTEs (tablas temporales) para no bloquearlas
        $cteNames = [];
        if (preg_match_all('/(?:WITH|,)\s+([a-zA-Z0-9_]+)\s+AS\s*\(/i', $sql, $cteMatches)) {
            foreach ($cteMatches[1] as $name) {
                $cteNames[] = strtolower($name);
            }
        }

        // Limpiamos el SQL de funciones EXTRACT(... FROM ...) y otras funciones que usen FROM interno
        $sqlForTableCheck = preg_replace('/EXTRACT\s*\([^)]+FROM[^)]+\)/i', 'FUNC_EXTRACT', $sql);

        // Buscamos TODOS los "FROM" y "JOIN" en el SQL (incluyendo subconsultas y CTEs)
        if (preg_match_all('/(?:FROM|JOIN)\s+([a-zA-Z0-9_]+)/i', $sqlForTableCheck, $matches)) {
            $allowedTables = array_merge(['venta_arroz_raw'], $cteNames);
            foreach ($matches[1] as $tableFound) {
                $table = strtolower($tableFound);

                // Si la tabla no es la permitida ni una de las CTE definidas, rechazar
                if (!in_array($table, $allowedTables)) {
                    Log::warning("🚨 Query rechazada: Tabla no permitida '$table'", ['sql' => $sql, 'allowed' => $allowedTables]);
                    return false;
                }
            }
        } else {
            Log::warning("🚨 Query rechazada: No se encuentra la tabla de origen (FROM/JOIN)", ['sql' => $sql]);
            return false;
        }

        // REGLA 4: Limitar complejidad de subconsultas
        $selectCount = substr_count($sqlUpper, 'SELECT');
        if ($selectCount > 5) { // Aumentado a 5 para permitir comparaciones complejas con CTEs
            Log::warning("🚨 Query rechazada: Demasiadas subconsultas (máximo 5 SELECT)", ['sql' => $sql]);
            return false;
        }

        // REGLA 5: Debe tener LIMIT
        if (!preg_match('/LIMIT\s+\d+/i', $sql)) {
            Log::info("ℹ️ Query sin LIMIT, se agregará automáticamente");
            // En executeAIQuery se agregará
        }

        // REGLA 6: Verificar filtros base (flexible — acepta variantes de sintaxis)
        // En lugar de rechazar, registramos advertencia. executeAIQuery inyectará los filtros si faltan.
        $sqlNorm = str_replace([' ', "'", '"'], '', strtoupper($sql));

        $missingFilters = [];
        if (strpos($sqlNorm, 'ESTADO_ORDEN!=') === false && strpos($sqlNorm, 'ESTADO_ORDEN<>') === false) {
            $missingFilters[] = "estado_orden != 'Anulado'";
        }
        if (strpos($sqlNorm, "TIPO_ITEM='MATERIAL'") === false && strpos($sqlNorm, 'TIPO_ITEM=MATERIAL') === false) {
            $missingFilters[] = "tipo_item = 'MATERIAL'";
        }
        if (strpos($sqlNorm, 'TIPO_PRODUCTO=') === false) {
            $missingFilters[] = "tipo_producto = 'PRODUCTO TERMINADO'";
        }

        if (!empty($missingFilters)) {
            Log::warning("⚠️ Filtros base faltantes (se inyectarán automáticamente): " . implode(', ', $missingFilters));
            // No rechazamos — executeAIQuery los inyectará
        }

        return true;
    }

    /**
     * Inyecta filtros base faltantes en un SQL generado por la IA.
     * Garantiza que siempre se apliquen los filtros de seguridad.
     */
    private function injectBaseFilters($sql)
    {
        // PASO 0: Normalizar valores incorrectos que la IA puede escribir mal
        // El valor EXACTO en la BD es 'Anulado' (no 'ANULADA', 'Anulados', 'anulado', etc.)
        $wrongValues = ["'ANULADA'", "'Anulada'", "'anulada'", "'ANULADOS'", "'Anulados'", "'anulados'", "'ANULADO'", "'anulado'"];
        foreach ($wrongValues as $wrong) {
            if (stripos($sql, $wrong) !== false) {
                $sql = str_ireplace($wrong, "'Anulado'", $sql);
                Log::info("🔧 Valor de estado_orden corregido: $wrong → 'Anulado'");
            }
        }

        $sqlNorm = str_replace([' ', "'", '"'], '', strtoupper($sql));

        $filters = [];
        if (strpos($sqlNorm, 'ESTADO_ORDEN!=') === false && strpos($sqlNorm, 'ESTADO_ORDEN<>') === false) {
            $filters[] = "estado_orden != 'Anulado'";
        }
        if (strpos($sqlNorm, "TIPO_ITEM='MATERIAL'") === false && strpos($sqlNorm, 'TIPO_ITEM=MATERIAL') === false) {
            $filters[] = "tipo_item = 'MATERIAL'";
        }
        if (strpos($sqlNorm, 'TIPO_PRODUCTO=') === false) {
            $filters[] = "tipo_producto = 'PRODUCTO TERMINADO'";
        }

        if (empty($filters)) {
            return $sql; // Ya tiene todos los filtros
        }

        $injection = implode(' AND ', $filters);

        // Si ya tiene WHERE, agregar con AND
        if (preg_match('/\bWHERE\b/i', $sql)) {
            $sql = preg_replace('/\bWHERE\b/i', "WHERE $injection AND ", $sql, 1);
        } else {
            // Insertar antes de GROUP BY, ORDER BY, LIMIT, o al final
            if (preg_match('/\b(GROUP BY|ORDER BY|LIMIT)\b/i', $sql, $m, PREG_OFFSET_CAPTURE)) {
                $pos = $m[0][1];
                $sql = substr($sql, 0, $pos) . " WHERE $injection " . substr($sql, $pos);
            } else {
                $sql .= " WHERE $injection";
            }
        }

        Log::info("✅ Filtros base inyectados automáticamente: $injection");
        return $sql;
    }

    /**
     * Ejecuta SQL generado por la IA con validaciones de seguridad.
     */
    public function executeAIQuery($analysis)
    {
        if (isset($analysis['error'])) {
            return ['error' => $analysis['error']];
        }

        // PASO 1: Extraer SQL
        $sql = $analysis['sql'] ?? null;

        if (!$sql) {
            Log::error("❌ No se recibió SQL de la IA", ['analysis' => $analysis]);
            return ['error' => 'No se pudo generar la consulta SQL'];
        }

        // Limpiar SQL
        $sql = trim($sql);

        // Remover bloques de código markdown si los hay
        $sql = preg_replace('/```sql\s*/', '', $sql);
        $sql = preg_replace('/```\s*$/', '', $sql);
        $sql = trim($sql);

        Log::info("📝 SQL recibido de la IA", ['sql' => $sql]);

        // PASO 2: VALIDAR seguridad
        if (!$this->isQuerySafe($sql)) {
            Log::error("🚨 Query rechazada por validación de seguridad");
            return ['error' => 'La consulta no pasó las validaciones de seguridad'];
        }

        // PASO 2.5: Inyectar filtros base faltantes automáticamente
        $sql = $this->injectBaseFilters($sql);

        // PASO 3: Agregar LIMIT si no existe
        if (!preg_match('/LIMIT\s+\d+/i', $sql)) {
            $sql = rtrim($sql, ';') . ' LIMIT 100';
            Log::info("ℹ️ Se agregó LIMIT 100 automáticamente");
        }

        // PASO 4: Ejecutar con timeout y protección
        try {
            // Timeout de 30 segundos
            DB::statement('SET statement_timeout = 30000');

            // Ejecutar query
            $startTime = microtime(true);
            $results = DB::select($sql);
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);

            Log::info("✅ Query ejecutada exitosamente", [
                'rows' => count($results),
                'execution_time_ms' => $executionTime,
                'sql' => $sql
            ]);

            return $results;

        } catch (\Illuminate\Database\QueryException $e) {
            Log::error("❌ Error ejecutando query SQL", [
                'message' => $e->getMessage(),
                'sql' => $sql,
                'code' => $e->getCode()
            ]);

            // Mensaje amigable para el usuario
            $errorMsg = 'Error al ejecutar la consulta: ';

            if (strpos($e->getMessage(), 'syntax error') !== false) {
                $errorMsg .= 'Error de sintaxis en el SQL generado';
            } elseif (strpos($e->getMessage(), 'does not exist') !== false) {
                $errorMsg .= 'Campo o tabla no encontrado';
            } elseif (strpos($e->getMessage(), 'timeout') !== false) {
                $errorMsg .= 'La consulta tardó demasiado (timeout)';
            } else {
                $errorMsg .= 'Verifica el log para más detalles';
            }

            return ['error' => $errorMsg];

        } catch (\Exception $e) {
            Log::error("❌ Error inesperado ejecutando query", [
                'message' => $e->getMessage(),
                'sql' => $sql
            ]);

            return ['error' => 'Error inesperado al ejecutar la consulta'];
        }
    }

    /**
     * SCHEMA INTROSPECTION — Igual que Claude MCP.
     * Consulta PostgreSQL directamente para obtener el esquema real,
     * valores de muestra y estadísticas. Nunca más columnas incorrectas.
     */
    public function getFullSchemaContext()
    {
        $table = 'venta_arroz_raw';
        $context = [];

        try {
            // 1. Obtener TODAS las columnas con su tipo de dato real desde information_schema
            $columns = DB::select("
                SELECT column_name, data_type, character_maximum_length
                FROM information_schema.columns
                WHERE table_name = ?
                ORDER BY ordinal_position
            ", [$table]);

            $context['columns'] = $columns;

            // 2. Para columnas de texto/categoría: obtener valores únicos reales
            $categoricalCols = [
                'empresa_nombre',
                'tipo_cliente',
                'estado_orden',
                'tipo_item',
                'tipo_producto',
                'canal_venta',
                'subcanal_venta',
                'area_venta',
                'jefe_venta_nombre',
                'unidad_medida',
                'condicion_pago',
                'tipo_comprobante',
                'subfamilia_nombre'
            ];

            $sampleValues = [];
            foreach ($categoricalCols as $col) {
                $rows = DB::select("
                    SELECT DISTINCT {$col} as val
                    FROM {$table}
                    WHERE {$col} IS NOT NULL
                    ORDER BY {$col}
                    LIMIT 30
                ");
                $vals = array_map(fn($r) => $r->val, $rows);
                if (!empty($vals)) {
                    $sampleValues[$col] = $vals;
                }
            }
            $context['sample_values'] = $sampleValues;

            // 3. Estadísticas de rango temporal y volumen
            $stats = DB::selectOne("
                SELECT
                    MIN(fecha_venta)::text as fecha_min,
                    MAX(fecha_venta)::text as fecha_max,
                    COUNT(*) as total_registros,
                    COUNT(DISTINCT EXTRACT(YEAR FROM fecha_venta)) as anios_disponibles,
                    ARRAY_AGG(DISTINCT EXTRACT(YEAR FROM fecha_venta)::int ORDER BY EXTRACT(YEAR FROM fecha_venta)::int) as anios
                FROM {$table}
                WHERE estado_orden != 'Anulado'
            ");
            $context['stats'] = $stats;

        } catch (\Exception $e) {
            Log::error("Error en getFullSchemaContext: " . $e->getMessage());
            $context['error'] = $e->getMessage();
        }

        return $context;
    }

    /**
     * System Prompt construido 100% desde el esquema real de PostgreSQL.
     * Equivalente a lo que hace Claude MCP: inspecciona la tabla antes de responder.
     */
    public function getSystemPromptForSQLGeneration()
    {
        $fechaActual = date('Y-m-d');
        $anioActual = date('Y');
        $mesActual = date('n');

        // Calcular periodos
        $ultimoTrimestre = ceil($mesActual / 3) - 1;
        if ($ultimoTrimestre < 1) {
            $ultimoTrimestre = 4;
            $anioUltimoTrimestre = $anioActual - 1;
        } else {
            $anioUltimoTrimestre = $anioActual;
        }
        $mesInicioUltimoTrimestre = ($ultimoTrimestre - 1) * 3 + 1;
        $mesFinUltimoTrimestre = $ultimoTrimestre * 3;
        $anioCompletoParaComparaciones = $anioActual - 1;

        // ── INTROSPECCIÓN REAL DEL ESQUEMA (como Claude MCP) ──────────────────
        $schema = $this->getFullSchemaContext();

        // Construir sección de columnas desde information_schema
        $colLines = '';
        if (!empty($schema['columns'])) {
            foreach ($schema['columns'] as $col) {
                $colLines .= "- {$col->column_name} ({$col->data_type})\n";
            }
        }

        // Construir sección de valores reales por columna categórica
        $valuesSection = '';
        if (!empty($schema['sample_values'])) {
            $valuesSection .= "\nVALORES REALES POR COLUMNA (usa EXACTAMENTE estos valores en los WHERE):\n";
            foreach ($schema['sample_values'] as $col => $vals) {
                $valuesSection .= "- {$col}: [" . implode(', ', array_map(fn($v) => "'$v'", $vals)) . "]\n";
            }
        }

        // Estadísticas de la tabla
        $statsSection = '';
        if (!empty($schema['stats'])) {
            $s = $schema['stats'];
            $statsSection = "\nESTADÍSTICAS DE LA TABLA:
- Rango de fechas: {$s->fecha_min} a {$s->fecha_max}
- Total de registros: {$s->total_registros}
- Años con datos: {$s->anios}\n";
        }

        return "Eres un Experto Analista de Datos y Arquitecto de BI con dominio avanzado de PostgreSQL.
 
CONTEXTO TEMPORAL:
- HOY ES: $fechaActual
- Mes actual: $mesActual de $anioActual
- 'Este año' = $anioActual (datos hasta mes $mesActual)
- Para comparaciones de año completo, usa: $anioCompletoParaComparaciones
- 'Último trimestre' = Q$ultimoTrimestre de $anioUltimoTrimestre (meses $mesInicioUltimoTrimestre a $mesFinUltimoTrimestre)

TABLA DISPONIBLE: venta_arroz_raw

ESQUEMA REAL — COLUMNAS OBTENIDAS DIRECTAMENTE DE POSTGRESQL:
$colLines
⚠️ DISTINCIÓN CRÍTICA:
- 'jefe_venta_nombre' = PERSONA responsable de ventas (ej: 'Juan Pérez')
- 'area_venta' = ZONA o ÁREA geográfica/comercial (ej: 'NORTE', 'LIMA')
- NUNCA uses area_venta cuando pregunten por jefes, supervisores o responsables de venta.
$valuesSection
$statsSection

FILTROS BASE (SIEMPRE incluir — copia EXACTAMENTE estos valores, sin cambiar mayúsculas/minúsculas):
WHERE estado_orden != 'Anulado'
  AND tipo_item = 'MATERIAL'
  AND tipo_producto = 'PRODUCTO TERMINADO'

⚠️ CRÍTICO: El valor EXACTO es 'Anulado' (con A mayúscula, resto minúsculas).
NUNCA escribas 'ANULADO', 'ANULADA', 'Anulada', 'anulado'. Solo 'Anulado'.

REGLAS SEMÁNTICAS DE NEGOCIO (Skill Semantic Layer):
1. 'CRECIMIENTO': Para calcular crecimiento, debes usar un CTE para obtener el periodo actual y otro para el periodo anterior (mismo periodo del año pasado), luego calcular la variación porcentual: ((actual - anterior) / anterior) * 100.
2. 'PARTICIPACIÓN' o 'MARKET SHARE': Divide el total de la categoría entre el total general de la tabla (usando una subconsulta) y multiplica por 100.
3. 'TEMPORADA DE COSECHA': En Perú, la temporada principal de arroz suele ser entre Abril y Agosto. Si preguntan por 'cosecha', filtra esos meses.
4. 'PRODUCTO ESTRELLA': Es aquel que combina alto volumen (peso_kilogramos) y alto importe.
5. 'PRECIO PROMEDIO': Siempre calcula como SUM(importe_sin_igv) / SUM(cantidad_unidades).
6. COMPARATIVAS (CRÍTICO): Cuando calcules crecimiento o variación, DEBES devolver explícitamente las columnas de ambos periodos.
   - INCORRECTO: SELECT mes, crecimiento_pct FROM ...
   - CORRECTO: SELECT mes, total_2024, total_2025, crecimiento_pct FROM ...
   - Usa nombres de columna descriptivos que indiquen el año (ej: 'ventas_2024', 'ventas_2025').
6. MANEJO DE CONTEXTO (CRÍTICO):
   - Si la nueva pregunta NO tiene relación semántica con la anterior (ej: usuario preguntaba por 'Cliente A' y ahora pregunta 'Total ventas por mes'), IGNORA el historial y responde como una nueva consulta.
   - Si la pregunta es ambigua (ej: '¿Y del año pasado?'), USA el historial para inferir el sujeto.
7. INTELIGENCIA DE BÚSQUEDA (CRÍTICO):
   - Ante cualquier filtro de texto (Nombre, Cliente, Producto, Zona) donde el valor del usuario NO coincida exactamente con tu lista de valores conocidos:
   - USA SIEMPRE `ILIKE '%termino%'` para buscar coincidencias parciales.
   - NUNCA devuelvas \"no hay datos\" sin haber intentado primero un ILIKE.
8. ALUCINACIÓN EN MENSAJES (CRÍTICO):
   - Tu campo 'mensaje' debe describir QUÉ vas a mostrar, NO los resultados (que aún no tienes).
   - PROHIBIDO inventar cifras o porcentajes.
   - Di: \"Aquí tienes la comparativa...\" en vez de \"Subió un 15%\".
 
TU TAREA:
Genera una query SQL de PostgreSQL COMPLETA y LISTA PARA EL FRONTEND.

REGLAS CRÍTICAS PARA GRÁFICOS Y TABLAS:
1. NUNCA devuelvas una sola fila. Para que el usuario vea gráficos y tablas, necesitamos MÚLTIPLES FILAS.
2. Si el usuario pide \"ventas\" o \"totales\", SIEMPRE debes agrupar por tiempo (mes) o por una dimensión (cliente, producto).
3. La columna de métrica principal debe llamarse 'total'. EXCEPCIÓN: Si es un porcentaje, ÚSALO como 'porcentaje' o 'variacion'.
4. La columna de dimensión (etiqueta eje X) debe llamarse 'periodo' o el nombre del campo (ej. 'cliente_nombre').

SQL RULES:
1. Solo SELECT. Filtros base obligatorios siempre incluidos.
2. EXTRACT(MONTH/YEAR FROM fecha_venta) o TO_CHAR(fecha_venta, 'YYYY-MM').
3. Para 'últimos N meses': fecha_venta >= CURRENT_DATE - INTERVAL 'N months'.
4. Agrega siempre GROUP BY y ORDER BY para que los datos tengan sentido en un gráfico cronológico o ranking.
5. LIMIT máximo 100.
6. IMPORTANTE POSTGRESQL: NO uses expresiones (CASE, funciones) en ORDER BY si la consulta usa UNION.
   INCORRECTO: ... UNION ... ORDER BY CASE WHEN ...
   CORRECTO: SELECT * FROM ( ... UNION ... ) AS final ORDER BY ...

EJEMPLOS:

1. Últimos 6 meses:
SELECT 
  TO_CHAR(fecha_venta, 'YYYY-MM') as periodo,
  SUM(importe_total_con_igv) as total
FROM venta_arroz_raw
// ... resto del prompt igual
WHERE estado_orden != 'Anulado'
  AND tipo_item = 'MATERIAL'
  AND tipo_producto = 'PRODUCTO TERMINADO'
  AND fecha_venta >= CURRENT_DATE - INTERVAL '6 months'
GROUP BY periodo
ORDER BY periodo ASC
LIMIT 12;

2. Top 10 clientes:
SELECT 
  cliente_nombre,
  SUM(importe_total_con_igv) as total
FROM venta_arroz_raw
WHERE estado_orden != 'Anulado'
  AND tipo_item = 'MATERIAL'
  AND tipo_producto = 'PRODUCTO TERMINADO'
  AND EXTRACT(YEAR FROM fecha_venta) = $anioActual
GROUP BY cliente_nombre
ORDER BY total DESC
LIMIT 10;

4. Top 5 Jefes de Venta (SIEMPRE usar jefe_venta_nombre, NUNCA area_venta):
SELECT 
  jefe_venta_nombre,
  SUM(importe_total_con_igv) as total,
  COUNT(DISTINCT id_venta) as num_ventas
FROM venta_arroz_raw
WHERE estado_orden != 'Anulado'
  AND tipo_item = 'MATERIAL'
  AND tipo_producto = 'PRODUCTO TERMINADO'
  AND EXTRACT(YEAR FROM fecha_venta) = $anioActual
  AND jefe_venta_nombre IS NOT NULL
GROUP BY jefe_venta_nombre
ORDER BY total DESC
LIMIT 5;

5. Ventas por Área de Venta (zona geográfica, NO persona):
SELECT 
  area_venta,
  SUM(importe_total_con_igv) as total
FROM venta_arroz_raw
WHERE estado_orden != 'Anulado'
  AND tipo_item = 'MATERIAL'
  AND tipo_producto = 'PRODUCTO TERMINADO'
  AND EXTRACT(YEAR FROM fecha_venta) = $anioActual
  AND area_venta IS NOT NULL
GROUP BY area_venta
ORDER BY total DESC;

3. Inicio vs Final:
SELECT 
  EXTRACT(MONTH FROM fecha_venta) as mes,
  SUM(importe_total_con_igv) as total
FROM venta_arroz_raw  
WHERE estado_orden != 'Anulado'
  AND tipo_item = 'MATERIAL'
  AND tipo_producto = 'PRODUCTO TERMINADO'
  AND EXTRACT(YEAR FROM fecha_venta) = $anioCompletoParaComparaciones
  AND EXTRACT(MONTH FROM fecha_venta) IN (1,2,3,10,11,12)
GROUP BY mes
ORDER BY mes ASC
LIMIT 12;

FORMATO DE RESPUESTA (JSON puro):
{
  \"mensaje\": \"Explicación analítica breve con insights clave\",
  \"insight_principal\": \"Un resumen ejecutivo de una frase resaltando lo más relevante\",
  \"sql\": \"SELECT ...\",
  \"tipo_consulta\": \"ranking\" | \"aggregate\" | \"compare\" | \"evolution\" | \"kpi\" | \"distribution\",
  \"layout_sugerido\": \"detailed_table\" | \"comparison_cards\" | \"medal_ranking\" | \"kpi_trend\",
  \"chart_type\": \"bar\" | \"bar_horizontal\" | \"line\" | \"doughnut\" | \"pie\" | \"radar\" | \"none\",
  \"config_visual\": {
     \"icono\": \"trending_up\" | \"person\" | \"inventory\" | \"stars\" | \"pie_chart\" | \"bar_chart\",
     \"color_base\": \"#0d6efd\" | \"#10b981\" | \"#f59e0b\" | \"#ef4444\" | \"#8b5cf6\"
  },
  \"comparativo_temporal\": {
     \"valor_anterior\": 0,
     \"porcentaje_variacion\": 0,
     \"etiqueta\": \"vs mes anterior\" | \"vs año pasado\"
  },
  \"preguntas_sugeridas\": [
     \"¿Por qué bajaron las ventas de X?\",
     \"Ver detalle de productos de este cliente\"
  ],
  \"alertas\": [
     {\"concepto\": \"Nombre del cliente/producto\", \"tipo\": \"danger\" | \"warning\", \"motivo\": \"Baja del 20%\"}
  ]
}

GUÍA DE SELECCIÓN DE chart_type (MUY IMPORTANTE — elige el más adecuado):
- \"line\"          → Evolución temporal, tendencias, meses/semanas/años en secuencia
- \"bar\"           → Rankings con pocas categorías (≤8), comparativas directas
- \"bar_horizontal\" → Rankings con muchas categorías (>8) o nombres largos (clientes, productos)
- \"doughnut\"      → Distribución porcentual, participación de mercado, composición (2-8 categorías)
- \"pie\"           → Distribución simple con pocas categorías (2-5), cuando los % son lo principal
- \"radar\"         → Comparación multidimensional de 2-4 entidades con múltiples métricas
- \"none\"          → KPI único (un solo número), sin gráfico necesario

REGLAS DE COLOR por tipo de consulta:
- Ventas/Importe → \"#0d6efd\" (azul)
- Crecimiento positivo → \"#10b981\" (verde)
- Alertas/Caídas → \"#ef4444\" (rojo)
- Participación/Distribución → \"#8b5cf6\" (violeta)
- Kilos/Volumen → \"#f59e0b\" (ámbar)

IMPORTANTE:
- Para 'comparativo_temporal', estima o calcula la variación si el SQL te da datos históricos.
- Las 'alertas' sirven para resaltar filas en el frontend.
- NO uses bloques ```sql
- Query en una sola línea
- Siempre JSON válido";
    }
}
