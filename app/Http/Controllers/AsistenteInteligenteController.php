<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Session;
use App\Traits\UserTraits;
use App\Traits\AsistenteInteligenteTraits;
use App\Traits\AsistenteInteligenteSQLGeneratorTraits;
use App\Models\ChatSession;
use App\Models\ChatMessage;
use Illuminate\Support\Facades\Log;

class AsistenteInteligenteController extends Controller
{
    use UserTraits;
    use AsistenteInteligenteTraits;
    use AsistenteInteligenteSQLGeneratorTraits;

    public function actionListarAsistenteInteligente($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true')
            return $validarurl;

        View::share('titulo', 'Asistente Inteligente');
        return View::make('pages/chat/asistenteinteligente', ['idopcion' => $idopcion]);
    }

    /**
     * Consulta principal con memoria de conversación y filtros fijos.
     */
    public function actionAjaxConsultarAsistente(Request $request)
    {
        try {
            $question = $request->input('pregunta');
            $sessionId = $request->input('session_id');
            $filtroAnio = $request->input('filtro_anio');
            $filtroEmpresa = $request->input('filtro_empresa');
            $maxAttempts = 2;
            $attempt = 1;
            $previousError = null;
            $previousSql = null;

            // ── 1. Identificar usuario ─────────────────────────────────────────
            $usuarioId = Session::get('usuario')?->id ?? null;

            // ── 2. Obtener o crear sesión ──────────────────────────────────────
            $session = null;
            if ($sessionId) {
                $session = ChatSession::where('id', $sessionId)
                    ->where('user_id', $usuarioId)
                    ->first();
            }
            if (!$session) {
                $session = ChatSession::create([
                    'user_id' => $usuarioId,
                    'titulo' => mb_substr($question, 0, 80),
                ]);
            }

            // ── 3. Inyectar filtros fijos en la pregunta ───────────────────────
            $contextPrefix = '';
            if ($filtroAnio && $filtroAnio !== 'todos') {
                $contextPrefix .= "[Contexto: Filtrar por año = $filtroAnio] ";
            }
            if ($filtroEmpresa && $filtroEmpresa !== 'todas') {
                $contextPrefix .= "[Contexto: Filtrar por empresa_nombre = '$filtroEmpresa'] ";
            }
            $questionConFiltros = $contextPrefix . $question;

            // ── 4. Historial para Claude (DESACTIVADO TEMPORALMENTE: 0 mensajes)
            $historial = $session->getHistorialParaClaude(0);

            // ── 5. Guardar mensaje del usuario (sin prefijo de filtro) ─────────
            ChatMessage::create([
                'session_id' => $session->id,
                'role' => 'user',
                'content' => $question,
            ]);

            // ── 6. Loop de auto-corrección ─────────────────────────────────────
            while ($attempt <= $maxAttempts) {
                $systemPrompt = $this->getSystemPromptForSQLGeneration();
                $currentQuestion = $questionConFiltros;

                if ($previousError) {
                    $currentQuestion =
                        "MI PREGUNTA INICIAL: $questionConFiltros\n\n" .
                        "⚠️ ERROR EN TU CONSULTA ANTERIOR: \"$previousError\"\n" .
                        "SQL FALLIDO: \"$previousSql\"\n\n" .
                        "TAREAS:\n" .
                        "1. Analiza el error reportado por PostgreSQL.\n" .
                        "2. Verifica si usaste nombres de columnas correctos.\n" .
                        "3. Genera un nuevo SQL corregido.";
                    Log::warning("🔄 Self-Healing: Intento #$attempt", ['error' => $previousError]);
                }

                $analysis = $this->processQuestionWithPrompt($currentQuestion, $systemPrompt, $historial);

                if (isset($analysis['error'])) {
                    return response()->json(['error' => $analysis['error']], 500);
                }

                $sqlGenerated = $analysis['sql'] ?? null;
                $previousSql = $sqlGenerated;

                $data = $sqlGenerated
                    ? $this->executeAIQuery($analysis)
                    : $this->executeQuery($analysis);

                if (is_array($data) && isset($data['error'])) {
                    $previousError = $data['error'];
                    $attempt++;
                    if ($attempt <= $maxAttempts)
                        continue;
                    return response()->json([
                        'error' => "No se pudo procesar la consulta tras varios intentos: $previousError"
                    ], 500);
                }

                $response = $this->formatResponse($data, $analysis);

                if ($attempt > 1) {
                    $response['mensaje'] = "✅ **Auto-corrección aplicada:** " . $response['mensaje'];
                }

                $msg = ChatMessage::create([
                    'session_id' => $session->id,
                    'role' => 'assistant',
                    'content' => $response['mensaje'],
                    'sql_generado' => $sqlGenerated,
                    'response_data' => $response,
                ]);

                $session->increment('total_mensajes', 2);
                $response['session_id'] = $session->id;
                $response['message_id'] = $msg->id;

                // ── 7. Generar Configuración Visual con IA (Arquitectura Híbrida Configurable) ───
                if (!empty($data) && count($data) > 0) {
                    try {
                        // Ahora usamos el método genérico que lee AI_VISUAL_DRIVER del env
                        $aiResult = $this->generateChartConfigWithAI($data, $questionConFiltros, $response['tipo_consulta'] ?? 'bar');
                        if ($aiResult && is_array($aiResult)) {
                            $response['chart_config_ia'] = $aiResult['config'] ?? null;
                            $response['analysis_ia'] = $aiResult['insight'] ?? null;
                        }
                    } catch (\Exception $e) {
                        Log::error("Error generando gráfico IA: " . $e->getMessage());
                    }
                }

                return response()->json($response);
            }

        } catch (\Exception $e) {
            Log::error('AI Assistant Controller Exception:', [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['error' => 'Ocurrió un error crítico en el asistente.'], 500);
        }
    }

    /**
     * Años y empresas disponibles para la barra de filtros.
     */
    public function actionAjaxFiltrosDisponibles(Request $request)
    {
        $anios = DB::table('venta_arroz_raw')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM fecha_venta)::int as anio')
            ->orderByRaw('1 DESC')
            ->pluck('anio');

        $empresas = DB::table('venta_arroz_raw')
            ->selectRaw('DISTINCT empresa_nombre')
            ->whereNotNull('empresa_nombre')
            ->orderBy('empresa_nombre')
            ->pluck('empresa_nombre');

        return response()->json(['anios' => $anios, 'empresas' => $empresas]);
    }

