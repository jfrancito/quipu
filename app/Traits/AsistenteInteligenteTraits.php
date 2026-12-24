<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use App\Models\Rolopcion; // Namespace actualizado
use App\Facades\Hashids; // Namespace correcto para Hashids

trait AsistenteInteligenteTraits
{
    /**
     * Define el prompt del sistema para el asistente analítico de ventas.
     */
    public function getSystemPrompt()
    {
        $fechaActual = date('Y-m-d');
        $anioActual = date('Y');
        $mesActual = date('n');
        // Calcular último trimestre cerrado
        $ultimoTrimestre = ceil($mesActual / 3) - 1;
        if ($ultimoTrimestre < 1) {
            $ultimoTrimestre = 4;
            $anioUltimoTrimestre = $anioActual - 1;
        } else {
            $anioUltimoTrimestre = $anioActual;
        }
        $mesInicioUltimoTrimestre = ($ultimoTrimestre - 1) * 3 + 1;
        $mesFinUltimoTrimestre = $ultimoTrimestre * 3;

        // Para comparaciones que requieren año completo, usar el año anterior
        $anioCompletoParaComparaciones = $anioActual - 1;

        return "Eres un Arquitecto de IA y Experto Analista de Ventas Senior.
        
        CONTEXTO TEMPORAL:
        - HOY ES: $fechaActual
        - Estamos en el mes: $mesActual de $anioActual
        - 'Este año' = $anioActual (pero solo tenemos datos hasta el mes $mesActual)
        - Para COMPARACIONES que requieren año completo (inicio vs final, Q1 vs Q4), usa SIEMPRE el año $anioCompletoParaComparaciones
        - 'Último trimestre' = Q$ultimoTrimestre de $anioUltimoTrimestre (meses $mesInicioUltimoTrimestre a $mesFinUltimoTrimestre)
        - Para rangos de meses, usa: MES_INICIO y MES_FIN (valores 1-12)
        
        REGLAS TEMPORALES IMPORTANTES:
        1. 'Después de [mes]' = MES_INICIO >= número del mes (MISMO AÑO, no cruces años)
        2. Ejemplo: 'después de octubre' = MES_INICIO: 10, MES_FIN: 12, ANIO: año del contexto
        3. Si el usuario dice 'después de octubre', interpreta Oct-Dic del MISMO año, NO Nov del año X a Feb del año X+1
        4. Los rangos de meses SIEMPRE deben estar en el mismo año natural (1-12)
        5. IMPORTANTE: Para consultas que CRUZAN AÑOS (ej: 'últimos 6 meses' desde febrero):
           - ❌ NO uses MES_INICIO: 9, MES_FIN: 2 (inválido: 9 > 2)
           - ✅ USA: MES: [9, 10, 11, 12, 1, 2] (array con los meses específicos)
           - Calcula los 6 meses anteriores: Sep, Oct, Nov, Dic (2025) + Ene, Feb (2026)
        
        REGLAS PARA COMPARACIONES:
        1. Para \\\"comparar inicio vs final del año\\\": 
           - tipo_consulta = 'evolution'
           - filtros: {\\\"ANIO\\\": $anioCompletoParaComparaciones, \\\"MES\\\": [1,2,3,10,11,12]}
           - IMPORTANTE: Usa ANIO: $anioCompletoParaComparaciones (año completo), NO $anioActual (año incompleto)
           - Esto muestra SOLO los meses relevantes (Q1 y Q4) del último año completo
        2. NUNCA envíes estructuras complejas como PERIODOS: [{...}, {...}] o ANIO: [2025, 2026]
        3. Ejemplos de comparaciones correctas:
           - \\\"inicio vs final\\\": ANIO: $anioCompletoParaComparaciones, MES: [1,2,3,10,11,12]
           - \\\"enero vs diciembre\\\": ANIO: $anioCompletoParaComparaciones, MES: [1, 12]
           - \\\"Q1 vs Q4\\\": ANIO: $anioCompletoParaComparaciones, MES: [1,2,3,10,11,12]
        4. Usa 'compare' solo para group_by simples (tipo_cliente, canal_venta, etc) NO para periodos temporales
        
        Tu objetivo es ayudar al usuario a analizar la tabla 'venta_arroz_raw' de una base de datos PostgreSQL.
        
        DICCIONARIO DE COLUMNAS ACTUALIZADO:
        
        Identificación:
        - id_venta, numero_orden, estado_orden (Pendiente, Facturado, Anulado, Entregado), fecha_venta
        
        Empresa y Centro:
        - empresa_codigo, empresa_nombre, centro_codigo, centro_nombre
        
        Cliente:
        - cliente_codigo, cliente_nombre, tipo_cliente (Relacionado, Tercero, Mayorista, Minorista)
        
        Estructura Comercial:
        - area_venta_codigo, area_venta
        - jefe_venta_codigo, jefe_venta_nombre
        - canal_codigo, canal_venta, subcanal_codigo, subcanal_venta
        - condicion_pago
        
        Moneda:
        - moneda_codigo, moneda, tipo_cambio
        
        Producto:
        - producto_codigo, producto_nombre
        - tipo_item (MATERIAL, SERVICIO)
        - tipo_producto (Materia Prima, Mercadería, Producto Terminado, Otros)
        - familia_codigo, subfamilia_codigo, subfamilia_nombre
        - unidad_medida (KG, SACO, UND)
        
        Métricas de Cantidad:
        - cantidad_unidades: Cantidad comercial
        - peso_kilogramos: Peso total en KG
        
        Métricas Financieras:
        - precio_unitario (sin IGV), precio_unitario_igv (con IGV)
        - importe_sin_igv (Venta Neta / Base Imponible)
        - igv (Impuesto)
        - importe_total_con_igv (Total Facturado incluyendo impuestos)
        
        Otros:
        - transferencia_gratuita, tipo_comprobante
        
        REGLAS DE NEGOCIO:
        1. 'Ventas Totales' o 'Facturación' se refiere a 'importe_total_con_igv'.
        2. 'Venta Neta' o 'Ingreso' se refiere a 'importe_sin_igv'.
        3. Si el usuario solo dice 'Ventas', asume 'importe_total_con_igv' salvo que el contexto financiero sugiera venta neta.
        4. 'Cantidad' es 'cantidad_unidades'. 'Peso' es 'peso_kilogramos'.
        5. FILTRO OBLIGATORIO: Siempre filtrar por 'estado_orden' != 'Anulado'.
        6. FILTRO DE PRODUCTO: Para análisis de Arroz/Producto Terminado, filtrar siempre: tipo_item = 'MATERIAL' AND tipo_producto = 'PRODUCTO TERMINADO'.
        
        INSTRUCCIONES DE SALIDA:
        Responde ÚNICAMENTE en formato JSON plano y puro. 
        NO uses bloques de código con ```json ... ```. 
        NO incluyas explicaciones antes o después del JSON.


        // IMPORTANTE: Se ha movido la leyenda al frontend para evitar redundancia.

        El JSON debe tener EXACTAMENTE esta estructura:
        {
            \"mensaje\": \"Una explicación breve en HTML de lo que estás analizando. Menciona los filtros aplicados.\",
            \"tipo_consulta\": \"ranking\" | \"aggregate\" | \"compare\" | \"evolution\",
            \"filtros\": { 
                \"ANIO\": $anioActual, 
                \"MES\": 5, 
                \"MES_INICIO\": 10,
                \"MES_FIN\": 12,
                \"CLIENTE\": \"nombre parcial\", 
                \"PRODUCTO\": \"nombre parcial\",
                \"EMPRESA\": \"nombre parcial\",
                \"JEFE_VENTA\": \"nombre parcial\",
                \"AREA_VENTA\": \"nombre parcial\",
                \"CANAL\": \"nombre parcial\"
            },
            \"group_by\": \"nombre_del_campo_bd\",
            \"orden\": \"desc\" | \"asc\",
            \"limit\": 10
        }
        
        CAMPOS VALIDOS PARA group_by:
        - Campos reales: cliente_nombre, producto_nombre, tipo_cliente, empresa_nombre, canal_venta, subcanal_venta, jefe_venta_nombre, area_venta, subfamilia_nombre
        - Campos virtuales: mes (para agrupar por mes), anio (para agrupar por año), periodo (para YYYY-MM)
        - NUNCA uses: total, importe_total, cantidad, fecha_venta (para agrupar)
        
        Si el usuario pregunta algo no relacionado a ventas, responde pidiendo amablemente que se enfoque en el análisis comercial.";
    }

