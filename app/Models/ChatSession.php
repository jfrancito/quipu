<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatSession extends Model
{
    protected $fillable = ['user_id', 'titulo', 'total_mensajes'];

    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'session_id')->orderBy('created_at');
    }

    /**
     * Devuelve los últimos N mensajes enriquecidos con el SQL y filtros previos
     * para que las repreguntas gerenciales mantengan contexto exacto.
     */
    public function getHistorialParaClaude(int $limit = 6): array
    {
        if ($limit <= 0) {
            return [];
        }

        return $this->messages()
            ->where(fn($q) => $q->whereNull('feedback')->orWhere('feedback', '!=', 'down'))
            ->latest('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->map(function ($m) {
                $content = (string) $m->content;
                if ($m->role === 'assistant' && !empty($m->sql_generado)) {
                    $filtros = $m->response_data['filtros_aplicados'] ?? [];
                    $filtrosTxt = !empty($filtros) ? (' | Filtros: ' . implode(', ', $filtros)) : '';
                    $content = strip_tags($content) . "\n[SQL ejecutado en este turno: {$m->sql_generado}{$filtrosTxt}]";
                }
                return [
                    'role' => $m->role,
                    'content' => $content,
                ];
            })
            ->values()
            ->toArray();
    }
}