    /**
     * Alertas proactivas: variación de ventas, top cliente y top producto.
     */
    public function actionAjaxAlertasProactivas(Request $request)
    {
        try {
            $alertas = [];

            // ── Variación mes actual vs mes anterior ──────────────────────────
            $ventas = DB::select("
                SELECT
                    TO_CHAR(DATE_TRUNC('month', fecha_venta), 'YYYY-MM') as mes,
                    ROUND(SUM(importe_sin_igv)::numeric, 2)               as total
                FROM venta_arroz_raw
                WHERE fecha_venta >= DATE_TRUNC('month', CURRENT_DATE) - INTERVAL '1 month'
                  AND transferencia_gratuita = 'N'
                GROUP BY 1
                ORDER BY 1
            ");

            $mesActual = date('Y-m');
            $mesAnterior = date('Y-m', strtotime('-1 month'));
            $totales = collect($ventas)->keyBy('mes');

            $totalActual = (float) ($totales[$mesActual]->total ?? 0);
            $totalAnterior = (float) ($totales[$mesAnterior]->total ?? 0);

            if ($totalAnterior > 0) {
                $variacion = (($totalActual - $totalAnterior) / $totalAnterior) * 100;
                if (abs($variacion) >= 10) {
                    $alertas[] = [
                        'tipo' => $variacion > 0 ? 'positiva' : 'alerta',
                        'titulo' => sprintf(
                            '%s Ventas %s %.1f%% vs mes anterior',
                            $variacion > 0 ? '📈' : '📉',
                            $variacion > 0 ? 'subieron' : 'bajaron',
                            abs($variacion)
                        ),
                        'detalle' => sprintf(
                            'Mes anterior: S/. %s  →  Mes actual: S/. %s',
                            number_format($totalAnterior, 0, '.', ','),
                            number_format($totalActual, 0, '.', ',')
                        ),
                        'query' => 'Compara las ventas del mes actual versus el mes anterior por área de venta',
                    ];
                }
            }

            // ── Top cliente última semana ──────────────────────────────────────
            $topCliente = DB::select("
                SELECT cliente_nombre, ROUND(SUM(importe_sin_igv)::numeric, 2) as total
                FROM venta_arroz_raw
                WHERE fecha_venta >= CURRENT_DATE - INTERVAL '7 days'
                  AND transferencia_gratuita = 'N'
                GROUP BY 1 ORDER BY 2 DESC LIMIT 1
            ");
            if ($topCliente) {
                $alertas[] = [
                    'tipo' => 'info',
                    'titulo' => '🏆 Top cliente últimos 7 días: ' . $topCliente[0]->cliente_nombre,
                    'detalle' => 'S/. ' . number_format($topCliente[0]->total, 0, '.', ',') . ' en ventas',
                    'query' => 'Dame el detalle completo del cliente "' . $topCliente[0]->cliente_nombre . '" en los últimos 7 días por producto',
                ];
            }

            // ── Producto líder última semana ───────────────────────────────────
            $productoTop = DB::select("
                SELECT producto_nombre, ROUND(SUM(peso_kilogramos)::numeric, 0) as kilos
                FROM venta_arroz_raw
                WHERE fecha_venta >= CURRENT_DATE - INTERVAL '7 days'
                  AND transferencia_gratuita = 'N'
                GROUP BY 1 ORDER BY 2 DESC LIMIT 1
            ");
            if ($productoTop) {
                $alertas[] = [
                    'tipo' => 'info',
                    'titulo' => '📦 Producto líder esta semana: ' . $productoTop[0]->producto_nombre,
                    'detalle' => number_format($productoTop[0]->kilos, 0, '.', ',') . ' kg vendidos',
                    'query' => 'Muestra la evolución mensual de ventas del producto "' . $productoTop[0]->producto_nombre . '" en este año',
                ];
            }

            return response()->json(['alertas' => $alertas]);

        } catch (\Exception $e) {
            Log::warning('Alertas proactivas error: ' . $e->getMessage());
            return response()->json(['alertas' => []]);
        }
    }

    /**
     * Historial de sesiones del usuario autenticado.
     */
    public function actionAjaxListarSesiones(Request $request)
    {
        $usuarioId = Session::get('usuario')?->id ?? null;

        $sesiones = ChatSession::where('user_id', $usuarioId)
            ->orderByDesc('updated_at')
            ->limit(20)
            ->get(['id', 'titulo', 'total_mensajes', 'created_at']);

        return response()->json(['sesiones' => $sesiones]);
    }

    /**
     * Carga los mensajes de una sesión guardada (solo del usuario actual).
     */
    public function actionAjaxCargarSesion(Request $request)
    {
        $usuarioId = Session::get('usuario')?->id ?? null;

        $session = ChatSession::with('messages')
            ->where('id', $request->input('session_id'))
            ->where('user_id', $usuarioId)
            ->firstOrFail();

        return response()->json([
            'session_id' => $session->id,
            'titulo' => $session->titulo,
            'mensajes' => $session->messages->map(fn($m) => [
                'id' => $m->id,
                'role' => $m->role,
                'content' => $m->content,
                'response_data' => $m->response_data,
                'feedback' => $m->feedback,
                'created_at' => $m->created_at->format('H:i'),
            ]),
        ]);
    }

    public function actionAjaxAutocomplete(Request $request)
    {
        try {
            $term = $request->input('term');
            if (strlen($term) < 3)
                return response()->json([]);

            // Clientes (Binding seguro y manejo de errores)
            $clientes = DB::table('venta_arroz_raw')
                ->selectRaw("DISTINCT cliente_nombre as label, 'cliente' as type")
                ->where('cliente_nombre', 'ILIKE', '%' . $term . '%')
                ->limit(5)
                ->get();

            // Productos
            $productos = DB::table('venta_arroz_raw')
                ->selectRaw("DISTINCT producto_nombre as label, 'producto' as type")
                ->where('producto_nombre', 'ILIKE', '%' . $term . '%')
                ->limit(5)
                ->get();

            return response()->json($clientes->concat($productos));
        } catch (\Throwable $e) {
            \Log::error("Error Autocomplete: " . $e->getMessage());
            return response()->json([]);
        }
    }

    public function actionAjaxFeedback(Request $request)
    {
        try {
            $msgId = $request->input('message_id');
            $vote = $request->input('vote');
            $comment = $request->input('comment');

            $msg = ChatMessage::find($msgId);
            if ($msg) {
                $msg->feedback = $vote;
                $msg->feedback_comment = $comment;
                $msg->save();

                if ($vote === 'down') {
                    Log::channel('chat')->warning("👎 Feedback Negativo en Mensaje #{$msg->id}", [
                        'user_comment' => $comment ?? 'Sin comentario',
                        'pregunta_original' => ChatMessage::where('session_id', $msg->session_id)
                            ->where('id', '<', $msg->id)
                            ->where('role', 'user')
                            ->latest('id')
                            ->first()->content ?? 'N/A',
                        'respuesta_ia' => strip_tags($msg->content),
                        'sql_generado' => $msg->sql_generado
                    ]);
                } else {
                    Log::channel('chat')->info("👍 Feedback Positivo en Mensaje #{$msg->id}");
                }

                return response()->json(['success' => true]);
            }
            return response()->json(['success' => false, 'error' => 'Mensaje no encontrado']);
        } catch (\Exception $e) {
            Log::channel('chat')->error("Error guardando feedback: " . $e->getMessage());
            return response()->json(['success' => false]);
        }
    }

    /**
     * Genera configuración de Chart.js usando el proveedor configurado (Haiku o DeepSeek).
     */
    private function generateChartConfigWithAI($data, $question, $suggestedType)
    {
        $driver = env('AI_VISUAL_DRIVER', 'anthropic'); // 'anthropic' o 'deepseek'

        // Sample data
        $sampleData = array_slice($data, 0, 12);
        $dataJson = json_encode($sampleData);

        $prompt = "Eres un Experto Analista de Datos y Especialista en Chart.js.
        
        CONTEXTO:
        Pregunta usuario: '$question'.
        Datos (muestra): $dataJson

        TU TAREA (DOBLE):
        1. Genera la configuración JSON para Chart.js v4.
        2. Escribe un BREVE análisis (Insight) de lo que ves en los datos.

        REGLAS CRÍTICAS DE DATOS:
        - **TRADUCCIÓN OBLIGATORIA**: Si ves meses en Inglés (January, February...), TRADÚCELOS a Español (Enero, Febrero...) en 'labels'.
        - **FORMATO**: Si son monedas, usa el callback '__CALLBACK_MONEY__'. Si es %, '__CALLBACK_PERCENT__'.

        REGLAS DEL INSIGHT:
        - Debe ser un párrafo corto (HTML permitido: <b>, <span class='text-success'>).
        - No digas 'Aquí está el gráfico'. Di el hallazgo: 'Las ventas cayeron un 10%...'
        - Destaca el valor máximo o mínimo.

        FORMATO DE RESPUESTA (JSON ÚNICO):
        {
          \"config\": {
               \"type\": \"...\",
               \"data\": { \"labels\": [\"Enero\", \"Febrero\"...], \"datasets\": [...] },
               \"options\": { ... }
          },
          \"insight\": \"<b>Tendencia:</b> Se observa un crecimiento del...\"
        }
        ";

        try {
            $content = "";

            if ($driver === 'deepseek') {
                // ─── OPCIÓN DEEPSEEK ───
                $apiKey = env('DEEPSEEK_API_KEY');
                $baseUrl = env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com');
                $model = env('DEEPSEEK_MODEL', 'deepseek-chat');

                $response = \Illuminate\Support\Facades\Http::withOptions([
                    'verify' => false, // BYPASS SSL
                ])->withHeaders([
                            'Authorization' => "Bearer $apiKey",
                            'Content-Type' => 'application/json',
                        ])->post("$baseUrl/chat/completions", [
                            'model' => $model,
                            'messages' => [
                                ['role' => 'system', 'content' => 'Eres un asistente experto en JSON y Chart.js.'],
                                ['role' => 'user', 'content' => $prompt]
                            ],
                            'max_tokens' => 2000,
                            'temperature' => 0.1
                        ]);

                if ($response->failed())
                    throw new \Exception("DeepSeek Visual API Error: " . $response->body());
                $json = $response->json();
                $content = $json['choices'][0]['message']['content'] ?? '';

            } else {
                // ─── OPCIÓN ANTHROPIC (HAIKU) ───
                $response = \Illuminate\Support\Facades\Http::withOptions([
                    'verify' => false, // BYPASS SSL
                ])->withHeaders([
                            'x-api-key' => env('ANTHROPIC_API_KEY'),
                            'anthropic-version' => '2023-06-01',
                            'content-type' => 'application/json',
                        ])->post('https://api.anthropic.com/v1/messages', [
                            'model' => 'claude-3-haiku-20240307',
                            'max_tokens' => 2000,
                            'messages' => [
                                ['role' => 'user', 'content' => $prompt]
                            ]
                        ]);

                if ($response->failed())
                    throw new \Exception("Anthropic Haiku API Error: " . $response->body());
                $json = $response->json();
                $content = $json['content'][0]['text'] ?? '';
            }

            // ─── PARSEO COMÚN ───
            if (preg_match('/```json(.*?)```/s', $content, $matches)) {
                $content = trim($matches[1]);
            }

            $start = strpos($content, '{');
            $end = strrpos($content, '}');
            if ($start !== false && $end !== false) {
                $content = substr($content, $start, $end - $start + 1);
            }

            return json_decode($content, true);

        } catch (\Exception $e) {
            Log::error("AI Visual Agent Failed ($driver): " . $e->getMessage());
            return null;
        }
    }

    /**
     * SOBREESCRIBE método del Trait para soportar Multi-Driver (Anthropic / DeepSeek).
     */
    public function processQuestionWithPrompt($question, $systemPrompt, array $historial = [])
    {
        $driver = env('AI_DRIVER', 'anthropic'); // 'anthropic' o 'deepseek'

        try {
            if ($driver === 'deepseek') {
                return $this->callDeepSeekAPI($question, $systemPrompt, $historial);
            } else {
                return $this->callAnthropicAPI($question, $systemPrompt, $historial);
            }
        } catch (\Exception $e) {
            Log::error("AI Driver Error ($driver): " . $e->getMessage());
            return ['error' => "Error de conexión con la IA ($driver)."];
        }
    }

    private function callAnthropicAPI($question, $systemPrompt, $historial)
    {
        $messages = [];
        // Convertir historial a formato Anthropic
        foreach ($historial as $msg) {
            $messages[] = ['role' => $msg['role'], 'content' => $msg['content']];
        }
        $messages[] = ['role' => 'user', 'content' => $question];

        $response = \Illuminate\Support\Facades\Http::withOptions([
            'verify' => false, // BYPASS SSL ERROR 77
        ])->withHeaders([
                    'x-api-key' => env('ANTHROPIC_API_KEY'),
                    'anthropic-version' => '2023-06-01',
                    'content-type' => 'application/json',
                ])->post('https://api.anthropic.com/v1/messages', [
                    'model' => env('ANTHROPIC_MODEL', 'claude-3-5-sonnet-20240620'),
                    'max_tokens' => 4000,
                    'system' => $systemPrompt,
                    'messages' => $messages,
                    'temperature' => 0.1
                ]);

        if ($response->failed()) {
            throw new \Exception("Anthropic API Error: " . $response->body());
        }

        $json = $response->json();
        $content = $json['content'][0]['text'] ?? '';
        return $this->parseAIResponse($content);
    }

    private function callDeepSeekAPI($question, $systemPrompt, $historial)
    {
        $messages = [];
        $messages[] = ['role' => 'system', 'content' => $systemPrompt];

        // Historial (DeepSeek usa role 'assistant' vs 'user')
        foreach ($historial as $msg) {
            $messages[] = ['role' => $msg['role'], 'content' => $msg['content']];
        }
        $messages[] = ['role' => 'user', 'content' => $question];

        $apiKey = env('DEEPSEEK_API_KEY');
        $baseUrl = env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com');
        $model = env('DEEPSEEK_MODEL', 'deepseek-chat');

        $response = \Illuminate\Support\Facades\Http::withOptions([
            'verify' => false, // BYPASS SSL ERROR 77
        ])->withHeaders([
                    'Authorization' => "Bearer $apiKey",
                    'Content-Type' => 'application/json',
                ])->post("$baseUrl/chat/completions", [
                    'model' => $model,
                    'messages' => $messages,
                    'max_tokens' => 4000,
                    'temperature' => 0.1,
                    'stream' => false
                ]);

        if ($response->failed()) {
            throw new \Exception("DeepSeek API Error: " . $response->body());
        }

        $json = $response->json();
        $content = $json['choices'][0]['message']['content'] ?? '';
        return $this->parseAIResponse($content);
    }

    private function parseAIResponse($content)
    {
        // Limpiar JSON markdown
        if (preg_match('/```json(.*?)```/s', $content, $matches)) {
            $content = trim($matches[1]);
        }

        // Intentar decodificar
        $start = strpos($content, '{');
        $end = strrpos($content, '}');

        if ($start !== false && $end !== false) {
            $jsonStr = substr($content, $start, $end - $start + 1);
            $decoded = json_decode($jsonStr, true);
            if ($decoded)
                return $decoded;
        }

        // Fallback si no es JSON válido
        return ['error' => 'La IA no devolvió un JSON válido.', 'raw' => $content];
    }
}