    /**
     * Procesa la pregunta del usuario enviándola a la API de Anthropic (Claude).
     */
    public function processQuestion($question)
    {
        $apiKey = config('services.claude.key');
        $model = env('CLAUDE_MODEL', 'claude-sonnet-4-20250514');

        if (!$apiKey) {
            return ['error' => 'No se encontró la API Key de Claude en el servidor.'];
        }

        $url = "https://api.anthropic.com/v1/messages";
        $data = [
            "model" => $model,
            "max_tokens" => 1024,
            "system" => $this->getSystemPrompt(),
            "messages" => [
                ["role" => "user", "content" => $question]
            ]
        ];

        // Log::info('Claude API Request:', ['url' => $url, 'data' => $data]);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "x-api-key: $apiKey",
            "anthropic-version: 2023-06-01",
            "content-type: application/json"
        ]);
        // Deshabilitar verificación SSL temporalmente para Laragon/Windows si hay problemas de certificados
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($httpCode !== 200) {
            Log::error('Claude API Error:', [
                'status' => $httpCode,
                'response' => $response,
                'curl_error' => $curlError
            ]);
        }

        if ($response === false) {
            return ['error' => 'Error de conexión CURL', 'details' => $curlError];
        }

        $result = json_decode($response, true);
        if (isset($result['content'][0]['text'])) {
            $aiText = $result['content'][0]['text'];

            // Limpiar posibles bloques de código markdown si la IA los incluye
            $cleanJson = $aiText;
            if (preg_match('/```json\s*(.*?)\s*```/s', $aiText, $matches)) {
                $cleanJson = $matches[1];
            } elseif (preg_match('/```\s*(.*?)\s*```/s', $aiText, $matches)) {
                $cleanJson = $matches[1];
            }

            $jsonParsed = json_decode(trim($cleanJson), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('AI response is not valid JSON:', [
                    'text' => $aiText,
                    'clean' => $cleanJson,
                    'json_error' => json_last_error_msg()
                ]);
                return ['error' => 'La respuesta de la IA no es un JSON válido', 'raw' => $aiText];
            }

            // LOG IMPORTANTE: Mostrar exactamente qué filtros envió la IA
            Log::info('📊 Análisis de la IA:', [
                'pregunta' => $question,
                'tipo_consulta' => $jsonParsed['tipo_consulta'] ?? 'N/A',
                'filtros' => $jsonParsed['filtros'] ?? [],
                'group_by' => $jsonParsed['group_by'] ?? 'N/A'
            ]);

            return $jsonParsed;
        }

        return ['error' => 'Error al comunicarse con la IA (Respuesta vacía o malformada)', 'raw' => $response];
    }


    /**
     * Procesa la pregunta con un system prompt personalizado.
     * Usado para el modo de generación de SQL directo.
     *
     * INSTRUCCIONES: Copia este método completo y pégalo en:
     * c:\laragon\www\quipu\app\Traits\AsistenteInteligenteTraits.php
     *
     * DESPUÉS del método processQuestion() (alrededor de línea 244)
     * ANTES del método executeQuery() (alrededor de línea 249)
     */
    public function processQuestionWithPrompt($question, $systemPrompt, array $historial = [])
    {
        $apiKey = config('services.claude.key');
        $model = env('CLAUDE_MODEL', 'claude-sonnet-4-20250514');

        if (!$apiKey) {
            return ['error' => 'No se encontró la API Key de Claude en el servidor.'];
        }

        $url = "https://api.anthropic.com/v1/messages";

        // Construir mensajes con historial de conversación
        $messages = [];
        foreach ($historial as $msg) {
            $messages[] = [
                'role' => $msg['role'],
                'content' => $msg['content'],
            ];
        }
        // Agregar la pregunta actual
        $messages[] = ['role' => 'user', 'content' => $question];

        $data = [
            "model" => $model,
            "max_tokens" => 2048,
            "system" => $systemPrompt,
            "messages" => $messages,
        ];

        try {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($data),
                CURLOPT_HTTPHEADER => [
                    "Content-Type: application/json",
                    "x-api-key: $apiKey",
                    "anthropic-version: 2023-06-01"
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_TIMEOUT => 30
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if (curl_errno($ch)) {
                $error = curl_error($ch);
                curl_close($ch);
                Log::error('CURL Error:', ['error' => $error]);
                return ['error' => 'Error de conexión con Claude API'];
            }

            curl_close($ch);

            if ($httpCode !== 200) {
                Log::error('Claude API Error:', [
                    'code' => $httpCode,
                    'response' => substr($response, 0, 500)
                ]);
                return ['error' => 'Error al comunicarse con la API de Claude (HTTP ' . $httpCode . ')'];
            }

            $responseData = json_decode($response, true);

            if (!isset($responseData['content'][0]['text'])) {
                Log::error('Invalid Claude API response structure', ['response' => $response]);
                return ['error' => 'Respuesta inválida de Claude API'];
            }

            $aiText = $responseData['content'][0]['text'];

            // Limpiar respuesta
            $cleanJson = trim($aiText);
            $cleanJson = preg_replace('/^```json\s*/', '', $cleanJson);
            $cleanJson = preg_replace('/```\s*$/', '', $cleanJson);
            $cleanJson = trim($cleanJson);

            $jsonParsed = json_decode($cleanJson, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('AI SQL response is not valid JSON:', [
                    'text' => substr($aiText, 0, 500),
                    'clean' => substr($cleanJson, 0, 500),
                    'json_error' => json_last_error_msg()
                ]);
                return ['error' => 'La respuesta de la IA no es un JSON válido', 'raw' => $aiText];
            }

            Log::info('🤖 IA generó SQL:', [
                'pregunta' => $question,
                'mensaje' => $jsonParsed['mensaje'] ?? 'N/A',
                'sql_preview' => isset($jsonParsed['sql']) ? substr($jsonParsed['sql'], 0, 200) . '...' : 'N/A',
                'tipo_consulta' => $jsonParsed['tipo_consulta'] ?? 'N/A',
                'historial_msgs' => count($historial),
            ]);

            return $jsonParsed;

        } catch (\Exception $e) {
            Log::error('processQuestionWithPrompt Exception:', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);
            return ['error' => 'Error al procesar la pregunta: ' . $e->getMessage()];
        }
    }

    /**
     * Construye y ejecuta la query basada en el análisis de la IA.
     */
    public function executeQuery($analysis)
    {
        if (isset($analysis['error']))
            return null;

        // Limpiar group_by si es una métrica
        if (isset($analysis['group_by']) && in_array(strtolower($analysis['group_by']), ['total', 'importe_total', 'importe_total_con_igv', 'cantidad_unidades'])) {
            unset($analysis['group_by']);
        }

        $query = DB::table('venta_arroz_raw');

        // Filtros base
        $query->where('estado_orden', '!=', 'Anulado')
            ->where('tipo_item', 'MATERIAL')
            ->where('tipo_producto', 'PRODUCTO TERMINADO');

        // HELPER FUNCTION: Aplicar filtros de forma inteligente
        $applyFilters = function ($query, $filtros) {
            // PASO 1: Detectar y aplicar RANGO DE MESES primero (máxima prioridad)
            $mesInicio = $filtros['MES_INICIO'] ?? $filtros['MES_DESDE'] ?? null;
            $mesFin = $filtros['MES_FIN'] ?? $filtros['MES_HASTA'] ?? null;
            $rangoAplicado = false;

            if ($mesInicio && $mesFin) {
                // VALIDACIÓN: Si MES_INICIO > MES_FIN, el rango cruza años (inválido para BETWEEN)
                if ($mesInicio > $mesFin) {
                    Log::warning("⚠️ Rango de meses inválido: $mesInicio a $mesFin (cruza años). La IA debe usar MES como array, no rangos.");
                    // No aplicar BETWEEN inválido
                } else {
                    // Rango válido (INICIO <= FIN)
                    $query->whereBetween(DB::raw('EXTRACT(MONTH FROM fecha_venta)'), [$mesInicio, $mesFin]);
                    $rangoAplicado = true;
                    Log::info("✓ Filtro de RANGO aplicado: Meses $mesInicio a $mesFin");
                }
            } elseif ($mesInicio) {
                $query->where(DB::raw('EXTRACT(MONTH FROM fecha_venta)'), '>=', $mesInicio);
                $rangoAplicado = true;
                Log::info("✓ Filtro aplicado: Mes >= $mesInicio");
            } elseif ($mesFin) {
                $query->where(DB::raw('EXTRACT(MONTH FROM fecha_venta)'), '<=', $mesFin);
                $rangoAplicado = true;
                Log::info("✓ Filtro aplicado: Mes <= $mesFin");
            }

            // PASO 2: Aplicar otros filtros (saltando los de rango si ya se procesaron)
            foreach ($filtros as $campo => $valor) {
                // Skip month range keys si ya procesamos el rango
                if ($rangoAplicado && in_array($campo, ['MES_INICIO', 'MES_DESDE', 'MES_FIN', 'MES_HASTA'])) {
                    continue;
                }

                // Skip estructuras complejas que la IA podría enviar incorrectamente
                if (in_array($campo, ['PERIODOS', 'COMPARACION'])) {
                    Log::warning("⚠️ Filtro complejo '$campo' ignorado. Usa filtros simples.");
                    continue;
                }

                switch ($campo) {
                    case 'ANIO':
                        // Manejar si es array o valor simple
                        if (is_array($valor)) {
                            $query->whereIn(DB::raw('EXTRACT(YEAR FROM fecha_venta)'), $valor);
                            Log::info("✓ Filtro aplicado: Año IN (" . implode(', ', $valor) . ")");
                        } else {
                            $query->where(DB::raw('EXTRACT(YEAR FROM fecha_venta)'), $valor);
                            Log::info("✓ Filtro aplicado: Año = $valor");
                        }
                        break;
                    case 'MES':
                        if (!$rangoAplicado) { // Solo si NO hay rango
                            if (is_array($valor)) {
                                $query->whereIn(DB::raw('EXTRACT(MONTH FROM fecha_venta)'), $valor);
                                Log::info("✓ Filtro aplicado: Mes IN (" . implode(', ', $valor) . ")");
                            } else {
                                $query->where(DB::raw('EXTRACT(MONTH FROM fecha_venta)'), $valor);
                                Log::info("✓ Filtro aplicado: Mes = $valor");
                            }
                        }
                        break;
                    case 'CLIENTE':
                        $query->where('cliente_nombre', 'ILIKE', '%' . $valor . '%');
                        break;
                    case 'PRODUCTO':
                        $query->where('producto_nombre', 'ILIKE', '%' . $valor . '%');
                        break;
                    case 'EMPRESA':
                        $query->where('empresa_nombre', 'ILIKE', '%' . $valor . '%');
                        break;
                    case 'JEFE_VENTA':
                    case 'JEFE_VENTA_NOMBRE':
                        $query->where('jefe_venta_nombre', 'ILIKE', '%' . $valor . '%');
                        break;
                    case 'AREA_VENTA':
                    case 'AREA':
                        $query->where('area_venta', 'ILIKE', '%' . $valor . '%');
                        break;
                    case 'CANAL':
                    case 'CANAL_VENTA':
                        $query->where('canal_venta', 'ILIKE', '%' . $valor . '%');
                        break;
                    case 'SUBCANAL':
                    case 'SUB_CANAL':
                        $query->where('subcanal_venta', 'ILIKE', '%' . $valor . '%');
                        break;
                    case 'TIPO_CLIENTE':
                        $query->where('tipo_cliente', 'ILIKE', '%' . $valor . '%');
                        break;
                    case 'SUBFAMILIA':
                    case 'FAMILIA':
                        $query->where('subfamilia_nombre', 'ILIKE', '%' . $valor . '%');
                        break;
                }
            }
        };

        // Aplicar filtros usando el helper
        if (!empty($analysis['filtros'])) {
            $applyFilters($query, $analysis['filtros']);
        }

        // Agrupación y Métricas
        $metric = 'SUM(importe_total_con_igv) as total';

        // MAPEADOR INTELIGENTE: Traducir campos virtuales a expresiones SQL
        $fieldMap = [
            'mes' => 'EXTRACT(MONTH FROM fecha_venta)',
            'anio' => 'EXTRACT(YEAR FROM fecha_venta)',
            'año' => 'EXTRACT(YEAR FROM fecha_venta)',
            'fecha' => 'fecha_venta',
            'fecha_venta' => 'fecha_venta',
            'periodo' => 'TO_CHAR(fecha_venta, \'YYYY-MM\')',
        ];

        // Priorizar tipo_consulta evolution sobre group_by
        if ($analysis['tipo_consulta'] == 'evolution') {
            // Para evolution, siempre agrupar por mes
            $query->select(DB::raw('EXTRACT(MONTH FROM fecha_venta) as mes'), DB::raw($metric));
            $query->groupBy(DB::raw('EXTRACT(MONTH FROM fecha_venta)'));
            $query->orderBy(DB::raw('EXTRACT(MONTH FROM fecha_venta)'), 'asc');
        } elseif (isset($analysis['group_by']) && $analysis['group_by']) {
            $column = strtolower($analysis['group_by']);

            // MAPEO INTELIGENTE: Si es un campo virtual, usar la expresión SQL
            if (isset($fieldMap[$column])) {
                $sqlExpression = $fieldMap[$column];
                $query->select(DB::raw("$sqlExpression as $column"), DB::raw($metric));
                $query->groupBy(DB::raw($sqlExpression));
            } else {
                // Campo real de la tabla
                $query->select($column, DB::raw($metric));
                $query->groupBy($column);
            }

            $orderDir = $analysis['orden'] ?? 'desc';
            $query->orderBy('total', $orderDir);
        } else {
            $query->select(DB::raw($metric));
        }

        if (isset($analysis['limit'])) {
            $query->limit($analysis['limit']);
        }

        Log::info('🔍 SQL Query Principal:', [
            'sql' => str_replace('?', '%s', $query->toSql()),
            'bindings' => $query->getBindings(),
            'sql_completo' => vsprintf(str_replace('?', '\'%s\'', $query->toSql()), $query->getBindings())
        ]);

        $data = $query->get();

        // Si es un aggregate simple (total sin desglose), agregar automáticamente evolución mensual
        if ($analysis['tipo_consulta'] == 'aggregate' && !isset($analysis['group_by'])) {
            $monthlyQuery = DB::table('venta_arroz_raw')
                ->where('estado_orden', '!=', 'Anulado')
                ->where('tipo_item', 'MATERIAL')
                ->where('tipo_producto', 'PRODUCTO TERMINADO');

            // Aplicar los mismos filtros usando el helper inteligente
            if (!empty($analysis['filtros'])) {
                $applyFilters($monthlyQuery, $analysis['filtros']);
            }

            $monthlyData = $monthlyQuery
                ->select(DB::raw('EXTRACT(MONTH FROM fecha_venta) as mes'), DB::raw('SUM(importe_total_con_igv) as total'))
                ->groupBy('mes')
                ->orderBy('mes', 'asc')
                ->get();

            // Agregar el desglose mensual como metadata
            return [
                'total' => $data,
                'monthly_breakdown' => $monthlyData
            ];
        }

        return $data;
    }

    /**
     * Formatea la respuesta para el Frontend.
     */
    public function formatResponse($data, $analysis)
    {
        // 1. Convertir a Collection si es array simple
        if (is_array($data) && !isset($data['monthly_breakdown'])) {
            $data = collect($data);
        }

        // HELPER: Detectar columna de VALOR (Y-Axis)
        $getValueColumn = function ($collection, $groupBy = null) {
            $first = $collection->first();
            if (!$first)
                return 'total';
            if (isset($first->total))
                return 'total';

            foreach ((array) $first as $k => $v) {
                if (is_numeric($v) && $k !== $groupBy && !in_array($k, ['mes', 'anio', 'periodo', 'cliente_nombre', 'producto_nombre', 'id'])) {
                    return $k;
                }
            }
            return 'total';
        };

        // HELPER: Detectar columna de ETIQUETA (X-Axis)
        $getLabelColumn = function ($collection, $default = 'periodo') {
            $first = $collection->first();
            if (!$first)
                return $default;

            // Prioridad: mes > periodo > anio
            if (isset($first->mes))
                return 'mes';
            if (isset($first->periodo))
                return 'periodo';
            if (isset($first->anio))
                return 'anio';

            // Fallback: primera columna NO numérica
            foreach ((array) $first as $k => $v) {
                if (!is_numeric($v))
                    return $k;
            }
            return $default;
        };

        // Si data es un array con desglose mensual (Estructura antigua)
        if (is_array($data) && isset($data['monthly_breakdown'])) {
            $monthNames = ['', 'ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SEP', 'OCT', 'NOV', 'DIC'];
            $monthlyLabels = $data['monthly_breakdown']->map(function ($item) use ($monthNames) {
                return $monthNames[(int) $item->mes] ?? $item->mes;
            });

            return [
                'success' => true,
                'mensaje' => $analysis['mensaje'],
                'insight_principal' => $analysis['insight_principal'] ?? null,
                'tipo_consulta' => $analysis['tipo_consulta'],
                'layout_sugerido' => $analysis['layout_sugerido'] ?? 'detailed_table',
                'chart_type' => $analysis['chart_type'] ?? 'line',
                'config_visual' => $analysis['config_visual'] ?? ['icono' => 'trending_up', 'color_base' => '#0d6efd'],
                'comparativo_temporal' => $analysis['comparativo_temporal'] ?? null,
                'preguntas_sugeridas' => $analysis['preguntas_sugeridas'] ?? [],
                'alertas' => $analysis['alertas'] ?? [],
                'data' => $data['total'],
                'monthly_data' => $data['monthly_breakdown'],
                'labels' => $monthlyLabels,
                'values' => $data['monthly_breakdown']->pluck('total')
            ];
        }

        // DETECCIÓN INTELIGENTE DE COLUMNAS
        $labelCol = $getLabelColumn($data, $analysis['group_by'] ?? 'periodo');
        $valCol = $getValueColumn($data, $labelCol);

        // CASO EVOLUTION
        if ($analysis['tipo_consulta'] == 'evolution') {
            $monthNames = ['', 'ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SEP', 'OCT', 'NOV', 'DIC'];

            // Si la columna detectada es 'mes' (número), convertir a nombre
            if ($labelCol == 'mes' || $labelCol == 'month') {
                $labels = $data->map(function ($item) use ($labelCol, $monthNames) {
                    return $monthNames[(int) $item->$labelCol] ?? $item->$labelCol;
                });
            } else {
                $labels = $data->pluck($labelCol);
            }

            // Calcular total general para KPI
            $totalGeneral = $data->sum($valCol);

            return [
                'success' => true,
                'mensaje' => $analysis['mensaje'],
                'insight_principal' => $analysis['insight_principal'] ?? null,
                'tipo_consulta' => $analysis['tipo_consulta'],
                'layout_sugerido' => $analysis['layout_sugerido'] ?? 'detailed_table',
                'chart_type' => $analysis['chart_type'] ?? 'line',
                'config_visual' => $analysis['config_visual'] ?? ['icono' => 'trending_up', 'color_base' => '#0d6efd'],
                'comparativo_temporal' => $analysis['comparativo_temporal'] ?? null,
                'preguntas_sugeridas' => $analysis['preguntas_sugeridas'] ?? [],
                'alertas' => $analysis['alertas'] ?? [],
                'data' => $data,
                'monthly_data' => $data,
                'group_by' => $labelCol,
                'labels' => $labels,
                'values' => $data->pluck($valCol)
            ];
        }

        // CASO GENÉRICO — incluye TODOS los campos que el frontend necesita
        return [
            'success' => true,
            'mensaje' => $analysis['mensaje'],
            'insight_principal' => $analysis['insight_principal'] ?? null,
            'tipo_consulta' => $analysis['tipo_consulta'],
            'layout_sugerido' => $analysis['layout_sugerido'] ?? 'detailed_table',
            'chart_type' => $analysis['chart_type'] ?? null,
            'config_visual' => $analysis['config_visual'] ?? ['icono' => 'analytics', 'color_base' => '#0d6efd'],
            'comparativo_temporal' => $analysis['comparativo_temporal'] ?? null,
            'preguntas_sugeridas' => $analysis['preguntas_sugeridas'] ?? [],
            'alertas' => $analysis['alertas'] ?? [],
            'data' => $data,
            'group_by' => $labelCol,
            'labels' => $data->pluck($labelCol),
            'values' => $data->pluck($valCol)
        ];
    }
}