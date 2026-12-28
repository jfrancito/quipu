<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Services\QuipuAiVentasService;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class AsistenteInteligenteController extends Controller
{
    use UserTraits;

    public function actionListarAsistenteInteligente($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Asistente Gerencial QUIPU');
        return View::make('pages/chat/asistenteinteligente', ['idopcion' => $idopcion]);
    }

    /**
     * Consulta principal en 2 etapas reales (Cero Alucinaciones) sobre mv_quipu_ventas_gerencia.
     */
    public function actionAjaxConsultarAsistente(Request $request, QuipuAiVentasService $aiService)
    {
        try {
            $question = trim((string) $request->input('pregunta', ''));
            if ($question === '') {
                return response()->json(['error' => 'Escribe una consulta para comenzar.'], 422);
            }

            $sessionId = $request->input('session_id');
            $uiFilters = [
                'anio' => $request->input('filtro_anio', 'todos'),
                'empresa' => $request->input('filtro_empresa', 'todas'),
                'tipo_cliente' => $request->input('filtro_tipo_cliente', 'TERCERO'),
            ];

            $usuarioId = Session::get('usuario')?->id ?? null;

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

            // Memoria conversacional activa (últimos 6 mensajes con contexto SQL)
            $historial = $session->getHistorialParaClaude(6);

            ChatMessage::create([
                'session_id' => $session->id,
                'role' => 'user',
                'content' => $question,
            ]);

            $result = $aiService->consultar($question, $uiFilters, $historial);

            if (isset($result['error'])) {
                return response()->json(['error' => $result['error']], 500);
            }

            $msg = ChatMessage::create([
                'session_id' => $session->id,
                'role' => 'assistant',
                'content' => $result['mensaje'] ?? '',
                'sql_generado' => $result['sql_generado'] ?? null,
                'response_data' => $result,
            ]);

            $session->increment('total_mensajes', 2);

            $result['session_id'] = $session->id;
            $result['message_id'] = $msg->id;

            return response()->json($result);
        } catch (\Throwable $e) {
            Log::error('QUIPU AI Controller Exception', [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);
            return response()->json(['error' => 'Ocurrió un error al procesar la consulta gerencial.'], 500);
        }
    }

    /**
     * Filtros base e información de última sincronización (6:30 AM).
     */
    public function actionAjaxFiltrosDisponibles(Request $request, QuipuAiVentasService $aiService)
    {
        $cat = $aiService->getCatalogContext();
        if (!empty($cat['error'])) {
            return response()->json(['anios' => [], 'empresas' => [], 'tipos_cliente' => []]);
        }

        return response()->json([
            'anios' => $cat['anios'] ?? [],
            'default_anio' => $cat['default_anio'] ?? (int) date('Y'),
            'empresas' => $cat['empresas'] ?? [],
            'tipos_cliente' => $cat['tipos_cliente'] ?? [],
            'max_fecha' => $cat['max_fecha'] ?? null,
            'last_refreshed_at' => $cat['last_refreshed_at'] ?? null,
        ]);
    }

    /**
     * Alertas ejecutivas proactivas desde mv_quipu_ventas_gerencia (TERCERO · PRODUCTO TERMINADO).
     */
    public function actionAjaxAlertasProactivas(Request $request, QuipuAiVentasService $aiService)
    {
        try {
            $cat = $aiService->getCatalogContext();
            if (!empty($cat['error'])) {
                return response()->json(['alertas' => []]);
            }

            $anio = $cat['default_anio'] ?? (int) date('Y');
            $alertas = [];

            // 1. Resumen acumulado año actual (Venta Neta + Ambos Márgenes)
            $resAnual = DB::selectOne("
                SELECT
                    ROUND(SUM(venta_neta), 0) AS venta_neta,
                    ROUND(SUM(margen_operativo), 0) AS margen_op,
                    ROUND(CASE WHEN SUM(venta_neta) <> 0 THEN (SUM(margen_operativo)/SUM(venta_neta))*100 ELSE 0 END, 2) AS pct_op,
                    ROUND(SUM(margen_despues_gasto), 0) AS margen_dg,
                    ROUND(CASE WHEN SUM(venta_neta) <> 0 THEN (SUM(margen_despues_gasto)/SUM(venta_neta))*100 ELSE 0 END, 2) AS pct_dg
                FROM public.mv_quipu_ventas_gerencia
                WHERE anio = ?
                  AND tipo_cliente = 'TERCERO'
                  AND tipo_producto = 'PRODUCTO TERMINADO'
                  AND tiene_fecha_salida = true
            ", [$anio]);

            if ($resAnual && $resAnual->venta_neta > 0) {
                $alertas[] = [
                    'tipo' => 'positiva',
                    'titulo' => "📊 Acumulado {$anio} (Terceros): S/ " . number_format((float) $resAnual->venta_neta, 0, '.', ','),
                    'detalle' => sprintf(
                        'Mg. Op: S/ %s (%s%%) · Mg. D.Gasto: S/ %s (%s%%)',
                        number_format((float) $resAnual->margen_op, 0, '.', ','),
                        $resAnual->pct_op,
                        number_format((float) $resAnual->margen_dg, 0, '.', ','),
                        $resAnual->pct_dg
                    ),
                    'query' => "Muéstrame el resumen mensual de ventas y ambos márgenes en {$anio}",
                ];
            }

            // 2. Marca líder en Margen D.Gasto en el año actual
            $topMarca = DB::selectOne("
                SELECT
                    marca,
                    ROUND(SUM(venta_neta), 0) AS venta_neta,
                    ROUND(SUM(margen_despues_gasto), 0) AS margen_dg,
                    ROUND(CASE WHEN SUM(venta_neta) <> 0 THEN (SUM(margen_despues_gasto)/SUM(venta_neta))*100 ELSE 0 END, 2) AS pct_dg
                FROM public.mv_quipu_ventas_gerencia
                WHERE anio = ?
                  AND tipo_cliente = 'TERCERO'
                  AND tipo_producto = 'PRODUCTO TERMINADO'
                  AND tiene_fecha_salida = true
                  AND marca <> 'SIN MARCA'
                GROUP BY marca
                ORDER BY margen_dg DESC
                LIMIT 1
            ", [$anio]);

            if ($topMarca) {
                $alertas[] = [
                    'tipo' => 'info',
                    'titulo' => "🏆 Marca más rentable {$anio}: {$topMarca->marca}",
                    'detalle' => sprintf(
                        'Mg. D.Gasto: S/ %s (%s%% sobre Venta Neta)',
                        number_format((float) $topMarca->margen_dg, 0, '.', ','),
                        $topMarca->pct_dg
                    ),
                    'query' => "Ranking de marcas por Venta Neta, Margen Op. y Margen D.Gasto en {$anio}",
                ];
            }

            return response()->json(['alertas' => $alertas]);
        } catch (\Throwable $e) {
            Log::warning('QUIPU AI Alertas error: ' . $e->getMessage());
            return response()->json(['alertas' => []]);
        }
    }

    /**
     * Permite refrescar manualmente la vista materializada si hubo una recarga extraordinaria.
     */
    public function actionAjaxSincronizarDatos(Request $request, QuipuAiVentasService $aiService)
    {
        try {
            Artisan::call('quipu:refresh-ai-view');
            $cat = $aiService->getCatalogContext();
            return response()->json([
                'success' => true,
                'max_fecha' => $cat['max_fecha'] ?? null,
                'last_refreshed_at' => $cat['last_refreshed_at'] ?? now()->toDateTimeString(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error sincronizando vista IA: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'No se pudo refrescar la vista materializada.'], 500);
        }
    }

    public function actionAjaxListarSesiones(Request $request)
    {
        $usuarioId = Session::get('usuario')?->id ?? null;

        $sesiones = ChatSession::where('user_id', $usuarioId)
            ->orderByDesc('updated_at')
            ->limit(25)
            ->get(['id', 'titulo', 'total_mensajes', 'created_at']);

        return response()->json(['sesiones' => $sesiones]);
    }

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
            $term = trim((string) $request->input('term', ''));
            if (mb_strlen($term) < 3) {
                return response()->json([]);
            }

            $marcas = DB::table('mv_quipu_ventas_gerencia')
                ->selectRaw("DISTINCT marca as label, 'marca' as type")
                ->where('marca', 'ILIKE', '%' . $term . '%')
                ->limit(4)
                ->get();

            $clientes = DB::table('mv_quipu_ventas_gerencia')
                ->selectRaw("DISTINCT cliente as label, 'cliente' as type")
                ->where('cliente', 'ILIKE', '%' . $term . '%')
                ->limit(5)
                ->get();

            $productos = DB::table('mv_quipu_ventas_gerencia')
                ->selectRaw("DISTINCT nombre_producto as label, 'producto' as type")
                ->where('nombre_producto', 'ILIKE', '%' . $term . '%')
                ->limit(5)
                ->get();

            return response()->json($marcas->concat($clientes)->concat($productos));
        } catch (\Throwable $e) {
            return response()->json([]);
        }
    }

    public function actionAjaxFeedback(Request $request)
    {
        try {
            $msg = ChatMessage::find($request->input('message_id'));
            if (!$msg) {
                return response()->json(['success' => false, 'error' => 'Mensaje no encontrado']);
            }

            $vote = $request->input('vote');
            $comment = $request->input('comment');
            $msg->feedback = $vote;
            $msg->feedback_comment = $comment;
            $msg->save();

            if ($vote === 'down') {
                Log::channel('chat')->warning("👎 Feedback Negativo en Mensaje #{$msg->id}", [
                    'user_comment' => $comment ?? 'Sin comentario',
                    'sql_generado' => $msg->sql_generado,
                ]);
            }

            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false]);
        }
    }
}
